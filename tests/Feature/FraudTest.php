<?php

namespace Tests\Feature;

use App\Models\FraudSignal;
use App\Models\User;
use App\Services\FraudService;
use App\Services\WalletService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FraudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Settings::flush();
    }

    protected function makeUser(): User
    {
        return User::create(['name' => 'A', 'username' => 'u'.uniqid(), 'email' => uniqid().'@t.test', 'password' => 'secret123'])->fresh();
    }

    public function test_same_device_flags_both_accounts_and_lowers_trust(): void
    {
        $a = $this->makeUser();
        $b = $this->makeUser();
        $fp = str_repeat('ab12', 8);
        $this->withUnencryptedCookie('dfp', $fp)->actingAs($a)->get('/dashboard')->assertOk();
        $this->withUnencryptedCookie('dfp', $fp)->actingAs($b)->get('/dashboard')->assertOk();
        $this->assertEquals(2, FraudSignal::where('type', 'same_device')->count());
        $this->assertEquals(25, $b->fresh()->trust_score);

        $sig = FraudSignal::where('user_id', $b->id)->first();
        $admin = $this->makeUser();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->get('/admin/fraud')->assertOk()->assertSee($b->username);
        $this->actingAs($admin)->post("/admin/fraud/{$sig->id}/resolve")->assertSessionHas('success');
        $this->assertEquals(50, $b->fresh()->trust_score);
    }

    public function test_low_trust_cannot_withdraw(): void
    {
        $u = $this->makeUser();
        app(WalletService::class)->credit($u, 'earn', 500, 'task_reward');
        $u->forceFill(['trust_score' => 10])->save();
        $this->actingAs($u)->post('/wallet/withdraw', ['method' => 'papara', 'amount' => 150, 'full_name' => 'A', 'papara_no' => '1'])->assertSessionHas('error');
        // Reklam bakiyesine aktarım güven puanından etkilenmez
        $this->actingAs($u)->post('/wallet/withdraw', ['method' => 'ad_balance', 'amount' => 50])->assertSessionHas('success');
    }

    public function test_vpn_detection_via_proxycheck(): void
    {
        Settings::set(['vpn_check' => 'proxycheck']);
        Http::fake(['proxycheck.io/*' => Http::response(['status' => 'ok', '8.8.4.4' => ['proxy' => 'yes', 'type' => 'VPN']])]);
        $u = $this->makeUser();
        $this->assertTrue(app(FraudService::class)->checkIp($u, '8.8.4.4'));
        $this->assertFalse(app(FraudService::class)->checkIp($u, '127.0.0.1')); // yerel IP sorgulanmaz
        $this->assertEquals(1, FraudSignal::where('type', 'vpn')->count());
        $this->assertEquals(35, $u->fresh()->trust_score);
    }

    public function test_trust_rises_with_verification(): void
    {
        $u = $this->makeUser();
        $u->forceFill(['email_verified_at' => now(), 'phone_verified_at' => now(), 'approved_tasks' => 50])->save();
        $this->assertEquals(85, app(FraudService::class)->recalculate($u));
    }
}
