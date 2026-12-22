<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\TaskType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CampaignService
{
    public function __construct(protected WalletService $wallet) {}

    public static function workerReward(float $unitPrice): float
    {
        $commission = (float) setting('commission_percent', 30);

        return round($unitPrice * (100 - $commission) / 100, 2);
    }

    public function create(User $advertiser, TaskType $type, array $data): Campaign
    {
        $unit = round((float) $data['unit_price'], 2);
        if ($unit < (float) $type->min_price) {
            throw new RuntimeException(__('Birim fiyat en az :p olmalı.', ['p' => money($type->min_price)]));
        }
        $qty = (int) $data['quantity'];
        $budget = round($unit * $qty, 2);

        return DB::transaction(function () use ($advertiser, $type, $data, $unit, $qty, $budget) {
            $campaign = Campaign::create([
                'user_id' => $advertiser->id,
                'task_type_id' => $type->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'target_url' => $data['target_url'],
                'quantity' => $qty,
                'unit_price' => $unit,
                'worker_reward' => self::workerReward($unit),
                'budget_total' => $budget,
                'daily_limit' => $data['daily_limit'] ?? null,
                'gender' => $data['gender'] ?? 'any',
                'city' => $data['city'] ?? null,
                'min_approved_tasks' => (int) ($data['min_approved_tasks'] ?? 0),
                'comment_pool' => $data['comment_pool'] ?? null,
                'requires_account' => (bool) ($data['requires_account'] ?? false),
                'status' => setting('campaign_auto_approve') === '1' ? 'active' : 'pending',
            ]);
            $this->wallet->debit($advertiser, WalletService::AD, $budget, 'campaign_budget', $campaign->title, $campaign);
            $campaign->status === 'active'
                ? self::announce($campaign)
                : app(TelegramService::class)->admin('campaign', 'Onay bekleyen kampanya: '.e($campaign->title).' ('.e($advertiser->username).')');

            return $campaign;
        });
    }

    /** Yeni yayına giren görevi Telegram kanalında duyurur. */
    public static function announce(Campaign $c): void
    {
        if (setting('tg_channel_new_campaign') === '1') {
            app(TelegramService::class)->channel('🆕 <b>'.e($c->title).'</b>'."\n".e($c->taskType->platform->name.' · '.$c->taskType->name)
                ."\n💰 ".money($c->worker_reward).' · '.$c->quantity.' kişi'."\n".route('tasks.index'));
        }
        if (setting('webpush_new_campaign') === '1' && setting('webpush_enabled') === '1') {
            $title = '🆕 '.$c->taskType->platform->name.' · '.money($c->worker_reward);
            $body = $c->title;
            \Illuminate\Support\defer(fn () => app(WebPushService::class)->broadcast($title, $body, route('tasks.index')));
        }
    }

    /** Görev veren veya yönetici kampanyayı kapatır; dağıtılmamış kota iade edilir. */
    public function close(Campaign $campaign, string $status = 'cancelled', ?string $reason = null): float
    {
        return DB::transaction(function () use ($campaign, $status, $reason) {
            $c = Campaign::whereKey($campaign->id)->lockForUpdate()->first();
            if (in_array($c->status, ['completed', 'cancelled', 'rejected'])) {
                throw new RuntimeException(__('Kampanya zaten kapalı.'));
            }
            $refund = round($c->remaining() * (float) $c->unit_price, 2);
            $c->update(['status' => $status, 'reject_reason' => $reason, 'budget_refunded' => (float) $c->budget_refunded + $refund]);
            if ($refund > 0) {
                $this->wallet->credit($c->user, WalletService::AD, $refund, 'campaign_refund',
                    __('İade: :t', ['t' => $c->title]), $c);
            }
            $campaign->refresh();

            return $refund;
        });
    }
}
