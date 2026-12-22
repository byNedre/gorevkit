<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Demo modunda siteyi bozabilecek veya başkasına zarar verebilecek işlemleri engeller.
 * Görev alma, kanıt gönderme, onaylama ve çekim talebi gibi akışlar denenebilir kalır.
 */
class DemoGuard
{
    public const BLOCKED = [
        'admin.settings.*', 'admin.users.update', 'admin.users.ban', 'admin.users.balance',
        'admin.translations.save', 'admin.offerwalls.save', 'admin.catalog.*', 'admin.fraud.settings',
        'admin.rewards.settings', 'admin.license.*', 'admin.announcements.save', 'admin.community.settings', 'admin.community.mute',
        'profile.update', 'profile.password', 'password.email', 'password.update',
        'verification.send', 'phone.send', 'phone.verify', 'advertiser.balance.card', 'contact.send', 'admin.contact.delete',
    ];

    public function handle(Request $request, Closure $next)
    {
        if (config('app.demo') && ! $request->isMethodSafe() && $request->routeIs(...self::BLOCKED)) {
            return back()->with('error', __('Demo sitede bu işlem kapalı.'));
        }

        return $next($request);
    }
}
