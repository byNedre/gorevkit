<?php

namespace App\Services;

use App\Models\DailyGoal;
use App\Models\LeaderboardPayout;
use App\Models\LedgerEntry;
use App\Models\OfferwallConversion;
use App\Models\OfferwallNetwork;
use App\Models\RewardClaim;
use App\Models\TaskClaim;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Elde tutma mekanikleri: günlük seri, günlük hedefler + sandık, başlangıç rehberi,
 * haftalık liderlik tablosu ve seviye bonusu. Tüm ödüller "bonus" türüyle deftere yazılır.
 */
class RewardService
{
    public function __construct(protected WalletService $wallet) {}

    // ---------- Ortak ----------

    public function metric(User $u, string $metric, ?Carbon $since = null): float
    {
        $since ??= now()->startOfDay();
        $conv = fn () => OfferwallConversion::where('user_id', $u->id)->where('status', 'credited')->where('created_at', '>=', $since);

        return (float) match ($metric) {
            'tasks_submitted' => TaskClaim::where('user_id', $u->id)->where('submitted_at', '>=', $since)->whereIn('status', ['submitted', 'approved'])->count(),
            'tasks_approved' => TaskClaim::where('user_id', $u->id)->where('status', 'approved')->where('reviewed_at', '>=', $since)->count(),
            'offerwall_count' => $conv()->count(),
            'surveys_count' => $conv()->whereIn('offerwall_network_id', OfferwallNetwork::where('category', 'surveys')->select('id'))->count(),
            'offers_count' => $conv()->whereIn('offerwall_network_id', OfferwallNetwork::where('category', 'offers')->select('id'))->count(),
            'earned_amount' => LedgerEntry::where('user_id', $u->id)->where('wallet', 'earn')->where('amount', '>', 0)
                ->whereIn('type', ['task_reward', 'offerwall', 'referral'])->where('created_at', '>=', $since)->sum('amount'),
            default => 0,
        };
    }

    protected function pay(User $u, string $kind, int $refId, float $amount, string $desc, ?Carbon $day = null): RewardClaim
    {
        $day ??= now();

        try {
            return DB::transaction(function () use ($u, $kind, $refId, $amount, $desc, $day) {
                $claim = RewardClaim::create(['user_id' => $u->id, 'kind' => $kind, 'ref_id' => $refId, 'day' => $day->toDateString(), 'amount' => $amount]);
                if ($amount > 0) {
                    $this->wallet->credit($u, WalletService::EARN, $amount, 'bonus', $desc, $claim);
                }

                return $claim;
            });
        } catch (QueryException) {
            throw new RuntimeException(__('Bu ödülü zaten aldın.'));
        }
    }

    // ---------- Günlük seri ----------

    protected function refreshShields(User $u): void
    {
        $month = now()->format('Y-m');
        if ($u->shield_month !== $month) {
            $u->forceFill(['streak_shields' => (int) setting('monthly_shields', 1), 'shield_month' => $month])->save();
        }
    }

    public function checkinRewards(): array
    {
        $r = array_map('floatval', array_filter(array_map('trim', explode(',', (string) setting('checkin_rewards'))), 'strlen'));

        return $r ?: [0.1];
    }

    /** Seri bugün alınırsa kaçıncı gün olur ve seri koruma hakkı kullanılır mı? */
    public function nextStreak(User $u): array
    {
        $last = $u->last_checkin_on;
        $today = now()->startOfDay();
        if (! $last) {
            return [1, 0];
        }
        $gap = (int) $last->copy()->startOfDay()->diffInDays($today);
        if ($gap <= 0) {
            return [$u->streak, 0];
        }
        if ($gap === 1) {
            return [$u->streak + 1, 0];
        }
        $missed = $gap - 1;
        if ($missed <= $u->streak_shields) {
            return [$u->streak + 1, $missed];
        }

        return [1, 0];
    }

    public function checkinStatus(User $u): array
    {
        $this->refreshShields($u);
        $done = $u->last_checkin_on?->isToday() ?? false;
        $active = $this->metric($u, 'tasks_submitted') + $this->metric($u, 'offerwall_count') > 0;
        [$next, $shieldsUsed] = $done ? [$u->streak, 0] : $this->nextStreak($u);
        $rewards = $this->checkinRewards();
        $amount = $rewards[($next - 1) % count($rewards)] + ($next % 30 === 0 ? (float) setting('checkin_day30_bonus', 0) : 0);

        return [
            'enabled' => setting('checkin_enabled') === '1',
            'done' => $done,
            'needs_activity' => setting('checkin_requires_task') === '1' && ! $active,
            'next' => $next,
            'amount' => round($amount, 2),
            'shields' => $u->streak_shields,
            'shields_used' => $shieldsUsed,
            'rewards' => $rewards,
            'cycle_day' => (($next - 1) % count($rewards)) + 1,
        ];
    }

    public function checkin(User $u): float
    {
        $st = $this->checkinStatus($u);
        if (! $st['enabled']) {
            throw new RuntimeException(__('Günlük ödül kapalı.'));
        }
        if ($st['done']) {
            throw new RuntimeException(__('Bugünün ödülünü zaten aldın.'));
        }
        if ($st['needs_activity']) {
            throw new RuntimeException(__('Günlük ödül için bugün en az 1 görev veya anket tamamlamalısın.'));
        }

        return DB::transaction(function () use ($u, $st) {
            $this->pay($u, 'checkin', 0, $st['amount'], __('Günlük seri ödülü (:n. gün)', ['n' => $st['next']]));
            $u->forceFill([
                'streak' => $st['next'],
                'best_streak' => max($u->best_streak, $st['next']),
                'last_checkin_on' => now()->toDateString(),
                'streak_shields' => max(0, $u->streak_shields - $st['shields_used']),
            ])->save();

            return $st['amount'];
        });
    }

    // ---------- Günlük hedefler ----------

    public function goals(User $u): array
    {
        $claimed = RewardClaim::where('user_id', $u->id)->where('kind', 'goal')->whereDate('day', now()->toDateString())->pluck('ref_id')->all();
        $out = [];
        $cats = OfferwallNetwork::where('is_active', true)->pluck('category')->unique()->all();
        foreach (DailyGoal::where('is_active', true)->orderBy('sort')->get() as $g) {
            // Aktif duvarı olmayan kategorinin hedefi gösterilmez
            if (($g->metric === 'surveys_count' && ! in_array('surveys', $cats)) || ($g->metric === 'offers_count' && ! in_array('offers', $cats))
                || ($g->metric === 'offerwall_count' && ! $cats)) {
                continue;
            }
            $progress = $this->metric($u, $g->metric);
            $out[] = ['goal' => $g, 'progress' => $progress, 'done' => $progress >= (float) $g->target, 'claimed' => in_array($g->id, $claimed)];
        }

        return $out;
    }

    public function claimGoal(User $u, DailyGoal $goal): float
    {
        abort_unless($goal->is_active, 404);
        if ($this->metric($u, $goal->metric) < (float) $goal->target) {
            throw new RuntimeException(__('Bu hedefi henüz tamamlamadın.'));
        }
        $type = $goal->reward_type ?: 'money';
        $amount = $type === 'money' ? (float) $goal->reward : 0;
        DB::transaction(function () use ($u, $goal, $type, $amount) {
            $this->pay($u, 'goal', $goal->id, $amount, __('Günlük hedef: :t', ['t' => $goal->title]));
            $n = max(1, (int) $goal->reward);
            if ($type === 'key') {
                User::whereKey($u->id)->increment('wheel_keys', $n);
            } elseif ($type === 'ticket') {
                app(CommunityService::class)->addTickets($u, $n);
            }
        });

        return (float) $goal->reward;
    }

    public function chestStatus(User $u, array $goals): array
    {
        $reward = (float) setting('goals_chest_reward', 0);
        $all = $goals && collect($goals)->every(fn ($g) => $g['claimed']);
        $claimed = RewardClaim::where('user_id', $u->id)->where('kind', 'chest')->whereDate('day', now()->toDateString())->exists();

        return ['reward' => $reward, 'ready' => $reward > 0 && $all && ! $claimed, 'claimed' => $claimed];
    }

    public function claimChest(User $u): float
    {
        $st = $this->chestStatus($u, $this->goals($u));
        if (! $st['ready']) {
            throw new RuntimeException(__('Sandığı açmak için önce bugünün tüm hedeflerini tamamla.'));
        }
        $this->pay($u, 'chest', 0, $st['reward'], __('Günlük hedef sandığı'));

        return $st['reward'];
    }

    // ---------- Başlangıç rehberi ----------

    public function onboarding(User $u): array
    {
        $steps = [
            ['key' => 'profile', 'label' => __('Profilini tamamla (şehir, cinsiyet, doğum tarihi)'), 'done' => $u->city && $u->gender && $u->birth_date, 'url' => route('profile')],
            ['key' => 'email', 'label' => __('E-posta adresini doğrula'), 'done' => (bool) $u->email_verified_at, 'url' => route('profile')],
        ];
        if (in_array(setting('sms_provider'), ['netgsm', 'http', 'log'])) {
            $steps[] = ['key' => 'phone', 'label' => __('Telefon numaranı doğrula'), 'done' => (bool) $u->phone_verified_at, 'url' => route('profile')];
        }
        if (setting('feature_social_accounts') === '1' && ($need = (int) setting('onboarding_social_count', 2)) > 0) {
            $steps[] = ['key' => 'social', 'label' => __(':n sosyal medya hesabını ekle', ['n' => $need]), 'done' => $u->socialAccounts()->count() >= $need, 'url' => route('profile').'#social'];
        }
        $steps[] = ['key' => 'task', 'label' => __('İlk görevini onaylat'), 'done' => $u->approved_tasks > 0, 'url' => route('tasks.index')];
        if (OfferwallNetwork::where('is_active', true)->exists()) {
            $steps[] = ['key' => 'offer', 'label' => __('İlk anketini tamamla'), 'done' => OfferwallConversion::where('user_id', $u->id)->where('status', 'credited')->exists(), 'url' => route('offers')];
        }
        $reward = (float) setting('onboarding_reward', 0);

        return [
            'steps' => $steps,
            'reward' => $reward,
            'complete' => collect($steps)->every('done'),
            'claimed' => (bool) $u->onboarding_claimed_at,
            'visible' => $reward > 0 && ! $u->onboarding_claimed_at,
        ];
    }

    public function claimOnboarding(User $u): float
    {
        $st = $this->onboarding($u);
        if ($st['claimed'] || ! $st['complete'] || $st['reward'] <= 0) {
            throw new RuntimeException(__('Başlangıç adımlarını henüz tamamlamadın.'));
        }
        DB::transaction(function () use ($u, $st) {
            $this->pay($u, 'onboarding', 0, $st['reward'], __('Başlangıç rehberi ödülü'));
            $u->forceFill(['onboarding_claimed_at' => now()])->save();
        });

        return $st['reward'];
    }

    // ---------- Seviye ----------

    public function levelBonusPercent(User $u): float
    {
        return min((float) setting('level_offer_bonus_max', 10), max(0, $u->level() - 1) * (float) setting('level_offer_bonus_step', 0));
    }

    // ---------- Liderlik tablosu ----------

    public static function period(Carbon $d): string
    {
        return $d->isoFormat('GGGG').'-W'.str_pad((string) $d->isoWeek(), 2, '0', STR_PAD_LEFT);
    }

    /** Haftalık puan: onaylı görev başı 10, tamamlanan anket/teklif başı 2 puan. */
    public function leaderboard(Carbon $weekStart, int $limit = 20): array
    {
        $scores = $this->weekScores($weekStart);
        $top = array_slice($scores, 0, $limit, true);
        $users = User::whereIn('id', array_keys($top))->where('is_banned', false)->get()->keyBy('id');
        $rows = [];
        foreach ($top as $id => $score) {
            if ($u = $users->get($id)) {
                $rows[] = ['user' => $u, 'score' => $score];
            }
        }

        return $rows;
    }

    /** user_id => haftalık puan (büyükten küçüğe). */
    public function weekScores(Carbon $weekStart): array
    {
        $from = $weekStart->copy()->startOfWeek();
        $to = $from->copy()->endOfWeek();
        $scores = [];
        TaskClaim::where('status', 'approved')->whereBetween('reviewed_at', [$from, $to])
            ->selectRaw('user_id, COUNT(*) c')->groupBy('user_id')->get()
            ->each(function ($r) use (&$scores) { $scores[$r->user_id] = ($scores[$r->user_id] ?? 0) + 10 * $r->c; });
        OfferwallConversion::where('status', 'credited')->whereBetween('created_at', [$from, $to])->whereNotNull('user_id')
            ->selectRaw('user_id, COUNT(*) c')->groupBy('user_id')->get()
            ->each(function ($r) use (&$scores) { $scores[$r->user_id] = ($scores[$r->user_id] ?? 0) + 2 * $r->c; });
        arsort($scores);

        return $scores;
    }

    public function prizes(): array
    {
        return array_map('floatval', array_filter(array_map('trim', explode(',', (string) setting('leaderboard_prizes'))), 'strlen'));
    }

    /** Geçen haftanın ödüllerini bir kez dağıtır (bakım işinde çağrılır). */
    public function payLastWeek(): int
    {
        if (setting('leaderboard_enabled') !== '1') {
            return 0;
        }
        $week = now()->subWeek()->startOfWeek();
        $period = self::period($week);
        if (LeaderboardPayout::where('period', $period)->exists()) {
            return 0;
        }
        $prizes = $this->prizes();
        $paid = 0;
        foreach ($this->leaderboard($week, count($prizes)) as $i => $row) {
            $amount = $prizes[$i] ?? 0;
            try {
                DB::transaction(function () use ($row, $i, $amount, $period) {
                    $p = LeaderboardPayout::create(['period' => $period, 'rank' => $i + 1, 'user_id' => $row['user']->id, 'score' => $row['score'], 'amount' => $amount]);
                    if ($amount > 0) {
                        $this->wallet->credit($row['user'], WalletService::EARN, $amount, 'bonus',
                            __('Haftalık liderlik :r. sıra (:p)', ['r' => $i + 1, 'p' => $period]), $p);
                    }
                    if ($i === 0 && setting('feature_crown') === '1') {
                        $row['user']->forceFill(['crown_until' => now()->endOfWeek()->toDateString()])->save();
                        $row['user']->notify(new \App\Notifications\SiteNotification('Tebrikler! Geçen haftanın şampiyonu sensin, bu hafta Şampiyon Tacı senin.', [], route('leaderboard'), 'bi-trophy'));
                    }
                });
                $paid++;
            } catch (QueryException) {
                // başka bir işlem aynı anda ödedi
            }
        }
        if ($paid === 0) {
            // boş hafta: tekrar denememek için yer tutucu kayıt
            LeaderboardPayout::insertOrIgnore(['period' => $period, 'rank' => 0, 'user_id' => User::where('role', 'admin')->value('id') ?? User::value('id'), 'score' => 0, 'amount' => 0, 'created_at' => now()]);
        }

        return $paid;
    }
}
