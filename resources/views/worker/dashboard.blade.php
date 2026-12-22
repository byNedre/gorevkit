@extends('layouts.app')
@section('title', __('Ana sayfa'))
@section('content')
@foreach ($announcements as $a)
    <div class="alert alert-info"><strong>{{ loc($a, 'title') }}</strong>@if(loc($a, 'body'))<div class="small">{!! nl2br(e(loc($a, 'body'))) !!}</div>@endif</div>
@endforeach
@php $xpIn = (int) $user->xp % 100; @endphp
<div class="welcome-card mb-4">
    <span class="blob blob-1"></span><span class="blob blob-2"></span>
    <div class="position-relative d-flex flex-wrap align-items-center gap-3">
        <span class="welcome-avatar">{{ $user->avatar ?: '👋' }}</span>
        <div class="flex-grow-1">
            <div class="h4 fw-bold mb-1">{{ __('Merhaba, :n!', ['n' => $user->username]) }}</div>
            <div class="opacity-75 small mb-2">{{ __('Seviye :l · sonraki seviyeye :x XP kaldı', ['l' => $user->level(), 'x' => 100 - $xpIn]) }}</div>
            <div class="xp-bar lg"><span style="width: {{ $xpIn }}%"></span></div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('tasks.index') }}" class="btn btn-light fw-bold"><i class="bi bi-lightning-charge-fill text-warning"></i> {{ __('Görev yap') }}</a>
            <a href="{{ route('offers') }}" class="btn btn-warning fw-bold"><i class="bi bi-ui-checks"></i> {{ __('Anketler') }}</a>
        </div>
    </div>
</div>
<div class="row g-3 mb-4">
    @foreach ([
        [__('Çekilebilir bakiye'), money($user->earn_balance), 'bi-wallet-fill', 'green'],
        [__('Bugün kazandın'), money($todayEarned), 'bi-graph-up-arrow', 'violet'],
        [__('Onay bekleyen'), money($pending), 'bi-hourglass-split', 'amber'],
        [__('Seri'), __(':n gün', ['n' => $user->streak]), 'bi-fire', 'pink'],
    ] as [$l, $v, $i, $c])
        <div class="col-6 col-xl-3"><div class="stat-tile t-{{ $c }}"><i class="bi {{ $i }} st-ic"></i>
            <div class="small fw-semibold opacity-75">{{ $l }}</div><div class="fs-4 fw-bold">{{ $v }}</div></div></div>
    @endforeach
</div>

@php $surveyWalls = $offerwalls->where('category', 'surveys'); $offerWalls = $offerwalls->where('category', '!=', 'surveys'); @endphp
@if ($surveyWalls->isNotEmpty())
    <div class="survey-hero mb-4">
        <span class="blob blob-1"></span>
        <div class="position-relative d-flex flex-wrap align-items-center gap-3">
            <span class="survey-hero-ic">📋</span>
            <div class="flex-grow-1">
                <div class="small fw-bold text-uppercase opacity-75">{{ __('En çok kazandıran') }}</div>
                <div class="h4 fw-bold mb-1">{{ __('Anket doldur, hemen kazan') }}</div>
                <div class="small opacity-75">{{ __('Görev beklemene gerek yok: anketler her zaman açık, tamamladığın anda bakiyene eklenir. Profilini ne kadar doldurursan o kadar çok anket çıkar.') }}</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($surveyWalls as $n)
                    <a href="{{ route('offers', ['n' => $n->slug]) }}" class="btn btn-light fw-bold"><i class="bi bi-clipboard-data text-brand"></i> {{ $n->name }}</a>
                @endforeach
            </div>
        </div>
    </div>
@endif

@if ($checkin['enabled'] && ! $checkin['done'])
    <a href="{{ route('rewards') }}" class="card p-3 mb-4 text-decoration-none text-body bg-warning-subtle d-flex flex-row align-items-center gap-3">
        <span class="fs-3">🔥</span>
        <div class="flex-grow-1"><div class="fw-semibold">{{ __(':n günlük serin var. Bugünün ödülü: :a', ['n' => $user->streak, 'a' => money($checkin['amount'])]) }}</div>
            <div class="small text-muted">{{ $checkin['needs_activity'] ? __('Önce 1 görev veya anket tamamla, sonra ödülünü al.') : __('Ödülün hazır, hemen al!') }}</div></div>
        <i class="bi bi-chevron-right"></i>
    </a>
@endif
@if ($goalsLeft > 0)
    <div class="small text-muted mb-3"><i class="bi bi-bullseye"></i> {{ __('Bugün :n hedefin daha var.', ['n' => $goalsLeft]) }} <a href="{{ route('rewards') }}">{{ __('Hedeflere bak') }}</a></div>
@endif

@if ($activeClaims->isNotEmpty())
    <div class="card p-3 mb-4 border-start border-warning border-4">
        <div class="fw-semibold mb-2"><i class="bi bi-clock-history text-warning"></i> {{ __('Üzerindeki görevler') }}</div>
        @foreach ($activeClaims as $cl)
            <a href="{{ route('my-tasks.show', $cl) }}" class="d-flex justify-content-between text-decoration-none py-1">
                <span>{{ $cl->campaign->title }}</span><span class="small text-muted">{{ __(':m dk kaldı', ['m' => max(0, (int) now()->diffInMinutes($cl->expires_at, false))]) }}</span>
            </a>
        @endforeach
    </div>
@endif

<div class="d-flex align-items-center mb-3">
    <h2 class="h5 fw-bold mb-0">{{ __('Şimdi ne yapabilirim?') }}</h2>
    @if ($available)<a href="{{ route('tasks.index') }}" class="ms-auto small">{{ __('Tüm görevler (:n)', ['n' => $available]) }} →</a>@endif
</div>
@if ($suggested->isNotEmpty())
    <div class="row g-3 mb-4">
        @foreach ($suggested as $c)<div class="col-md-6 col-xl-4">@include('partials.task-card', ['c' => $c])</div>@endforeach
    </div>
@else
    <div class="card p-4 mb-4 bg-brand-soft">
        <div class="fw-semibold"><i class="bi bi-stars"></i> {{ __('Şu an yapabileceğin manuel görev kalmadı.') }}</div>
        <div class="small text-muted">{{ __('Ama kazanmaya devam edebilirsin: anketlerde her zaman yeni fırsat var.') }}</div>
        @if ($offerwalls->isNotEmpty())<a href="{{ route('offers') }}" class="btn btn-sm btn-brand mt-2"><i class="bi bi-clipboard-data"></i> {{ __('Anketlere git') }}</a>@endif
    </div>
@endif

@if ($offerWalls->isNotEmpty())
    <h2 class="h5 fw-bold mb-3">{{ __('Oyun ve uygulamalar') }}</h2>
    @include('partials.offerwall-cards', ['offerwalls' => $offerWalls])
@endif
<div class="row g-3 mt-2">
    <div class="col-lg-6">@include('partials.live-feed')</div>
    <div class="col-lg-6">@include('partials.community-teaser')</div>
</div>
@endsection
