<?php

namespace App\Http\Middleware;

use App\Services\LicenseService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next)
    {
        $installing = $request->is('install', 'install/*');
        if (! is_installed() && ! $installing) {
            return redirect('/install');
        }
        if (is_installed() && $installing) {
            abort(404);
        }
        if (is_installed() && ! app()->runningUnitTests()) {
            $this->upgradeSchemaIfNeeded();
        }

        return $next($request);
    }

    /**
     * Yeni sürüm dosyaları elle yüklendiğinde (FTP / dosya yöneticisi)
     * veritabanı tablolarını ilk ziyarette günceller. Komut satırı gerekmez.
     */
    private function upgradeSchemaIfNeeded(): void
    {
        $marker = storage_path('app/schema_version');
        $version = LicenseService::version();
        if (is_file($marker) && trim((string) file_get_contents($marker)) === $version) {
            return;
        }
        $fp = @fopen(storage_path('app/schema.lock'), 'c');
        if (! $fp || ! flock($fp, LOCK_EX | LOCK_NB)) {
            return;
        }
        try {
            if (! is_file($marker) || trim((string) file_get_contents($marker)) !== $version) {
                Artisan::call('migrate', ['--force' => true]);
                try {
                    Artisan::call('view:clear');
                } catch (\Throwable) {
                }
                file_put_contents($marker, $version);
            }
        } catch (\Throwable $e) {
            Log::error('Otomatik veritabanı güncellemesi başarısız: '.$e->getMessage());
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }
}
