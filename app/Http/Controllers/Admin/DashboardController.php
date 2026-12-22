<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Deposit;
use App\Models\LedgerEntry;
use App\Models\OfferwallConversion;
use App\Models\TaskClaim;
use App\Models\User;
use App\Models\Withdrawal;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $today = now()->startOfDay();
        $stats = [
            'users' => User::count(),
            'users_today' => User::where('created_at', '>=', $today)->count(),
            'active_campaigns' => Campaign::where('status', 'active')->count(),
            'pending_campaigns' => Campaign::where('status', 'pending')->count(),
            'pending_claims' => TaskClaim::where('status', 'submitted')->count(),
            'pending_withdrawals' => Withdrawal::where('status', 'pending')->count(),
            'pending_withdrawals_sum' => (float) Withdrawal::where('status', 'pending')->sum('amount'),
            'pending_deposits' => Deposit::where('status', 'pending')->where('method', 'bank')->count(),
            'open_tickets' => \App\Models\Ticket::where('status', 'open')->count(),
            'open_signals' => \App\Models\FraudSignal::where('resolved', false)->count(),
            'earn_liability' => (float) User::sum('earn_balance'),
            'ad_liability' => (float) User::sum('ad_balance'),
            'paid_today' => (float) LedgerEntry::where('wallet', 'earn')->whereIn('type', ['task_reward', 'offerwall', 'referral'])->where('created_at', '>=', $today)->sum('amount'),
            'offerwall_today' => (float) OfferwallConversion::where('status', 'credited')->where('created_at', '>=', $today)->sum('reward'),
            'commission_total' => (float) Campaign::selectRaw('SUM(completed_count * (unit_price - worker_reward)) as c')->value('c'),
        ];
        $logs = AuditLog::with('user')->latest('id')->limit(10)->get();
        // Destek kutusu: site anketten ilk kazancını aldıktan sonra, kapatılmadıysa
        $showSupport = config('partners.support.url') && setting('support_box_dismissed') !== '1'
            && OfferwallConversion::where('status', 'credited')->exists();

        return view('admin.dashboard', compact('stats', 'logs', 'showSupport'));
    }

    public function dismissSupport()
    {
        \App\Support\Settings::set(['support_box_dismissed' => '1']);

        return back();
    }
}
