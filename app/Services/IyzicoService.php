<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * iyzico Ortak Ödeme Sayfası (Checkout Form) ile kartla bakiye yükleme.
 * 1) start: form başlatılır, kullanıcı iyzico'nun ödeme sayfasına (paymentPageUrl) yönlendirilir.
 * 2) callback: iyzico tarayıcıyla token POST eder; sonuç sunucudan sorgulanır (retrieve),
 *    imza doğrulanır, bakiye yalnızca burada eklenir.
 * Kimlik doğrulama: IYZWSv2 (HMAC-SHA256).
 */
class IyzicoService
{
    public function __construct(protected WalletService $wallet) {}

    public function enabled(): bool
    {
        return setting('iyzico_enabled') === '1' && setting('iyzico_api_key') && setting('iyzico_secret_key');
    }

    public function feePercent(): float
    {
        return (float) setting('card_fee_percent', 0);
    }

    public function baseUrl(): string
    {
        return setting('iyzico_sandbox', '1') === '1' ? 'https://sandbox-api.iyzipay.com' : 'https://api.iyzipay.com';
    }

    /** IYZWSv2 başlıkları. */
    public function headers(string $path, string $body): array
    {
        $rnd = now()->format('Uv').random_int(100000, 999999);
        $sig = hash_hmac('sha256', $rnd.$path.$body, (string) setting('iyzico_secret_key'));
        $auth = base64_encode('apiKey:'.setting('iyzico_api_key').'&randomKey:'.$rnd.'&signature:'.$sig);

        return ['Authorization' => 'IYZWSv2 '.$auth, 'x-iyzi-rnd' => $rnd, 'Content-Type' => 'application/json', 'Accept' => 'application/json'];
    }

    protected function call(string $path, array $payload): array
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $response = Http::withHeaders($this->headers($path, $body))->withBody($body, 'application/json')
            ->timeout(20)->post($this->baseUrl().$path);

        return (array) $response->json() + ['_raw' => mb_substr($response->body(), 0, 1000)];
    }

    /** iyzico tutar biçimi ve imza için sondaki sıfırları atar ("10.50" → "10.5", "10.00" → "10"). */
    public static function num($v): string
    {
        $s = number_format((float) $v, 2, '.', '');

        return rtrim(rtrim($s, '0'), '.');
    }

    public function signature(array $parts): string
    {
        return hash_hmac('sha256', implode(':', $parts), (string) setting('iyzico_secret_key'));
    }

    /** Ödemeyi başlatır, kullanıcının gideceği ödeme sayfası adresini döner. */
    public function start(User $user, float $amount, Request $request): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException(__('Kartla ödeme şu anda kapalı.'));
        }
        $fee = round($amount * $this->feePercent() / 100, 2);
        $total = round($amount + $fee, 2);
        $oid = 'D'.now()->format('ymdHis').Str::upper(Str::random(8));

        $deposit = Deposit::create([
            'user_id' => $user->id, 'method' => 'iyzico', 'merchant_oid' => $oid, 'amount' => $amount, 'fee' => $fee,
            'sender_name' => $user->name, 'status' => 'pending',
        ]);

        $parts = preg_split('/\s+/', trim((string) ($user->name ?: $user->username)));
        $surname = count($parts) > 1 ? array_pop($parts) : $user->username;
        $name = implode(' ', $parts) ?: $user->username;
        $address = ['contactName' => Str::limit($user->name ?: $user->username, 60, ''), 'city' => 'Istanbul', 'country' => 'Turkey',
            'address' => 'Türkiye'];

        $path = '/payment/iyzipos/checkoutform/initialize/auth/ecom';
        $json = $this->call($path, [
            'locale' => app()->getLocale() === 'en' ? 'en' : 'tr',
            'conversationId' => $oid,
            'price' => self::num($total),
            'paidPrice' => self::num($total),
            'currency' => 'TRY',
            'basketId' => $oid,
            'paymentGroup' => 'PRODUCT',
            'callbackUrl' => route('iyzico.callback'),
            'enabledInstallments' => [1],
            'buyer' => [
                'id' => (string) $user->id, 'name' => Str::limit($name, 50, ''), 'surname' => Str::limit($surname, 50, ''),
                'gsmNumber' => $user->phone ? '+90'.$user->phone : '+905000000000',
                'email' => $user->email, 'identityNumber' => '11111111111',
                'registrationAddress' => 'Türkiye', 'ip' => $request->ip(), 'city' => 'Istanbul', 'country' => 'Turkey',
            ],
            'billingAddress' => $address,
            'basketItems' => [[
                'id' => 'BAKIYE', 'name' => Str::limit(setting('site_name').' reklam bakiyesi', 100, ''),
                'category1' => 'Reklam', 'itemType' => 'VIRTUAL', 'price' => self::num($total),
            ]],
        ]);

        if (($json['status'] ?? null) !== 'success' || empty($json['paymentPageUrl'])) {
            $deposit->update(['status' => 'rejected', 'gateway_response' => $json['_raw'] ?? null]);
            throw new RuntimeException(__('Ödeme başlatılamadı: :r', ['r' => $json['errorMessage'] ?? 'iyzico']));
        }
        if (! empty($json['signature']) && ! hash_equals($this->signature([$json['conversationId'] ?? '', $json['token'] ?? '']), (string) $json['signature'])) {
            $deposit->update(['status' => 'rejected', 'gateway_response' => 'bad signature']);
            throw new RuntimeException(__('Ödeme başlatılamadı: :r', ['r' => 'imza']));
        }

        return ['redirect' => $json['paymentPageUrl'], 'deposit' => $deposit, 'total' => $total];
    }

    /**
     * Tarayıcıdan gelen token ile sonucu sorgular ve işler.
     * Dönüş: 'ok' | 'fail' | 'invalid'
     */
    public function callback(Request $request): string
    {
        $token = (string) $request->input('token');
        if ($token === '' || ! $this->enabled()) {
            return 'invalid';
        }
        $json = $this->call('/payment/iyzipos/checkoutform/auth/ecom/detail', ['locale' => 'tr', 'token' => $token]);

        return $this->handleResult($json);
    }

    /** Sorgu sonucunu işler (testlerde doğrudan çağrılır). */
    public function handleResult(array $json): string
    {
        if (($json['status'] ?? null) !== 'success' || empty($json['basketId'])) {
            return 'invalid';
        }
        $expected = $this->signature([
            $json['paymentStatus'] ?? '', $json['paymentId'] ?? '', $json['currency'] ?? '', $json['basketId'] ?? '',
            $json['conversationId'] ?? '', self::num($json['paidPrice'] ?? 0), self::num($json['price'] ?? 0), $json['token'] ?? '',
        ]);
        if (! hash_equals($expected, (string) ($json['signature'] ?? ''))) {
            return 'invalid';
        }

        return DB::transaction(function () use ($json) {
            $d = Deposit::where('merchant_oid', $json['basketId'])->where('method', 'iyzico')->lockForUpdate()->first();
            if (! $d) {
                return 'invalid';
            }
            if ($d->status !== 'pending') {
                return $d->status === 'approved' ? 'ok' : 'fail';
            }
            $raw = mb_substr(json_encode(array_intersect_key($json, array_flip(['paymentStatus', 'paymentId', 'paidPrice', 'price', 'currency', 'basketId', 'fraudStatus', 'errorMessage']))), 0, 1000);
            $expectedTotal = round((float) $d->amount + (float) $d->fee, 2);
            $paidOk = round((float) ($json['paidPrice'] ?? 0), 2) >= $expectedTotal && ($json['currency'] ?? '') === 'TRY';
            if (($json['paymentStatus'] ?? '') === 'SUCCESS' && (int) ($json['fraudStatus'] ?? 1) === 1 && $paidOk) {
                $d->update(['status' => 'approved', 'processed_at' => now(), 'gateway_response' => $raw]);
                $this->wallet->credit($d->user, WalletService::AD, (float) $d->amount, 'deposit',
                    __('Kartla bakiye yükleme #:id', ['id' => $d->id]), $d);
                $d->user->notify(new \App\Notifications\SiteNotification('Bakiyene :amount yüklendi.', ['amount' => (float) $d->amount], route('advertiser.balance'), 'bi-credit-card'));
                app(\App\Services\TelegramService::class)->admin('deposit', 'Kartla yükleme (iyzico): '.e($d->user->username).' · '.money($d->amount));

                return 'ok';
            }
            $d->update(['status' => 'rejected', 'processed_at' => now(), 'gateway_response' => $raw,
                'admin_note' => mb_substr((string) ($json['errorMessage'] ?? ($paidOk ? '' : 'tutar uyuşmuyor')), 0, 250)]);

            return 'fail';
        });
    }
}
