<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use App\Services\WalletService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountTest extends TestCase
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
        return User::create(['name' => 'A', 'username' => 'a'.uniqid(), 'email' => uniqid().'@t.test', 'password' => 'secret123']);
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $u = $this->makeUser();
        $this->post('/forgot-password', ['email' => $u->email])->assertSessionHas('success');
        $this->post('/forgot-password', ['email' => 'yok@t.test'])->assertSessionHas('success'); // hesabı açığa vurmaz
        $token = null;
        Notification::assertSentTo($u, ResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $this->get('/reset-password/'.$token.'?email='.$u->email)->assertOk();
        $this->post('/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'yenisifre1', 'password_confirmation' => 'yenisifre1'])
            ->assertRedirect('/login');
        $this->assertTrue(Hash::check('yenisifre1', $u->fresh()->password));
        $this->post('/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'baska1234', 'password_confirmation' => 'baska1234'])
            ->assertSessionHas('error'); // token tek kullanımlık
    }

    public function test_email_verification_required_when_enabled(): void
    {
        Notification::fake();
        Settings::set(['require_email_verification' => '1']);
        $this->post('/register', ['name' => 'Y', 'username' => 'yeni', 'email' => 'y@t.test', 'password' => 'secret123',
            'password_confirmation' => 'secret123', 'terms' => '1'])->assertRedirect('/email/verify');
        $u = User::where('username', 'yeni')->first();
        Notification::assertSentTo($u, VerifyEmailNotification::class);
        $this->actingAs($u)->get('/dashboard')->assertRedirect('/email/verify');

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $u->id, 'hash' => sha1($u->email)]);
        $this->actingAs($u)->get($url)->assertRedirect('/dashboard');
        $this->assertNotNull($u->fresh()->email_verified_at);
        $this->actingAs($u->fresh())->get('/dashboard')->assertOk();
    }

    public function test_phone_verification_and_withdraw_requirement(): void
    {
        Settings::set(['sms_provider' => 'log', 'require_phone_for_withdraw' => '1']);
        $u = $this->makeUser();
        app(WalletService::class)->credit($u, 'earn', 500, 'task_reward');
        $this->actingAs($u)->post('/wallet/withdraw', ['method' => 'papara', 'amount' => 150, 'full_name' => 'A', 'papara_no' => '1'])
            ->assertSessionHas('error');

        $this->actingAs($u)->post('/profile/phone/send', ['phone' => '0555 123 45 67'])->assertSessionHas('success');
        $code = Cache::get('phone_code:'.$u->id)['code'];
        $this->actingAs($u)->post('/profile/phone/verify', ['code' => '000000' === $code ? '111111' : '000000'])->assertSessionHas('error');
        $this->actingAs($u)->post('/profile/phone/verify', ['code' => $code])->assertSessionHas('success');
        $u->refresh();
        $this->assertEquals('5551234567', $u->phone);
        $this->assertNotNull($u->phone_verified_at);

        $this->actingAs($u)->post('/wallet/withdraw', ['method' => 'papara', 'amount' => 150, 'full_name' => 'A', 'papara_no' => '1'])
            ->assertSessionHas('success');

        // Aynı numara başka hesapta doğrulanamaz
        $other = $this->makeUser();
        $this->actingAs($other)->post('/profile/phone/send', ['phone' => '5551234567'])->assertSessionHas('error');
    }
}
