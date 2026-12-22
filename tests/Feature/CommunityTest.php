<?php

namespace Tests\Feature;

use App\Models\BossEvent;
use App\Models\BossHit;
use App\Models\Castle;
use App\Models\ChatRoom;
use App\Models\LotteryDraw;
use App\Models\Platform;
use App\Models\SocialAccount;
use App\Models\TaskType;
use App\Models\TownItem;
use App\Models\User;
use App\Models\WheelSegment;
use App\Services\CampaignService;
use App\Services\CommunityService;
use App\Services\TaskService;
use App\Services\WalletService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    protected ?User $adv = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Settings::flush();
        Cache::flush();
    }

    protected function makeUser(array $a = []): User
    {
        return User::create(array_merge(['name' => 'A', 'username' => 'u'.uniqid(), 'email' => uniqid().'@t.test', 'password' => 'secret123'], $a))->fresh();
    }

    protected function admin(): User
    {
        $u = $this->makeUser();
        $u->forceFill(['role' => 'admin'])->save();

        return $u;
    }

    protected function campaign(array $extra = [])
    {
        $adv = $this->adv ??= tap($this->makeUser(), fn ($u) => app(WalletService::class)->credit($u, 'ad', 5000, 'deposit'));
        $c = app(CampaignService::class)->create($adv, TaskType::first(), array_merge(['title' => 'T', 'target_url' => 'https://x.test', 'quantity' => 50, 'unit_price' => 1], $extra));
        $c->update(['status' => 'active']);

        return $c->fresh();
    }

    protected function doTasks(User $w, int $n): void
    {
        $t = app(TaskService::class);
        for ($i = 0; $i < $n; $i++) {
            $cl = $t->claim($w, $this->campaign());
            $t->submit($cl, 'x', null);
            $t->approve($cl);
        }
    }

    public function test_chat_rules_and_moderation(): void
    {
        $main = ChatRoom::where('kind', 'main')->first();
        $u = $this->makeUser();
        $this->actingAs($u)->get('/chat')->assertOk()->assertSee(__('Mesaj yazabilmek için en az :n onaylı görevin olmalı.', ['n' => 1]));
        $this->postJson("/chat/{$main->id}/send", ['body' => 'selam'])->assertStatus(422);

        $this->doTasks($u, 1);
        $this->actingAs($u->fresh())->postJson("/chat/{$main->id}/send", ['body' => 'selam millet'])->assertOk();
        $this->postJson("/chat/{$main->id}/send", ['body' => 'ikinci'])->assertStatus(429); // yavaş mod
        Cache::flush();
        $this->postJson("/chat/{$main->id}/send", ['body' => 'bak www.site.com'])->assertStatus(422); // ana sohbette bağlantı yok
        $this->getJson("/chat/{$main->id}/messages")->assertOk()->assertJsonPath('messages.0.body', 'selam millet');

        // seviye kilitli ekip
        $pro = ChatRoom::where('min_level', '>', 1)->first();
        $this->post("/chat/{$pro->id}/join")->assertSessionHas('error');
        $this->getJson("/chat/{$pro->id}/messages")->assertForbidden();

        // yönetici uzaklaştırır
        $this->actingAs($this->admin())->post("/admin/community/mute/{$u->id}", ['hours' => 24])->assertSessionHas('success');
        Cache::flush();
        $this->actingAs($u->fresh())->postJson("/chat/{$main->id}/send", ['body' => 'tekrar'])->assertStatus(422);
    }

    public function test_feature_toggle_hides_pages(): void
    {
        $u = $this->makeUser();
        $this->actingAs($u)->get('/sato')->assertOk(); $this->get('/town')->assertRedirect('/sato');
        $this->get('/wheel')->assertNotFound(); // çark varsayılan kapalı
        Settings::set(['feature_town' => '0']);
        $this->get('/sato')->assertNotFound();
        $this->get('/dashboard')->assertOk()->assertDontSee(route('town'));
    }

    public function test_badges_and_live_feed(): void
    {
        $u = $this->makeUser(['username' => 'alikaya']);
        $this->doTasks($u, 1);
        $this->assertTrue($u->fresh()->badges()->where('metric', 'approved_tasks')->where('threshold', 1)->exists());
        $this->actingAs($u)->get('/badges')->assertOk();
        $items = $this->getJson('/live-feed')->assertOk()->json('items');
        $this->assertNotEmpty($items);
        $this->assertStringStartsWith('al*', $items[0]['user']);
        $this->assertStringNotContainsString('kaya', json_encode($items));
    }

    public function test_referral_bonus_paid_once_and_not_for_same_ip(): void
    {
        Settings::set(['referral_bonus_enabled' => '1', 'referral_bonus_tasks' => '2', 'referral_bonus_referrer' => '15', 'referral_bonus_referee' => '10']);
        $ref = $this->makeUser(['register_ip' => '1.1.1.1']);
        $kid = $this->makeUser(['referred_by' => $ref->id, 'register_ip' => '2.2.2.2']);
        $this->doTasks($kid, 3);
        $this->assertNotNull($kid->fresh()->referral_bonus_paid_at);
        $this->assertSame(1, \App\Models\LedgerEntry::where('user_id', $ref->id)->where('type', 'bonus')->where('amount', 15)->count());
        $this->assertSame(1, \App\Models\LedgerEntry::where('user_id', $kid->id)->where('type', 'bonus')->where('amount', 10)->count());

        $twin = $this->makeUser(['referred_by' => $ref->id, 'register_ip' => '1.1.1.1']);
        $this->doTasks($twin, 2);
        $this->assertNull($twin->fresh()->referral_bonus_paid_at);
    }

    public function test_account_required_campaign(): void
    {
        $c = $this->campaign(['requires_account' => true]);
        $w = $this->makeUser();
        try {
            app(TaskService::class)->claim($w, $c);
            $this->fail('hesapsız alınmamalı');
        } catch (\RuntimeException) {
        }
        $this->actingAs($w)->post('/profile/social', ['platform_id' => $c->taskType->platform_id, 'handle' => 'https://instagram.com/Ali.Kaya/'])->assertSessionHas('success');
        $this->assertSame('ali.kaya', SocialAccount::where('user_id', $w->id)->value('handle'));
        $other = $this->makeUser();
        $this->actingAs($other)->post('/profile/social', ['platform_id' => $c->taskType->platform_id, 'handle' => '@ali.kaya'])->assertSessionHas('error');
        $cl = app(TaskService::class)->claim($w, $c->fresh());
        $this->assertSame('ali.kaya', $cl->account_handle);
    }

    public function test_wheel_keys_and_lottery(): void
    {
        Settings::set(['feature_wheel' => '1', 'feature_lottery' => '1', 'wheel_tasks_per_key' => '2', 'lottery_prize' => '50']);
        WheelSegment::query()->update(['is_active' => false]);
        WheelSegment::create(['label' => 'Bilet', 'type' => 'ticket', 'amount' => 3, 'weight' => 1]);
        $u = $this->makeUser();
        $this->actingAs($u)->postJson('/wheel/spin')->assertStatus(422); // anahtar yok
        $this->doTasks($u, 3);
        $this->assertSame(1, $u->fresh()->wheel_keys);
        $this->actingAs($u->fresh())->postJson('/wheel/spin')->assertOk()->assertJsonPath('type', 'ticket');
        $this->assertSame(0, $u->fresh()->wheel_keys);
        $this->get('/wheel')->assertOk();

        $draw = LotteryDraw::where('status', 'open')->first();
        $this->assertSame(3, $draw->tickets_total);
        $draw->update(['draw_at' => now()->subMinute()]);
        $before = (float) $u->fresh()->earn_balance;
        app(CommunityService::class)->runDraws();
        $this->assertSame($u->id, $draw->fresh()->winner_id);
        $this->assertEqualsWithDelta($before + 50, (float) $u->fresh()->earn_balance, 0.001);
        $this->assertSame(1, LotteryDraw::where('status', 'open')->count()); // sıradaki çekiliş açıldı
    }

    public function test_castle_race_and_boss(): void
    {
        Settings::set(['castle_race_reward' => '2']);
        [$red, $blue] = Castle::orderBy('id')->take(2)->get()->all();
        $a = $this->makeUser();
        $b = $this->makeUser();
        $this->actingAs($a)->post('/town/castle', ['castle_id' => $red->id])->assertSessionHas('success');
        $this->actingAs($a)->post('/town/castle', ['castle_id' => $blue->id])->assertSessionHas('error'); // 7 gün dolmadı
        $this->actingAs($b)->post('/town/castle', ['castle_id' => $blue->id]);

        $this->travelTo(now()->subWeek());
        $boss = BossEvent::create(['name' => 'Ejder', 'hp' => 30, 'prize_pool' => 90, 'starts_at' => now()->subHour(), 'ends_at' => now()->addWeeks(2)]);
        $this->doTasks($a, 2);
        $this->doTasks($b, 1);
        $this->travelBack();
        $this->assertSame(30, $boss->fresh()->damage);
        $this->assertSame(20, $a->fresh()->town_coins);

        $svc = app(CommunityService::class);
        \App\Models\CastleResult::query()->delete(); // istekler sırasında ziyaret bakımı boş haftayı kapatmış olabilir
        $this->assertSame(1, $svc->settleCastleRace());
        $this->assertSame(0, $svc->settleCastleRace()); // ikinci kez ödemez
        $this->assertSame(1, \App\Models\LedgerEntry::where('user_id', $a->id)->where('amount', 2)->where('type', 'bonus')->count());

        $svc->settleBosses();
        $this->assertSame('won', $boss->fresh()->status);
        $this->assertEquals(60, BossHit::where('user_id', $a->id)->value('reward'));
        $this->assertEquals(30, BossHit::where('user_id', $b->id)->value('reward'));

        // market
        $pet = TownItem::orderBy('price')->first();
        $a->forceFill(['town_coins' => $pet->price])->save();
        $this->actingAs($a->fresh())->post("/town/buy/{$pet->id}")->assertSessionHas('success');
        $this->assertSame(0, $a->fresh()->town_coins);
        $this->assertStringContainsString($pet->emoji, $a->fresh()->displayName());
    }

    public function test_admin_pages_and_pwa(): void
    {
        $admin = $this->admin();
        foreach (['general', 'chat', 'badges', 'wheel', 'town'] as $tab) {
            $this->actingAs($admin)->get('/admin/community?tab='.$tab)->assertOk();
        }
        $s = Settings::all();
        $this->post('/admin/community/settings', array_merge(array_diff_key($s, ['feature_chat' => 1]), ['feature_wheel' => '1']))->assertSessionHas('success');
        $this->assertSame('1', setting('feature_wheel'));
        $this->assertSame('0', setting('feature_chat')); // formda gönderilmeyen kapanır

        $this->get('/manifest.webmanifest')->assertOk()->assertJsonPath('display', 'standalone');
        $this->get('/service-worker')->assertOk();
    }

    public function test_home_page_is_live(): void
    {
        // Gerçek sunucudaki gibi dosya önbelleği: önbelleğe nesne yazılırsa ikinci istekte hata verir
        config(['cache.default' => 'file']);
        Cache::flush();
        // Boş site: küçük sayılar gizlenir, avantaj kartları görünür
        $this->get('/')->assertOk()->assertDontSee('data-count="', false)->assertSee(__('Hiç bitmeyen kazanç'));

        $c = $this->campaign();
        $w = $this->makeUser(['username' => 'kazanci']);
        $this->doTasks($w, 1);
        Cache::flush();
        $r = $this->get('/')->assertOk();
        $r->assertSee('ticker-track', false)->assertSee(__('Seni bekleyen görevler'))
            ->assertSee($c->taskType->platform->name)->assertDontSee('https://x.test')
            ->assertSee('ka*****')->assertSee(__('Bu haftanın liderleri'));
        $this->get('/')->assertOk()->assertSee('ka*****'); // önbellekten
        $this->get('/live-feed')->assertOk();

        Settings::set(['home_stats_mode' => 'show', 'home_ticker' => '0', 'home_rotating_words' => "Birinci\nİkinci"]);
        Cache::flush();
        $this->get('/')->assertSee('data-count="', false)->assertDontSee('ticker-track', false)->assertSee('Birinci');
    }

    public function test_public_pages_contact_and_how(): void
    {
        $this->campaign();
        foreach (['/', '/nasil-calisir', '/contact', '/login', '/register', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/')->assertSee('id="anketler"', false)->assertSee('id="hesapla"', false)->assertSee(__('Örnek ön izleme'));
        $this->get('/nasil-calisir')->assertSee(__('Dört adımda kazancına ulaş'))->assertSee('timeline', false);

        // İletişim: kayıt, bot tuzağı, yönetici listesi
        $this->post('/contact', ['name' => 'Ali', 'email' => 'ali@t.test', 'topic' => 'advertiser', 'subject' => 'Reklam', 'message' => 'Görev vermek istiyorum.'])->assertSessionHas('success');
        $this->post('/contact', ['name' => 'Bot', 'email' => 'b@t.test', 'topic' => 'general', 'subject' => 'x', 'message' => 'spam spam spam', 'website' => 'http://spam'])->assertSessionHas('success');
        $this->assertSame(1, \App\Models\ContactMessage::count());
        $m = \App\Models\ContactMessage::first();
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/contact')->assertOk()->assertSee('ali@t.test');
        $this->post('/admin/contact/'.$m->id.'/read')->assertRedirect();
        $this->assertNotNull($m->fresh()->read_at);

        // Örnekler panelden
        Settings::set(['home_offer_samples' => "survey | Özel anket | 9 dk | 12 TL\ngame | Eski oyun satırı | 2 gün | 99 TL\nhatalı satır"]);
        auth()->logout();
        $this->get('/')->assertSee("Özel anket")->assertDontSee("Eski oyun satırı")->assertDontSee("hatalı satır");
    }
}
