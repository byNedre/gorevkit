@extends('layouts.app')
@section('title', __('Lisans ve Güncellemeler'))
@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Lisans') }}</h2>
            @if (! $configured)
                <p class="text-muted small mb-0">{{ __('Bu kurulumda lisans kontrolü kapalı (LICENSE_SERVER tanımlı değil).') }}</p>
            @else
                <div class="d-flex align-items-center gap-2 mb-3">
                    @if ($status['valid'])
                        <span class="badge text-bg-success"><i class="bi bi-patch-check"></i> {{ __('Geçerli') }}</span>
                    @else
                        <span class="badge text-bg-danger"><i class="bi bi-x-octagon"></i> {{ __('Geçersiz') }}</span>
                    @endif
                    <span class="small text-muted">{{ __('Alan adı') }}: <code>{{ $domain }}</code></span>
                </div>
                @if (! empty($status['message']))<div class="alert alert-light small">{{ $status['message'] }}</div>@endif
                @if (! empty($status['last_error']))<div class="alert alert-warning small">{{ __('Son deneme hatası') }}: {{ $status['last_error'] }}</div>@endif
                <dl class="row small mb-3">
                    @if (! empty($status['customer']))<dt class="col-5">{{ __('Müşteri') }}</dt><dd class="col-7">{{ $status['customer'] }}</dd>@endif
                    @if (! empty($status['support_until']))<dt class="col-5">{{ __('Destek bitişi') }}</dt><dd class="col-7">{{ $status['support_until'] }}</dd>@endif
                    @if (! empty($status['checked_at']))<dt class="col-5">{{ __('Son kontrol') }}</dt><dd class="col-7">{{ \Carbon\Carbon::parse($status['checked_at'])->format('d.m.Y H:i') }}</dd>@endif
                </dl>
                <form method="post" action="{{ route('admin.license.save') }}" class="d-flex gap-2">
                    @csrf
                    <input name="license_key" value="{{ $status['key'] ?? '' }}" class="form-control" placeholder="XXXX-XXXX-XXXX-XXXX" required>
                    <button class="btn btn-brand text-nowrap">{{ __('Kaydet ve doğrula') }}</button>
                </form>
            @endif
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Güncellemeler') }}</h2>
            <p class="small mb-2">{{ __('Kurulu sürüm') }}: <strong>{{ $version }}</strong></p>
            <ul class="list-unstyled small mb-3">
                @foreach ($requirements as $name => $ok)
                    <li><i class="bi {{ $ok ? 'bi-check-circle text-success' : 'bi-x-circle text-danger' }}"></i> {{ $name }}</li>
                @endforeach
            </ul>
            @if ($configured)
                <form method="post" action="{{ route('admin.license.check') }}" class="mb-3">@csrf<button class="btn btn-light"><i class="bi bi-arrow-repeat"></i> {{ __('Güncellemeleri kontrol et') }}</button></form>
                @if ($release && version_compare($release['version'], $version, '>'))
                    <div class="border rounded p-3">
                        <div class="fw-semibold mb-1">{{ __('Yeni sürüm') }}: {{ $release['version'] }}</div>
                        @if (! empty($release['notes']))<div class="small text-muted mb-2" style="white-space:pre-line">{{ $release['notes'] }}</div>@endif
                        <form method="post" action="{{ route('admin.license.install') }}" data-confirm="{{ __('Güncelleme kurulsun mu? İşlem birkaç dakika sürebilir.') }}">@csrf
                            <button class="btn btn-brand"><i class="bi bi-download"></i> {{ __('Şimdi güncelle') }}</button>
                        </form>
                        <div class="form-text">{{ __('.env, yüklenen dosyalar ve storage klasörü korunur. Değişen dosyaların yedeği alınır.') }}</div>
                    </div>
                @endif
            @else
                <p class="text-muted small mb-0">{{ __('Güncellemeler lisans sunucusu üzerinden dağıtılır.') }}</p>
            @endif
        </div>
    </div>
</div>
@endsection
