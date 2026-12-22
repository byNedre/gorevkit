<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordController extends Controller
{
    public function request()
    {
        return view('auth.forgot');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        try {
            Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', __('E-posta gönderilemedi. Site yöneticisi e-posta ayarlarını kontrol etmeli.'));
        }

        // Hesabın var olup olmadığını açığa vurmamak için her durumda aynı mesaj
        return back()->with('success', __('Bu adrese kayıtlı bir hesap varsa şifre sıfırlama bağlantısı gönderildi.'));
    }

    public function reset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)]);
            if (! $user->email_verified_at) {
                $user->email_verified_at = now(); // bağlantıya tıklayabildiyse e-posta onun
            }
            $user->save();
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', __('Şifren değiştirildi. Yeni şifrenle giriş yapabilirsin.'))
            : back()->withInput($request->only('email'))->with('error', __('Bağlantı geçersiz veya süresi dolmuş. Yeniden isteyin.'));
    }
}
