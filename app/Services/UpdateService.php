<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use ZipArchive;

/**
 * Panelden tek tıkla güncelleme: lisans sunucusundan son sürümü indirir, SHA-256 ile doğrular,
 * değişecek klasörlerin yedeğini alır, dosyaları açar (.env, storage ve yüklemeler korunur), tabloları günceller.
 */
class UpdateService
{
    public const PROTECTED = ['.env', '.htaccess', 'storage/', 'public/uploads/', 'bootstrap/cache/'];

    public const BACKUP_DIRS = ['app', 'bootstrap/app.php', 'config', 'database', 'lang', 'public/assets', 'resources', 'routes', 'VERSION', 'composer.json'];

    public function __construct(protected LicenseService $license) {}

    public function latest(): array
    {
        return $this->license->call('api/update', ['key' => setting('license_key'), 'domain' => LicenseService::domain(), 'version' => LicenseService::version()]);
    }

    public function install(array $release): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException(__('Sunucuda PHP zip eklentisi yok.'));
        }
        if (version_compare($release['version'] ?? '0', LicenseService::version(), '<=')) {
            throw new RuntimeException(__('Zaten en güncel sürümdesiniz.'));
        }
        $dir = storage_path('app/updates');
        @mkdir($dir, 0755, true);
        $zipPath = $dir.'/update-'.$release['version'].'.zip';
        $r = Http::timeout(300)->sink($zipPath)->get($release['url']);
        if (! $r->successful() || ! hash_equals((string) $release['sha256'], hash_file('sha256', $zipPath))) {
            @unlink($zipPath);
            throw new RuntimeException(__('Güncelleme dosyası indirilemedi veya doğrulanamadı.'));
        }

        $this->backup($dir.'/backup-'.LicenseService::version().'-'.date('YmdHis').'.zip');
        $this->extract($zipPath, base_path());
        @unlink($zipPath);

        Artisan::call('migrate', ['--force' => true]);
        try {
            Artisan::call('optimize:clear');
        } catch (\Throwable) {
        }

        return $release['version'];
    }

    public function backup(string $target): void
    {
        $zip = new ZipArchive;
        $zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach (self::BACKUP_DIRS as $rel) {
            $path = base_path($rel);
            if (is_file($path)) {
                $zip->addFile($path, $rel);
            } elseif (is_dir($path)) {
                $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
                foreach ($it as $f) {
                    $zip->addFile($f->getPathname(), ltrim(str_replace(base_path(), '', $f->getPathname()), '/'));
                }
            }
        }
        $zip->close();
    }

    /** Zip içindeki ilk klasör adını atarak dosyaları hedefe açar; korunan yollar atlanır. */
    public function extract(string $zipPath, string $target): int
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException(__('Güncelleme dosyası açılamadı.'));
        }
        $count = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            $rel = preg_replace('#^[^/]+/#', '', $name, 1);
            if ($rel === '' || str_ends_with($rel, '/') || str_contains($rel, '..')) {
                continue;
            }
            foreach (self::PROTECTED as $p) {
                if ($rel === rtrim($p, '/') || (str_ends_with($p, '/') && str_starts_with($rel, $p))) {
                    continue 2;
                }
            }
            $dest = $target.'/'.$rel;
            @mkdir(dirname($dest), 0755, true);
            file_put_contents($dest, $zip->getFromIndex($i));
            $count++;
        }
        $zip->close();

        return $count;
    }
}
