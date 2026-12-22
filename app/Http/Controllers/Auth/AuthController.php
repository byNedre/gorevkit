<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);
        $key = 'login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return back()->withErrors(['email' => __('Çok fazla deneme. Lütfen biraz sonra tekrar deneyin.')]);
        }
        $field = filter_var($data['email'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        if (! Auth::attempt([$field => $data['email'], 'password' => $data['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 300);

            return back()->withInput($request->only('email'))->withErrors(['email' => __('E-posta/kullanıcı adı veya şifre hatalı.')]);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now(), 'last_ip' => $request->ip()])->save();

        return redirect()->intended($request->user()->isAdmin() ? route('admin.dashboard') : route('dashboard'));
    }

    public function showRegister(Request $request)
    {
        if (setting('registration_open') !== '1') {
            return view('auth.closed');
        }
        if ($request->filled('ref')) {
            $request->session()->put('ref', $request->query('ref'));
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        abort_unless(setting('registration_open') === '1', 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash', 'min:3', 'max:32', 'unique:users,username'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
        ]);
        $ref = $request->session()->pull('ref');
        $referrer = $ref ? User::where('referral_code', $ref)->orWhere('username', $ref)->first() : null;

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'referred_by' => $referrer?->id,
            'register_ip' => $request->ip(),
            'last_ip' => $request->ip(),
            'locale' => app()->getLocale(),
        ]);
        $fraud = app(\App\Services\FraudService::class);
        $sameIp = User::where('id', '!=', $user->id)->where(fn ($q) => $q->where('register_ip', $request->ip())->orWhere('last_ip', $request->ip()))->first();
        if ($sameIp && ! $sameIp->isAdmin()) {
            $fraud->signal($user, 'same_ip', 'IP: '.$request->ip(), $sameIp);
        }
        $fraud->recalculate($user);
        Auth::login($user);
        $request->session()->regenerate();
        if (setting('require_email_verification') === '1') {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);
            }

            return redirect()->route('verification.notice');
        }

        return redirect()->route('dashboard')->with('success', __('Hoş geldin! Hemen ilk görevini yapabilirsin.'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
