<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\LicenseService;
use App\Services\UpdateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LicenseController extends Controller
{
    public function index(LicenseService $license)
    {
        return view('admin.license', [
            'status' => $license->status(),
            'configured' => $license->configured(),
            'version' => LicenseService::version(),
            'domain' => LicenseService::domain(),
            'release' => Cache::get('license_latest_release'),
            'requirements' => [
                'PHP 8.3+' => version_compare(PHP_VERSION, '8.3.0', '>='),
                'zip' => class_exists(\ZipArchive::class),
                'sodium' => function_exists('sodium_crypto_sign_verify_detached'),
                __('Dosyalar yazılabilir') => is_writable(base_path('app')) && is_writable(base_path('resources')),
            ],
        ]);
    }

    public function save(Request $request, LicenseService $license)
    {
        $data = $request->validate(['license_key' => ['required', 'string', 'max:64']]);
        $s = $license->check(trim($data['license_key']));
        AuditLog::record('license.check', null, ['valid' => $s['valid']]);

        return back()->with($s['valid'] ? 'success' : 'error', $s['valid'] ? __('Lisans doğrulandı.') : ($s['message'] ?? $s['last_error'] ?? __('Lisans doğrulanamadı.')));
    }

    public function checkUpdate(UpdateService $updates)
    {
        try {
            $r = $updates->latest();
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
        if (empty($r['version'])) {
            return back()->with('error', $r['message'] ?? __('Güncelleme bilgisi alınamadı.'));
        }
        Cache::put('license_latest_release', $r, 3600);

        return back()->with('success', version_compare($r['version'], LicenseService::version(), '>')
            ? __('Yeni sürüm var: :v', ['v' => $r['version']])
            : __('En güncel sürümü kullanıyorsunuz.'));
    }

    public function install(UpdateService $updates)
    {
        $release = Cache::get('license_latest_release');
        if (! $release) {
            return back()->with('error', __('Önce güncellemeleri kontrol edin.'));
        }
        @set_time_limit(600);
        try {
            $v = $updates->install($release);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', $e->getMessage());
        }
        Cache::forget('license_latest_release');
        AuditLog::record('update.install', null, ['version' => $v]);

        return back()->with('success', __(':v sürümü kuruldu. Eski dosyaların yedeği storage/app/updates klasöründe.', ['v' => $v]));
    }
}
