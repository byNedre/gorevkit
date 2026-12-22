<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DailyGoal;
use App\Models\LeaderboardPayout;
use App\Models\RewardClaim;
use App\Support\Settings;
use Illuminate\Http\Request;

class RewardController extends Controller
{
    public function index()
    {
        $today = now()->startOfDay();

        return view('admin.rewards', [
            's' => Settings::all(),
            'goals' => DailyGoal::orderBy('sort')->get(),
            'payouts' => LeaderboardPayout::with('user')->where('rank', '>', 0)->latest('id')->limit(15)->get(),
            'stats' => [
                'today' => (float) RewardClaim::where('created_at', '>=', $today)->sum('amount'),
                'month' => (float) RewardClaim::where('created_at', '>=', now()->startOfMonth())->sum('amount'),
                'checkins_today' => RewardClaim::where('kind', 'checkin')->whereDate('day', $today->toDateString())->count(),
            ],
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'checkin_rewards' => ['required', 'regex:/^\s*\d+(\.\d+)?(\s*,\s*\d+(\.\d+)?)*\s*$/'],
            'checkin_day30_bonus' => ['required', 'numeric', 'min:0'],
            'monthly_shields' => ['required', 'integer', 'min:0', 'max:10'],
            'goals_chest_reward' => ['required', 'numeric', 'min:0'],
            'level_offer_bonus_step' => ['required', 'numeric', 'min:0', 'max:20'],
            'level_offer_bonus_max' => ['required', 'numeric', 'min:0', 'max:100'],
            'leaderboard_prizes' => ['nullable', 'regex:/^\s*\d+(\.\d+)?(\s*,\s*\d+(\.\d+)?)*\s*$/'],
            'onboarding_reward' => ['required', 'numeric', 'min:0'],
        ]);
        foreach (['checkin_enabled', 'checkin_requires_task', 'leaderboard_enabled'] as $b) {
            $data[$b] = $request->boolean($b) ? '1' : '0';
        }
        $data = array_map(fn ($v) => $v ?? '', $data);
        Settings::set($data);
        AuditLog::record('rewards.settings', null, $data);

        return back()->with('success', __('Ayarlar kaydedildi.'));
    }

    public function saveGoal(Request $request, ?DailyGoal $goal = null)
    {
        if ($request->boolean('delete') && $goal?->exists) {
            $goal->delete();

            return back()->with('success', __('Silindi.'));
        }
        $data = $request->validate([
            'title_tr' => ['required', 'string', 'max:150'],
            'title_en' => ['nullable', 'string', 'max:150'],
            'metric' => ['required', 'in:'.implode(',', DailyGoal::METRICS)],
            'target' => ['required', 'numeric', 'min:0.01'],
            'reward' => ['required', 'numeric', 'min:0'],
            'reward_type' => ['nullable', 'in:money,key,ticket'],
            'sort' => ['nullable', 'integer'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['reward_type'] = $data['reward_type'] ?? 'money';
        $data['sort'] = $data['sort'] ?? 0;
        $goal && $goal->exists ? $goal->update($data) : DailyGoal::create($data);

        return back()->with('success', __('Kaydedildi.'));
    }
}
