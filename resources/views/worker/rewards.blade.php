@extends('layouts.app')
@section('title', __('Günlük Ödüller'))
@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        @if ($checkin['enabled'])
        <div class="card p-4 mb-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="fs-1">🔥</div>
                <div><div class="fw-bold fs-5">{{ __(':n günlük seri', ['n' => $user->streak]) }}</div>
                    <div class="small text-muted">{{ __('En iyi serin: :b gün', ['b' => $user->best_streak]) }} · <i class="bi bi-shield-check"></i> {{ __(':s seri koruma hakkı', ['s' => $checkin['shields']]) }}</div></div>
            </div>
            <div class="d-flex gap-2 mb-3 flex-wrap">
                @foreach ($checkin['rewards'] as $i => $r)
                    @php $day = $i + 1; $past = $checkin['done'] ? $day <= $checkin['cycle_day'] : $day < $checkin['cycle_day']; $now = ! $checkin['done'] && $day === $checkin['cycle_day']; @endphp
                    <div class="text-center rounded-3 p-2 flex-fill {{ $past ? 'bg-success-subtle' : ($now ? 'bg-brand text-white' : 'bg-light') }}" style="min-width:64px">
                        <div class="small">{{ __(':d. gün', ['d' => $day]) }}</div><div class="fw-bold small">{{ money($r) }}</div>
                    </div>
                @endforeach
            </div>
            @if ($checkin['done'])
                <div class="alert alert-success mb-0 small"><i class="bi bi-check-circle"></i> {{ __('Bugünün ödülünü aldın. Yarın yine gel, serin devam etsin!') }}</div>
            @elseif ($checkin['needs_activity'])
                <div class="alert alert-warning mb-0 small"><i class="bi bi-info-circle"></i> {{ __('Bugünün ödülünü (:a) almak için önce 1 görev veya anket tamamla.', ['a' => money($checkin['amount'])]) }}</div>
            @else
                <form method="post" action="{{ route('rewards.checkin') }}">@csrf<button class="btn btn-brand btn-lg w-100"><i class="bi bi-gift"></i> {{ __('Günlük ödülü al: :a', ['a' => money($checkin['amount'])]) }}</button></form>
                @if ($checkin['shields_used'])<div class="small text-muted mt-2">{{ __('Kaçırdığın gün için :n seri koruma hakkın kullanılacak.', ['n' => $checkin['shields_used']]) }}</div>@endif
            @endif
            <div class="small text-muted mt-2">{{ __('30. günde ek :b bonus. Her ay :s seri koruma hakkı verilir: bir gün kaçırırsan serin bozulmaz.', ['b' => money(setting('checkin_day30_bonus')), 's' => setting('monthly_shields')]) }}</div>
        </div>
        @endif

        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-bullseye text-brand"></i> {{ __('Bugünün hedefleri') }}</h2>
            @forelse ($goals as $g)
                @php $pct = min(100, (int) round($g['progress'] * 100 / max(0.01, (float) $g['goal']->target))); @endphp
                <div class="d-flex align-items-center gap-3 py-2 border-bottom">
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold">{{ $g['goal']->title }}</div>
                        <div class="progress mt-1" style="height:6px"><div class="progress-bar {{ $g['done'] ? 'bg-success' : 'bg-brand' }}" style="width: {{ $pct }}%"></div></div>
                        <div class="small text-muted">{{ $g['goal']->metric === 'earned_amount' ? money($g['progress']).' / '.money($g['goal']->target) : (int) $g['progress'].' / '.(int) $g['goal']->target }}</div>
                    </div>
                    @if ($g['claimed'])<span class="badge text-bg-success"><i class="bi bi-check2"></i> {{ money($g['goal']->reward) }}</span>
                    @elseif ($g['done'])<form method="post" action="{{ route('rewards.goal', $g['goal']) }}">@csrf<button class="btn btn-sm btn-success">+{{ money($g['goal']->reward) }}</button></form>
                    @else<span class="reward-badge">+{{ money($g['goal']->reward) }}</span>@endif
                </div>
            @empty
                <div class="text-muted small">{{ __('Bugün için hedef yok.') }}</div>
            @endforelse
            @if ($chest['reward'] > 0 && count($goals))
                <div class="mt-3 p-3 rounded-3 {{ $chest['ready'] ? 'bg-warning-subtle' : 'bg-light' }} d-flex align-items-center gap-3">
                    <div class="fs-2">🎁</div>
                    <div class="flex-grow-1"><div class="fw-semibold">{{ __('Günlük sandık') }}</div><div class="small text-muted">{{ __('Tüm hedefleri tamamla, ek :a kazan.', ['a' => money($chest['reward'])]) }}</div></div>
                    @if ($chest['claimed'])<span class="badge text-bg-success">{{ __('Açıldı') }}</span>
                    @elseif ($chest['ready'])<form method="post" action="{{ route('rewards.chest') }}">@csrf<button class="btn btn-warning">{{ __('Sandığı aç') }}</button></form>
                    @else<i class="bi bi-lock text-muted fs-4"></i>@endif
                </div>
            @endif
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card p-4 mb-4">
            <h2 class="h6 fw-bold"><i class="bi bi-star text-warning"></i> {{ __('Seviye :l', ['l' => $user->level()]) }}</h2>
            @php $into = $user->xp % 100; @endphp
            <div class="progress mb-1" style="height:10px"><div class="progress-bar bg-warning" style="width: {{ $into }}%"></div></div>
            <div class="small text-muted mb-2">{{ __('Sonraki seviyeye :x XP kaldı', ['x' => 100 - $into]) }}</div>
            <ul class="small mb-0 ps-3">
                <li>{{ __('Onaylanan her görev 10 XP, her anket/teklif 2 XP verir.') }}</li>
                <li>{{ __('Şu anki seviye bonusun: anket kazancına +%:b', ['b' => rtrim(rtrim(number_format($levelBonus, 1, ',', ''), '0'), ',') ?: '0']) }}</li>
                @if ($nextLevelBonus > $levelBonus)<li>{{ __('Bir sonraki seviyede: +%:b', ['b' => rtrim(rtrim(number_format($nextLevelBonus, 1, ',', ''), '0'), ',')]) }}</li>@endif
            </ul>
        </div>
        @if ($onboarding['visible'])
            <div class="card p-4 mb-4 border-start border-brand border-4" style="border-color: var(--brand) !important">
                <h2 class="h6 fw-bold"><i class="bi bi-rocket-takeoff text-brand"></i> {{ __('Başlangıç rehberi') }}</h2>
                <p class="small text-muted">{{ __('Bu adımları tamamla, :a hoş geldin ödülü kazan.', ['a' => money($onboarding['reward'])]) }}</p>
                @foreach ($onboarding['steps'] as $st)
                    <a href="{{ $st['url'] }}" class="d-flex gap-2 py-1 text-decoration-none {{ $st['done'] ? 'text-success' : 'text-body' }}">
                        <i class="bi {{ $st['done'] ? 'bi-check-circle-fill' : 'bi-circle' }}"></i> <span class="{{ $st['done'] ? 'text-decoration-line-through' : '' }}">{{ $st['label'] }}</span></a>
                @endforeach
                @if ($onboarding['complete'])<form method="post" action="{{ route('rewards.onboarding') }}" class="mt-2">@csrf<button class="btn btn-brand w-100">{{ __('Ödülü al: :a', ['a' => money($onboarding['reward'])]) }}</button></form>@endif
            </div>
        @endif
        @if (setting('leaderboard_enabled') === '1')
            <a href="{{ route('leaderboard') }}" class="card p-4 text-decoration-none text-body task-card">
                <div class="d-flex align-items-center gap-3"><div class="fs-2">🏆</div>
                    <div><div class="fw-semibold">{{ __('Haftalık liderlik tablosu') }}</div><div class="small text-muted">{{ __('Her pazartesi ilk :n kişiye ödül.', ['n' => count(array_filter(explode(',', setting('leaderboard_prizes'))))]) }}</div></div>
                    <i class="bi bi-chevron-right ms-auto"></i></div>
            </a>
        @endif
    </div>
</div>
@endsection
