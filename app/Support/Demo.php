<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/** Cron kurulamayan demo sunucularında veriler ziyaretle tetiklenen bakımda günde bir sıfırlanır. */
class Demo
{
    public static function resetIfDue(): bool
    {
        if (! config('app.demo')) {
            return false;
        }
        $last = Cache::get('demo_reset_at');
        if ($last && \Carbon\Carbon::parse($last)->gt(now()->subDay())) {
            return false;
        }
        if (! $last) {
            // İlk çalıştırmada sayaç başlatılır, veriler hemen silinmez
            Cache::put('demo_reset_at', now()->toIso8601String(), now()->addDays(2));

            return false;
        }
        if (! Cache::add('demo_reset_lock', 1, 600)) {
            return false;
        }
        Artisan::call('demo:reset');

        return true;
    }
}
