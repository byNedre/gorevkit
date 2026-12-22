<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Yönetim panelinden kapatılan modülün sayfaları 404 döner. Kullanım: ->middleware('feature:chat') */
class FeatureEnabled
{
    public function handle(Request $request, Closure $next, string ...$features)
    {
        foreach ($features as $f) {
            abort_unless(setting('feature_'.$f) === '1', 404);
        }

        return $next($request);
    }
}
