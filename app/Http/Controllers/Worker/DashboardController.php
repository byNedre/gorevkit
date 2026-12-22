<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Campaign;
use App\Models\OfferwallNetwork;
use App\Models\TaskClaim;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();
        $todayEarned = (float) $user->ledger()->where('wallet', 'earn')->where('amount', '>', 0)
            ->whereIn('type', ['task_reward', 'offerwall', 'referral', 'bonus'])
            ->where('created_at', '>=', now()->startOfDay())->sum('amount');
        $pending = (float) TaskClaim::where('user_id', $user->id)->where('status', 'submitted')->sum('reward');
        $available = Campaign::availableFor($user)->count();
        $suggested = Campaign::availableFor($user)->with('taskType.platform')->orderByDesc('worker_reward')->limit(6)->get();
        $activeClaims = TaskClaim::where('user_id', $user->id)->where('status', 'reserved')->with('campaign')->get();
        // Görev kalmadığında kullanıcıyı anketlere yönlendiriyoruz.
        $offerwalls = OfferwallNetwork::where('is_active', true)->orderBy('sort')->get();
        $announcements = Announcement::where('is_active', true)->whereIn('audience', ['all', 'worker'])->latest()->limit(3)->get();

        $rewards = app(\App\Services\RewardService::class);
        $checkin = $rewards->checkinStatus($user);
        $goalsLeft = collect($rewards->goals($user))->where('claimed', false)->count();

        return view('worker.dashboard', compact('user', 'todayEarned', 'pending', 'available', 'suggested', 'activeClaims', 'offerwalls', 'announcements', 'checkin', 'goalsLeft'));
    }
}
