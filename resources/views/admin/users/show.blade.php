@extends('layouts.app')
@section('title', $user->username)
@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <form method="post" action="{{ route('admin.users.update', $user) }}" class="card p-4 mb-4">
            @csrf
            <h2 class="h6 fw-bold">{{ __('Hesap') }} #{{ $user->id }}</h2>
            <div class="mb-2"><label class="form-label">{{ __('Ad soyad') }}</label><input name="name" class="form-control" value="{{ $user->name }}"></div>
            <div class="mb-2"><label class="form-label">{{ __('E-posta') }}</label><input name="email" class="form-control" value="{{ $user->email }}"></div>
            <div class="mb-2"><label class="form-label">{{ __('Rol') }}</label><select name="role" class="form-select"><option value="user">{{ __('Kullanıcı') }}</option><option value="admin" @selected($user->isAdmin())>{{ __('Yönetici') }}</option></select></div>
            <div class="mb-2 small">
                <label class="me-3"><input type="checkbox" class="form-check-input" name="email_verified" value="1" @checked($user->email_verified_at)> {{ __('E-posta doğrulandı') }}</label>
                <label><input type="checkbox" class="form-check-input" name="phone_verified" value="1" @checked($user->phone_verified_at)> {{ __('Telefon doğrulandı') }}</label>
            </div>
            <div class="mb-3"><label class="form-label">{{ __('Yeni şifre (boş bırakılırsa değişmez)') }}</label><input name="password" type="password" class="form-control"></div>
            <button class="btn btn-brand">{{ __('Kaydet') }}</button>
            <ul class="list-unstyled small text-muted mt-3 mb-0">
                <li>{{ __('Telefon') }}: {{ $user->phone ?: '-' }} · {{ __('Şehir') }}: {{ $user->city ?: '-' }}</li>
                <li>{{ __('Kayıt IP') }}: {{ $user->register_ip }} · {{ __('Son IP') }}: {{ $user->last_ip }}</li>
                <li>{{ __('Davet eden') }}: {{ $user->referrer?->username ?? '-' }} · {{ __('Son giriş') }}: {{ $user->last_login_at?->format('d.m.Y H:i') ?? '-' }}</li>
            </ul>
        </form>
        <form method="post" action="{{ route('admin.users.balance', $user) }}" class="card p-4 mb-4">
            @csrf
            <h2 class="h6 fw-bold">{{ __('Bakiye düzeltme') }}</h2>
            <div class="small mb-2">{{ __('Kazanç') }}: <strong>{{ money($user->earn_balance) }}</strong> · {{ __('Reklam') }}: <strong>{{ money($user->ad_balance) }}</strong></div>
            @if (abs($check['earn'] - (float) $user->earn_balance) > 0.001 || abs($check['ad'] - (float) $user->ad_balance) > 0.001)
                <div class="alert alert-danger small">{{ __('Uyarı: bakiye defterle uyuşmuyor (defter: :e / :a).', ['e' => money($check['earn']), 'a' => money($check['ad'])]) }}</div>
            @endif
            <div class="row g-2">
                <div class="col-5"><select name="wallet" class="form-select"><option value="earn">{{ __('Kazanç') }}</option><option value="ad">{{ __('Reklam') }}</option></select></div>
                <div class="col-7"><input type="number" step="0.01" name="amount" class="form-control" placeholder="{{ __('+ ekle / - düş') }}" required></div>
                <div class="col-12"><input name="reason" class="form-control" placeholder="{{ __('Gerekçe (kayda geçer)') }}" required></div>
            </div>
            <button class="btn btn-outline-brand mt-2">{{ __('Uygula') }}</button>
        </form>
        @if ($user->id !== auth()->id())
            <form method="post" action="{{ route('admin.users.ban', $user) }}" class="card p-4" data-confirm="{{ __('Emin misiniz?') }}">
                @csrf
                @if ($user->is_banned)
                    <div class="small text-danger mb-2">{{ __('Yasak nedeni') }}: {{ $user->ban_reason }}</div>
                    <button class="btn btn-success">{{ __('Yasağı kaldır') }}</button>
                @else
                    <input name="reason" class="form-control mb-2" placeholder="{{ __('Yasak nedeni') }}">
                    <button class="btn btn-danger">{{ __('Kullanıcıyı yasakla') }}</button>
                @endif
            </form>
        @endif
    </div>
    <div class="col-lg-7">
        <div class="card p-3 mb-4 d-flex flex-row align-items-center gap-3">
            <div class="fs-3">@include('partials.trust', ['u' => $user])</div>
            <div class="small text-muted flex-grow-1">{{ __('Güven puanı; doğrulamalar, onay/red oranı, hesap yaşı ve güvenlik işaretlerinden hesaplanır.') }}</div>
            <form method="post" action="{{ route('admin.users.recalc', $user) }}">@csrf<button class="btn btn-sm btn-light">{{ __('Yeniden hesapla') }}</button></form>
        </div>
        @if ($signals->isNotEmpty())
            <div class="card mb-4"><div class="card-header bg-white fw-semibold">{{ __('Güvenlik işaretleri') }}</div>
                <div class="table-responsive"><table class="table mb-0 small">
                    @foreach ($signals as $sg)
                        <tr class="{{ $sg->resolved ? 'text-muted' : '' }}"><td><code>{{ $sg->type }}</code></td><td>{{ $sg->detail }} @if($sg->related)<a href="{{ route('admin.users.show', $sg->related) }}">{{ $sg->related->username }}</a>@endif</td><td>-{{ $sg->weight }}</td><td class="text-nowrap">{{ $sg->created_at->format('d.m H:i') }}</td>
                            <td>@unless($sg->resolved)<form method="post" action="{{ route('admin.fraud.resolve', $sg) }}">@csrf<button class="btn btn-sm btn-light">{{ __('Sorun yok') }}</button></form>@endunless</td></tr>
                    @endforeach
                </table></div></div>
        @endif
        @if ($devices->isNotEmpty())
            <div class="card mb-4"><div class="card-header bg-white fw-semibold">{{ __('Cihazlar') }}</div>
                <div class="table-responsive"><table class="table mb-0 small">
                    @foreach ($devices as $d)
                        <tr><td><code>{{ substr($d->fingerprint, 0, 10) }}</code></td><td class="text-truncate" style="max-width:220px" title="{{ $d->user_agent }}">{{ $d->user_agent }}</td><td>{{ $d->ip }}</td>
                            <td>@foreach ($d->others as $o)<a href="{{ route('admin.users.show', $o->user) }}" class="badge text-bg-danger text-decoration-none">{{ $o->user?->username }}</a> @endforeach</td>
                            <td class="text-muted text-nowrap">{{ $d->last_seen_at?->format('d.m H:i') }}</td></tr>
                    @endforeach
                </table></div></div>
        @endif
        @if ($sameIp->isNotEmpty())
            <div class="card mb-4 border-start border-danger border-4"><div class="card-header bg-white fw-semibold text-danger"><i class="bi bi-exclamation-triangle"></i> {{ __('Aynı IP adresini kullanan hesaplar') }}</div>
                <div class="table-responsive"><table class="table mb-0 small">
                    @foreach ($sameIp as $o)<tr><td><a href="{{ route('admin.users.show', $o) }}">{{ $o->username }}</a></td><td>{{ $o->register_ip }} / {{ $o->last_ip }}</td><td>@if($o->is_banned)<span class="badge text-bg-danger">{{ __('Yasaklı') }}</span>@endif</td></tr>@endforeach
                </table></div></div>
        @endif
        <div class="card"><div class="card-header bg-white fw-semibold">{{ __('Son hesap hareketleri') }} <a href="{{ route('admin.ledger', ['user' => $user->id]) }}" class="small float-end">{{ __('Tümü') }}</a></div>
            <div class="table-responsive"><table class="table mb-0 small">
                @foreach ($entries as $e)
                    <tr><td><span class="badge text-bg-light">{{ $e->wallet }}</span> <code>{{ $e->type }}</code></td><td>{{ $e->description }}</td><td class="{{ $e->amount < 0 ? 'text-danger' : 'text-success' }} text-nowrap">{{ money($e->amount) }}</td><td class="text-muted text-nowrap">{{ money($e->balance_after) }}</td><td class="text-muted text-nowrap">{{ $e->created_at->format('d.m H:i') }}</td></tr>
                @endforeach
            </table></div></div>
    </div>
</div>
@endsection
