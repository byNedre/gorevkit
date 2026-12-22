@extends('layouts.guest')
@section('title', __('Giriş yap'))
@section('content')
<div class="container py-4 py-lg-5 auth-wrap">
<div class="row g-4 align-items-stretch justify-content-center">
<div class="col-lg-6 d-none d-lg-block">
    @include('partials.auth-side', ['title' => __('Tekrar hoş geldin!'), 'subtitle' => __('Görevlerin, serin ve bekleyen kazançların seni bekliyor.'),
        'perks' => [['bi-calendar-check', __('Serini bozma'), __('Bugün giriş yap, günlük ödülünü al.')], ['bi-ui-checks', __('Anketler'), __('Görev bitince en çok kazandıran işler.')], ['bi-trophy', __('Haftalık yarış'), __('Liderlik tablosunda yerini al.')]]])
</div>
<div class="col-lg-5 col-md-8">
    <div class="card auth-card p-4 p-lg-5 h-100">
        <h1 class="h3 fw-bold mb-1">{{ __('Giriş yap') }}</h1>
        <p class="text-muted small mb-4">{{ __('Hesabına gir, kazanmaya kaldığın yerden devam et.') }}</p>
        @include('partials.flash')
        <form method="post" action="{{ route('login') }}">
            @csrf
            <div class="mb-3"><label class="form-label small fw-semibold">{{ __('E-posta veya kullanıcı adı') }}</label><div class="input-icon"><i class="bi bi-person"></i><input name="email" class="form-control" value="{{ old('email') }}" required autofocus autocomplete="username"></div></div>
            <div class="mb-3"><label class="form-label small fw-semibold">{{ __('Şifre') }}</label><div class="input-icon"><i class="bi bi-lock"></i><input type="password" name="password" class="form-control" required autocomplete="current-password"></div></div>
            <div class="d-flex justify-content-between mb-3">
                <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">{{ __('Beni hatırla') }}</label></div>
                <a href="{{ route('password.request') }}" class="small">{{ __('Şifremi unuttum') }}</a>
            </div>
            <button class="btn btn-brand btn-lg w-100">{{ __('Giriş yap') }} <i class="bi bi-arrow-right"></i></button>
        </form>
        @if (config('app.demo'))
            <div class="demo-logins border-top mt-3 pt-3">
                <div class="small text-muted mb-2">{{ __('Demo hesaplarla tek tıkla gir') }}</div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach (['uye' => __('Görev yapan'), 'reklamveren' => __('Görev veren'), 'yonetici' => __('Yönetici')] as $un => $label)
                        <form method="post" action="{{ route('login') }}">@csrf<input type="hidden" name="email" value="{{ $un }}"><input type="hidden" name="password" value="demo1234"><button class="btn btn-light">{{ $label }}</button></form>
                    @endforeach
                </div>
            </div>
        @endif
        <p class="small text-center mt-4 mb-0">{{ __('Hesabın yok mu?') }} <a href="{{ route('register') }}" class="fw-semibold">{{ __('Ücretsiz kayıt ol') }}</a></p>
    </div>
</div>
</div>
</div>
@endsection
