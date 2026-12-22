<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\OauthLink;
use App\Models\TaskClaim;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Takip görevlerinin otomatik kontrolü.
 * - YouTube abone ol / video beğen: üye Google hesabını bağlar (salt okunur izin), YouTube Data API ile sorgulanır.
 * - Telegram kanala katıl: üye Telegram ile giriş yapar, site botu kanalda yöneticiyse getChatMember ile sorgulanır.
 * Instagram, TikTok ve X bu tür kontrol için resmi API sunmadığından ekran görüntüsüyle devam eder.
 */
class AutoVerifyService
{
    public const TYPES = ['youtube_subscribe', 'youtube_like', 'telegram_join'];

    public function __construct(protected TaskService $tasks) {}

    public function googleEnabled(): bool
    {
        return setting('verify_youtube_enabled') === '1' && setting('google_client_id') && setting('google_client_secret');
    }

    public function telegramEnabled(): bool
    {
        return setting('verify_telegram_enabled') === '1' && setting('telegram_bot_token') && setting('telegram_bot_username');
    }

    public static function provider(?string $type): ?string
    {
        return match ($type) {
            'youtube_subscribe', 'youtube_like' => 'google',
            'telegram_join' => 'telegram',
            default => null,
        };
    }

    /** Bu kampanya otomatik kontrol edilebilir mi? */
    public function supports(Campaign $c): bool
    {
        $type = $c->taskType->auto_verify ?? null;

        return match (self::provider($type)) {
            'google' => $this->googleEnabled() && $this->target($c) !== null,
            'telegram' => $this->telegramEnabled() && $this->target($c) !== null,
            default => false,
        };
    }

    public function link(User $u, string $provider): ?OauthLink
    {
        return OauthLink::where('user_id', $u->id)->where('provider', $provider)->first();
    }

    // ---------- Hedef çözümleme ----------

    /** Kampanya bağlantısından kanal/video kimliğini çıkarır (önbelleğe campaigns.verify_target). */
    public function target(Campaign $c): ?string
    {
        if ($c->verify_target) {
            return $c->verify_target === '-' ? null : $c->verify_target;
        }
        $t = match ($c->taskType->auto_verify ?? null) {
            'youtube_like' => self::youtubeVideoId($c->target_url),
            'youtube_subscribe' => $this->youtubeChannelId($c->target_url),
            'telegram_join' => self::telegramChat($c->target_url),
            default => null,
        };
        $c->forceFill(['verify_target' => $t ?? '-'])->saveQuietly();

        return $t;
    }

    public static function youtubeVideoId(string $url): ?string
    {
        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|live/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    public static function telegramChat(string $url): ?string
    {
        // Yalnız herkese açık kanallar (t.me/kanaladi). Gizli davet bağlantıları (t.me/+...) çözülemez.
        if (preg_match('~^(?:https?://)?(?:t\.me|telegram\.me)/(?:s/)?([A-Za-z][A-Za-z0-9_]{3,31})/?(?:\?.*)?$~', trim($url), $m)) {
            return '@'.$m[1];
        }

        return null;
    }

    public function youtubeChannelId(string $url): ?string
    {
        if (preg_match('~youtube\.com/channel/(UC[A-Za-z0-9_-]{22})~', $url, $m)) {
            return $m[1];
        }
        $q = null;
        if (preg_match('~youtube\.com/@([A-Za-z0-9._-]{3,100})~', $url, $m)) {
            $q = ['forHandle' => '@'.$m[1]];
        } elseif (preg_match('~youtube\.com/user/([A-Za-z0-9_-]{2,100})~', $url, $m)) {
            $q = ['forUsername' => $m[1]];
        }
        if (! $q || ! setting('google_api_key')) {
            return null;
        }
        $r = Http::timeout(8)->get('https://www.googleapis.com/youtube/v3/channels', $q + ['part' => 'id', 'key' => setting('google_api_key')]);

        return $r->json('items.0.id');
    }

    // ---------- Kontrol ----------

    /**
     * Görevi kontrol eder. true: yapılmış, false: yapılmamış. Hesap bağlı değilse veya sorgu yapılamıyorsa istisna fırlatır.
     */
    public function check(TaskClaim $claim): bool
    {
        $c = $claim->campaign;
        $type = $c->taskType->auto_verify;
        $target = $this->target($c);
        if (! $target) {
            throw new RuntimeException(__('Bu görev otomatik kontrol edilemiyor, ekran görüntüsüyle gönder.'));
        }
        $provider = self::provider($type);
        $link = $this->link($claim->user, $provider);
        if (! $link) {
            throw new RuntimeException($provider === 'google' ? __('Önce YouTube hesabını bağla.') : __('Önce Telegram hesabını bağla.'));
        }

        return match ($type) {
            'youtube_subscribe' => $this->youtubeSubscribed($link, $target),
            'youtube_like' => $this->youtubeLiked($link, $target),
            'telegram_join' => $this->telegramMember($link, $target),
        };
    }

    /** Kontrol eder, yapılmışsa görevi gönderir ve otomatik onaylar. */
    public function verifyAndApprove(TaskClaim $claim): bool
    {
        if ($claim->status !== 'reserved') {
            throw new RuntimeException(__('Bu görev için kanıt gönderilemez.'));
        }
        if (! $this->check($claim)) {
            return false;
        }
        $link = $this->link($claim->user, self::provider($claim->campaign->taskType->auto_verify));
        $this->tasks->submit($claim, __('Otomatik doğrulandı: :a', ['a' => $link->display_name ?: $link->provider_user_id]), null);
        $claim->forceFill(['auto_verified' => true, 'account_handle' => $link->display_name])->save();
        $this->tasks->approve($claim->fresh());

        return true;
    }

    protected function googleToken(OauthLink $link): string
    {
        if ($link->expires_at && $link->expires_at->isFuture() && $link->access_token) {
            return $link->access_token;
        }
        if (! $link->refresh_token) {
            throw new RuntimeException(__('YouTube bağlantının süresi doldu, hesabını yeniden bağla.'));
        }
        $r = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'client_id' => setting('google_client_id'), 'client_secret' => setting('google_client_secret'),
            'refresh_token' => $link->refresh_token, 'grant_type' => 'refresh_token',
        ]);
        if (! $r->ok() || ! $r->json('access_token')) {
            if ($r->json('error') === 'invalid_grant') {
                $link->delete();
            }
            throw new RuntimeException(__('YouTube bağlantının süresi doldu, hesabını yeniden bağla.'));
        }
        $link->update(['access_token' => $r->json('access_token'), 'expires_at' => now()->addSeconds((int) $r->json('expires_in', 3600) - 60)]);

        return $link->access_token;
    }

    protected function youtube(OauthLink $link, string $path, array $query): \Illuminate\Http\Client\Response
    {
        $r = Http::withToken($this->googleToken($link))->timeout(10)->get('https://www.googleapis.com/youtube/v3/'.$path, $query);
        if (! $r->ok()) {
            Log::warning('YouTube kontrolü başarısız', ['status' => $r->status(), 'body' => mb_substr($r->body(), 0, 300)]);
            throw new RuntimeException(__('YouTube şu an yanıt vermiyor, biraz sonra tekrar dene.'));
        }

        return $r;
    }

    public function youtubeSubscribed(OauthLink $link, string $channelId): bool
    {
        return count((array) $this->youtube($link, 'subscriptions', ['part' => 'id', 'mine' => 'true', 'forChannelId' => $channelId])->json('items')) > 0;
    }

    public function youtubeLiked(OauthLink $link, string $videoId): bool
    {
        return $this->youtube($link, 'videos/getRating', ['id' => $videoId])->json('items.0.rating') === 'like';
    }

    public function telegramMember(OauthLink $link, string $chat): bool
    {
        $r = Http::timeout(8)->get('https://api.telegram.org/bot'.setting('telegram_bot_token').'/getChatMember', ['chat_id' => $chat, 'user_id' => $link->provider_user_id]);
        if (! $r->json('ok')) {
            $desc = (string) $r->json('description');
            if (str_contains($desc, 'user not found') || str_contains($desc, 'PARTICIPANT_ID_INVALID')) {
                return false;
            }
            Log::warning('Telegram kontrolü başarısız', ['chat' => $chat, 'desc' => $desc]);
            throw new RuntimeException(__('Bu kanal otomatik kontrol edilemiyor (bot kanalda yönetici değil). Ekran görüntüsüyle gönder.'));
        }
        $status = $r->json('result.status');

        return in_array($status, ['creator', 'administrator', 'member'], true) || ($status === 'restricted' && $r->json('result.is_member'));
    }

    // ---------- Hesap bağlama ----------

    public function googleAuthUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => setting('google_client_id'), 'redirect_uri' => route('oauth.google.callback'),
            'response_type' => 'code', 'scope' => 'https://www.googleapis.com/auth/youtube.readonly',
            'access_type' => 'offline', 'prompt' => 'consent', 'include_granted_scopes' => 'true', 'state' => $state,
        ]);
    }

    public function linkGoogle(User $u, string $code): OauthLink
    {
        $r = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'client_id' => setting('google_client_id'), 'client_secret' => setting('google_client_secret'),
            'code' => $code, 'grant_type' => 'authorization_code', 'redirect_uri' => route('oauth.google.callback'),
        ]);
        if (! $r->ok() || ! $r->json('access_token')) {
            throw new RuntimeException(__('Google bağlantısı kurulamadı.'));
        }
        $token = $r->json('access_token');
        $ch = Http::withToken($token)->timeout(10)->get('https://www.googleapis.com/youtube/v3/channels', ['part' => 'id,snippet', 'mine' => 'true']);
        $id = $ch->json('items.0.id');
        if (! $id) {
            throw new RuntimeException(__('Bu Google hesabında YouTube kanalı yok. YouTube\'a bir kez giriş yapıp kanal oluştur, sonra tekrar dene.'));
        }

        return $this->store($u, 'google', $id, (string) $ch->json('items.0.snippet.title'), [
            'access_token' => $token, 'refresh_token' => $r->json('refresh_token'),
            'expires_at' => now()->addSeconds((int) $r->json('expires_in', 3600) - 60),
        ]);
    }

    /** Telegram Login Widget verisini doğrular (https://core.telegram.org/widgets/login#checking-authorization). */
    public function linkTelegram(User $u, array $data): OauthLink
    {
        $hash = (string) ($data['hash'] ?? '');
        $fields = array_intersect_key($data, array_flip(['id', 'first_name', 'last_name', 'username', 'photo_url', 'auth_date']));
        ksort($fields);
        $check = implode("\n", array_map(fn ($k, $v) => $k.'='.$v, array_keys($fields), $fields));
        $expected = hash_hmac('sha256', $check, hash('sha256', (string) setting('telegram_bot_token'), true));
        if (! $hash || ! hash_equals($expected, $hash) || (int) ($fields['auth_date'] ?? 0) < time() - 86400) {
            throw new RuntimeException(__('Telegram doğrulaması başarısız.'));
        }
        $name = ! empty($fields['username']) ? '@'.$fields['username'] : trim(($fields['first_name'] ?? '').' '.($fields['last_name'] ?? ''));

        return $this->store($u, 'telegram', (string) $fields['id'], $name, []);
    }

    protected function store(User $u, string $provider, string $pid, string $name, array $tokens): OauthLink
    {
        $other = OauthLink::where('provider', $provider)->where('provider_user_id', $pid)->where('user_id', '!=', $u->id)->first();
        if ($other) {
            app(FraudService::class)->signal($u, 'shared_social', __(':p hesabı başka üyeye bağlı (#:id)', ['p' => $provider, 'id' => $other->user_id]));
            throw new RuntimeException(__('Bu hesap başka bir üyeye bağlı.'));
        }

        return OauthLink::updateOrCreate(['user_id' => $u->id, 'provider' => $provider],
            ['provider_user_id' => $pid, 'display_name' => mb_substr($name, 0, 128)] + array_filter($tokens, fn ($v) => $v !== null));
    }
}
