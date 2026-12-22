<?php

namespace App\Notifications;

use App\Services\WebPushService;

/** SiteNotification'ı kullanıcının tarayıcısına da iletir (kullanıcının dilinde). */
class WebPushChannel
{
    public function send($notifiable, SiteNotification $notification): void
    {
        // Yanıt gönderildikten sonra çalışır, sayfa beklemez.
        \Illuminate\Support\defer(fn () => $this->deliver($notifiable, $notification));
    }

    public function deliver($notifiable, SiteNotification $notification): void
    {
        $prev = app()->getLocale();
        if ($notifiable->locale) {
            app()->setLocale($notifiable->locale);
        }
        try {
            $text = SiteNotification::render($notification->toArray($notifiable));
            app(WebPushService::class)->sendToUser($notifiable, (string) setting('site_name'), $text, $notification->url);
        } finally {
            app()->setLocale($prev);
        }
    }
}
