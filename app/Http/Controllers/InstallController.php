<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tarayıcıdan kurulum sihirbazı. Komut satırı, Composer veya SSH gerekmez.
 */
class InstallController extends Controller
{
    public const MIN_PHP = '8.3.0';

    public const EXTENSIONS = ['pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo', 'curl'];

    public function requirements(): array
    {
        $checks = [];
        $checks['PHP >= '.self::MIN_PHP] = version_compare(PHP_VERSION, self::MIN_PHP, '>=');
        foreach (self::EXTENSIONS as $ext) {
            $checks["PHP $ext"] = extension_loaded($ext);
        }
        foreach (['storage', 'storage/app', 'storage/framework', 'storage/logs', 'bootstrap/cache'] as $dir) {
            $checks["$dir yazılabilir"] = is_writable(base_path($dir));
        }
        $checks['.env yazılabilir'] = file_exists(base_path('.env')) ? is_writable(base_path('.env')) : is_writable(base_path());

        return $checks;
    }

    public function show()
    {
        $checks = $this->requirements();

        return view('install', [
            'checks' => $checks,
            'ok' => ! in_array(false, $checks, true),
            'locales' => SetLocale::LOCALES,
        ]);
    }

    public function install(Request $request)
    {
        if (in_array(false, $this->requirements(), true)) {
            return back()->with('error', 'Sunucu gereksinimleri karşılanmıyor.');
        }
        $data = $request->validate([
            'db_host' => ['required', 'string'],
            'db_port' => ['required', 'integer'],
            'db_database' => ['required', 'string'],
            'db_username' => ['required', 'string'],
            'db_password' => ['nullable', 'string'],
            'site_name' => ['required', 'string', 'max:64'],
            'site_url' => ['required', 'url'],
            'default_locale' => ['required', 'in:'.implode(',', array_keys(SetLocale::LOCALES))],
            'currency' => ['required', 'string', 'max:8'],
            'license_key' => ['nullable', 'string', 'max:64'],
            'admin_name' => ['required', 'string', 'max:100'],
            'admin_username' => ['required', 'alpha_dash', 'min:3', 'max:32'],
            'admin_email' => ['required', 'email'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'demo_data' => ['nullable', 'boolean'],
        ]);

        // 1) Veritabanı bağlantısını dene
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => $data['db_host'],
            'database.connections.mysql.port' => $data['db_port'],
            'database.connections.mysql.database' => $data['db_database'],
            'database.connections.mysql.username' => $data['db_username'],
            'database.connections.mysql.password' => $data['db_password'] ?? '',
        ]);
        DB::purge('mysql');
        try {
            DB::connection('mysql')->getPdo();
        } catch (\Throwable $e) {
            return back()->withInput($request->except('db_password', 'admin_password', 'admin_password_confirmation'))
                ->with('error', 'Veritabanına bağlanılamadı: '.$e->getMessage());
        }

        // 2) .env dosyasını yaz
        $this->writeEnv([
            'APP_NAME' => $data['site_name'],
            'APP_URL' => rtrim($data['site_url'], '/'),
            'APP_LOCALE' => $data['default_locale'],
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $data['db_host'],
            'DB_PORT' => (string) $data['db_port'],
            'DB_DATABASE' => $data['db_database'],
            'DB_USERNAME' => $data['db_username'],
            'DB_PASSWORD' => $data['db_password'] ?? '',
        ]);

        // 3) Tabloları oluştur ve varsayılan verileri yükle
        try {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);
            if (! empty($data['demo_data'])) {
                Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DemoSeeder', '--force' => true]);
            }
        } catch (\Throwable $e) {
            return back()->withInput($request->except('db_password', 'admin_password', 'admin_password_confirmation'))
                ->with('error', 'Tablolar oluşturulamadı: '.$e->getMessage());
        }

        // Demo verisindeki bir hesapla aynı kullanıcı adı/e-posta seçildiyse o hesap yöneticiye dönüştürülür
        $admin = User::where('email', $data['admin_email'])->first()
            ?? User::where('username', $data['admin_username'])->first() ?? new User;
        User::where('id', '!=', $admin->id ?? 0)->where(fn ($q) => $q->where('username', $data['admin_username'])->orWhere('email', $data['admin_email']))
            ->get()->each(fn ($u) => $u->forceFill(['username' => $u->username.'_'.Str::lower(Str::random(4)), 'email' => 'x'.Str::lower(Str::random(6)).'.'.$u->email])->save());
        $admin->fill([
            'name' => $data['admin_name'], 'username' => $data['admin_username'], 'email' => $data['admin_email'],
            'password' => $data['admin_password'], 'register_ip' => $request->ip(), 'locale' => $data['default_locale'],
        ]);
        $admin->role = 'admin';
        $admin->email_verified_at = now();
        $admin->save();

        Settings::set([
            'site_name' => $data['site_name'],
            'default_locale' => $data['default_locale'],
            'currency' => $data['currency'],
            'cron_token' => Str::random(32),
        ]);

        if (! empty($data['license_key'])) {
            try {
                app(\App\Services\LicenseService::class)->check(trim($data['license_key']));
            } catch (\Throwable) {
            }
        }

        file_put_contents(storage_path('app/installed.lock'), now()->toDateTimeString());
        try {
            Artisan::call('optimize:clear');
        } catch (\Throwable) {
        }

        return redirect('/login')->with('success', 'Kurulum tamamlandı. Yönetici hesabınızla giriş yapın.');
    }

    protected function writeEnv(array $values): void
    {
        $path = base_path('.env');
        $env = file_exists($path) ? file_get_contents($path) : file_get_contents(base_path('.env.example'));
        foreach ($values as $key => $value) {
            $escaped = preg_match('/[\s#"\'$\\\\]/', $value) || $value === ''
                ? '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"'
                : $value;
            $line = $key.'='.$escaped;
            if (preg_match("/^{$key}=.*$/m", $env)) {
                $env = preg_replace("/^{$key}=.*$/m", str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $env);
            } else {
                $env .= "\n".$line;
            }
        }
        if (! preg_match('/^APP_KEY=base64:.+$/m', $env)) {
            $key = 'APP_KEY=base64:'.base64_encode(random_bytes(32));
            $env = preg_match('/^APP_KEY=.*$/m', $env) ? preg_replace('/^APP_KEY=.*$/m', $key, $env) : $env."\n".$key;
        }
        file_put_contents($path, $env);
    }
}
