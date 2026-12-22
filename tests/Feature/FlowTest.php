<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\LedgerEntry;
use App\Models\OfferwallNetwork;
use App\Models\TaskClaim;
use App\Models\TaskType;
use App\Models\User;
use App\Services\CampaignService;
use App\Services\TaskService;
use App\Services\WalletService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Settings::flush();
        Storage::fake('local');
    }

    protected function user(array $attrs = []): User
    {
        static $n = 0;
        $n++;

        return User::create(array_merge(['name' => "U$n", 'username' => "u$n", 'email' => "u$n@t.test", 'password' => 'secret123'], $attrs));
    }

    protected function campaign(User $adv, int $qty = 10, float $price = 2.00): Campaign
    {
        app(WalletService::class)->credit($adv, 'ad', 1000, 'deposit');
        $type = TaskType::first();
        $c = app(CampaignService::class)->create($adv, $type, ['title' => 'Takip', 'target_url' => 'https://x.test', 'quantity' => $qty, 'unit_price' => $price]);
        $c->update(['status' => 'active']);

        return $c->fresh();
    }

    protected function assertLedgerMatches(User $u): void
    {
        $u->refresh();
        $w = app(WalletService::class);
        $this->assertEqualsWithDelta((float) $u->earn_balance, $w->recalculated($u, 'earn'), 0.001);
        $this->assertEqualsWithDelta((float) $u->ad_balance, $w->recalculated($u, 'ad'), 0.001);
    }

    public function test_full_task_flow_with_http_and_referral(): void
    {
        $adv = $this->user();
        $ref = $this->user(['register_ip' => '1.1.1.1']);
        $worker = $this->user(['referred_by' => $ref->id, 'register_ip' => '2.2.2.2']);
        $c = $this->campaign($adv, 10, 2.00);

        $this->assertEquals(980.00, (float) $adv->fresh()->ad_balance);
        $this->assertEquals(1.40, (float) $c->worker_reward); // %30 komisyon

        $this->actingAs($worker)->get('/tasks')->assertOk()->assertSee('Takip');
        $this->actingAs($worker)->post("/tasks/{$c->id}/claim")->assertRedirect();
        $claim = TaskClaim::firstOrFail();
        $this->assertEquals('reserved', $claim->status);
        $this->assertEquals(1, $c->fresh()->reserved_count);

        $this->actingAs($worker)->post("/my-tasks/{$claim->id}/submit", [
            'proof_image' => UploadedFile::fake()->image('p.png'),
        ])->assertRedirect('/tasks');
        $this->assertEquals('submitted', $claim->fresh()->status);

        // Başka kullanıcı kanıtı göremez
        $this->actingAs($this->user())->get("/proof/{$claim->id}")->assertForbidden();
        $this->actingAs($adv)->get("/proof/{$claim->id}")->assertOk();

        $this->actingAs($adv)->post("/advertiser/claims/{$claim->id}/review", ['action' => 'approve'])->assertRedirect();
        $this->assertEquals('approved', $claim->fresh()->status);
        $this->assertEquals(1.40, (float) $worker->fresh()->earn_balance);
        $this->assertEquals(0.14, (float) $ref->fresh()->earn_balance); // %10 referans
        $c->refresh();
        $this->assertEquals(1, $c->completed_count);
        $this->assertEquals(0, $c->reserved_count);
        $this->assertEquals(2.00, (float) $c->budget_spent);
        foreach ([$adv, $ref, $worker] as $u) {
            $this->assertLedgerMatches($u);
        }

        // Aynı görev ikinci kez alınamaz
        $this->actingAs($worker)->post("/tasks/{$c->id}/claim")->assertSessionHas('error');
    }

    public function test_quota_cannot_be_exceeded(): void
    {
        $adv = $this->user();
        $c = $this->campaign($adv, 1);
        $tasks = app(TaskService::class);
        $tasks->claim($this->user(), $c);
        $this->expectException(\RuntimeException::class);
        $tasks->claim($this->user(), $c);
    }

    public function test_reject_returns_slot_and_cancel_refunds(): void
    {
        $adv = $this->user();
        $c = $this->campaign($adv, 10, 2.00);
        $tasks = app(TaskService::class);
        $w1 = $this->user();
        $cl = $tasks->claim($w1, $c);
        $tasks->submit($cl, 'kanıt', null);
        $tasks->reject($cl, 'Ekran görüntüsü yanlış');
        $this->assertEquals(0, $c->fresh()->reserved_count);
        $this->assertEquals(1, $w1->fresh()->rejected_tasks);

        // Biri görevi yaparken kampanya kapatılırsa: 9 boş kota iade, kalan 1 kota reddedilince o da iade
        $w2 = $this->user();
        $cl2 = $tasks->claim($w2, $c);
        $tasks->submit($cl2, 'kanıt', null);
        $refund = app(CampaignService::class)->close($c->fresh());
        $this->assertEquals(18.00, $refund);
        $this->assertEquals(998.00, (float) $adv->fresh()->ad_balance);
        $tasks->reject($cl2->fresh(), 'hayır');
        $this->assertEquals(1000.00, (float) $adv->fresh()->ad_balance);
        $this->assertLedgerMatches($adv);
    }

    public function test_maintenance_expires_and_auto_approves(): void
    {
        $adv = $this->user();
        $c = $this->campaign($adv);
        $tasks = app(TaskService::class);
        $a = $tasks->claim($this->user(), $c);
        $b = $tasks->claim($w = $this->user(), $c);
        $tasks->submit($b, 'x', null);
        $a->update(['expires_at' => now()->subMinute()]);
        $b->update(['submitted_at' => now()->subHours(49)]);

        $r = $tasks->runMaintenance();
        $this->assertEquals(1, $r['expired']);
        $this->assertEquals(1, $r['approved']);
        $this->assertEquals('expired', $a->fresh()->status);
        $this->assertEquals('approved', $b->fresh()->status);
        $this->assertEquals(1.40, (float) $w->fresh()->earn_balance);
        // Süresi dolan kullanıcı görevi yeniden alabilir
        $this->assertEquals('reserved', $tasks->claim($a->user, $c->fresh())->status);
    }

    public function test_withdrawals(): void
    {
        $u = $this->user();
        $admin = $this->user();
        app(WalletService::class)->credit($u, 'earn', 300, 'task_reward');

        $this->actingAs($u)->post('/wallet/withdraw', ['method' => 'bank', 'amount' => 150, 'full_name' => 'A B', 'iban' => 'TR000000000000000000000000'])
            ->assertSessionHas('error'); // en az 200
        $this->actingAs($u)->post('/wallet/withdraw', ['method' => 'bank', 'amount' => 250, 'full_name' => 'A B', 'iban' => 'TR12 0000 0000 0000 0000 0000 00'])
            ->assertSessionHas('success');
        $this->assertEquals(50.00, (float) $u->fresh()->earn_balance);
        $w = $u->withdrawals()->first();
        $this->assertEquals('TR120000000000000000000000', $w->details['iban']);

        app(\App\Services\WithdrawalService::class)->reject($w, $admin, 'IBAN hatalı');
        $this->assertEquals(300.00, (float) $u->fresh()->earn_balance);

        // Reklam bakiyesine aktarım %10 bonusla
        $this->actingAs($u)->post('/wallet/withdraw', ['method' => 'ad_balance', 'amount' => 100])->assertSessionHas('success');
        $u->refresh();
        $this->assertEquals(200.00, (float) $u->earn_balance);
        $this->assertEquals(110.00, (float) $u->ad_balance);
        $this->assertLedgerMatches($u);

        // Bakiyeden fazlası çekilemez
        $this->actingAs($u)->post('/wallet/withdraw', ['method' => 'papara', 'amount' => 500, 'full_name' => 'A', 'papara_no' => '123'])->assertSessionHas('error');
    }

    public function test_cpx_postback(): void
    {
        $u = $this->user();
        $n = OfferwallNetwork::where('slug', 'cpx')->first();
        $n->update(['secret_key' => 'sek', 'is_active' => true, 'usd_rate' => 40, 'user_share' => 50]);
        $q = fn ($status, $hash = null) => '/postback/cpx?'.http_build_query(['status' => $status, 'trans_id' => 'T1', 'user_id' => $u->id, 'amount_usd' => '1.00', 'hash' => $hash ?? md5('T1-sek')]);

        $this->get($q(1, 'bad'))->assertStatus(403);
        $this->get($q(1))->assertOk()->assertSee('1');
        $this->get($q(1))->assertOk(); // tekrar: iki kez yazılmaz
        $this->assertEquals(20.00, (float) $u->fresh()->earn_balance);
        $this->get($q(2))->assertOk();
        $this->assertEquals(0.00, (float) $u->fresh()->earn_balance);
        $this->assertLedgerMatches($u);
    }

    public function test_lootably_postback_and_chargeback_negative(): void
    {
        $u = $this->user();
        // Lootably artık hazır gelmiyor; sürücü hâlâ çalışmalı
        $n = OfferwallNetwork::create(['slug' => 'lootably', 'name' => 'Lootably', 'driver' => 'lootably', 'category' => 'offers', 'iframe_url' => 'https://wall.lootably.com/?placementID={app_id}&sid={user_id}']);
        $n->update(['secret_key' => 'pb', 'is_active' => true, 'usd_rate' => 30, 'user_share' => 60]);
        $p = ['userID' => (string) $u->id, 'ip' => '5.5.5.5', 'revenue' => '0.5', 'currencyReward' => '100', 'transactionID' => 'L1', 'offerName' => 'Oyun', 'status' => '1'];
        $p['hash'] = hash('sha256', $p['userID'].$p['ip'].$p['revenue'].$p['currencyReward'].'pb');
        $this->get('/postback/lootably?'.http_build_query($p))->assertOk();
        $this->assertEquals(9.00, (float) $u->fresh()->earn_balance);
        // Kullanıcı parayı çekti, sonra geri alma geldi: bakiye eksiye düşer, çekim kilitlenir
        app(WalletService::class)->debit($u, 'earn', 9, 'withdraw');
        $p['status'] = '0';
        $this->get('/postback/lootably?'.http_build_query($p))->assertOk();
        $this->assertEquals(-9.00, (float) $u->fresh()->earn_balance);
        $this->actingAs($u)->post('/wallet/withdraw', ['method' => 'ad_balance', 'amount' => 20])->assertSessionHas('error');
    }

    public function test_admin_area_is_protected_and_deposit_approval(): void
    {
        $u = $this->user();
        $this->actingAs($u)->get('/admin')->assertForbidden();
        $admin = $this->user();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($u)->post('/advertiser/balance/deposit', ['amount' => 100, 'sender_name' => 'A B'])->assertSessionHas('success');
        $d = $u->deposits()->first();
        $this->actingAs($admin)->post("/admin/deposits/{$d->id}", ['action' => 'approve', 'amount' => 100])->assertSessionHas('success');
        $this->actingAs($admin)->post("/admin/deposits/{$d->id}", ['action' => 'approve', 'amount' => 100])->assertSessionHas('error');
        $this->assertEquals(100.00, (float) $u->fresh()->ad_balance);
        $this->assertDatabaseHas('audit_logs', ['action' => 'deposit.approve']);
    }

    public function test_language_switch_and_registration_with_referral(): void
    {
        $ref = $this->user();
        $this->get('/register?ref='.$ref->referral_code)->assertOk();
        $this->post('/register', ['name' => 'Yeni', 'username' => 'yeni', 'email' => 'y@t.test', 'password' => 'secret123',
            'password_confirmation' => 'secret123', 'terms' => '1'])->assertRedirect('/dashboard');
        $this->assertEquals($ref->id, User::where('username', 'yeni')->value('referred_by'));

        $this->get('/lang/en');
        $this->get('/dashboard')->assertOk()->assertSee('Available balance');
        Settings::set(['default_locale' => 'en']);
        $this->assertEquals('en', setting('default_locale'));
    }
}
