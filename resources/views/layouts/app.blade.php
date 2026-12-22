@php
    $route = request()->route()?->getName() ?? '';
    $area = str_starts_with($route, 'admin.') ? 'admin' : (str_starts_with($route, 'advertiser.') ? 'advertiser' : 'worker');
    $u = auth()->user();
    $menus = [
        'worker' => [
            ['__', __('Kazan')],
            [__('Ana sayfa'), 'bi-house-door-fill', 'dashboard', 'dashboard'],
            [__('Anketler'), 'bi-ui-checks', 'offers', 'offers'],
            [__('Görevler'), 'bi-lightning-charge-fill', 'tasks.index', 'tasks.*'],
            [__('Görevlerim'), 'bi-clipboard-check-fill', 'my-tasks.index', 'my-tasks.*'],
            ['__', __('Ödüller ve eğlence')],
            [__('Günlük Ödüller'), 'bi-gift-fill', 'rewards', 'rewards'],
            [__('Liderlik Tablosu'), 'bi-trophy-fill', 'leaderboard', 'leaderboard'],
            [__('Ekipler ve Sohbet'), 'bi-chat-dots-fill', 'chat', 'chat*', 'chat'],
            [__('Şans Çarkı'), 'bi-bullseye', 'wheel', 'wheel', 'wheel'],
            [__('Şato'), 'bi-bricks', 'town', 'town', 'town'],
            [__('Rozetler'), 'bi-award-fill', 'badges', 'badges', 'badges'],
            ['__', __('Hesabım')],
            [__('Cüzdan ve Çekim'), 'bi-wallet-fill', 'wallet', 'wallet'],
            [__('Arkadaşını Davet Et'), 'bi-people-fill', 'referrals', 'referrals'],
            [__('Destek'), 'bi-life-preserver', 'support.index', 'support.*'],
            [__('Profil'), 'bi-person-circle', 'profile', 'profile'],
        ],
        'advertiser' => [
            [__('Özet'), 'bi-speedometer2', 'advertiser.dashboard', 'advertiser.dashboard'],
            [__('Yeni Kampanya'), 'bi-plus-circle', 'advertiser.campaigns.create', 'advertiser.campaigns.create'],
            [__('Kampanyalarım'), 'bi-megaphone', 'advertiser.campaigns.index', 'advertiser.campaigns.index|advertiser.campaigns.show'],
            [__('Bakiye Yükle'), 'bi-credit-card', 'advertiser.balance', 'advertiser.balance'],
            [__('Destek'), 'bi-life-preserver', 'support.index', 'support.*'],
        ],
        'admin' => [
            [__('Genel Bakış'), 'bi-speedometer2', 'admin.dashboard', 'admin.dashboard'],
            [__('Kullanıcılar'), 'bi-people', 'admin.users.index', 'admin.users.*'],
            [__('Kampanyalar'), 'bi-megaphone', 'admin.campaigns.index', 'admin.campaigns.*'],
            [__('Kanıt Denetimi'), 'bi-image', 'admin.claims.index', 'admin.claims.*'],
            [__('Güvenlik'), 'bi-shield-exclamation', 'admin.fraud', 'admin.fraud'],
            [__('Destek Biletleri'), 'bi-life-preserver', 'admin.tickets.index', 'admin.tickets.*'],
            [__('İletişim Mesajları'), 'bi-envelope', 'admin.contact.index', 'admin.contact.*'],
            [__('Çekim Talepleri'), 'bi-cash-stack', 'admin.withdrawals.index', 'admin.withdrawals.*'],
            [__('Bakiye Yüklemeleri'), 'bi-bank', 'admin.deposits.index', 'admin.deposits.*'],
            [__('Hesap Defteri'), 'bi-journal-text', 'admin.ledger', 'admin.ledger'],
            [__('Platform ve Görev Türleri'), 'bi-grid', 'admin.catalog', 'admin.catalog'],
            [__('Offerwall Ağları'), 'bi-controller', 'admin.offerwalls', 'admin.offerwalls'],
            [__('Ödüller ve Seri'), 'bi-gift', 'admin.rewards', 'admin.rewards'],
            [__('Duyurular'), 'bi-bell', 'admin.announcements', 'admin.announcements'],
            [__('Çeviriler'), 'bi-translate', 'admin.translations', 'admin.translations'],
            [__('Site Ayarları'), 'bi-gear', 'admin.settings', 'admin.settings'],
            [__('Topluluk ve Oyunlar'), 'bi-people', 'admin.community', 'admin.community*'],
            [__('İşlem Kayıtları'), 'bi-shield-check', 'admin.logs', 'admin.logs'],
            [__('Lisans ve Güncellemeler'), 'bi-key', 'admin.license', 'admin.license'],
        ],
    ];
    // Ücretsiz dağıtımda lisans sunucusu yoksa lisans menüsü gizlenir
    if (! config('license.server')) {
        $menus['admin'] = array_values(array_filter($menus['admin'], fn ($i) => ($i[2] ?? null) !== 'admin.license'));
    }
    // Menü simgelerinin renkleri (rota adına göre)
    $iconColors = ['dashboard' => '#6d5dfc', 'tasks.index' => '#f59e0b', 'my-tasks.index' => '#10b981', 'offers' => '#ec4899', 'rewards' => '#f97316',
        'leaderboard' => '#eab308', 'chat' => '#06b6d4', 'wheel' => '#ef4444', 'town' => '#8b5cf6', 'badges' => '#14b8a6', 'wallet' => '#22c55e',
        'referrals' => '#3b82f6', 'support.index' => '#64748b', 'profile' => '#a855f7'];
    $isActive = function ($pattern) {
        foreach (explode('|', $pattern) as $p) { if (request()->routeIs($p)) return true; }
        return false;
    };
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head')</head>
<body>
<aside class="sidebar p-3" id="sidebar">
    <div class="d-flex align-items-center justify-content-between mb-3 px-2">
        <a href="{{ route('home') }}" class="brand">@include('partials.brand')</a>
        <button class="btn btn-sm d-lg-none" onclick="document.getElementById('sidebar').classList.remove('show')"><i class="bi bi-x-lg"></i></button>
    </div>
    @if ($area !== 'admin')
        <div class="btn-group w-100 mb-3 mode-switch">
            <a href="{{ route('dashboard') }}" class="btn {{ $area === 'worker' ? 'btn-brand' : 'btn-light' }}"><i class="bi bi-coin"></i> {{ __('Görev Yap') }}</a>
            <a href="{{ route('advertiser.dashboard') }}" class="btn {{ $area === 'advertiser' ? 'btn-brand' : 'btn-light' }}"><i class="bi bi-megaphone"></i> {{ __('Görev Ver') }}</a>
        </div>
    @endif
    <nav class="nav flex-column gap-1">
        @foreach ($menus[$area] as $item)
            @if ($item[0] === '__')
                <div class="nav-section">{{ $item[1] }}</div>
                @continue
            @endif
            @php [$label, $icon, $name, $pattern] = $item; @endphp
            @continue($name === 'leaderboard' && setting('leaderboard_enabled') !== '1')
            @continue(isset($item[4]) && setting('feature_'.$item[4]) !== '1')
            <a class="nav-link @if($isActive($pattern)) active @endif" href="{{ route($name) }}" style="--ic: {{ $iconColors[$name] ?? 'var(--brand)' }}"><span class="nav-ic"><i class="bi {{ $icon }}"></i></span> <span class="flex-grow-1">{{ $label }}</span>
                @if ($name === 'offers')<span class="nav-hot" title="{{ __('Yüksek') }}">🔥</span>@endif</a>
        @endforeach
        @if ($u->isAdmin())
            <div class="nav-section">{{ __('Paneller') }}</div>
            @if ($area === 'admin')
                <a class="nav-link" href="{{ route('dashboard') }}"><i class="bi bi-box-arrow-left"></i> {{ __('Kullanıcı paneline dön') }}</a>
            @else
                <a class="nav-link" href="{{ route('admin.dashboard') }}"><i class="bi bi-shield-lock"></i> {{ __('Yönetim Paneli') }}</a>
            @endif
        @endif
    </nav>
    @if ($area === 'worker')
        @php $lvl = $u->level(); $xpIn = (int) $u->xp % 100; @endphp
        <a href="{{ route('profile') }}" class="side-user mt-3 text-decoration-none">
            <span class="side-avatar">{{ $u->avatar ?: mb_strtoupper(mb_substr($u->username, 0, 1)) }}</span>
            <span class="flex-grow-1 min-w-0">
                <span class="d-block fw-bold text-truncate">{{ $u->username }}</span>
                <span class="d-block small">{{ __('Seviye :l', ['l' => $lvl]) }} · {{ $xpIn }}/100 XP</span>
                <span class="xp-bar"><span style="width: {{ $xpIn }}%"></span></span>
            </span>
        </a>
    @endif
</aside>
<div class="main">
    <header class="topbar px-3 py-2 d-flex align-items-center gap-2">
        <button class="btn btn-light d-lg-none" onclick="document.getElementById('sidebar').classList.add('show')"><i class="bi bi-list"></i></button>
        <h1 class="h6 mb-0 fw-semibold text-truncate">@yield('title')</h1>
        <div class="ms-auto d-flex align-items-center gap-2">
            @if ($area === 'worker')
                <a href="{{ route('wallet') }}" class="balance-chip earn text-decoration-none" title="{{ __('Kazanç bakiyesi') }}"><span class="coin">₺</span> {{ money($u->earn_balance) }}</a>
            @elseif ($area === 'advertiser')
                <a href="{{ route('advertiser.balance') }}" class="balance-chip ad text-decoration-none" title="{{ __('Reklam bakiyesi') }}"><i class="bi bi-megaphone-fill"></i> {{ money($u->ad_balance) }}</a>
            @endif
            @php $unread = $u->unreadNotifications()->count(); @endphp
            <a href="{{ route('notifications') }}" class="btn btn-sm btn-light position-relative" title="{{ __('Bildirimler') }}"><i class="bi bi-bell"></i>
                @if ($unread)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unread > 9 ? '9+' : $unread }}</span>@endif</a>
            <button type="button" data-push-enable class="btn btn-sm btn-light d-none" title="{{ __('Bildirimleri aç') }}"><i class="bi bi-bell-fill text-warning"></i> <span class="d-none d-lg-inline">{{ __('Bildirimleri aç') }}</span></button>
            <button type="button" data-pwa-install class="btn btn-sm btn-light d-none" title="{{ __('Uygulamayı yükle') }}"><i class="bi bi-phone"></i> <span class="d-none d-md-inline">{{ __('Uygulamayı yükle') }}</span></button>
            @include('partials.lang')
            <div class="dropdown">
                <button class="btn btn-sm btn-light dropdown-toggle user-btn" data-bs-toggle="dropdown"><span class="side-avatar sm">{{ $u->avatar ?: mb_strtoupper(mb_substr($u->username, 0, 1)) }}</span> <span class="d-none d-sm-inline">{{ $u->username }}</span></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('profile') }}">{{ __('Profil') }}</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><form method="post" action="{{ route('logout') }}">@csrf<button class="dropdown-item text-danger">{{ __('Çıkış yap') }}</button></form></li>
                </ul>
            </div>
        </div>
    </header>
    <main class="p-3 p-lg-4">
        @if (config('app.demo'))
            <div class="alert alert-info small py-2"><i class="bi bi-eye"></i> {{ __('Bu bir demo sitedir. Veriler her gece sıfırlanır; bazı ayarlar değiştirilemez.') }}</div>
        @endif
        @if ($area === 'admin' && ! app(\App\Services\LicenseService::class)->status()['valid'])
            <div class="alert alert-danger small py-2"><i class="bi bi-key"></i> {{ __('Lisans doğrulanamadı.') }} <a href="{{ route('admin.license') }}" class="alert-link">{{ __('Lisans ve Güncellemeler') }}</a></div>
        @endif
        @include('partials.flash')
        @yield('content')
    </main>
    <footer class="px-4 pb-4 small text-muted">
        {{ setting('footer_text') ?: '© '.date('Y').' '.setting('site_name') }}
        @if (request()->routeIs('admin.*'))<span class="ms-2 opacity-75">· {{ config('partners.product') }} {{ trim(@file_get_contents(base_path('VERSION'))) }}</span>@endif
        · <a href="{{ route('page', 'terms') }}" class="text-muted">{{ __('Kullanım Şartları') }}</a>
        · <a href="{{ route('page', 'privacy') }}" class="text-muted">{{ __('Gizlilik') }}</a>
    </footer>
</div>
<script src="{{ asset_v('assets/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset_v('assets/js/fp.js') }}"></script>
<script>
document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
document.querySelectorAll('[data-copy]').forEach(b => b.addEventListener('click', () => { navigator.clipboard.writeText(b.dataset.copy); b.innerHTML = '<i class="bi bi-check2"></i>'; }));
</script>
@include('partials.pwa')
@include('partials.push')
@stack('scripts')
</body>
</html>
