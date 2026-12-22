<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\OauthLink;
use App\Models\TaskType;
use App\Models\User;
use App\Services\AutoVerifyService;
use App\Services\CampaignService;
use App\Services\WalletService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AutoVerifyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Settings::set([
            'verify_youtube_enabled' => '1', 'google_client_id' => 'cid', 'google_client_secret' => 'csec', 'google_api_key' => 'k',
            'verify_telegram_enabled' => '1', 'telegram_bot_token' => '123:ABC', 'telegram_bot_username' => 'GorevBot',
            'fast_submit_seconds' => '0',
        ]);
    }

    protected function campaign(string $auto, string $url): Campaign
    {
        $adv = User::create(['name' => 'Adv', 'username' => 'adv', 'email' => 'adv@t.test', 'password' => 'secret123']);
        app(WalletService::class)->credit($adv, WalletService::AD, 500, 'deposit', 'test');
        $type = TaskType::where('auto_verify', $auto)->firstOrFail();

        return Campaign::create(['user_id' => $adv->id, 'task_type_id' => $type->id, 'title' => 'Test', 'target_url' => $url, 'quantity' => 10,
            'unit_price' => 2, 'worker_reward' => 1.5, 'budget_total' => 20, 'status' => 'active']);
    }

    protected function worker(): User
    {
        $u = User::create(['name' => 'W', 'username' => 'w', 'email' => 'w@t.test', 'password' => 'secret123']);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    public function test_url_parsing(): void
    {
        $this->assertSame('dQw4w9WgXcQ', AutoVerifyService::youtubeVideoId('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=1'));
        $this->assertSame('dQw4w9WgXcQ', AutoVerifyService::youtubeVideoId('https://youtu.be/dQw4w9WgXcQ'));
        $this->assertSame('dQw4w9WgXcQ', AutoVerifyService::youtubeVideoId('https://youtube.com/shorts/dQw4w9WgXcQ'));
        $this->assertSame('@kanalim', AutoVerifyService::telegramChat('https://t.me/kanalim'));
        $this->assertNull(AutoVerifyService::telegramChat('https://t.me/+AbCdEf123'));
        Http::fake(['www.googleapis.com/youtube/v3/channels*' => Http::response(['items' => [['id' => 'UCabcdefghijklmnopqrstuv']]])]);
        $this->assertSame('UCabcdefghijklmnopqrstuv', app(AutoVerifyService::class)->youtubeChannelId('https://www.youtube.com/@birkanal'));
    }

    public function test_youtube_subscribe_auto_approves(): void
    {
        $c = $this->campaign('youtube_subscribe', 'https://www.youtube.com/channel/UCabcdefghijklmnopqrstuv');
        $u = $this->worker();
        $this->actingAs($u)->post(route('tasks.claim', $c));
        $claim = \App\Models\TaskClaim::where('user_id', $u->id)->first();
        $this->get(route('my-tasks.show', $claim))->assertOk()->assertSee(__('YouTube hesabını bağla'));

        // hesap bağlı değil
        $this->post(route('my-tasks.verify', $claim))->assertSessionHas('error', __('Önce YouTube hesabını bağla.'));

        OauthLink::create(['user_id' => $u->id, 'provider' => 'google', 'provider_user_id' => 'UCworker', 'display_name' => 'Kanalım',
            'access_token' => 'AT', 'refresh_token' => 'RT', 'expires_at' => now()->addHour()]);
        Http::fake(['www.googleapis.com/youtube/v3/subscriptions*' => Http::sequence()->push(['items' => []])->push(['items' => [['id' => 'x']]])]);
        $this->post(route('my-tasks.verify', $claim))->assertSessionHas('error');
        $this->assertSame('reserved', $claim->fresh()->status);

        $this->post(route('my-tasks.verify', $claim))->assertRedirect(route('tasks.index'));
        $claim->refresh();
        $this->assertSame('approved', $claim->status);
        $this->assertTrue($claim->auto_verified);
        $this->assertEquals(1.5, (float) $u->fresh()->earn_balance);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'forChannelId=UCabcdefghijklmnopqrstuv') && $r->hasHeader('Authorization', 'Bearer AT'));
    }

    public function test_telegram_join_and_widget_link(): void
    {
        $c = $this->campaign('telegram_join', 'https://t.me/kanalim');
        $u = $this->worker();
        $this->actingAs($u)->post(route('tasks.claim', $c));
        $claim = \App\Models\TaskClaim::where('user_id', $u->id)->first();

        // Telegram giriş verisi (imzalı)
        $data = ['id' => '777', 'first_name' => 'Ali', 'username' => 'ali', 'auth_date' => (string) time()];
        ksort($data);
        $check = implode("\n", array_map(fn ($k, $v) => "$k=$v", array_keys($data), $data));
        $data['hash'] = hash_hmac('sha256', $check, hash('sha256', '123:ABC', true));
        $this->get(route('connect.telegram.callback', ['hash' => 'bad'] + $data))->assertSessionHas('error');
        $this->get(route('connect.telegram.callback', $data))->assertSessionHas('success');
        $this->assertSame('777', OauthLink::where('user_id', $u->id)->value('provider_user_id'));

        // Aynı Telegram hesabı başka üyeye bağlanamaz
        $other = User::create(['name' => 'O', 'username' => 'o', 'email' => 'o@t.test', 'password' => 'secret123']);
        $other->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($other)->get(route('connect.telegram.callback', $data))->assertSessionHas('error');

        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['status' => 'member']])]);
        $this->actingAs($u)->post(route('my-tasks.verify', $claim))->assertRedirect(route('tasks.index'));
        $this->assertSame('approved', $claim->fresh()->status);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'getChatMember') && str_contains($r->url(), 'chat_id=%40kanalim') && str_contains($r->url(), 'user_id=777'));
    }

    public function test_private_invite_falls_back_to_manual(): void
    {
        $c = $this->campaign('telegram_join', 'https://t.me/+AbCdEf123');
        $this->assertFalse(app(AutoVerifyService::class)->supports($c));
        $u = $this->worker();
        $this->actingAs($u)->get(route('tasks.index'))->assertOk()->assertDontSee(__('Anında onay'));
    }
}
