<?php

use App\Services\TaskService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('tasks:maintain', function (TaskService $tasks) {
    $r = $tasks->runMaintenance();
    $this->info("Süresi dolan: {$r['expired']}, otomatik onay: {$r['approved']}");
})->purpose('Süresi dolan görev ayırmalarını bırakır, bekleyen kanıtları otomatik onaylar');

Schedule::command('tasks:maintain')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('demo:reset {--force}', function () {
    if (! config('app.demo') && ! $this->option('force')) {
        $this->error('DEMO_MODE kapalı. Bu komut tüm verileri siler.');

        return 1;
    }
    $settings = \Illuminate\Support\Facades\DB::table('settings')->whereIn('key', ['site_name', 'cron_token', 'logo_path', 'favicon_path', 'primary_color', 'default_locale'])->pluck('value', 'key')->all();
    Artisan::call('migrate:fresh', ['--force' => true, '--seed' => true]);
    Artisan::call('db:seed', ['--class' => \Database\Seeders\DemoSeeder::class, '--force' => true]);
    \App\Support\Settings::set($settings);
    \Illuminate\Support\Facades\Cache::put('demo_reset_at', now()->toIso8601String(), now()->addDays(2));
    $this->info('Demo verileri sıfırlandı.');
})->purpose('Demo siteyi ilk haline döndürür (yalnız DEMO_MODE=true iken)');

Schedule::command('demo:reset')->dailyAt('04:00')->when(fn () => config('app.demo'));
