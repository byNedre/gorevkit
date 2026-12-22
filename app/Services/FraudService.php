<?php

namespace App\Services;

use App\Models\FraudSignal;
use App\Models\OfferwallConversion;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Dolandırıcılık katmanı: cihaz parmak izi, çoklu hesap, VPN/proxy, hız kuralları ve güven puanı.
 * Güven puanı (0-100) onay hızını ve çekim iznini belirler.
 */
class FraudService
{
    public const WEIGHTS = ['same_device' => 25, 'vpn' => 15, 'fast_submit' => 5, 'duplicate_proof' => 15, 'shared_social' => 20, 'chargeback' => 10, 'same_ip' => 10];

    public function signal(User $u, string $type, ?string $detail = null, ?User $related = null): void
    {
        // Aynı tür ve ilişkili kullanıcı için tekrar tekrar kayıt açma (24 saatte bir)
        $recent = FraudSignal::where('user_id', $u->id)->where('type', $type)
            ->where('related_user_id', $related?->id)->where('created_at', '>=', now()->subDay())->exists();
        if (! $recent) {
            FraudSignal::create(['user_id' => $u->id, 'type' => $type, 'detail' => $detail ? mb_substr($detail, 0, 250) : null,
                'weight' => self::WEIGHTS[$type] ?? 10, 'related_user_id' => $related?->id]);
        }
        $this->recalculate($u);
    }

    /** Tarayıcıdan gelen parmak izini kaydeder; aynı cihazı kullanan başka hesap varsa işaretler. */
    public function recordDevice(User $u, ?string $fp, ?string $ip, ?string $ua): void
    {
        if (! $fp || ! preg_match('/^[a-f0-9]{16,64}$/', $fp)) {
            return;
        }
        $dev = UserDevice::firstOrNew(['user_id' => $u->id, 'fingerprint' => $fp]);
        $isNew = ! $dev->exists;
        $dev->fill(['ip' => $ip, 'user_agent' => mb_substr((string) $ua, 0, 250), 'last_seen_at' => now()]);
        $dev->hits = $isNew ? 1 : $dev->hits + 1;
        $dev->save();
        if ($isNew) {
            $others = UserDevice::where('fingerprint', $fp)->where('user_id', '!=', $u->id)->with('user')->limit(5)->get();
            foreach ($others as $o) {
                if ($o->user && ! $o->user->isAdmin() && ! $u->isAdmin()) {
                    $this->signal($u, 'same_device', __('Aynı cihaz: :u', ['u' => $o->user->username]), $o->user);
                    $this->signal($o->user, 'same_device', __('Aynı cihaz: :u', ['u' => $u->username]), $u);
                }
            }
        }
    }

    /** proxycheck.io ile VPN/proxy kontrolü (sonuç 24 saat önbellekte). */
    public function isProxy(?string $ip): bool
    {
        if (setting('vpn_check') !== 'proxycheck' || ! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }

        return Cache::remember('proxy:'.$ip, 86400, function () use ($ip) {
            try {
                $r = Http::timeout(4)->get('https://proxycheck.io/v2/'.$ip, array_filter(['vpn' => 1, 'key' => setting('proxycheck_key')]));
                $data = ($r->json() ?? [])[$ip] ?? [];

                return ($data['proxy'] ?? 'no') === 'yes';
            } catch (\Throwable) {
                return false; // servis yanıt vermezse kullanıcıyı engelleme
            }
        });
    }

    public function checkIp(User $u, ?string $ip): bool
    {
        if ($this->isProxy($ip)) {
            $this->signal($u, 'vpn', 'IP: '.$ip);

            return true;
        }

        return false;
    }

    public function recalculate(User $u): int
    {
        $u->refresh();
        $score = 50;
        $score += $u->email_verified_at ? 10 : 0;
        $score += $u->phone_verified_at ? 15 : 0;
        $score += min(20, intdiv((int) $u->approved_tasks, 5));
        $score += min(10, intdiv((int) $u->created_at?->diffInDays(now()), 3));
        $total = $u->approved_tasks + $u->rejected_tasks;
        if ($total >= 5) {
            $score -= (int) round(30 * $u->rejected_tasks / $total);
        }
        $score -= (int) FraudSignal::where('user_id', $u->id)->where('resolved', false)->sum('weight');
        $score -= 10 * OfferwallConversion::where('user_id', $u->id)->where('status', 'reversed')->count();
        $score = max(0, min(100, $score));
        if ($score !== (int) $u->trust_score) {
            $u->forceFill(['trust_score' => $score])->saveQuietly();
        }

        return $score;
    }
}
