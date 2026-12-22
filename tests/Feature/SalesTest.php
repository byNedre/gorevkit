<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LicenseService;
use App\Services\UpdateService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SalesTest extends TestCase
{
    use RefreshDatabase;

    protected string $secret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Settings::flush();
        $kp = sodium_crypto_sign_keypair();
        $this->secret = sodium_crypto_sign_secretkey($kp);
        config(['license.server' => 'https://lisans.example', 'license.public_key' => base64_encode(sodium_crypto_sign_publickey($kp)), 'app.url' => 'https://site.example']);
    }

    protected function signed(array $data, ?string $secret = null): array
    {
        $json = json_encode($data + ['ts' => time()]);

        return ['data' => base64_encode($json), 'sig' => base64_encode(sodium_crypto_sign_detached($json, $secret ?? $this->secret))];
    }

    protected function admin(): User
    {
        $u = User::create(['name' => 'Admin', 'username' => 'admin', 'email' => 'a@t.test', 'password' => 'secret123']);
        $u->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();

        return $u;
    }

    public function test_valid_signed_license_is_accepted(): void
    {
        Http::fake(['lisans.example/*' => Http::response($this->signed(['valid' => true, 'key' => 'AAAA-BBBB', 'domain' => 'site.example', 'customer' => 'Ali']))]);
        $s = app(LicenseService::class)->check('AAAA-BBBB');
        $this->assertTrue($s['valid']);
        $this->assertSame('Ali', $s['customer']);
    }

    public function test_forged_signature_is_rejected_and_admin_sees_banner(): void
    {
        $other = sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair());
        Http::fake(['lisans.example/*' => Http::response($this->signed(['valid' => true, 'key' => 'AAAA-BBBB', 'domain' => 'site.example'], $other))]);
        $s = app(LicenseService::class)->check('AAAA-BBBB');
        $this->assertFalse($s['valid']);
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee(__('Lisans doğrulanamadı.'));
    }

    public function test_license_stays_valid_during_grace_period_when_server_is_down(): void
    {
        Http::fake(['lisans.example/*' => Http::response($this->signed(['valid' => true, 'key' => 'K', 'domain' => 'site.example']))]);
        app(LicenseService::class)->check('K');
        Http::fake(['lisans.example/*' => Http::response('down', 500)]);
        $this->assertTrue(app(LicenseService::class)->check()['valid']);

        $s = json_decode(setting('license_status'), true);
        $s['checked_at'] = now()->subDays(20)->toIso8601String();
        Settings::set(['license_status' => json_encode($s)]);
        $this->assertFalse(app(LicenseService::class)->status()['valid']);
    }

    public function test_update_extracts_files_and_keeps_protected_paths(): void
    {
        $target = sys_get_temp_dir().'/upd-'.uniqid();
        mkdir($target.'/storage', 0777, true);
        file_put_contents($target.'/.env', 'KEEP');
        $zipPath = $target.'.zip';
        $zip = new \ZipArchive;
        $zip->open($zipPath, \ZipArchive::CREATE);
        $zip->addFromString('gorev-script/VERSION', '9.9.9');
        $zip->addFromString('gorev-script/app/New.php', '<?php');
        $zip->addFromString('gorev-script/.env', 'OVERWRITE');
        $zip->addFromString('gorev-script/storage/x.txt', 'no');
        $zip->addFromString('gorev-script/../evil.txt', 'no');
        $zip->close();

        $n = app(UpdateService::class)->extract($zipPath, $target);
        $this->assertSame(2, $n);
        $this->assertSame('KEEP', file_get_contents($target.'/.env'));
        $this->assertFileExists($target.'/app/New.php');
        $this->assertFileDoesNotExist($target.'/storage/x.txt');
        $this->assertFileDoesNotExist(dirname($target).'/evil.txt');
    }

    public function test_update_rejects_wrong_checksum(): void
    {
        Http::fake(['dl.example/*' => Http::response('zipdata')]);
        $this->expectException(\RuntimeException::class);
        app(UpdateService::class)->install(['version' => '99.0.0', 'url' => 'https://dl.example/u.zip', 'sha256' => str_repeat('0', 64)]);
    }

    public function test_admin_can_upload_logo(): void
    {
        config(['license.server' => '']);
        $admin = $this->admin();
        $s = Settings::all();
        $this->actingAs($admin)->post('/admin/settings', array_merge($s, [
            'logo' => UploadedFile::fake()->image('logo.png', 200, 50),
        ]))->assertSessionHas('success');
        $path = setting('logo_path');
        $this->assertStringStartsWith('uploads/logo-', $path);
        $this->assertFileExists(public_path($path));
        $this->get('/admin')->assertSee($path);
        @unlink(public_path($path));
    }

    public function test_demo_mode_blocks_sensitive_actions_but_allows_tasks(): void
    {
        config(['app.demo' => true, 'license.server' => '']);
        $this->seed(\Database\Seeders\DemoSeeder::class);
        $this->get('/login')->assertSee(__('Demo hesaplarla tek tıkla gir'));
        $this->post('/login', ['email' => 'yonetici', 'password' => 'demo1234'])->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/settings', ['site_name' => 'Hacked'])->assertSessionHas('error', __('Demo sitede bu işlem kapalı.'));
        $this->assertNotSame('Hacked', setting('site_name'));

        $this->post('/logout');
        $this->post('/login', ['email' => 'uye', 'password' => 'demo1234']);
        $this->post('/profile/password', ['current_password' => 'demo1234', 'password' => 'x12345678', 'password_confirmation' => 'x12345678'])
            ->assertSessionHas('error');
        $this->get('/tasks')->assertOk();
    }
}
