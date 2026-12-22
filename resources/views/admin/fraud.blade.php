@extends('layouts.app')
@section('title', __('Güvenlik'))
@section('content')
@php $types = ['same_device' => __('Aynı cihaz'), 'same_ip' => __('Aynı IP ile kayıt'), 'vpn' => __('VPN / proxy'), 'fast_submit' => __('Çok hızlı kanıt'), 'duplicate_proof' => __('Tekrar gönderilen görsel'), 'shared_social' => __('Başkasına bağlı sosyal hesap'), 'chargeback' => __('Geri alınan kazanç')]; @endphp
<div class="row g-4">
    <div class="col-lg-8">
        <form class="d-flex gap-2 mb-3">
            <select name="type" class="form-select w-auto"><option value="">{{ __('Tüm türler') }}</option>@foreach ($types as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
            <select name="resolved" class="form-select w-auto"><option value="0">{{ __('Açık işaretler') }}</option><option value="1" @selected(request('resolved') === '1')>{{ __('Kapatılanlar') }}</option></select>
            <button class="btn btn-brand">{{ __('Filtrele') }}</button>
        </form>
        <div class="card mb-4"><div class="table-responsive"><table class="table mb-0 small">
            <thead><tr><th>{{ __('Kullanıcı') }}</th><th>{{ __('Tür') }}</th><th>{{ __('Ayrıntı') }}</th><th>{{ __('Puan') }}</th><th>{{ __('Tarih') }}</th><th></th></tr></thead>
            @forelse ($signals as $sg)
                <tr><td><a href="{{ route('admin.users.show', $sg->user) }}">{{ $sg->user->username }}</a> @include('partials.trust', ['u' => $sg->user])</td>
                    <td>{{ $types[$sg->type] ?? $sg->type }}</td>
                    <td>{{ $sg->detail }} @if($sg->related)<a href="{{ route('admin.users.show', $sg->related) }}">{{ $sg->related->username }}</a>@endif</td>
                    <td>-{{ $sg->weight }}</td><td class="text-nowrap text-muted">{{ $sg->created_at->format('d.m H:i') }}</td>
                    <td>@unless($sg->resolved)<form method="post" action="{{ route('admin.fraud.resolve', $sg) }}">@csrf<button class="btn btn-sm btn-light text-nowrap">{{ __('Sorun yok') }}</button></form>@endunless</td></tr>
            @empty
                <tr><td colspan="6" class="empty-state"><i class="bi bi-shield-check"></i>{{ __('İşaret yok.') }}</td></tr>
            @endforelse
        </table></div></div>
        <div class="mb-4">{{ $signals->links() }}</div>
        <div class="card"><div class="card-header bg-white fw-semibold">{{ __('Birden fazla hesabın kullandığı cihazlar') }}</div>
            <div class="table-responsive"><table class="table mb-0 small">
                @forelse ($shared as $d)
                    <tr><td><code>{{ substr($d['fingerprint'], 0, 12) }}</code></td><td>@foreach ($d['users'] as $u)<a href="{{ route('admin.users.show', $u) }}" class="me-2">{{ $u->username }}</a>@endforeach</td></tr>
                @empty
                    <tr><td class="text-muted p-3">{{ __('Ortak cihaz bulunmadı.') }}</td></tr>
                @endforelse
            </table></div></div>
    </div>
    <div class="col-lg-4">
        <form method="post" action="{{ route('admin.fraud.settings') }}" class="card p-4 mb-4">
            @csrf
            <h2 class="h6 fw-bold">{{ __('Kurallar') }}</h2>
            <label class="form-label small">{{ __('VPN / proxy kontrolü') }}</label>
            <select name="vpn_check" class="form-select mb-2"><option value="none">{{ __('Kapalı') }}</option><option value="proxycheck" @selected($s['vpn_check'] === 'proxycheck')>proxycheck.io</option></select>
            <input name="proxycheck_key" value="{{ $s['proxycheck_key'] }}" class="form-control mb-1" placeholder="{{ __('API anahtarı (isteğe bağlı)') }}">
            <div class="form-text mb-2">{{ __('Anahtarsız günde 100, ücretsiz anahtarla 1.000 sorgu.') }}</div>
            <div class="form-check form-switch mb-3"><input type="checkbox" class="form-check-input" name="vpn_block_tasks" value="1" @checked($s['vpn_block_tasks'] === '1') id="vb"><label for="vb" class="form-check-label">{{ __('VPN ile görev alınmasın') }}</label></div>
            <label class="form-label small">{{ __('Para çekmek için en düşük güven puanı') }}</label><input name="min_trust_withdraw" value="{{ $s['min_trust_withdraw'] }}" class="form-control mb-2">
            <label class="form-label small">{{ __('Otomatik onay için en düşük güven puanı') }}</label><input name="auto_approve_min_trust" value="{{ $s['auto_approve_min_trust'] }}" class="form-control mb-2">
            <label class="form-label small">{{ __('Şüpheli hızlı kanıt süresi (saniye)') }}</label><input name="fast_submit_seconds" value="{{ $s['fast_submit_seconds'] }}" class="form-control mb-3">
            <button class="btn btn-brand">{{ __('Kaydet') }}</button>
        </form>
        <div class="card"><div class="card-header bg-white fw-semibold">{{ __('Güven puanı düşük kullanıcılar') }}</div>
            <div class="table-responsive"><table class="table mb-0 small">
                @forelse ($lowTrust as $u)
                    <tr><td><a href="{{ route('admin.users.show', $u) }}">{{ $u->username }}</a></td><td>@include('partials.trust', ['u' => $u])</td></tr>
                @empty
                    <tr><td class="text-muted p-3">{{ __('Yok.') }}</td></tr>
                @endforelse
            </table></div></div>
    </div>
</div>
@endsection
