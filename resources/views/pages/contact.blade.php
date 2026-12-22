@extends('layouts.guest')
@section('title', __('İletişim'))
@section('content')
<section class="page-hero">
    <div class="container py-5 position-relative">
        <span class="section-kicker text-white-50">{{ __('Bize ulaş') }}</span>
        <h1 class="display-6 fw-bold mb-2">{{ __('Sorun mu var, görev mi vermek istiyorsun?') }}</h1>
        <p class="lead opacity-75 mb-0">{{ __('Mesajını bırak, en geç bir iş günü içinde dönüş yapalım.') }}</p>
    </div>
</section>
<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-4">
            @php
                $channels = array_filter([
                    setting('contact_email') ? ['bi-envelope-fill', '#5b3df5', __('E-posta'), setting('contact_email'), 'mailto:'.setting('contact_email')] : null,
                    setting('contact_telegram') ? ['bi-telegram', '#229ED9', 'Telegram', '@'.ltrim(setting('contact_telegram'), '@'), 'https://t.me/'.ltrim(setting('contact_telegram'), '@')] : null,
                    setting('contact_whatsapp') ? ['bi-whatsapp', '#25D366', 'WhatsApp', setting('contact_whatsapp'), 'https://wa.me/'.preg_replace('/\D/', '', setting('contact_whatsapp'))] : null,
                ]);
            @endphp
            @foreach ($channels as [$icon, $color, $label, $value, $href])
                <a href="{{ $href }}" target="_blank" rel="noopener" class="card way-card p-3 mb-3 d-flex flex-row align-items-center gap-3 text-reset text-decoration-none">
                    <span class="way-icon" style="--c: {{ $color }}"><i class="bi {{ $icon }}"></i></span>
                    <div class="min-w-0"><div class="small text-muted">{{ $label }}</div><div class="fw-semibold text-truncate">{{ $value }}</div></div>
                </a>
            @endforeach
            <div class="card p-3 mb-3">
                <div class="fw-semibold mb-1"><i class="bi bi-life-preserver text-brand"></i> {{ __('Üye misin?') }}</div>
                <p class="small text-muted mb-2">{{ __('Kazanç, çekim veya görevle ilgili sorular için panelindeki destek biletini kullan, daha hızlı yanıt alırsın.') }}</p>
                <a href="{{ route('login') }}" class="btn btn-sm btn-outline-brand">{{ __('Giriş yap ve bilet aç') }}</a>
            </div>
            <div class="card p-3">
                <div class="fw-semibold mb-1"><i class="bi bi-question-circle text-brand"></i> {{ __('Sık sorulan sorular') }}</div>
                <p class="small text-muted mb-2">{{ __('Çoğu sorunun cevabı burada.') }}</p>
                <a href="{{ route('home') }}#sss" class="btn btn-sm btn-light">{{ __('Sorulara göz at') }}</a>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card p-4">
                @include('partials.flash')
                <form method="post" action="{{ route('contact.send') }}">
                    @csrf
                    <input type="text" name="website" class="d-none" tabindex="-1" autocomplete="off">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">{{ __('Ad soyad') }}</label><input name="name" class="form-control" value="{{ old('name', auth()->user()?->name) }}" required maxlength="100"></div>
                        <div class="col-md-6"><label class="form-label">{{ __('E-posta') }}</label><input type="email" name="email" class="form-control" value="{{ old('email', auth()->user()?->email) }}" required></div>
                        <div class="col-md-5"><label class="form-label">{{ __('Konu türü') }}</label><select name="topic" class="form-select">@foreach ($topics as $k => $l)<option value="{{ $k }}" @selected(old('topic', request('topic')) === $k)>{{ $l }}</option>@endforeach</select></div>
                        <div class="col-md-7"><label class="form-label">{{ __('Başlık') }}</label><input name="subject" class="form-control" value="{{ old('subject') }}" required maxlength="150"></div>
                        <div class="col-12"><label class="form-label">{{ __('Mesajın') }}</label><textarea name="message" rows="6" class="form-control" required minlength="10" maxlength="5000">{{ old('message') }}</textarea></div>
                    </div>
                    <button class="btn btn-brand btn-lg mt-3"><i class="bi bi-send"></i> {{ __('Gönder') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
