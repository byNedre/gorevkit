@extends('layouts.app')
@section('title', __('Offerwall Ağları'))
@section('content')
<div class="alert alert-info small">{{ __('Her ağa kendi yayıncı hesabınızla başvurun. Ağın panelinde postback adresini aşağıdaki gibi tanımlayın. Kullanıcıya verilen tutar = ağın ödediği USD × kur × kullanıcı payı.') }}
    <br>{{ __('Duvar adresinde kullanılabilecek yer tutucular') }}: <code>{user_id}</code> <code>{app_id}</code> <code>{api_key}</code> <code>{username}</code> <code>{cpx_hash}</code></div>
@foreach ($networks as $n)
    <form method="post" action="{{ route('admin.offerwalls.save', $n->exists ? $n : null) }}" class="card p-4 mb-3">
        @csrf
        <div class="d-flex align-items-center gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0">{{ $n->exists ? $n->name : __('Yeni ağ ekle') }}</h2>
            @if ($n->exists)<span class="badge {{ $n->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $n->is_active ? __('Aktif') : __('Kapalı') }}</span>@endif
            @if ($n->exists && (partner_signup($n->slug)['recommended'] ?? false))<span class="badge text-bg-warning"><i class="bi bi-star-fill"></i> {{ __('Önerilen') }}</span>@endif
        </div>
        @if ($n->exists && ! $n->is_active && partner_signup($n->slug))
            <div class="alert alert-light border small py-2 mb-3">
                <div class="mb-1">{{ __('Hesabın yok mu? Önce bu ağda yayıncı hesabı aç, onaylanınca App ID ve gizli anahtarı buraya gir.') }}</div>
                @include('partials.partner-signup', ['slug' => $n->slug])
            </div>
        @endif
        <div class="row g-2">
            <div class="col-md-3"><label class="form-label small">{{ __('Ad') }}</label><input name="name" value="{{ $n->name }}" class="form-control form-control-sm" required></div>
            <div class="col-md-2"><label class="form-label small">{{ __('Sürücü') }}</label><select name="driver" class="form-select form-select-sm">@foreach (array_keys(\App\Offerwalls\OfferwallManager::DRIVERS) as $d)<option @selected($n->driver === $d)>{{ $d }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small">{{ __('Tür') }}</label><select name="category" class="form-select form-select-sm"><option value="surveys" @selected($n->category === 'surveys')>{{ __('Anket') }}</option><option value="offers" @selected($n->category === 'offers')>{{ __('Oyun/teklif') }}</option></select></div>
            <div class="col-md-2"><label class="form-label small">{{ __('Kullanıcı payı %') }}</label><input type="number" step="0.01" name="user_share" value="{{ $n->user_share }}" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label small">{{ __('1 USD =') }} {{ setting('currency') }}</label><input type="number" step="0.0001" name="usd_rate" value="{{ $n->usd_rate }}" class="form-control form-control-sm"></div>
            <div class="col-md-1"><label class="form-label small">{{ __('Sıra') }}</label><input type="number" name="sort" value="{{ $n->sort }}" class="form-control form-control-sm"></div>
            <div class="col-md-4"><label class="form-label small">App ID / Placement ID</label><input name="app_id" value="{{ $n->app_id }}" class="form-control form-control-sm"></div>
            <div class="col-md-4"><label class="form-label small">API key</label><input name="api_key" class="form-control form-control-sm" placeholder="{{ $n->api_key ? '••••••' : '' }}"></div>
            <div class="col-md-4"><label class="form-label small">{{ __('Gizli anahtar (postback secret)') }}</label><input name="secret_key" class="form-control form-control-sm" placeholder="{{ $n->secret_key ? '•••••• '.__('(değiştirmek için yazın)') : '' }}"></div>
            <div class="col-md-8"><label class="form-label small">{{ __('Duvar adresi (iframe)') }}</label><input name="iframe_url" value="{{ $n->iframe_url }}" class="form-control form-control-sm"></div>
            <div class="col-md-4"><label class="form-label small">{{ __('İzinli IP adresleri (isteğe bağlı)') }}</label><input name="allowed_ips" value="{{ $n->allowed_ips }}" class="form-control form-control-sm"></div>
        </div>
        @if ($n->exists)
            <div class="small mt-3"><span class="text-muted">{{ __('Postback adresi') }}:</span> <code class="user-select-all text-break">{{ $manager->driver($n)->postbackTemplate($n) }}</code></div>
        @endif
        <div class="d-flex align-items-center gap-3 mt-3">
            <label class="small"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($n->is_active)> {{ __('Kullanıcılara göster') }}</label>
            <button class="btn btn-sm btn-brand ms-auto">{{ $n->exists ? __('Kaydet') : __('Ekle') }}</button>
        </div>
    </form>
@endforeach
<div class="card mt-4"><div class="card-header bg-white fw-semibold">{{ __('Son postback kayıtları') }}</div>
    <div class="table-responsive"><table class="table mb-0 small">
        @forelse ($conversions as $c)
            <tr><td>{{ $c->network?->name }}</td><td>{{ $c->user?->username }}</td><td>{{ $c->offer_name }}</td><td>${{ $c->payout_usd }}</td><td class="text-success">{{ money($c->reward) }}</td><td>@include('partials.status', ['s' => $c->status])</td><td class="text-muted">{{ $c->created_at->format('d.m H:i') }}</td></tr>
        @empty
            <tr><td class="text-muted p-3">{{ __('Henüz postback gelmedi.') }}</td></tr>
        @endforelse
    </table></div></div>
@endsection
