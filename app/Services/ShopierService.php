<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Shopier REST API v1 (Kişisel Erişim Anahtarı / PAT) ile kartla bakiye yükleme.
 *
 * Shopier'de "tutarı serbest ödeme bağlantısı" yoktur. Bu yüzden her yükleme için
 * tek adetlik dijital bir ürün açılır ve kullanıcı o ürünün Shopier sayfasına gönderilir.
 * 1) start: ürün açılır (POST /products), kullanıcı ürün sayfasına yönlendirilir.
 * 2) webhook (order.created): imza (Shopier-Signature) doğrulanır, sipariş API'den
 *    yeniden okunur (GET /orders/{id}); bildirimin içeriğine güvenilmez.
 * 3) Sipariş ödenmiş, tek ürün, tek adet ve tutar tamsa bakiye eklenir; sipariş "dijital
 *    teslim edildi" işaretlenir (Shopier parayı ancak bundan sonra satıcıya geçirir) ve ürün silinir.
 * Webhook kaçarsa: bakım (cron) ve kullanıcının "Ödemeyi kontrol et" butonu siparişleri tarar.
 */
class ShopierService
{
    public const BASE = 'https://api.shopier.com/v1';

    public function __construct(protected WalletService $wallet) {}

    public function enabled(): bool
    {
        return setting('shopier_enabled') === '1' && (string) setting('shopier_pat') !== '';
    }

    public function feePercent(): float
    {
        return (float) setting('card_fee_percent', 0);
    }

    protected function api(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withToken((string) setting('shopier_pat'))->acceptJson()->timeout(20);
    }

    /** Shopier ürün görseli ister (jpg/png). Logo uygunsa o, değilse paketteki görsel. */
    public function imageUrl(): string
    {
        $logo = (string) setting('logo_path');
        if ($logo !== '' && preg_match('/\.(png|jpe?g)$/i', $logo) && is_file(public_path($logo))) {
            return asset($logo);
        }

        return asset('assets/img/bakiye.png');
    }

    /** Ödemeyi başlatır, kullanıcının gideceği Shopier ürün sayfasını döner. */
    public function start(User $user, float $amount, Request $request): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException(__('Kartla ödeme şu anda kapalı.'));
        }
        if ($user->deposits()->where('method', 'shopier')->where('status', 'pending')->where('created_at', '>', now()->subMinutes(10))->count() >= 3) {
            throw new RuntimeException(__('Çok fazla yarım kalmış ödeme var. Birkaç dakika sonra tekrar dene.'));
        }
        $fee = round($amount * $this->feePercent() / 100, 2);
        $total = round($amount + $fee, 2);
        $oid = 'D'.now()->format('ymdHis').Str::upper(Str::random(6));

        $deposit = Deposit::create([
            'user_id' => $user->id, 'method' => 'shopier', 'merchant_oid' => $oid, 'amount' => $amount, 'fee' => $fee,
            'sender_name' => $user->name, 'status' => 'pending',
        ]);

        $title = Str::limit(setting('site_name').' '.__('reklam bakiyesi').' '.money($amount).' #'.$oid, 120, '');
        $response = $this->api()->post(self::BASE.'/products', [
            'title' => $title,
            'description' => __(':site sitesinde :user hesabına :amount reklam bakiyesi yüklemesi. Ödeme sonrası bakiye otomatik eklenir.',
                ['site' => setting('site_name'), 'user' => $user->username, 'amount' => money($amount)]),
            'type' => 'digital',
            'media' => [['type' => 'image', 'url' => $this->imageUrl(), 'placement' => 1]],
            'priceData' => ['currency' => 'TRY', 'price' => number_format($total, 2, '.', '')],
            'shippingPayer' => 'sellerPays',
            'stockQuantity' => 1,
        ]);
        $json = (array) $response->json();
        if (! $response->successful() || empty($json['id']) || empty($json['url'])) {
            $deposit->update(['status' => 'rejected', 'gateway_response' => mb_substr($response->body(), 0, 1000), 'admin_note' => 'Shopier ürün açılamadı']);
            Log::warning('Shopier ürün açılamadı', ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);
            throw new RuntimeException(__('Ödeme başlatılamadı: :r', ['r' => 'Shopier']));
        }
        $deposit->update(['gateway_ref' => (string) $json['id']]);

        return ['redirect' => (string) $json['url'], 'deposit' => $deposit, 'total' => $total];
    }

    /** Shopier-Signature: gövdenin webhook anahtarıyla HMAC-SHA256'sı (hex ya da base64 kabul edilir). */
    public function validSignature(string $body, ?string $signature): bool
    {
        $token = (string) setting('shopier_webhook_token');
        $signature = trim((string) $signature);
        if ($token === '' || $signature === '') {
            return false;
        }
        $raw = hash_hmac('sha256', $body, $token, true);

        return hash_equals(bin2hex($raw), strtolower($signature)) || hash_equals(base64_encode($raw), $signature);
    }

    /** Webhook bildirimi. Dönüş: 'ok' | 'ignored' | 'invalid' */
    public function webhook(Request $request): string
    {
        if (! $this->validSignature($request->getContent(), $request->header('Shopier-Signature'))) {
            return 'invalid';
        }
        $payload = (array) $request->json()->all();
        $orderId = (string) (data_get($payload, 'data.id') ?? data_get($payload, 'id') ?? data_get($payload, 'orderId') ?? '');
        if ($orderId === '' || ! preg_match('/^[A-Za-z0-9_-]{1,64}$/', $orderId)) {
            return 'ignored';
        }
        $order = $this->getOrder($orderId);

        return $order && $this->handleOrder($order) === 'ok' ? 'ok' : 'ignored';
    }

    public function getOrder(string $id): ?array
    {
        $r = $this->api()->get(self::BASE.'/orders/'.rawurlencode($id));
        if (! $r->successful()) {
            return null;
        }
        $o = (array) $r->json();
        $o = isset($o['data']) && is_array($o['data']) && ! array_is_list($o['data']) ? $o['data'] : $o;

        return (string) ($o['id'] ?? '') === $id ? $o : null;
    }

    /**
     * Shopier siparişini işler. Dönüş: 'ok' (bakiye eklendi ya da zaten eklenmişti),
     * 'fail' (sipariş bizim ama kurala uymuyor), 'none' (bizim bekleyen ödememize ait değil).
     */
    public function handleOrder(array $order): string
    {
        $lines = array_values((array) ($order['lineItems'] ?? []));
        $productIds = array_filter(array_map(fn ($l) => (string) ($l['productId'] ?? ''), $lines));
        if (! $productIds) {
            return 'none';
        }

        $result = DB::transaction(function () use ($order, $lines, $productIds) {
            $d = Deposit::where('method', 'shopier')->whereIn('gateway_ref', $productIds)->lockForUpdate()->first();
            if (! $d) {
                return 'none';
            }
            if ($d->status !== 'pending') {
                return $d->status === 'approved' ? 'ok' : 'fail';
            }
            $expected = round((float) $d->amount + (float) $d->fee, 2);
            $total = (float) data_get($order, 'totals.total', 0);
            $line = $lines[0] ?? [];
            if (isset($line['total']) && is_numeric($line['total'])) {
                $total = min($total, (float) $line['total']);
            }
            $reason = null;
            if (($order['paymentStatus'] ?? '') !== 'paid') {
                return 'none'; // henüz ödenmemiş: beklemeye devam
            }
            if (! empty($order['refunds'])) {
                $reason = 'iade var';
            } elseif (count($lines) !== 1 || (string) ($line['productId'] ?? '') !== (string) $d->gateway_ref || (int) ($line['quantity'] ?? 1) !== 1) {
                $reason = 'sipariş içeriği uymuyor';
            } elseif (strtoupper((string) data_get($order, 'currency', data_get($order, 'totals.currency', 'TRY'))) !== 'TRY') {
                $reason = 'para birimi uymuyor';
            } elseif ($total + 0.01 < $expected) {
                $reason = 'tutar eksik';
            }
            $raw = mb_substr(json_encode(['order' => $order['id'] ?? null, 'paymentStatus' => $order['paymentStatus'] ?? null, 'total' => $total]), 0, 1000);
            if ($reason) {
                $d->update(['status' => 'rejected', 'processed_at' => now(), 'gateway_response' => $raw, 'admin_note' => $reason]);

                return 'fail';
            }
            $d->update(['status' => 'approved', 'processed_at' => now(), 'gateway_response' => $raw, 'reference' => (string) ($order['id'] ?? '')]);
            $this->wallet->credit($d->user, WalletService::AD, (float) $d->amount, 'deposit', __('Kartla bakiye yükleme #:id', ['id' => $d->id]), $d);
            $d->user->notify(new \App\Notifications\SiteNotification('Bakiyene :amount yüklendi.', ['amount' => (float) $d->amount], route('advertiser.balance'), 'bi-credit-card'));
            app(TelegramService::class)->admin('deposit', 'Kartla yükleme (Shopier): '.e($d->user->username).' · '.money($d->amount));

            return 'approved:'.$d->gateway_ref;
        });

        if (str_starts_with($result, 'approved:')) {
            $this->afterPaid((string) ($order['id'] ?? ''), substr($result, 9));

            return 'ok';
        }

        return $result;
    }

    /** Siparişi dijital teslim edildi işaretler ve tek seferlik ürünü siler (hata olursa bakiye etkilenmez). */
    protected function afterPaid(string $orderId, string $productId): void
    {
        try {
            if ($orderId !== '') {
                $this->api()->put(self::BASE.'/orders/'.rawurlencode($orderId), [
                    'fulfillments' => ['productType' => 'digital', 'note' => Str::limit(__('Bakiye hesaba eklendi'), 40, '')],
                ]);
            }
            $this->api()->delete(self::BASE.'/products/'.rawurlencode($productId));
        } catch (\Throwable $e) {
            Log::warning('Shopier teslim/silme hatası', ['order' => $orderId, 'e' => $e->getMessage()]);
        }
    }

    /**
     * Bekleyen Shopier ödemeleri için son siparişleri tarar (webhook kaçtıysa).
     * $user verilirse yalnız onun ödemeleri için çalışır. Dönüş: eklenen ödeme sayısı.
     */
    public function sync(?User $user = null, int $pages = 3): int
    {
        if (! $this->enabled()) {
            return 0;
        }
        $pending = Deposit::where('method', 'shopier')->where('status', 'pending')->whereNotNull('gateway_ref')
            ->when($user, fn ($q) => $q->where('user_id', $user->id))->where('created_at', '>', now()->subDays(2))->exists();
        if (! $pending) {
            return 0;
        }
        $done = 0;
        for ($page = 1; $page <= $pages; $page++) {
            $r = $this->api()->get(self::BASE.'/orders', ['limit' => 50, 'page' => $page]);
            $list = (array) $r->json();
            $list = isset($list['data']) && is_array($list['data']) ? $list['data'] : $list;
            if (! $r->successful() || ! array_is_list($list) || ! $list) {
                break;
            }
            foreach ($list as $o) {
                if (is_array($o) && $this->handleOrder($o) === 'ok') {
                    $done++;
                }
            }
            if (count($list) < 50) {
                break;
            }
        }

        return $done;
    }

    /** order.created bildirimini Shopier'e kaydeder; anahtar yalnız bu yanıtta gelir. */
    public function registerWebhook(): void
    {
        $url = route('shopier.webhook');
        $r = $this->api()->post(self::BASE.'/webhooks', ['event' => 'order.created', 'url' => $url]);
        $token = (string) ($r->json('token') ?? $r->json('data.token') ?? '');
        if ($r->status() === 409) {
            throw new RuntimeException(__('Bu Shopier hesabında sipariş bildirimi başka bir adrese kayıtlı (Shopier her olay için tek adres kabul ediyor). Bildirim olmadan da ödemeler birkaç dakikada bir otomatik kontrol edilir.'));
        }
        if (! $r->successful() || $token === '') {
            throw new RuntimeException(__('Shopier bildirimi kaydedilemedi: :r', ['r' => 'HTTP '.$r->status().' '.mb_substr($r->body(), 0, 200)]));
        }
        \App\Support\Settings::set(['shopier_webhook_token' => $token]);
    }
}
