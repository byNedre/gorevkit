<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        // Yönetim panelindeki çeviri editörünün kayıtları, hazır çevirilerin üzerine yazılır.
        $this->app['translation.loader']->addJsonPath(storage_path('app/lang'));

        // Panelden girilen e-posta ayarlarını uygula
        if (is_installed() && ! $this->app->runningUnitTests()) {
            $driver = setting('mail_driver', 'log');
            config([
                'mail.default' => in_array($driver, ['smtp', 'sendmail', 'log']) ? $driver : 'log',
                'mail.mailers.smtp.host' => setting('smtp_host'),
                'mail.mailers.smtp.port' => (int) setting('smtp_port', 587),
                'mail.mailers.smtp.username' => setting('smtp_username'),
                'mail.mailers.smtp.password' => setting('smtp_password'),
                'mail.mailers.smtp.scheme' => setting('smtp_encryption') === 'ssl' ? 'smtps' : null,
                'mail.from.address' => setting('mail_from_address') ?: config('mail.from.address'),
                'mail.from.name' => setting('mail_from_name') ?: setting('site_name'),
                'app.name' => setting('site_name'),
            ]);
        }
    }
}
