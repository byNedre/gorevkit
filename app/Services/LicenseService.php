<?php

namespace App\Services;

use App\Support\Settings;
use Illuminate\Support\Facades\Http;

/**
 * Lisans doğrulama. Sunucudan gelen yanıt Ed25519 ile imzalıdır; script içindeki açık anahtarla doğrulanır.
 * Sonuç ayarlarda saklanır, günde bir kez yenilenir. Sunucuya ulaşılamazsa son geçerli sonuç
 * grace_days süresince kullanılır.
 */
class LicenseService
{
    public static function version(): string
    {
        $f = base_path('VERSION');

        return file_exists($f) ? trim(file_get_contents($f)) : '0.0.0';
    }

    public function configured(): bool
    {
        return (bool) config('license.server');
    }

    public static function domain(): string
    {
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost();

        return preg_replace('/^www\./', '', strtolower((string) $host));
    }

    public function status(): array
    {
        if (! $this->configured()) {
            return ['state' => 'unconfigured', 'valid' => true];
        }
        $s = json_decode((string) setting('license_status'), true) ?: [];
        $valid = ($s['valid'] ?? false) === true;
        $checked = isset($s['checked_at']) ? \Carbon\Carbon::parse($s['checked_at']) : null;
        if ($valid && $checked && $checked->lt(now()->subDays((int) config('license.grace_days', 14)))) {
            $valid = false;
            $s['message'] = __('Lisans sunucusuna :d gündür ulaşılamıyor.', ['d' => (int) $checked->diffInDays(now())]);
        }

        return ['state' => $valid ? 'valid' : 'invalid', 'valid' => $valid, 'key' => setting('license_key')] + $s;
    }

    /** Sunucudan imzalı yanıtı alır ve doğrular. */
    public function call(string $endpoint, array $payload): array
    {
        $r = Http::timeout(15)->acceptJson()->asForm()->post(rtrim(config('license.server'), '/').'/index.php?r='.$endpoint, $payload);
        $json = $r->json();
        if (! is_array($json) || ! isset($json['data'], $json['sig'])) {
            throw new \RuntimeException(__('Lisans sunucusundan geçersiz yanıt.'));
        }
        $data = base64_decode($json['data'], true);
        $pub = base64_decode((string) config('license.public_key'), true);
        if (! function_exists('sodium_crypto_sign_verify_detached') || ! $pub || strlen($pub) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new \RuntimeException(__('Lisans doğrulaması için sodium eklentisi ve açık anahtar gerekli.'));
        }
        if (! sodium_crypto_sign_verify_detached(base64_decode($json['sig'], true) ?: '', $data, $pub)) {
            throw new \RuntimeException(__('Lisans yanıtının imzası geçersiz.'));
        }
        $d = json_decode($data, true) ?: [];
        if (abs(($d['ts'] ?? 0) - time()) > 86400) {
            throw new \RuntimeException(__('Lisans yanıtının süresi geçmiş.'));
        }

        return $d;
    }

    public function check(?string $key = null): array
    {
        if (! $this->configured()) {
            return $this->status();
        }
        $key ??= (string) setting('license_key');
        if ($key === '') {
            Settings::set(['license_status' => json_encode(['valid' => false, 'message' => __('Lisans anahtarı girilmedi.'), 'checked_at' => now()->toIso8601String()])]);

            return $this->status();
        }
        try {
            $d = $this->call('api/verify', ['key' => $key, 'domain' => self::domain(), 'version' => self::version(), 'product' => config('license.product')]);
            $valid = ($d['valid'] ?? false) === true && ($d['key'] ?? '') === $key && ($d['domain'] ?? '') === self::domain();
            Settings::set(['license_key' => $key, 'license_status' => json_encode([
                'valid' => $valid,
                'message' => $d['message'] ?? null,
                'customer' => $d['customer'] ?? null,
                'support_until' => $d['support_until'] ?? null,
                'latest_version' => $d['latest_version'] ?? null,
                'checked_at' => now()->toIso8601String(),
            ])]);
        } catch (\Throwable $e) {
            // Ulaşılamazsa önceki sonuç korunur
            $s = json_decode((string) setting('license_status'), true) ?: [];
            $s['last_error'] = mb_substr($e->getMessage(), 0, 200);
            Settings::set(['license_status' => json_encode($s)]);
        }

        return $this->status();
    }

    /** Günde bir kez (bakım işinden) çağrılır. */
    public function dailyCheck(): void
    {
        if (! $this->configured()) {
            return;
        }
        $s = json_decode((string) setting('license_status'), true) ?: [];
        if (empty($s['checked_at']) || \Carbon\Carbon::parse($s['checked_at'])->lt(now()->subDay())) {
            $this->check();
        }
    }
}
