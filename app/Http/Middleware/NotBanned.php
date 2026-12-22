<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotBanned
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->is_banned) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => __('Hesabınız askıya alındı: :r', ['r' => $user->ban_reason ?: '-'])]);
        }
        if ($user && $user->last_ip !== $request->ip()) {
            $user->forceFill(['last_ip' => $request->ip()])->saveQuietly();
        }

        return $next($request);
    }
}
