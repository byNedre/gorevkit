<?php

namespace Tests\Feature;

use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPushService;
use App\Support\Settings;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPushTest extends TestCase
{
    use RefreshDatabase;

    protected function fakeKeys(): array
    {
        $res = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $d = openssl_pkey_get_details($res)['ec'];
        $b64 = fn ($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');

        return ['p256dh' => $b64("\x04".str_pad($d['x'], 32, "\0", STR_PAD_LEFT).str_pad($d['y'], 32, "\0", STR_PAD_LEFT)), 'auth' => $b64(random_bytes(16))];
    }

    public function test_subscribe_send_and_expire(): void
    {
        $this->seed();
        config(['license.server' => '']);
        $admin = User::create(['name' => 'Admin', 'username' => 'adm', 'email' => 'adm@t.test', 'password' => 'secret123']);
        $admin->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();
        $this->actingAs($admin)->post('/admin/settings', array_merge($this->settingsPayload(), ['webpush_enabled' => '1']))->assertSessionHas('success');
        $this->assertNotEmpty(setting('vapid_public'));

        $u = User::create(['name' => 'A', 'username' => 'a', 'email' => 'a@t.test', 'password' => 'secret123']);
        $this->actingAs($u)->postJson('/push/subscribe', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/one', 'keys' => $this->fakeKeys()])->assertOk();
        $this->actingAs($u)->postJson('/push/subscribe', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/two', 'keys' => $this->fakeKeys()])->assertOk();
        $this->actingAs($u)->postJson('/push/subscribe', ['endpoint' => 'http://evil.test/x', 'keys' => $this->fakeKeys()])->assertStatus(422);
        $this->assertSame(2, PushSubscription::count());

        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(201), new Response(410)]));
        $stack->push(Middleware::history($history));
        $svc = app(WebPushService::class);
        $svc->http = new Client(['handler' => $stack]);
        $sent = $svc->sendToUser($u, 'Site', 'Görevin onaylandı');
        $this->assertSame(1, $sent);
        $this->assertSame(1, PushSubscription::count()); // 410 dönen cihaz silindi
        $this->assertCount(2, $history);
        $req = $history[0]['request'];
        $this->assertStringStartsWith('vapid t=', $req->getHeaderLine('Authorization'));
        $this->assertSame('aes128gcm', $req->getHeaderLine('Content-Encoding'));

        $this->get('/service-worker')->assertOk()->assertSee("addEventListener('push'", false);
    }

    public function test_disabled_does_nothing(): void
    {
        $this->seed();
        Settings::set(['webpush_enabled' => '0']);
        $u = User::create(['name' => 'A', 'username' => 'a', 'email' => 'a@t.test', 'password' => 'secret123']);
        $this->actingAs($u)->postJson('/push/subscribe', ['endpoint' => 'https://fcm.googleapis.com/x', 'keys' => $this->fakeKeys()])->assertNotFound();
        $this->assertSame(0, app(WebPushService::class)->sendToUser($u, 'a', 'b'));
    }

    protected function settingsPayload(): array
    {
        return Settings::all();
    }
}
