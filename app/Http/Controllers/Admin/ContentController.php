<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Models\Announcement;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function announcements()
    {
        return view('admin.announcements', ['items' => Announcement::latest()->get()]);
    }

    public function saveAnnouncement(Request $request, ?Announcement $announcement = null)
    {
        if ($request->boolean('delete') && $announcement?->exists) {
            $announcement->delete();

            return back()->with('success', __('Silindi.'));
        }
        $data = $request->validate([
            'title_tr' => ['required', 'string', 'max:190'],
            'title_en' => ['nullable', 'string', 'max:190'],
            'body_tr' => ['nullable', 'string', 'max:5000'],
            'body_en' => ['nullable', 'string', 'max:5000'],
            'audience' => ['required', 'in:all,worker,advertiser'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $announcement && $announcement->exists ? $announcement->update($data) : Announcement::create($data);

        return back()->with('success', __('Kaydedildi.'));
    }

    public function logs()
    {
        return view('admin.logs', ['logs' => AuditLog::with('user')->latest('id')->paginate(50)]);
    }

    /** Çeviri editörü: değişiklikler storage/app/lang altına yazılır, güncellemelerde kaybolmaz. */
    public function translations(Request $request)
    {
        $locale = $request->query('locale', 'en');
        abort_unless(array_key_exists($locale, SetLocale::LOCALES), 404);
        $keys = array_keys(self::base('en'));
        $base = self::base($locale);
        $over = self::overrides($locale);
        if ($s = $request->query('q')) {
            $keys = array_values(array_filter($keys, fn ($k) => stripos($k, $s) !== false || stripos($over[$k] ?? $base[$k] ?? '', $s) !== false));
        }

        return view('admin.translations', [
            'locale' => $locale, 'locales' => SetLocale::LOCALES, 'keys' => $keys, 'base' => $base, 'over' => $over,
        ]);
    }

    public function saveTranslations(Request $request)
    {
        $locale = $request->input('locale');
        abort_unless(array_key_exists($locale, SetLocale::LOCALES), 404);
        $over = self::overrides($locale);
        $base = self::base($locale);
        foreach ((array) $request->input('t', []) as $hash => $pair) {
            $key = $pair['k'] ?? null;
            $val = trim((string) ($pair['v'] ?? ''));
            if ($key === null) {
                continue;
            }
            $default = $base[$key] ?? $key;
            if ($val === '' || $val === $default) {
                unset($over[$key]);
            } else {
                $over[$key] = $val;
            }
        }
        $dir = storage_path('app/lang');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents("$dir/$locale.json", json_encode($over, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        AuditLog::record('translations.update', null, ['locale' => $locale, 'count' => count($over)]);

        return back()->with('success', __('Çeviriler kaydedildi.'));
    }

    protected static function base(string $locale): array
    {
        $f = lang_path("$locale.json");

        return file_exists($f) ? (json_decode(file_get_contents($f), true) ?: []) : [];
    }

    protected static function overrides(string $locale): array
    {
        $f = storage_path("app/lang/$locale.json");

        return file_exists($f) ? (json_decode(file_get_contents($f), true) ?: []) : [];
    }
}
