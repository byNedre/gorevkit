<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public const LOCALES = ['tr' => 'Türkçe', 'en' => 'English'];

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale')
            ?? $request->user()?->locale
            ?? setting('default_locale', 'tr');
        if (! array_key_exists($locale, self::LOCALES)) {
            $locale = 'tr';
        }
        app()->setLocale($locale);
        \Carbon\Carbon::setLocale($locale);

        return $next($request);
    }
}
