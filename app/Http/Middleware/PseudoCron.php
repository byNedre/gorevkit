<?php

namespace App\Http\Middleware;

use App\Services\TaskService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * cPanel'de cron kurulmamış olsa bile süresi dolan görevler ve otomatik onaylar işlensin diye,
 * en fazla 5 dakikada bir, yanıt gönderildikten sonra bakım çalıştırılır.
 */
class PseudoCron
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        if (! is_installed()) {
            return;
        }
        try {
            if (Cache::add('pseudo_cron_lock', 1, 300)) {
                if (\App\Support\Demo::resetIfDue()) {
                    return;
                }
                app(TaskService::class)->runMaintenance();
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
