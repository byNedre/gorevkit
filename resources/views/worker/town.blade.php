@extends('layouts.app')
@section('title', __('Şato'))
@section('content')
@php $myCastle = $u->castle; @endphp
<div class="castle-banner mb-4" style="--cc: {{ $myCastle->color ?? '#8b5cf6' }}">
    <div class="castle-sky"><span>☁️</span><span>☁️</span><span>✨</span></div>
    <div class="position-relative d-flex flex-wrap align-items-center gap-3">
        <div class="castle-emoji">🏰</div>
        <div class="flex-grow-1">
            <div class="small text-uppercase fw-bold opacity-75">{{ __('Şato') }}</div>
            <div class="h3 fw-bold mb-1">@if($myCastle){{ $myCastle->emoji }} {{ $myCastle->name }}@else{{ __('Henüz bir şatoya katılmadın') }}@endif</div>
            <div class="small opacity-75">{{ __('Görev yaptıkça şatona puan, kendine altın kazandırırsın. Haftanın sonunda en güçlü şato ödülü alır.') }}</div>
        </div>
        <div class="castle-gold"><span class="coin">🪙</span> {{ number_format($u->town_coins, 0, ',', '.') }} <small>{{ __('altın') }}</small></div>
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card p-4 mb-4 text-center">
            <div style="font-size:4rem;line-height:1">{{ $u->avatar ?: '🧑' }}@if($u->pet)<span style="font-size:2.2rem">{{ $u->pet->emoji }}</span>@endif</div>
            <div class="fw-bold mt-2">{{ $u->displayName() }}</div>
            <div class="small text-muted">{{ __('Seviye :l', ['l' => $u->level()]) }} · @if($u->castle){{ $u->castle->emoji }} {{ $u->castle->name }}@else{{ __('Şatosuz') }}@endif</div>
            <div class="mt-2"><span class="badge text-bg-warning fs-6">🪙 {{ number_format($u->town_coins, 0, ',', '.') }} {{ __('altın') }}</span></div>
            <form method="post" action="{{ route('town.avatar') }}" class="mt-3">@csrf
                <div class="small text-muted mb-1">{{ __('Karakterini seç') }}</div>
                <div class="d-flex flex-wrap justify-content-center gap-1">
                    @foreach ($avatars as $a)<button name="avatar" value="{{ $a }}" class="avatar-pick {{ $u->avatar === $a ? 'active' : '' }}">{{ $a }}</button>@endforeach
                </div>
            </form>
            <p class="small text-muted mt-3 mb-0">{{ __('Onaylanan her görev :t, her anket/teklif :o altın kazandırır.', ['t' => setting('town_coins_task'), 'o' => setting('town_coins_offer')]) }}</p>
        </div>
    </div>
    <div class="col-lg-8">
        @if ($boss)
            @php $hpLeft = max(0, $boss->hp - $boss->damage); @endphp
            <div class="card p-4 mb-4 siege-card {{ $boss->status === 'active' ? 'border-danger' : '' }}">
                <div class="small fw-bold text-danger text-uppercase mb-2">⚔️ {{ __('Kuşatma! Şatoları savun') }}</div>
                <div class="d-flex align-items-center gap-3">
                    <div style="font-size:3rem">{{ $boss->emoji }}</div>
                    <div class="flex-grow-1">
                        <div class="fw-bold">{{ $boss->name }}
                            @if ($boss->status === 'won')<span class="badge text-bg-success">{{ __('Yenildi') }}</span>@elseif($boss->status === 'lost')<span class="badge text-bg-secondary">{{ __('Kaçtı') }}</span>@endif
                        </div>
                        <div class="progress boss-hp my-1"><div class="progress-bar bg-danger" style="width: {{ $boss->hp ? $hpLeft / $boss->hp * 100 : 0 }}%">{{ number_format($hpLeft, 0, ',', '.') }} HP</div></div>
                        <div class="small text-muted">{{ __('Ödül havuzu: :p · Bitiş: :d', ['p' => money($boss->prize_pool), 'd' => $boss->ends_at->format('d.m H:i')]) }}</div>
                    </div>
                </div>
                @if ($boss->status === 'active')
                    <div class="small mt-2">{{ __('Her onaylı görev 10, her anket/teklif 2 hasar verir. Boss süre bitmeden yenilirse ödül, verilen hasara göre paylaştırılır.') }} <strong>{{ __('Senin hasarın: :d', ['d' => $myHit]) }}</strong></div>
                    @if ($topHits->isNotEmpty())
                        <div class="small mt-2">@foreach ($topHits as $i => $h)<span class="me-3">{{ $i + 1 }}. {{ $h->user?->username }} ({{ $h->damage }})</span>@endforeach</div>
                    @endif
                @endif
            </div>
        @endif

        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold">{{ __('Şato yarışı (bu hafta)') }}</h2>
            <p class="small text-muted">{{ __('Şato üyelerinin haftalık liderlik puanları toplanır. Kazanan şatonun bu hafta puan alan her üyesi :r kazanır.', ['r' => money(setting('castle_race_reward'))]) }}</p>
            <div class="row g-3">
                @foreach ($castles as $c)
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center h-100" style="border-color: {{ $c->color }} !important">
                            <div style="font-size:2rem">🏰{{ $c->emoji }}</div>
                            <div class="fw-semibold">{{ $c->name }}</div>
                            <div class="fs-5 fw-bold" style="color: {{ $c->color }}">{{ number_format($scores[$c->id] ?? 0, 0, ',', '.') }}</div>
                            <div class="small text-muted">{{ __(':n üye', ['n' => $c->members_count]) }}</div>
                            @if ($u->castle_id === $c->id)
                                <span class="badge text-bg-success mt-2">{{ __('Şaton') }}</span>
                            @else
                                <form method="post" action="{{ route('town.castle') }}" class="mt-2">@csrf<button name="castle_id" value="{{ $c->id }}" class="btn btn-sm btn-light">{{ __('Katıl') }}</button></form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($lastResult && $lastResult->castle)<div class="small text-muted mt-3">{{ __('Geçen hafta kazanan: :c (:s puan)', ['c' => $lastResult->castle->emoji.' '.$lastResult->castle->name, 's' => $lastResult->score]) }}</div>@endif
            <div class="small text-muted mt-1">{{ __('Şatonu :d günde bir değiştirebilirsin.', ['d' => $changeDays]) }}</div>
        </div>

        <div class="card p-4">
            <h2 class="h6 fw-bold">{{ __('Şato pazarı: yol arkadaşları') }}</h2>
            <p class="small text-muted">{{ __('Evcil hayvanın sohbette ve liderlik tablosunda adının yanında görünür.') }}</p>
            <div class="row g-3">
                @foreach ($items as $it)
                    @php $own = in_array($it->id, $owned); @endphp
                    <div class="col-6 col-md-4">
                        <div class="border rounded p-3 text-center h-100">
                            <div style="font-size:2.4rem">{{ $it->emoji }}</div>
                            <div class="fw-semibold">{{ $it->name }}</div>
                            <div class="small text-muted">🪙 {{ number_format($it->price, 0, ',', '.') }} @if($it->min_level > 1)· {{ __('Sv. :l', ['l' => $it->min_level]) }}@endif</div>
                            @if ($own)
                                <form method="post" action="{{ route('town.equip', $it) }}" class="mt-2">@csrf<button class="btn btn-sm {{ $u->pet_item_id === $it->id ? 'btn-success' : 'btn-light' }}">{{ $u->pet_item_id === $it->id ? __('Yanında') : __('Yanına al') }}</button></form>
                            @else
                                <form method="post" action="{{ route('town.buy', $it) }}" class="mt-2" data-confirm="{{ __(':i için :p altın harcansın mı?', ['i' => $it->name, 'p' => $it->price]) }}">@csrf<button class="btn btn-sm btn-brand" @disabled($u->town_coins < $it->price || $u->level() < $it->min_level)>{{ __('Satın al') }}</button></form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
