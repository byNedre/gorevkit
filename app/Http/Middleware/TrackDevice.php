<?php

namespace App\Http\Middleware;

use App\Services\FraudService;
use Closure;
use Illuminate\Http\Request;

/** Giriş yapmış kullanıcının cihaz parmak izini ve IP'sini oturum başına bir kez kontrol eder. */
class TrackDevice
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $u = $request->user();
        if ($u && is_installed()) {
            $fp = (string) $request->cookie('dfp');
            $key = 'dev_checked:'.md5($u->id.'|'.$fp.'|'.$request->ip());
            if (! $request->session()->get($key)) {
                $request->session()->put($key, true);
                try {
                    $fraud = app(FraudService::class);
                    $fraud->recordDevice($u, $fp, $request->ip(), $request->userAgent());
                    $fraud->checkIp($u, $request->ip());
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return $response;
    }
}
