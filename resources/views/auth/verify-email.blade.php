@extends('layouts.guest')
@section('title', __('E-posta adresini doğrula'))
@section('content')
<div class="container py-5" style="max-width: 520px">
    <div class="card p-4 text-center">
        <i class="bi bi-envelope-check fs-1 text-brand"></i>
        <h1 class="h4 fw-bold mt-2">{{ __('E-posta adresini doğrula') }}</h1>
        <p class="text-muted">{{ __(':e adresine bir doğrulama bağlantısı gönderdik. Bağlantıya tıklayınca panele girebilirsin.', ['e' => auth()->user()->email]) }}</p>
        @include('partials.flash')
        <form method="post" action="{{ route('verification.send') }}" class="d-inline">@csrf<button class="btn btn-brand">{{ __('Bağlantıyı tekrar gönder') }}</button></form>
        <form method="post" action="{{ route('logout') }}" class="d-inline">@csrf<button class="btn btn-light">{{ __('Çıkış yap') }}</button></form>
        <p class="small text-muted mt-3 mb-0">{{ __('E-posta gelmediyse gereksiz (spam) klasörüne bak. Adresi yanlış yazdıysan çıkış yapıp destekle iletişime geç.') }}</p>
    </div>
</div>
@endsection
