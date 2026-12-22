<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SmsService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class VerificationController extends Controller
{
    public function notice(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->markEmailAsVerified();
            event(new Verified($request->user()));
        }

        return redirect()->route('dashboard')->with('success', __('E-posta adresin doğrulandı.'));
    }

    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }
        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', __('E-posta gönderilemedi. Site yöneticisi e-posta ayarlarını kontrol etmeli.'));
        }

        return back()->with('success', __('Doğrulama bağlantısı tekrar gönderildi.'));
    }

    /** Telefona 6 haneli kod gönderir (10 dk geçerli, saatte en fazla 3 kez). */
    public function sendPhoneCode(Request $request, SmsService $sms)
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:20']]);
        $phone = SmsService::normalize($data['phone']);
        if (! preg_match('/^5\d{9}$/', $phone)) {
            return back()->with('error', __('Geçerli bir cep telefonu numarası girin (5XX XXX XX XX).'));
        }
        $taken = \App\Models\User::where('phone', $phone)->whereNotNull('phone_verified_at')->where('id', '!=', $request->user()->id)->exists();
        if ($taken) {
            return back()->with('error', __('Bu numara başka bir hesapta doğrulanmış.'));
        }
        $key = 'sms:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->with('error', __('Çok fazla kod istedin. :m dakika sonra tekrar dene.', ['m' => ceil(RateLimiter::availableIn($key) / 60)]));
        }
        $code = (string) random_int(100000, 999999);
        try {
            $sms->send($phone, __(':s doğrulama kodun: :c', ['s' => setting('site_name'), 'c' => $code]));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        RateLimiter::hit($key, 3600);
        Cache::put('phone_code:'.$request->user()->id, ['phone' => $phone, 'code' => $code, 'tries' => 0], now()->addMinutes(10));

        return back()->with('success', __('Doğrulama kodu telefonuna gönderildi.'))->with('phone_code_sent', true);
    }

    public function verifyPhone(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $ck = 'phone_code:'.$request->user()->id;
        $pending = Cache::get($ck);
        if (! $pending) {
            return back()->with('error', __('Kodun süresi dolmuş. Yeni kod iste.'));
        }
        if (! hash_equals($pending['code'], $request->input('code'))) {
            $pending['tries']++;
            $pending['tries'] >= 5 ? Cache::forget($ck) : Cache::put($ck, $pending, now()->addMinutes(10));

            return back()->with('error', __('Kod hatalı.'))->with('phone_code_sent', true);
        }
        Cache::forget($ck);
        $request->user()->forceFill(['phone' => $pending['phone'], 'phone_verified_at' => now()])->save();

        return back()->with('success', __('Telefon numaran doğrulandı.'));
    }
}
