<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaytrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Settings::set(['paytr_enabled' => '1', 'paytr_merchant_id' => '123', 'paytr_merchant_key' => 'KEY', 'paytr_merchant_salt' => 'SALT', 'card_fee_percent' => '3']);
    }

    protected function hash(string $oid, string $status, string $total): string
    {
        return base64_encode(hash_hmac('sha256', $oid.'SALT'.$status.$total, 'KEY', true));
    }

    public function test_card_payment_flow(): void
    {
        Http::fake(['www.paytr.com/*' => Http::response(['status' => 'success', 'token' => 'TOK123'])]);
        $u = User::create(['name' => 'A', 'username' => 'a', 'email' => 'a@t.test', 'password' => 'secret123']);
        $this->actingAs($u)->post('/advertiser/balance/card', ['amount' => 100])->assertOk()->assertSee('odeme/guvenli/TOK123', false);
        Http::assertSent(function ($r) {
            $hashStr = '123'.$r['user_ip'].$r['merchant_oid'].'a@t.test'.'10300'.$r['user_basket'].'1'.'0'.'TL'.'1';

            return $r['payment_amount'] == 10300 && $r['paytr_token'] === base64_encode(hash_hmac('sha256', $hashStr.'SALT', 'KEY', true));
        });
        $d = Deposit::first();
        $this->assertEquals('pending', $d->status);
        $this->assertEquals(3.00, (float) $d->fee);

        $this->post('/payment/paytr/callback', ['merchant_oid' => $d->merchant_oid, 'status' => 'success', 'total_amount' => '10300', 'hash' => 'bad'])->assertStatus(400);
        $this->assertEquals(0, (float) $u->fresh()->ad_balance);

        $ok = ['merchant_oid' => $d->merchant_oid, 'status' => 'success', 'total_amount' => '10300', 'hash' => $this->hash($d->merchant_oid, 'success', '10300')];
        $this->post('/payment/paytr/callback', $ok)->assertOk()->assertSeeText('OK');
        $this->post('/payment/paytr/callback', $ok)->assertOk(); // tekrar bildirim: iki kez eklenmez
        $this->assertEquals(100.00, (float) $u->fresh()->ad_balance);
        $this->assertEquals('approved', $d->fresh()->status);
    }

    public function test_failed_payment(): void
    {
        $u = User::create(['name' => 'A', 'username' => 'a', 'email' => 'a@t.test', 'password' => 'secret123']);
        $d = Deposit::create(['user_id' => $u->id, 'method' => 'paytr', 'merchant_oid' => 'X1', 'amount' => 50, 'status' => 'pending']);
        $this->post('/payment/paytr/callback', ['merchant_oid' => 'X1', 'status' => 'failed', 'total_amount' => '5000', 'failed_reason_msg' => 'Yetersiz bakiye',
            'hash' => $this->hash('X1', 'failed', '5000')])->assertOk();
        $this->assertEquals('rejected', $d->fresh()->status);
        $this->assertEquals(0, (float) $u->fresh()->ad_balance);
    }
}
