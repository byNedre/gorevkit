<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Site içi bildirim (zil simgesi). Metin, kullanıcının dilinde gösterilmek üzere
 * çeviri anahtarı + parametre olarak saklanır.
 */
class SiteNotification extends Notification
{
    public function __construct(public string $key, public array $params = [], public ?string $url = null, public string $icon = 'bi-bell') {}

    public function via($notifiable): array
    {
        $via = ['database'];
        if (setting('webpush_enabled') === '1' && \App\Models\PushSubscription::where('user_id', $notifiable->id)->exists()) {
            $via[] = WebPushChannel::class;
        }

        return $via;
    }

    public function toArray($notifiable): array
    {
        return ['key' => $this->key, 'params' => $this->params, 'url' => $this->url, 'icon' => $this->icon];
    }

    public static function render(array $data): string
    {
        $params = $data['params'] ?? [];
        if (isset($params['amount'])) {
            $params['amount'] = money($params['amount']);
        }

        return __($data['key'] ?? '', $params);
    }
}
