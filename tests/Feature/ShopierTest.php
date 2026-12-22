<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\User;
use App\Services\ShopierService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShopierTest extends TestCase
{
    use RefreshDatabase;

    protected array $orders = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Settings::set(['card_gateway' => 'shopier', 'shopier_enabled' => '1', 'shopier_pat' => 'PAT123', 'shopier_webhook_token' => 'WHTOKEN', 'card_fee_percent' => '0']);
        Http::fake(function ($req) {
            $url = $req->url();
            if ($req->method() === 'POST' && str_ends_with($url, '/v1/products')) {
                return Http::response(['id' => 'P'.(count($this->orders) + 77), 'url' => 'https://www.shopier.com/77'], 201);
            }
            if ($req->method() === 'GET' && preg_match('~/v1/orders/([A-Za-z0-9_-]+)$~', $url, $m)) {
                return isset($this->orders[$m[1]]) ? Http::response($this->orders[$m[1]]) : Http::response(['message' => 'nf'], 404);
            }
            if ($req->method() === 'GET' && str_contains($url, '/v1/orders')) {
                return Http::response(array_values($this->orders));
            }
            if ($req->method() === 'POST' && str_ends_with($url, '/v1/webhooks')) {
                return Http::response(['id' => 'W1', 'event' => 'order.created', 'token' => 'NEWTOKEN'], 201);
            }

            return Http::response([], 200); // PUT order, DELETE product
        });
    }

    protected function order(string $id, string $productId, string $total, array $extra = []): array
    {
        return $this->orders[$id] = array_merge(['id' => $id, 'paymentStatus' => 'paid', 'status' => 'unfulfilled',
            'lineItems' => [['productId' => $productId, 'quantity' => 1, 'total' => $total]],
            'totals' => ['total' => $total], 'currency' => 'TRY', 'refunds' => []], $extra);
    }

    protected function signedPost(array $payload, ?string $sig = null)
    {
        $body = json_encode($payload);
        $sig ??= hash_hmac('sha256', $body, 'WHTOKEN');

        return $this->call('POST', '/payment/shopier/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_SHOPIER_SIGNATURE' => $sig], $body);
    }

    public function test_shopier_flow_with_webhook(): void
    {
        $u = User::create(['name' => 'Ayşe', 'username' => 'ayse', 'email' => 'a@t.test', 'password' => 'secret123']);
        $this->actingAs($u)->post('/advertiser/balance/card', ['amount' => 150])->assertRedirect('https://www.shopier.com/77');
        Http::assertSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/v1/products')
            && $r->header('Authorization')[0] === 'Bearer PAT123' && $r['type'] === 'digital' && $r['priceData']['price'] === '150.00'
            && $r['stockQuantity'] === 1 && $r['shippingPayer'] === 'sellerPays' && str_ends_with($r['media'][0]['url'], '.png'));
        $d = Deposit::first();
        $this->assertSame('shopier', $d->method);
        $this->assertSame('P77', $d->gateway_ref);

        $this->order('O1', 'P77', '150.00');
        $this->signedPost(['event' => 'order.created', 'data' => ['id' => 'O1']], 'bad')->assertStatus(401);
        $this->assertEquals(0, (float) $u->fresh()->ad_balance);

        $this->signedPost(['event' => 'order.created', 'data' => ['id' => 'O1']])->assertOk();
        $this->signedPost(['event' => 'order.created', 'data' => ['id' => 'O1']])->assertOk(); // tekrar: iki kez eklenmez
        $this->assertEquals(150.00, (float) $u->fresh()->ad_balance);
        $this->assertSame('approved', $d->fresh()->status);
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && str_ends_with($r->url(), '/v1/orders/O1') && $r['fulfillments']['productType'] === 'digital');
        Http::assertSent(fn ($r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/v1/products/P77'));
    }

    public function test_base64_signature_accepted(): void
    {
        $svc = app(ShopierService::class);
        $this->assertTrue($svc->validSignature('{"a":1}', base64_encode(hash_hmac('sha256', '{"a":1}', 'WHTOKEN', true))));
        $this->assertFalse($svc->validSignature('{"a":1}', hash_hmac('sha256', '{"a":2}', 'WHTOKEN')));
    }

    public function test_rejects_wrong_orders(): void
    {
        $u = User::create(['name' => 'A', 'username' => 'a', 'email' => 'a@t.test', 'password' => 'secret123']);
        $svc = app(ShopierService::class);
        $mk = fn ($ref) => Deposit::create(['user_id' => $u->id, 'method' => 'shopier', 'merchant_oid' => 'M'.$ref, 'gateway_ref' => $ref, 'amount' => 100, 'fee' => 0, 'status' => 'pending']);

        $mk('PA');
        $this->assertSame('fail', $svc->handleOrder($this->order('X1', 'PA', '1.00'))); // eksik tutar (ör. %100 kupon)
        $mk('PB');
        $o = $this->order('X2', 'PB', '200.00');
        $o['lineItems'][0]['quantity'] = 2;
        $this->assertSame('fail', $svc->handleOrder($o)); // tek ödemeyle iki adet
        $mk('PC');
        $this->assertSame('fail', $svc->handleOrder($this->order('X3', 'PC', '100.00', ['refunds' => [['id' => 'R']]])));
        $mk('PD');
        $this->assertSame('none', $svc->handleOrder($this->order('X4', 'PD', '100.00', ['paymentStatus' => 'unpaid'])));
        $this->assertSame('none', $svc->handleOrder($this->order('X5', 'ZZZ', '100.00'))); // başka ürünün siparişi
        $this->assertEquals(0, (float) $u->fresh()->ad_balance);
    }

    public function test_sync_and_check_button(): void
    {
        $u = User::create(['name' => 'A', 'username' => 'a', 'email' => 'a@t.test', 'password' => 'secret123']);
        Deposit::create(['user_id' => $u->id, 'method' => 'shopier', 'merchant_oid' => 'M1', 'gateway_ref' => 'PS', 'amount' => 80, 'fee' => 0, 'status' => 'pending']);
        $this->actingAs($u)->get('/advertiser/balance')->assertSee('Ödemeyi kontrol et');
        $this->actingAs($u)->post('/advertiser/balance/shopier-check')->assertSessionHas('info');
        $this->order('S1', 'PS', '80.00');
        $this->actingAs($u)->post('/advertiser/balance/shopier-check')->assertSessionHas('success');
        $this->assertEquals(80.00, (float) $u->fresh()->ad_balance);
    }

    public function test_admin_registers_webhook(): void
    {
        Settings::set(['shopier_webhook_token' => '']);
        $admin = User::create(['name' => 'Ad', 'username' => 'adm', 'email' => 'ad@t.test', 'password' => 'secret123']);
        $admin->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();
        $this->actingAs($admin)->post('/admin/settings/shopier-webhook')->assertSessionHas('success');
        $this->assertSame('NEWTOKEN', setting('shopier_webhook_token'));
        Http::assertSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/v1/webhooks') && $r['event'] === 'order.created' && str_ends_with($r['url'], '/payment/shopier/webhook'));
    }
}
