<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Ayar açıksa, e-postasını doğrulamayan kullanıcı panele giremez (yöneticiler hariç). */
class EnsureEmailVerified
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && setting('require_email_verification') === '1' && ! $u->isAdmin() && ! $u->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
