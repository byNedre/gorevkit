<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\BossEvent;
use App\Models\BossHit;
use App\Models\Castle;
use App\Models\CastleResult;
use App\Models\LeaderboardPayout;
use App\Models\LedgerEntry;
use App\Models\LotteryDraw;
use App\Models\LotteryTicket;
use App\Models\OfferwallConversion;
use App\Models\User;
use App\Models\WheelSegment;
use App\Models\WheelSpin;
use App\Models\Withdrawal;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Topluluk ve oyunlaştırma: rozetler, taç, referans bonusu, anahtar/çark, çekiliş,
 * kasaba (altın, şatolar, boss). Her modül ayarlardaki feature_* anahtarıyla açılıp kapanır.
 */
class CommunityService
{
    public function __construct(protected WalletService $wallet) {}

    public static function on(string $feature): bool
    {
        return setting('feature_'.$feature) === '1';
    }

    // ---------------------------------------------------------------- olay kancaları

    /** TaskService::approve içinden (aynı işlemde) çağrılır. */
    public function onTaskApproved(User $u): void
    {
        $u->refresh();
        if (self::on('wheel') && ($per = (int) setting('wheel_tasks_per_key', 5)) > 0) {
            $progress = $u->key_progress + 1;
            $u->forceFill(['key_progress' => $progress % $per, 'wheel_keys' => $u->wheel_keys + intdiv($progress, $per)])->save();
        }
        if (self::on('town')) {
            User::whereKey($u->id)->increment('town_coins', (int) setting('town_coins_task', 10));
            $this->hitBoss($u, 10);
        }
        $this->referralBonus($u);
        $this->checkBadges($u);
    }

    public function onOfferCompleted(User $u): void
    {
        if (self::on('town')) {
            User::whereKey($u->id)->increment('town_coins', (int) setting('town_coins_offer', 2));
            $this->hitBoss($u, 2);
        }
        $this->checkBadges($u);
    }

    // ---------------------------------------------------------------- canlı akış

    /** Son kazançlar ve ödemeler; kullanıcı adları kısmen gizlenir. */
    public function liveFeed(int $limit = 15): array
    {
        if (! self::on('live_feed')) {
            return [];
        }

        // Önbellekte yalnız düz diziler tutulur (Laravel 13 önbellekte nesneye izin vermez)
        $rows = Cache::remember('live_feed_'.app()->getLocale(), 30, function () use ($limit) {
            $mask = fn (?string $n) => $n ? mb_substr($n, 0, 2).str_repeat('*', max(2, min(5, mb_strlen($n) - 2))) : '***';
            $items = LedgerEntry::with('user:id,username')->where('wallet', 'earn')->where('amount', '>', 0)
                ->whereIn('type', ['task_reward', 'offerwall', 'bonus'])->latest('id')->limit($limit)->get()
                ->map(fn ($e) => ['at' => $e->created_at?->getTimestamp(), 'user' => $mask($e->user?->username), 'amount' => (float) $e->amount,
                    'text' => match ($e->type) { 'task_reward' => __('görev tamamladı'), 'offerwall' => __('anket tamamladı'), default => __('ödül kazandı') }]);
            $paid = Withdrawal::with('user:id,username')->where('status', 'paid')->latest('processed_at')->limit(5)->get()
                ->map(fn ($w) => ['at' => ($w->processed_at ?? $w->updated_at)?->getTimestamp(), 'user' => $mask($w->user?->username), 'amount' => (float) $w->amount, 'text' => __('ödeme aldı')]);

            return $items->concat($paid)->sortByDesc('at')->take($limit)->values()->all();
        });

        return array_map(fn ($r) => $r + ['ago' => $r['at'] ? \Illuminate\Support\Carbon::createFromTimestamp($r['at'])->diffForHumans() : ''], $rows);
    }

    // ---------------------------------------------------------------- rozetler

    public function badgeMetric(User $u, string $metric): int
    {
        return (int) match ($metric) {
            'approved_tasks' => $u->approved_tasks,
            'offers' => OfferwallConversion::where('user_id', $u->id)->where('status', 'credited')->count(),
            'best_streak' => $u->best_streak,
            'level' => $u->level(),
            'referrals' => User::where('referred_by', $u->id)->where('approved_tasks', '>', 0)->count(),
            'withdrawals' => Withdrawal::where('user_id', $u->id)->where('status', 'paid')->count(),
            'crowns' => LeaderboardPayout::where('user_id', $u->id)->where('rank', 1)->count(),
            default => 0,
        };
    }

    /** Yeni kazanılan rozetleri verir; dönen dizi yeni rozetlerdir. */
    public function checkBadges(User $u): array
    {
        if (! self::on('badges')) {
            return [];
        }
        $have = DB::table('user_badges')->where('user_id', $u->id)->pluck('badge_id')->all();
        $new = [];
        $cache = [];
        foreach (Badge::where('is_active', true)->whereNotIn('id', $have)->orderBy('threshold')->get() as $b) {
            $cache[$b->metric] ??= $this->badgeMetric($u, $b->metric);
            if ($cache[$b->metric] >= $b->threshold) {
                if (DB::table('user_badges')->insertOrIgnore(['user_id' => $u->id, 'badge_id' => $b->id, 'created_at' => now()])) {
                    $new[] = $b;
                    $u->notify(new \App\Notifications\SiteNotification('Yeni rozet kazandın: :b', ['b' => $b->name], route('badges'), 'bi-award'));
                }
            }
        }

        return $new;
    }

    // ---------------------------------------------------------------- referans bonusu

    /** Davet edilen kişi N görevi bitirince ikisine de bir kez bonus (aynı IP'den kayıtta ödenmez). */
    public function referralBonus(User $u): bool
    {
        if (setting('referral_bonus_enabled') !== '1' || ! $u->referred_by || $u->referral_bonus_paid_at
            || $u->approved_tasks < (int) setting('referral_bonus_tasks', 20)) {
            return false;
        }
        $ref = User::find($u->referred_by);
        if (! $ref || $ref->is_banned || ($ref->register_ip && $ref->register_ip === $u->register_ip)) {
            return false;
        }

        return DB::transaction(function () use ($u, $ref) {
            $locked = User::whereKey($u->id)->lockForUpdate()->first();
            if ($locked->referral_bonus_paid_at) {
                return false;
            }
            $locked->forceFill(['referral_bonus_paid_at' => now()])->save();
            $n = (int) setting('referral_bonus_tasks', 20);
            if (($a = (float) setting('referral_bonus_referee')) > 0) {
                $this->wallet->credit($locked, WalletService::EARN, $a, 'bonus', __('Referans bonusu: :n görev tamamlandı', ['n' => $n]));
            }
            if (($b = (float) setting('referral_bonus_referrer')) > 0) {
                $this->wallet->credit($ref, WalletService::EARN, $b, 'bonus', __('Referans bonusu: :u :n görevi tamamladı', ['u' => $locked->username, 'n' => $n]));
                $ref->notify(new \App\Notifications\SiteNotification('Davet ettiğin :u :n görevi tamamladı, :amount bonus kazandın!', ['u' => $locked->username, 'n' => $n, 'amount' => $b], route('referrals'), 'bi-people'));
            }

            return true;
        });
    }

    // ---------------------------------------------------------------- çark

    public function spin(User $u): WheelSpin
    {
        if (! self::on('wheel')) {
            throw new RuntimeException(__('Şans çarkı kapalı.'));
        }
        $segments = WheelSegment::where('is_active', true)->get();
        if ($segments->isEmpty()) {
            throw new RuntimeException(__('Çarkta dilim yok.'));
        }

        return DB::transaction(function () use ($u, $segments) {
            $locked = User::whereKey($u->id)->lockForUpdate()->first();
            if ($locked->wheel_keys < 1) {
                throw new RuntimeException(__('Çarkı çevirmek için anahtarın yok. Görev yaptıkça anahtar kazanırsın.'));
            }
            $locked->decrement('wheel_keys');
            $total = max(1, (int) $segments->sum('weight'));
            $r = random_int(1, $total);
            $seg = $segments->first(function ($s) use (&$r) {
                $r -= $s->weight;

                return $r <= 0;
            }) ?? $segments->last();

            $spin = WheelSpin::create(['user_id' => $locked->id, 'wheel_segment_id' => $seg->id, 'type' => $seg->type, 'amount' => $seg->amount]);
            $n = max(1, (int) $seg->amount);
            match ($seg->type) {
                'money' => $seg->amount > 0 ? $this->wallet->credit($locked, WalletService::EARN, (float) $seg->amount, 'bonus', __('Şans çarkı'), $spin) : null,
                'key' => $locked->increment('wheel_keys', $n),
                'shield' => $locked->increment('streak_shields', $n),
                'ticket' => $this->addTickets($locked, $n),
                default => null,
            };

            return $spin;
        });
    }

    // ---------------------------------------------------------------- çekiliş

    public function nextDrawAt(?Carbon $from = null): Carbon
    {
        $from ??= now();
        $day = (int) setting('lottery_day', 0);
        $hour = (int) setting('lottery_hour', 21);
        $at = $from->copy()->setTime($hour, 0);
        while ($at->dayOfWeek !== $day || $at->lte($from)) {
            $at->addDay();
        }

        return $at;
    }

    public function currentDraw(): LotteryDraw
    {
        return LotteryDraw::where('status', 'open')->orderBy('draw_at')->first()
            ?? LotteryDraw::create(['draw_at' => $this->nextDrawAt(), 'prize' => (float) setting('lottery_prize', 100)]);
    }

    public function addTickets(User $u, int $n): void
    {
        if (! self::on('lottery') || $n < 1) {
            return;
        }
        $draw = $this->currentDraw();
        LotteryTicket::firstOrCreate(['lottery_draw_id' => $draw->id, 'user_id' => $u->id]);
        LotteryTicket::where('lottery_draw_id', $draw->id)->where('user_id', $u->id)->increment('count', $n);
        $draw->increment('tickets_total', $n);
    }

    /** Zamanı gelen çekilişleri yapar: bilet sayısına göre ağırlıklı, güvenli rastgele seçim. */
    public function runDraws(): int
    {
        $done = 0;
        foreach (LotteryDraw::where('status', 'open')->where('draw_at', '<=', now())->get() as $d) {
            DB::transaction(function () use ($d, &$done) {
                $draw = LotteryDraw::whereKey($d->id)->lockForUpdate()->first();
                if ($draw->status !== 'open') {
                    return;
                }
                $tickets = LotteryTicket::where('lottery_draw_id', $draw->id)->where('count', '>', 0)->orderBy('id')->get();
                $total = (int) $tickets->sum('count');
                if ($total === 0) {
                    $draw->update(['status' => 'empty']);

                    return;
                }
                $r = random_int(1, $total);
                $win = $tickets->first(function ($t) use (&$r) {
                    $r -= $t->count;

                    return $r <= 0;
                });
                $winner = User::find($win->user_id);
                $draw->update(['status' => 'drawn', 'winner_id' => $winner->id, 'tickets_total' => $total]);
                if ((float) $draw->prize > 0) {
                    $this->wallet->credit($winner, WalletService::EARN, (float) $draw->prize, 'bonus', __('Haftalık Altın Çekiliş'), $draw);
                }
                $winner->notify(new \App\Notifications\SiteNotification('Altın Çekiliş’i kazandın: :amount', ['amount' => (float) $draw->prize], route('wheel'), 'bi-ticket-perforated'));
                $done++;
            });
        }
        if (self::on('lottery')) {
            $this->currentDraw();
        }

        return $done;
    }

    // ---------------------------------------------------------------- kasaba: şatolar

    public function castleScores(Carbon $weekStart): array
    {
        $scores = app(RewardService::class)->weekScores($weekStart);
        $byUser = User::whereIn('id', array_keys($scores))->whereNotNull('castle_id')->pluck('castle_id', 'id');
        $out = Castle::pluck('id')->mapWithKeys(fn ($id) => [$id => 0])->all();
        foreach ($scores as $uid => $sc) {
            if ($c = $byUser[$uid] ?? null) {
                $out[$c] = ($out[$c] ?? 0) + $sc;
            }
        }
        arsort($out);

        return $out;
    }

    /** Geçen haftanın şato yarışını bir kez sonuçlandırır; kazanan şatonun puan alan her üyesine ödül. */
    public function settleCastleRace(): int
    {
        if (! self::on('town') || ! Castle::exists()) {
            return 0;
        }
        $week = now()->subWeek()->startOfWeek();
        $period = $week->toDateString();
        if (CastleResult::where('period', $period)->exists()) {
            return 0;
        }
        $scores = $this->castleScores($week);
        $castleId = array_key_first($scores);
        $top = $scores[$castleId] ?? 0;
        try {
            $result = CastleResult::create(['period' => $period, 'castle_id' => $top > 0 ? $castleId : null, 'score' => $top]);
        } catch (QueryException) {
            return 0;
        }
        if ($top <= 0) {
            return 0;
        }
        $reward = (float) setting('castle_race_reward', 0);
        $userScores = app(RewardService::class)->weekScores($week);
        $winners = User::where('castle_id', $castleId)->whereIn('id', array_keys($userScores))->where('is_banned', false)->get();
        foreach ($winners as $w) {
            if ($reward > 0) {
                $this->wallet->credit($w, WalletService::EARN, $reward, 'bonus', __('Şato yarışı kazanıldı (:p)', ['p' => $period]), $result);
            }
            $w->notify(new \App\Notifications\SiteNotification('Şaton haftalık yarışı kazandı!', [], route('town'), 'bi-flag'));
        }
        $result->update(['winners' => $winners->count()]);

        return $winners->count();
    }

    // ---------------------------------------------------------------- kasaba: boss

    public function hitBoss(User $u, int $damage): void
    {
        $boss = BossEvent::current();
        if (! $boss || $boss->damage >= $boss->hp) {
            return;
        }
        BossHit::firstOrCreate(['boss_event_id' => $boss->id, 'user_id' => $u->id]);
        BossHit::where('boss_event_id', $boss->id)->where('user_id', $u->id)->increment('damage', $damage);
        $boss->increment('damage', $damage);
    }

    /** Süresi biten veya yenilen boss etkinliklerini kapatır; yenildiyse ödül havuzunu verilen hasara göre böler. */
    public function settleBosses(): int
    {
        $n = 0;
        foreach (BossEvent::where('status', 'active')->where(fn ($q) => $q->where('ends_at', '<=', now())->orWhereColumn('damage', '>=', 'hp'))->get() as $b) {
            DB::transaction(function () use ($b, &$n) {
                $boss = BossEvent::whereKey($b->id)->lockForUpdate()->first();
                if ($boss->status !== 'active') {
                    return;
                }
                if ($boss->damage < $boss->hp) {
                    $boss->update(['status' => 'lost']);

                    return;
                }
                $boss->update(['status' => 'won']);
                $hits = BossHit::where('boss_event_id', $boss->id)->where('damage', '>', 0)->get();
                $total = max(1, (int) $hits->sum('damage'));
                foreach ($hits as $h) {
                    $share = floor((float) $boss->prize_pool * $h->damage / $total * 100) / 100;
                    if ($share <= 0) {
                        continue;
                    }
                    $h->update(['reward' => $share]);
                    $user = User::find($h->user_id);
                    $this->wallet->credit($user, WalletService::EARN, $share, 'bonus', __(':b yenildi! Boss ödülü', ['b' => $boss->name]), $boss);
                    $user->notify(new \App\Notifications\SiteNotification(':b yenildi! Payına düşen ödül: :amount', ['b' => $boss->name, 'amount' => $share], route('town'), 'bi-lightning'));
                    $n++;
                }
            });
        }

        return $n;
    }

    // ---------------------------------------------------------------- bakım

    public function maintenance(): array
    {
        return [
            'draws' => $this->runDraws(),
            'castle' => $this->settleCastleRace(),
            'boss' => $this->settleBosses(),
        ];
    }
}
