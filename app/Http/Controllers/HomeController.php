<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\Campaign;
use App\Models\LedgerEntry;
use App\Models\OfferwallNetwork;
use App\Models\Platform;
use App\Models\TaskClaim;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\CommunityService;
use App\Services\RewardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function index(CommunityService $community, RewardService $rewards)
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }
        $stats = cache()->remember('home_stats', 600, fn () => [
            'users' => User::count(),
            'paid' => (float) LedgerEntry::whereIn('type', ['task_reward', 'offerwall', 'referral'])->sum('amount'),
            'tasks' => TaskClaim::where('status', 'approved')->count(),
            'active' => Campaign::where('status', 'active')->count(),
        ]);
        $platforms = Platform::where('is_active', true)->orderBy('sort')->get();

        // Açık görev vitrini: gerçek, yayındaki kampanyalar (bağlantı ve başlık gösterilmez)
        // Önbellekte yalnız kimlikler tutulur (Laravel 13 önbellekte model nesnesine izin vermez)
        $ids = cache()->remember('home_open_task_ids', 120, fn () => Campaign::where('status', 'active')
            ->whereColumn('completed_count', '<', 'quantity')->orderByDesc('worker_reward')->limit(8)->pluck('id')->all());
        $openTasks = Campaign::with('taskType.platform')->whereIn('id', $ids)->orderByDesc('worker_reward')->get()
            ->filter(fn ($c) => $c->status === 'active' && $c->taskType && $c->taskType->platform && $c->remaining() > 0)->values();
        $openSlots = (int) $openTasks->sum(fn ($c) => $c->remaining());

        $feed = $community->liveFeed(12);

        // Yeni sitede küçük sayılar "boş site" hissi verir: otomatik modda eşik altındakiler gizlenir
        $mode = setting('home_stats_mode', 'auto');
        $min = ['users' => 100, 'paid' => 1000, 'tasks' => 100, 'active' => 5];
        $statCards = collect([
            ['users', __('Üye'), 'bi-people', $stats['users'], false],
            ['paid', __('Ödenen kazanç'), 'bi-cash-coin', $stats['paid'], true],
            ['tasks', __('Tamamlanan görev'), 'bi-check2-circle', $stats['tasks'], false],
            ['active', __('Aktif kampanya'), 'bi-megaphone', $stats['active'], false],
        ])->filter(fn ($r) => $mode === 'show' || ($mode === 'auto' && $r[3] >= $min[$r[0]]))->values();
        if ($mode === 'auto' && $statCards->count() < 2) {
            $statCards = collect(); // tek başına bir sayı boş görünür: avantaj kartları gösterilir
        }

        $methods = Withdrawal::enabledMethods();
        $minWithdraw = collect(array_keys($methods))->reject(fn ($k) => $k === 'ad_balance')
            ->map(fn ($k) => (float) setting("wd_{$k}_min"))->min();

        $top = [];
        if (setting('home_show_leaders', '1') === '1') {
            $mask = fn (string $n) => mb_substr($n, 0, 2).str_repeat('*', max(2, min(5, mb_strlen($n) - 2)));
            $top = collect($rewards->leaderboard(now(), 5))
                ->map(fn ($r) => ['name' => $mask($r['user']->username), 'score' => $r['score'], 'crown' => $r['user']->hasCrown()])->all();
        }

        // Kayan bant: gerçek kazançlar + açık görevler + çekim yöntemleri
        $ticker = [];
        if (setting('home_ticker', '1') === '1') {
            foreach ($feed as $f) {
                $ticker[] = ['icon' => 'bi-lightning-charge-fill', 'text' => $f['user'].' '.$f['text'], 'amount' => '+'.money($f['amount'])];
            }
            foreach ($openTasks as $c) {
                $ticker[] = ['icon' => $c->taskType->platform->icon ?: 'bi-globe', 'text' => __('Yeni görev').': '.$c->taskType->platform->name.' · '.$c->taskType->name, 'amount' => '+'.money($c->worker_reward)];
            }
            $labels = $this->methodLabels();
            foreach ($methods as $k => $m) {
                $ticker[] = ['icon' => $m['icon'], 'text' => $k === 'ad_balance'
                    ? __('Kazancını reklam bakiyesine aktar, %:p bonus al', ['p' => (float) setting('wd_ad_balance_bonus')])
                    : __(':m ile çekim', ['m' => $labels[$k]]), 'amount' => $k === 'ad_balance' ? '' : __('en az :a', ['a' => money(setting("wd_{$k}_min"))])];
            }
        }

        // Değişen başlık: açık görev türleri + kazanç yolları
        $words = array_values(array_filter(array_map('trim', explode("\n", (string) setting('home_rotating_words')))));
        if (! $words) {
            $words = $openTasks->map(function ($c) {
                $p = $c->taskType->platform->name;
                $t = $c->taskType->name;

                return mb_stripos($t, $p) === 0 ? $t : $p.' '.mb_strtolower($t);
            })->unique()->take(4)->values()->all();
            $words[] = __('anketler');
            $words[] = __('günlük ödüller');
            if (CommunityService::on('town')) {
                $words[] = __('şato yarışı');
            }
        }

        $networks = OfferwallNetwork::where('is_active', true)->orderBy('sort')->pluck('name')->all();
        $samples = setting('home_offer_samples_show', '1') === '1' ? self::offerSamples() : [];
        $avgTask = (float) (Campaign::where('status', 'active')->avg('worker_reward') ?: setting('calc_task_reward', 0.75));
        $calc = ['task' => round($avgTask, 2), 'survey' => (float) setting('calc_survey_reward', 6)];

        return view('home', compact('stats', 'platforms', 'openTasks', 'openSlots', 'feed', 'statCards', 'methods', 'minWithdraw', 'top', 'ticker', 'words', 'networks', 'samples', 'calc'));
    }

    /**
     * Ana sayfadaki örnek anket ön izlemeleri. Panelden her satıra "tür | başlık | süre | ödül" yazılır.
     * Bunlar örnektir; gerçek teklifler offerwall ağlarından üye girişinden sonra gelir.
     */
    public static function offerSamples(): array
    {
        $raw = trim((string) setting('home_offer_samples'));
        $lines = $raw !== '' ? preg_split('/\R/', $raw) : [
            'survey | '.__('Alışveriş alışkanlıkları anketi').' | '.__(':n dk', ['n' => 12]).' | '.money(6).' – '.money(15),
            'survey | '.__('Kısa marka bilinirliği anketi').' | '.__(':n dk', ['n' => 4]).' | '.money(2).' – '.money(5),
            'survey | '.__('Teknoloji ürünleri kullanım anketi').' | '.__(':n dk', ['n' => 8]).' | '.money(4).' – '.money(10),
            'survey | '.__('Gıda ve içecek tercihleri anketi').' | '.__(':n dk', ['n' => 15]).' | '.money(8).' – '.money(18),
            'survey | '.__('Otomobil sahipleri anketi').' | '.__(':n dk', ['n' => 20]).' | '.money(10).' – '.money(25),
        ];
        $out = [];
        foreach ($lines as $line) {
            $p = array_map('trim', explode('|', $line));
            if (count($p) >= 4 && $p[0] === 'survey') {
                $out[] = ['type' => $p[0], 'title' => $p[1], 'time' => $p[2], 'reward' => $p[3]];
            }
        }

        return $out;
    }

    public static function methodLabels(): array
    {
        return ['bank' => __('Banka havalesi'), 'papara' => 'Papara', 'google_play' => __('Google Play kodu'), 'app_store' => __('App Store kodu'), 'steam' => __('Steam kodu'), 'playstation' => __('PlayStation kodu'), 'ad_balance' => __('Reklam bakiyesine aktarım')];
    }

    public function locale(Request $request, string $locale)
    {
        abort_unless(array_key_exists($locale, SetLocale::LOCALES), 404);
        $request->session()->put('locale', $locale);
        $request->user()?->forceFill(['locale' => $locale])->save();

        return back();
    }

    /** Kanıt görselleri herkese açık değildir; yalnız sahibi, görev veren ve yönetici görebilir. */
    public function proof(TaskClaim $claim)
    {
        $u = auth()->user();
        abort_unless($u && ($u->isAdmin() || $u->id === $claim->user_id || $u->id === $claim->campaign->user_id), 403);
        abort_unless($claim->proof_image && Storage::disk('local')->exists($claim->proof_image), 404);

        return Storage::disk('local')->response($claim->proof_image);
    }

    public function how()
    {
        return view('pages.how', ['methods' => Withdrawal::enabledMethods()]);
    }

    public function page(string $page)
    {
        abort_unless(in_array($page, ['terms', 'privacy', 'faq']), 404);

        return view('pages.static', ['page' => $page, 'content' => setting('page_'.$page, '')]);
    }

    /** Ana ekrana eklenebilir uygulama (PWA) tanımı; site adı, renk ve simge panelden gelir. */
    public function manifest()
    {
        $icon = setting('pwa_icon_path');

        return response()->json([
            'name' => setting('site_name'),
            'short_name' => mb_substr((string) setting('site_name'), 0, 12),
            'description' => setting('site_tagline') ?: __('Görev yap, kazan.'),
            'start_url' => route('dashboard'),
            'scope' => url('/').'/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => setting('primary_color', '#5b3df5'),
            'lang' => app()->getLocale(),
            'icons' => [
                ['src' => asset($icon ?: 'assets/img/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset($icon ?: 'assets/img/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json']);
    }

    /** Basit service worker: statik dosyaları önbelleğe alır, bağlantı yokken çevrimdışı sayfası gösterir. */
    public function serviceWorker()
    {
        abort_unless(setting('feature_pwa', '1') === '1' || setting('webpush_enabled') === '1', 404);
        $v = \App\Services\LicenseService::version();
        $offline = e(__('İnternet bağlantısı yok. Bağlantın gelince sayfayı yenile.'));
        $js = <<<JS
const CACHE = 'static-{$v}';
const ASSETS = ['/assets/css/bootstrap.min.css', '/assets/css/bootstrap-icons.min.css', '/assets/css/app.css', '/assets/js/bootstrap.bundle.min.js'];
self.addEventListener('install', e => { e.waitUntil(caches.open(CACHE).then(c => c.addAll(ASSETS)).catch(() => {})); self.skipWaiting(); });
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== CACHE).map(k => caches.delete(k))))); self.clients.claim(); });
self.addEventListener('fetch', e => {
    const r = e.request;
    if (r.method !== 'GET') return;
    const url = new URL(r.url);
    if (url.origin === location.origin && url.pathname.startsWith('/assets/')) {
        e.respondWith(caches.match(r).then(hit => hit || fetch(r).then(res => { const cp = res.clone(); caches.open(CACHE).then(c => c.put(r, cp)); return res; })));
        return;
    }
    if (r.mode === 'navigate') {
        e.respondWith(fetch(r).catch(() => new Response('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><body style="font-family:system-ui;padding:2rem;text-align:center"><h3>⚡</h3><p>{$offline}</p></body>', {headers: {'Content-Type': 'text/html; charset=utf-8'}})));
    }
});
self.addEventListener('push', e => {
    let d = {};
    try { d = e.data ? e.data.json() : {}; } catch (_) { d = {body: e.data ? e.data.text() : ''}; }
    e.waitUntil(self.registration.showNotification(d.title || '', {body: d.body || '', icon: d.icon, badge: d.icon, data: {url: d.url || '/'}}));
});
self.addEventListener('notificationclick', e => {
    e.notification.close();
    const target = (e.notification.data && e.notification.data.url) || '/';
    e.waitUntil(clients.matchAll({type: 'window', includeUncontrolled: true}).then(list => {
        for (const c of list) { if (c.url === target && 'focus' in c) return c.focus(); }
        return clients.openWindow(target);
    }));
});
JS;

        return response($js, 200, ['Content-Type' => 'application/javascript', 'Service-Worker-Allowed' => '/', 'Cache-Control' => 'no-cache']);
    }
}
