<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\TaskClaim;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TaskService
{
    public function __construct(protected WalletService $wallet) {}

    /** Görevi kullanıcının üzerine alır; kota veritabanı kilidiyle ayrılır. */
    public function claim(User $user, Campaign $campaign): TaskClaim
    {
        return DB::transaction(function () use ($user, $campaign) {
            $c = Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            if ($c->status !== 'active' || $c->user_id === $user->id) {
                throw new RuntimeException(__('Bu görev şu anda alınamaz.'));
            }
            if ($c->remaining() < 1) {
                throw new RuntimeException(__('Bu görevin kotası doldu.'));
            }
            if (! Campaign::availableFor($user)->whereKey($c->id)->exists()) {
                throw new RuntimeException(__('Bu görev size uygun değil.'));
            }
            if ($c->daily_limit) {
                $today = TaskClaim::where('campaign_id', $c->id)->where('created_at', '>=', now()->startOfDay())
                    ->whereNotIn('status', ['expired', 'cancelled'])->count();
                if ($today >= $c->daily_limit) {
                    throw new RuntimeException(__('Bu görevin bugünkü limiti doldu, yarın tekrar deneyin.'));
                }
            }
            if (setting('vpn_block_tasks') === '1' && app(FraudService::class)->checkIp($user, request()->ip())) {
                throw new RuntimeException(__('VPN veya proxy ile görev yapılamaz. Lütfen kapatıp tekrar dene.'));
            }
            $handle = null;
            if ($c->requires_account && setting('feature_social_accounts') === '1') {
                $handle = \App\Models\SocialAccount::where('user_id', $user->id)->where('platform_id', $c->taskType->platform_id)->value('handle');
                if (! $handle) {
                    throw new RuntimeException(__('Bu görev için profiline :p hesabını eklemelisin.', ['p' => $c->taskType->platform->name]));
                }
            }
            $active = TaskClaim::where('user_id', $user->id)->where('status', 'reserved')->count();
            if ($active >= 3) {
                throw new RuntimeException(__('Aynı anda en fazla 3 görev üzerinize alabilirsiniz.'));
            }

            $comment = null;
            if ($c->comment_pool) {
                $pool = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $c->comment_pool))));
                $used = TaskClaim::where('campaign_id', $c->id)->whereNotIn('status', ['expired', 'cancelled', 'rejected'])
                    ->pluck('assigned_comment')->filter()->all();
                $free = array_values(array_diff($pool, $used));
                $comment = $free ? $free[array_rand($free)] : ($pool ? $pool[array_rand($pool)] : null);
            }

            $c->increment('reserved_count');

            $data = [
                'status' => 'reserved',
                'reward' => $c->worker_reward,
                'assigned_comment' => $comment,
                'account_handle' => $handle,
                'ip' => request()->ip(),
                'expires_at' => now()->addMinutes((int) setting('claim_minutes', 60)),
                'proof_text' => null, 'proof_image' => null, 'proof_hash' => null,
                'submitted_at' => null, 'reviewed_at' => null, 'reject_reason' => null, 'reviewed_by' => null,
            ];
            $existing = TaskClaim::where('campaign_id', $c->id)->where('user_id', $user->id)->lockForUpdate()->first();
            if ($existing) {
                $existing->update($data);

                return $existing;
            }

            return TaskClaim::create($data + ['campaign_id' => $c->id, 'user_id' => $user->id]);
        });
    }

    public function submit(TaskClaim $claim, ?string $text, ?UploadedFile $image): TaskClaim
    {
        if ($claim->status !== 'reserved') {
            throw new RuntimeException(__('Bu görev için kanıt gönderilemez.'));
        }
        if ($claim->expires_at && $claim->expires_at->isPast()) {
            $this->expire($claim);
            throw new RuntimeException(__('Görev süreniz doldu.'));
        }
        $path = $hash = null;
        if ($image) {
            $hash = hash_file('sha256', $image->getRealPath());
            $dup = TaskClaim::where('proof_hash', $hash)->where('id', '!=', $claim->id)->exists();
            if ($dup) {
                app(FraudService::class)->signal($claim->user, 'duplicate_proof', __('Görev #:id', ['id' => $claim->id]));
                throw new RuntimeException(__('Bu ekran görüntüsü daha önce gönderilmiş.'));
            }
            $path = $image->store('proofs/'.now()->format('Y/m'), 'local');
        }
        $minSec = (int) setting('fast_submit_seconds', 20);
        if ($minSec > 0 && $claim->updated_at && $claim->updated_at->diffInSeconds(now()) < $minSec) {
            app(FraudService::class)->signal($claim->user, 'fast_submit', __(':s sn içinde kanıt gönderildi (görev #:id)', ['s' => (int) $claim->updated_at->diffInSeconds(now()), 'id' => $claim->id]));
        }
        $claim->update([
            'status' => 'submitted',
            'proof_text' => $text,
            'proof_image' => $path,
            'proof_hash' => $hash,
            'submitted_at' => now(),
        ]);

        return $claim;
    }

    public function cancel(TaskClaim $claim): void
    {
        $this->release($claim, 'cancelled');
    }

    public function expire(TaskClaim $claim): void
    {
        $this->release($claim, 'expired');
    }

    protected function release(TaskClaim $claim, string $status): void
    {
        DB::transaction(function () use ($claim, $status) {
            $cl = TaskClaim::whereKey($claim->id)->lockForUpdate()->first();
            if (! $cl || $cl->status !== 'reserved') {
                return;
            }
            $cl->update(['status' => $status]);
            Campaign::whereKey($cl->campaign_id)->where('reserved_count', '>', 0)->decrement('reserved_count');
            $this->refundIfClosed($cl);
            $claim->status = $status;
        });
    }

    public function approve(TaskClaim $claim, ?User $reviewer = null): void
    {
        DB::transaction(function () use ($claim, $reviewer) {
            $cl = TaskClaim::whereKey($claim->id)->lockForUpdate()->first();
            if (! $cl || $cl->status !== 'submitted') {
                return;
            }
            $campaign = Campaign::whereKey($cl->campaign_id)->lockForUpdate()->first();
            $cl->update(['status' => 'approved', 'reviewed_at' => now(), 'reviewed_by' => $reviewer?->id]);

            $campaign->reserved_count = max(0, $campaign->reserved_count - 1);
            $campaign->completed_count++;
            $campaign->budget_spent = round((float) $campaign->budget_spent + (float) $campaign->unit_price, 2);
            if ($campaign->completed_count >= $campaign->quantity) {
                $campaign->status = 'completed';
            }
            $campaign->save();

            $worker = User::find($cl->user_id);
            $this->wallet->credit($worker, WalletService::EARN, (float) $cl->reward, 'task_reward',
                $campaign->title, $cl);
            $worker->increment('approved_tasks');
            $worker->increment('xp', 10);

            $this->payReferral($worker, (float) $cl->reward, $cl);
            app(CommunityService::class)->onTaskApproved($worker);
            app(FraudService::class)->recalculate($worker);
            $worker->notify(new \App\Notifications\SiteNotification('Görevin onaylandı: :t (+:amount)', ['t' => $campaign->title, 'amount' => (float) $cl->reward], route('wallet'), 'bi-check-circle'));
            $claim->status = 'approved';
        });
    }

    public function reject(TaskClaim $claim, string $reason, ?User $reviewer = null): void
    {
        DB::transaction(function () use ($claim, $reason, $reviewer) {
            $cl = TaskClaim::whereKey($claim->id)->lockForUpdate()->first();
            if (! $cl || $cl->status !== 'submitted') {
                return;
            }
            $cl->update(['status' => 'rejected', 'reject_reason' => $reason, 'reviewed_at' => now(), 'reviewed_by' => $reviewer?->id]);
            Campaign::whereKey($cl->campaign_id)->where('reserved_count', '>', 0)->decrement('reserved_count');
            User::whereKey($cl->user_id)->increment('rejected_tasks');
            $w = User::find($cl->user_id);
            app(FraudService::class)->recalculate($w);
            $w->notify(new \App\Notifications\SiteNotification('Görevin reddedildi: :t. Neden: :r', ['t' => $cl->campaign->title, 'r' => $reason], route('my-tasks.index', ['status' => 'rejected']), 'bi-x-circle'));
            $this->refundIfClosed($cl);
            $claim->status = 'rejected';
        });
    }

    /** Kampanya kapatılmışsa boşa çıkan kotanın parası görev verene döner. */
    protected function refundIfClosed(TaskClaim $cl): void
    {
        $campaign = Campaign::whereKey($cl->campaign_id)->lockForUpdate()->first();
        if ($campaign && in_array($campaign->status, ['cancelled', 'rejected'])) {
            $amount = (float) $campaign->unit_price;
            $campaign->increment('budget_refunded', $amount);
            $this->wallet->credit($campaign->user, WalletService::AD, $amount, 'campaign_refund',
                __('İade: :t', ['t' => $campaign->title]), $campaign);
        }
    }

    protected function payReferral(User $worker, float $reward, TaskClaim|\Illuminate\Database\Eloquent\Model $ref): void
    {
        $pct = (float) setting('referral_percent', 0);
        if ($pct <= 0 || ! $worker->referred_by) {
            return;
        }
        $days = (int) setting('referral_days', 30);
        if ($days > 0 && $worker->created_at->lt(now()->subDays($days))) {
            return;
        }
        $referrer = User::find($worker->referred_by);
        if (! $referrer || $referrer->is_banned) {
            return;
        }
        // Aynı IP'den gelen davetlere komisyon verilmez.
        if ($worker->register_ip && $worker->register_ip === $referrer->register_ip) {
            return;
        }
        $amount = round($reward * $pct / 100, 2);
        if ($amount > 0) {
            $this->wallet->credit($referrer, WalletService::EARN, $amount, 'referral',
                __('Referans kazancı: :u', ['u' => $worker->username]), $ref);
        }
    }

    /** Zamanlanmış bakım: süresi dolan ayırmalar ve otomatik onaylar. */
    public function runMaintenance(): array
    {
        $expired = 0;
        TaskClaim::where('status', 'reserved')->where('expires_at', '<', now())->limit(500)->get()
            ->each(function ($c) use (&$expired) {
                $this->expire($c);
                $expired++;
            });

        $approved = 0;
        $hours = (int) setting('auto_approve_hours', 48);
        if ($hours > 0) {
            // Düşük güven puanlı kullanıcıların kanıtları otomatik onaylanmaz, yönetici kuyruğunda kalır
            TaskClaim::where('status', 'submitted')->where('submitted_at', '<', now()->subHours($hours))
                ->whereHas('user', fn ($q) => $q->where('trust_score', '>=', (int) setting('auto_approve_min_trust', 30)))->limit(500)->get()
                ->each(function ($c) use (&$approved) {
                    $this->approve($c);
                    $approved++;
                });
        }

        // Shopier bildirimi kaçtıysa son siparişleri tara
        try {
            app(ShopierService::class)->sync();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Shopier eşitleme hatası', ['e' => $e->getMessage()]);
        }

        // Yarım bırakılan kartlı ödemeler 24 saat sonra kapanır
        \App\Models\Deposit::whereIn('method', ['paytr', 'iyzico'])->where('status', 'pending')->where('created_at', '<', now()->subDay())
            ->update(['status' => 'rejected', 'admin_note' => 'Ödeme tamamlanmadı', 'processed_at' => now()]);
        $this->closeShopierLeftovers();

        $leaderboard = 0;
        if (\App\Models\User::exists()) {
            $leaderboard = app(RewardService::class)->payLastWeek();
        }

        $community = [];
        try {
            $community = app(CommunityService::class)->maintenance();
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            app(\App\Services\LicenseService::class)->dailyCheck();
        } catch (\Throwable $e) {
            report($e);
        }

        return compact('expired', 'approved', 'leaderboard') + $community;
    }

    /** 2 günde ödenmeyen Shopier ürünlerini kapatır ve Shopier'den siler. */
    protected function closeShopierLeftovers(): void
    {
        $old = \App\Models\Deposit::where('method', 'shopier')->where('status', 'pending')->where('created_at', '<', now()->subDays(2))->limit(50)->get();
        foreach ($old as $d) {
            $d->update(['status' => 'rejected', 'admin_note' => 'Ödeme tamamlanmadı', 'processed_at' => now()]);
            if ($d->gateway_ref && setting('shopier_pat')) {
                try {
                    \Illuminate\Support\Facades\Http::withToken((string) setting('shopier_pat'))->timeout(10)
                        ->delete(ShopierService::BASE.'/products/'.rawurlencode($d->gateway_ref));
                } catch (\Throwable $e) {
                }
            }
        }
    }
}
