@extends('layouts.guest')
@section('title', __('Şifremi unuttum'))
@section('content')
<div class="container py-5" style="max-width: 440px">
    <div class="card auth-card p-4 p-lg-5">
        <h1 class="h4 fw-bold mb-1">{{ __('Şifremi unuttum') }}</h1>
        <p class="small text-muted">{{ __('Kayıtlı e-posta adresini yaz, sana şifre sıfırlama bağlantısı gönderelim.') }}</p>
        @include('partials.flash')
        <form method="post" action="{{ route('password.email') }}">
            @csrf
            <div class="mb-3"><label class="form-label">{{ __('E-posta') }}</label><input type="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus></div>
            <button class="btn btn-brand w-100">{{ __('Bağlantı gönder') }}</button>
        </form>
        <p class="small text-center mt-3 mb-0"><a href="{{ route('login') }}">{{ __('Giriş sayfasına dön') }}</a></p>
    </div>
</div>
@endsection
