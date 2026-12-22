<?php

namespace Tests\Feature;

use App\Models\OfferwallNetwork;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_referral_links_are_shown_and_disclosed(): void
    {
        $this->seed();
        config(['license.server' => '']);
        $admin = User::create(['name' => 'Admin', 'username' => 'adm', 'email' => 'adm@t.test', 'password' => 'secret123']);
        $admin->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();
        $ref = config('partners.networks.cpx.signup');
        $this->assertStringContainsString('advertiser_id=1462', $ref);

        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee(e($ref), false)->assertSee(__('Sitenin gelir kaynağını bağla: anket duvarı'))
            ->assertSee(__('Bu bağlantı GörevKit geliştiricisinin referans bağlantısıdır. Bu bağlantıyla kayıt olursan geliştirici ağdan komisyon alabilir; scriptin ücretsiz kalmasını sağlayan budur.'))
            ->assertDontSee(__('Lisans ve Güncellemeler'));
        $this->get('/admin/offerwalls')->assertOk()->assertSee(e($ref), false)->assertDontSee('Lootably')->assertDontSee('BitLabs');

        // Anket duvarı açılınca uyarı kaybolur, üye panelinde anket vitrini çıkar
        OfferwallNetwork::where('slug', 'cpx')->update(['is_active' => true, 'app_id' => '1']);
        $this->get('/admin')->assertDontSee(__('Sitenin gelir kaynağını bağla: anket duvarı'));
        $u = User::create(['name' => 'W', 'username' => 'w', 'email' => 'w@t.test', 'password' => 'secret123']);
        $u->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($u)->get('/dashboard')->assertOk()->assertSee(__('Anket doldur, hemen kazan'));
    }

    public function test_support_box_after_first_survey_income(): void
    {
        $this->seed();
        $admin = User::create(['name' => 'Admin', 'username' => 'adm', 'email' => 'adm@t.test', 'password' => 'secret123']);
        $admin->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();
        $url = config('partners.support.url');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee($url, false)->assertSee('GörevKit 0.5', false);

        $net = OfferwallNetwork::where('slug', 'cpx')->first();
        \App\Models\OfferwallConversion::forceCreate(['offerwall_network_id' => $net->id, 'user_id' => $admin->id, 'transaction_id' => 'T1', 'reward' => 1, 'payout_usd' => 0.1, 'status' => 'credited']);
        $this->get('/admin')->assertSee($url, false)->assertSee(__('Destek ol (:price)', ['price' => '49 TL']));
        $u = User::create(['name' => 'W', 'username' => 'w', 'email' => 'w@t.test', 'password' => 'secret123']);
        $u->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($u)->get('/dashboard')->assertDontSee($url, false);

        $this->actingAs($admin)->post('/admin/support-box/dismiss')->assertRedirect();
        $this->get('/admin')->assertDontSee($url, false);
    }
}
