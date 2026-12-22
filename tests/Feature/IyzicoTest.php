<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IyzicoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Settings::set(['card_gateway' => 'iyzico', 'iyzico_enabled' => '1', 'iyzico_api_key' => 'APIKEY', 'iyzico_secret_key' => 'SECRET', 'card_fee_percent' => '2.5']);
    }

    protected function sig(array $parts): string
    {
        return hash_hmac('sha256', implode(':', $parts), 'SECRET');
    }

    protected function detail(string $oid, string $status = 'SUCCESS', string $paid = '102.5'): array
    {
        $r = ['status' => 'success', 'paymentStatus' => $status, 'paymentId' => '999', 'currency' => 'TRY', 'basketId' => $oid,
            'conversationId' => $oid, 'paidPrice' => $paid, 'price' => $paid, 'token' => 'TOK', 'fraudStatus' => 1];
        $r['signature'] = $this->sig([$status, '999', 'TRY', $oid, $oid, $paid, $paid, 'TOK']);

        return $r;
    }

    public function test_iyzico_card_flow(): void
    {
        $u = User::create(['name' => 'Ayşe Yılmaz', 'username' => 'ayse', 'email' => 'a@t.test', 'password' => 'secret123']);
        Http::fake(function ($req) {
            $b = json_decode($req->body(), true);

            return Http::response(['status' => 'success', 'conversationId' => $b['conversationId'], 'token' => 'TOK',
                'paymentPageUrl' => 'https://sandbox-cpp.iyzipay.com?token=TOK',
                'signature' => hash_hmac('sha256', $b['conversationId'].':TOK', 'SECRET')]);
        });
        $this->actingAs($u)->post('/advertiser/balance/card', ['amount' => 100])->assertRedirect('https://sandbox-cpp.iyzipay.com?token=TOK');
        Http::assertSent(function ($r) {
            [$scheme, $b64] = explode(' ', $r->header('Authorization')[0]);
            parse_str(str_replace(['&', ':'], ['&', '='], base64_decode($b64)), $parts);
            $rnd = $r->header('x-iyzi-rnd')[0];
            $expected = hash_hmac('sha256', $rnd.'/payment/iyzipos/checkoutform/initialize/auth/ecom'.$r->body(), 'SECRET');
            $b = json_decode($r->body(), true);

            return $scheme === 'IYZWSv2' && $parts['apiKey'] === 'APIKEY' && $parts['signature'] === $expected
                && str_starts_with($r->url(), 'https://sandbox-api.iyzipay.com/') && $b['paidPrice'] === '102.5'
                && $b['buyer']['surname'] === 'Yılmaz' && $b['basketItems'][0]['itemType'] === 'VIRTUAL';
        });
        $d = Deposit::first();
        $this->assertSame('iyzico', $d->method);
        $this->assertEquals(2.5, (float) $d->fee);

        $svc = app(\App\Services\IyzicoService::class);
        $bad = $this->detail($d->merchant_oid);
        $bad['signature'] = 'x';
        $this->assertSame('invalid', $svc->handleResult($bad));
        $low = $this->detail($d->merchant_oid, 'SUCCESS', '1');
        $this->assertSame('fail', $svc->handleResult($low)); // tutar eksikse bakiye eklenmez
        $this->assertEquals(0, (float) $u->fresh()->ad_balance);

        $d->fresh()->update(['status' => 'pending']);
        $this->assertSame('ok', $svc->handleResult($this->detail($d->merchant_oid)));
        $this->assertSame('ok', $svc->handleResult($this->detail($d->merchant_oid))); // tekrar: iki kez eklenmez
        $this->assertEquals(100.00, (float) $u->fresh()->ad_balance);
    }

    public function test_iyzico_callback_route(): void
    {
        $u = User::create(['name' => 'A', 'username' => 'a', 'email' => 'a@t.test', 'password' => 'secret123']);
        Deposit::create(['user_id' => $u->id, 'method' => 'iyzico', 'merchant_oid' => 'X1', 'amount' => 100, 'fee' => 2.5, 'status' => 'pending']);
        Http::fake(['sandbox-api.iyzipay.com/*' => Http::response($this->detail('X1'))]);
        $this->post('/payment/iyzico/callback', ['token' => 'TOK'])->assertRedirect(route('advertiser.balance', ['iyzico' => 'ok']));
        $this->assertEquals(100.00, (float) $u->fresh()->ad_balance);
        $this->assertSame('1', \App\Services\IyzicoService::num('1.00'));
        $this->assertSame('10.5', \App\Services\IyzicoService::num('10.50'));
    }
}
