<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = User::query();
        if ($s = $request->query('q')) {
            $q->where(fn ($w) => $w->where('username', 'like', "%$s%")->orWhere('email', 'like', "%$s%")
                ->orWhere('name', 'like', "%$s%")->orWhere('last_ip', $s)->orWhere('register_ip', $s)->orWhere('id', $s));
        }
        if ($request->query('filter') === 'banned') {
            $q->where('is_banned', true);
        }
        $users = $q->latest()->paginate(30)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user, WalletService $wallet)
    {
        $sameIp = User::where('id', '!=', $user->id)->where(fn ($q) => $q
            ->whereIn('register_ip', array_filter([$user->register_ip, $user->last_ip]))
            ->orWhereIn('last_ip', array_filter([$user->register_ip, $user->last_ip])))->limit(20)->get();
        $entries = $user->ledger()->latest('id')->limit(30)->get();
        $check = [
            'earn' => $wallet->recalculated($user, 'earn'),
            'ad' => $wallet->recalculated($user, 'ad'),
        ];

        $devices = $user->hasMany(\App\Models\UserDevice::class)->latest('last_seen_at')->limit(10)->get()
            ->each(fn ($d) => $d->others = \App\Models\UserDevice::where('fingerprint', $d->fingerprint)->where('user_id', '!=', $user->id)->with('user')->get());
        $signals = \App\Models\FraudSignal::where('user_id', $user->id)->with('related')->latest('id')->limit(20)->get();

        return view('admin.users.show', compact('user', 'sameIp', 'entries', 'check', 'devices', 'signals'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', 'in:user,admin'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);
        if ($user->id === $request->user()->id && $data['role'] !== 'admin') {
            return back()->with('error', __('Kendi yönetici yetkinizi kaldıramazsınız.'));
        }
        $user->forceFill(['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'],
            'email_verified_at' => $request->boolean('email_verified') ? ($user->email_verified_at ?? now()) : null,
            'phone_verified_at' => $request->boolean('phone_verified') ? ($user->phone_verified_at ?? now()) : null]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();
        AuditLog::record('user.update', $user, ['role' => $data['role'], 'password_changed' => ! empty($data['password'])]);

        return back()->with('success', __('Kaydedildi.'));
    }

    public function balance(Request $request, User $user, WalletService $wallet)
    {
        $data = $request->validate([
            'wallet' => ['required', 'in:earn,ad'],
            'amount' => ['required', 'numeric', 'not_in:0'],
            'reason' => ['required', 'string', 'max:190'],
        ]);
        try {
            $wallet->move($user, $data['wallet'], (float) $data['amount'], 'admin_adjust', $data['reason'], null, true, $request->user()->id);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        AuditLog::record('user.balance', $user, $data);

        return back()->with('success', __('Bakiye düzeltildi.'));
    }

    public function ban(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422);
        $ban = ! $user->is_banned;
        $user->forceFill(['is_banned' => $ban, 'ban_reason' => $ban ? $request->input('reason') : null])->save();
        AuditLog::record($ban ? 'user.ban' : 'user.unban', $user, ['reason' => $request->input('reason')]);

        return back()->with('success', $ban ? __('Kullanıcı yasaklandı.') : __('Yasak kaldırıldı.'));
    }
}
