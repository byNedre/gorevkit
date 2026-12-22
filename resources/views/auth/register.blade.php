@extends('layouts.guest')
@section('title', __('Kayıt ol'))
@section('content')
<div class="container py-4 py-lg-5 auth-wrap">
<div class="row g-4 align-items-stretch justify-content-center">
<div class="col-lg-6 d-none d-lg-block">
    @include('partials.auth-side', ['title' => __('Bir dakikada üye ol, bugün kazanmaya başla'), 'subtitle' => __('Aynı hesapla hem görev yapabilir hem görev verebilirsin.'),
        'perks' => array_values(array_filter([
            ['bi-hand-thumbs-up', __('Sosyal medya görevleri'), __('Takip, beğeni, yorum: birkaç dakikada biter.')],
            ['bi-ui-checks', __('Anketler'), __('Görev bitince de kazanç sürer, en yüksek ödeyen işler.')],
            setting('onboarding_reward') ? ['bi-gift', __('Başlangıç ödülü'), __('İlk adımları tamamla, :a bonus al.', ['a' => money(setting('onboarding_reward'))])] : ['bi-gift', __('Her gün ödül'), __('Giriş serisi, günlük hedefler, haftalık yarış.')],
            ['bi-bank', __('Kolay çekim'), __('Havale, Papara veya oyun kodu olarak çek.')],
        ]))])
</div>
<div class="col-lg-5 col-md-8">
    <div class="card auth-card p-4 p-lg-5 h-100">
        <h1 class="h3 fw-bold mb-1">{{ __('Ücretsiz kayıt ol') }}</h1>
        <p class="text-muted small mb-4">{{ __('Kredi kartı veya ücret yok.') }}</p>
        @include('partials.flash')
        <form method="post" action="{{ route('register') }}">
            @csrf
            <div class="mb-3"><label class="form-label small fw-semibold">{{ __('Ad soyad') }}</label><div class="input-icon"><i class="bi bi-person-vcard"></i><input name="name" class="form-control" value="{{ old('name') }}" required autocomplete="name"></div></div>
            <div class="mb-3"><label class="form-label small fw-semibold">{{ __('Kullanıcı adı') }}</label><div class="input-icon"><i class="bi bi-at"></i><input name="username" class="form-control" value="{{ old('username') }}" required pattern="[A-Za-z0-9_\-]{3,32}" autocomplete="username"></div></div>
            <div class="mb-3"><label class="form-label small fw-semibold">{{ __('E-posta') }}</label><div class="input-icon"><i class="bi bi-envelope"></i><input type="email" name="email" class="form-control" value="{{ old('email') }}" required autocomplete="email"></div></div>
            <div class="row g-2 mb-3">
                <div class="col-sm"><label class="form-label small fw-semibold">{{ __('Şifre') }}</label><div class="input-icon"><i class="bi bi-lock"></i><input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password"></div></div>
                <div class="col-sm"><label class="form-label small fw-semibold">{{ __('Şifre tekrar') }}</label><div class="input-icon"><i class="bi bi-lock-fill"></i><input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div></div>
            </div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="terms" id="terms" value="1" required><label class="form-check-label small" for="terms">{!! __('<a href=":url" target="_blank">Kullanım şartlarını</a> okudum ve kabul ediyorum.', ['url' => route('page', 'terms')]) !!}</label></div>
            @if (session('ref'))<div class="small text-muted mb-2"><i class="bi bi-gift"></i> {{ __('Davet kodu: :c', ['c' => session('ref')]) }}</div>@endif
            <button class="btn btn-brand btn-lg w-100">{{ __('Kayıt ol ve başla') }} <i class="bi bi-rocket-takeoff"></i></button>
        </form>
        <p class="small text-center mt-4 mb-0">{{ __('Zaten üye misin?') }} <a href="{{ route('login') }}" class="fw-semibold">{{ __('Giriş yap') }}</a></p>
    </div>
</div>
</div>
</div>
@endsection
