<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\DailyGoal;
use App\Models\LeaderboardPayout;
use App\Services\RewardService;
use Illuminate\Http\Request;

class RewardController extends Controller
{
    public function __construct(protected RewardService $rewards) {}

    public function index(Request $request)
    {
        $u = $request->user();
        $goals = $this->rewards->goals($u);

        return view('worker.rewards', [
            'user' => $u,
            'checkin' => $this->rewards->checkinStatus($u),
            'goals' => $goals,
            'chest' => $this->rewards->chestStatus($u, $goals),
            'onboarding' => $this->rewards->onboarding($u),
            'levelBonus' => $this->rewards->levelBonusPercent($u),
            'nextLevelBonus' => min((float) setting('level_offer_bonus_max', 10), $u->level() * (float) setting('level_offer_bonus_step', 0)),
        ]);
    }

    protected function run(callable $fn, string $msg)
    {
        try {
            $amount = $fn();
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __($msg, ['a' => money($amount)]));
    }

    public function checkin(Request $request)
    {
        return $this->run(fn () => $this->rewards->checkin($request->user()), 'Günlük ödülün alındı: +:a');
    }

    public function goal(Request $request, DailyGoal $goal)
    {
        return $this->run(fn () => $this->rewards->claimGoal($request->user(), $goal), 'Hedef ödülü alındı: +:a');
    }

    public function chest(Request $request)
    {
        return $this->run(fn () => $this->rewards->claimChest($request->user()), 'Sandık açıldı: +:a');
    }

    public function onboarding(Request $request)
    {
        return $this->run(fn () => $this->rewards->claimOnboarding($request->user()), 'Başlangıç ödülün alındı: +:a');
    }

    public function leaderboard(Request $request)
    {
        abort_unless(setting('leaderboard_enabled') === '1', 404);
        $last = $request->query('week') === 'last';
        $week = $last ? now()->subWeek() : now();
        $rows = $this->rewards->leaderboard($week, 50);
        $myRank = collect($rows)->search(fn ($r) => $r['user']->id === $request->user()->id);
        $winners = LeaderboardPayout::with('user')->where('rank', '>', 0)->latest('id')->limit(9)->get();

        return view('worker.leaderboard', [
            'rows' => $rows, 'last' => $last, 'prizes' => $this->rewards->prizes(),
            'myRank' => $myRank === false ? null : $myRank + 1, 'winners' => $winners,
            'endsAt' => now()->endOfWeek(),
        ]);
    }
}
