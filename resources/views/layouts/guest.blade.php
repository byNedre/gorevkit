<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head')</head>
<body>
<nav class="navbar navbar-expand-lg site-nav sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold text-brand" href="{{ url('/') }}">@include('partials.brand')</a>
        @if (is_installed())
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#siteNav" aria-label="{{ __('Menü') }}"><i class="bi bi-list fs-2"></i></button>
            <div class="collapse navbar-collapse" id="siteNav">
                <ul class="navbar-nav mx-auto gap-lg-1">
                    @php $home = request()->routeIs('home') ? '' : route('home'); @endphp
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('how') ? 'active' : '' }}" href="{{ route('how') }}">{{ __('Nasıl çalışır?') }}</a></li>
                    @if (\App\Models\OfferwallNetwork::where('is_active', true)->exists() || setting('home_offer_samples_show', '1') === '1')
                        <li class="nav-item"><a class="nav-link" href="{{ $home }}#anketler"><i class="bi bi-ui-checks text-brand"></i> {{ __('Anketler') }}</a></li>
                    @endif
                    <li class="nav-item"><a class="nav-link" href="{{ $home }}#hesapla"><i class="bi bi-calculator text-brand"></i> {{ __('Kazanç hesapla') }}</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ $home }}#gorev-ver">{{ __('Görev ver') }}</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ $home }}#sss">{{ __('SSS') }}</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">{{ __('İletişim') }}</a></li>
                </ul>
                <div class="d-flex gap-2 align-items-center pb-3 pb-lg-0">
                    @include('partials.lang')
                    @guest
                        <a href="{{ route('login') }}" class="btn btn-sm btn-light">{{ __('Giriş yap') }}</a>
                        <a href="{{ route('register') }}" class="btn btn-sm btn-brand">{{ __('Ücretsiz kayıt ol') }}</a>
                    @else
                        <a href="{{ route('dashboard') }}" class="btn btn-sm btn-brand">{{ __('Panelim') }}</a>
                    @endguest
                </div>
            </div>
        @else
            @include('partials.lang')
        @endif
    </div>
</nav>
@yield('content')
<footer class="container py-4 small text-muted">
    {{ setting('footer_text') ?: '© '.date('Y').' '.setting('site_name') }}
    @if (is_installed())
        · <a href="{{ route('page', 'terms') }}" class="text-muted">{{ __('Kullanım Şartları') }}</a>
        · <a href="{{ route('page', 'privacy') }}" class="text-muted">{{ __('Gizlilik') }}</a>
        · <a href="{{ route('page', 'faq') }}" class="text-muted">{{ __('Sık Sorulan Sorular') }}</a>
        · <a href="{{ route('contact') }}" class="text-muted">{{ __('İletişim') }}</a>
    @endif
</footer>
<script src="{{ asset_v('assets/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset_v('assets/js/fp.js') }}"></script>
@include('partials.pwa')
@stack('scripts')
</body>
</html>
