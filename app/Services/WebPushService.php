<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;

/**
 * Tarayıcı bildirimleri (Web Push, VAPID). Site kapalıyken bile telefona/bilgisayara bildirim düşer.
 * Anahtarlar ilk açılışta otomatik üretilir; ek hesap veya ücret gerekmez.
 */
class WebPushService
{
    /** Testlerde sahte HTTP istemcisi verilebilir. */
    public ?\GuzzleHttp\Client $http = null;

    public function enabled(): bool
    {
        return setting('webpush_enabled') === '1' && setting('vapid_public') && setting('vapid_private');
    }

    /** VAPID anahtarları yoksa üretir. */
    public static function ensureKeys(): void
    {
        if (setting('vapid_public') && setting('vapid_private')) {
            return;
        }
        $k = VAPID::createVapidKeys();
        Settings::set(['vapid_public' => $k['publicKey'], 'vapid_private' => $k['privateKey']]);
    }

    public function publicKey(): string
    {
        return (string) setting('vapid_public');
    }

    protected function client(): WebPush
    {
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost';
        $subject = setting('mail_from_address') ? 'mailto:'.setting('mail_from_address') : 'https://'.$host;

        return new WebPush(
            ['VAPID' => ['subject' => $subject, 'publicKey' => setting('vapid_public'), 'privateKey' => setting('vapid_private')]],
            ['TTL' => 86400, 'urgency' => 'normal'],
            $this->http ?? new \GuzzleHttp\Client(['timeout' => 5, 'connect_timeout' => 3]),
            null, null, null,
            Log::channel(config('logging.default')),
        );
    }

    public function subscribe(User $user, array $data, ?string $ua = null): PushSubscription
    {
        $hash = hash('sha256', $data['endpoint']);

        return PushSubscription::updateOrCreate(['endpoint_hash' => $hash], [
            'user_id' => $user->id, 'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'], 'auth_token' => $data['keys']['auth'],
            'user_agent' => $ua ? mb_substr($ua, 0, 255) : null,
        ]);
    }

    /**
     * Tüm abonelere duyuru (yeni görev). Bildirim yorgunluğunu önlemek için en fazla 30 dakikada bir,
     * en son kullanılan 2000 cihaza gönderilir.
     */
    public function broadcast(string $title, string $body, ?string $url = null): int
    {
        if (! $this->enabled() || \Illuminate\Support\Facades\Cache::has('webpush_broadcast_lock')) {
            return 0;
        }
        \Illuminate\Support\Facades\Cache::put('webpush_broadcast_lock', 1, now()->addMinutes(30));
        $subs = PushSubscription::latest('updated_at')->limit(2000)->get();

        return $this->deliver($subs, $title, $body, $url);
    }

    /** Kullanıcının tüm cihazlarına gönderir. Süresi dolan abonelikleri siler. Gönderilen sayıyı döner. */
    public function sendToUser(User $user, string $title, string $body, ?string $url = null): int
    {
        if (! $this->enabled()) {
            return 0;
        }
        $subs = PushSubscription::where('user_id', $user->id)->latest('id')->limit(5)->get();

        return $this->deliver($subs, $title, $body, $url);
    }

    protected function deliver($subs, string $title, string $body, ?string $url): int
    {
        if ($subs->isEmpty()) {
            return 0;
        }
        $payload = json_encode([
            'title' => mb_substr($title, 0, 80), 'body' => mb_substr($body, 0, 240),
            'url' => $url ?: url('/dashboard'),
            'icon' => setting('logo_path') ? asset(setting('logo_path')) : asset('favicon.ico'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $sent = 0;
        try {
            $wp = $this->client();
            foreach ($subs as $s) {
                $wp->queueNotification(Subscription::create([
                    'endpoint' => $s->endpoint, 'publicKey' => $s->public_key, 'authToken' => $s->auth_token, 'contentEncoding' => 'aes128gcm',
                ]), $payload);
            }
            foreach ($wp->flush(100) as $report) {
                $endpoint = $report->getEndpoint();
                if ($report->isSuccess()) {
                    $sent++;
                    PushSubscription::where('endpoint_hash', hash('sha256', $endpoint))->update(['last_used_at' => now()]);
                } elseif ($report->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint_hash', hash('sha256', $endpoint))->delete();
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Web push gönderilemedi: '.$e->getMessage());
        }

        return $sent;
    }
}
