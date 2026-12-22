<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FraudSignal;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\FraudService;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FraudController extends Controller
{
    public function index(Request $request)
    {
        $signals = FraudSignal::with(['user', 'related'])->where('resolved', $request->query('resolved') === '1')
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->latest('id')->paginate(40)->withQueryString();
        $sharedDevices = UserDevice::select('fingerprint', DB::raw('COUNT(DISTINCT user_id) as users'))
            ->groupBy('fingerprint')->havingRaw('COUNT(DISTINCT user_id) > 1')->orderByDesc('users')->limit(20)->get()
            ->map(fn ($d) => ['fingerprint' => $d->fingerprint, 'users' => User::whereIn('id', UserDevice::where('fingerprint', $d->fingerprint)->select('user_id'))->get()]);
        $lowTrust = User::where('trust_score', '<', (int) setting('min_trust_withdraw', 20))->where('role', 'user')->orderBy('trust_score')->limit(20)->get();

        return view('admin.fraud', ['signals' => $signals, 'shared' => $sharedDevices, 'lowTrust' => $lowTrust, 's' => Settings::all()]);
    }

    public function resolve(Request $request, FraudSignal $signal, FraudService $fraud)
    {
        $signal->update(['resolved' => true]);
        $fraud->recalculate($signal->user);
        AuditLog::record('fraud.resolve', $signal->user, ['signal' => $signal->id, 'type' => $signal->type]);

        return back()->with('success', __('İşaret kaldırıldı, güven puanı yeniden hesaplandı.'));
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'vpn_check' => ['required', 'in:none,proxycheck'],
            'proxycheck_key' => ['nullable', 'string', 'max:100'],
            'min_trust_withdraw' => ['required', 'integer', 'min:0', 'max:100'],
            'auto_approve_min_trust' => ['required', 'integer', 'min:0', 'max:100'],
            'fast_submit_seconds' => ['required', 'integer', 'min:0', 'max:3600'],
        ]);
        $data['vpn_block_tasks'] = $request->boolean('vpn_block_tasks') ? '1' : '0';
        $data = array_map(fn ($v) => $v ?? '', $data);
        Settings::set($data);
        AuditLog::record('fraud.settings', null, array_diff_key($data, ['proxycheck_key' => 1]));

        return back()->with('success', __('Ayarlar kaydedildi.'));
    }

    public function recalc(User $user, FraudService $fraud)
    {
        $fraud->recalculate($user);

        return back()->with('success', __('Güven puanı yeniden hesaplandı.'));
    }
}
