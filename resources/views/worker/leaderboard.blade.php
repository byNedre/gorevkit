@extends('layouts.app')
@section('title', __('Liderlik Tablosu'))
@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <ul class="nav nav-pills mb-3 small">
            <li class="nav-item"><a class="nav-link {{ ! $last ? 'active bg-brand' : '' }}" href="{{ route('leaderboard') }}">{{ __('Bu hafta') }}</a></li>
            <li class="nav-item"><a class="nav-link {{ $last ? 'active bg-brand' : '' }}" href="{{ route('leaderboard', ['week' => 'last']) }}">{{ __('Geçen hafta') }}</a></li>
        </ul>
        @unless ($last)<p class="small text-muted">{{ __('Hafta :d tarihinde bitiyor. Onaylı görev başı 10, anket/teklif başı 2 puan.', ['d' => $endsAt->format('d.m.Y H:i')]) }}
            @if ($myRank) <strong>{{ __('Senin sıran: :r', ['r' => $myRank]) }}</strong>@endif</p>@endunless
        <div class="card"><div class="table-responsive"><table class="table mb-0">
            <thead><tr><th>#</th><th>{{ __('Kullanıcı') }}</th><th>{{ __('Puan') }}</th><th>{{ __('Ödül') }}</th></tr></thead>
            @forelse ($rows as $i => $r)
                <tr class="{{ $r['user']->id === auth()->id() ? 'table-warning' : '' }}">
                    <td class="fw-bold">{{ ['🥇', '🥈', '🥉'][$i] ?? $i + 1 }}</td>
                    <td>{{ $r['user']->displayName() }} <span class="badge text-bg-light">{{ __('Sv. :l', ['l' => $r['user']->level()]) }}</span></td>
                    <td>{{ $r['score'] }}</td>
                    <td class="text-success fw-semibold">{{ isset($prizes[$i]) ? money($prizes[$i]) : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty-state"><i class="bi bi-trophy"></i>{{ __('Bu hafta henüz puan alan yok. İlk sen ol!') }}</td></tr>
            @endforelse
        </table></div></div>
    </div>
    <div class="col-lg-4">
        <div class="card p-4">
            <h2 class="h6 fw-bold">{{ __('Son kazananlar') }}</h2>
            @forelse ($winners as $w)
                <div class="d-flex justify-content-between small py-1 border-bottom"><span>{{ $w->period }} · {{ $w->rank }}. {{ $w->user?->username }}</span><span class="text-success">{{ money($w->amount) }}</span></div>
            @empty
                <div class="small text-muted">{{ __('Henüz ödül dağıtılmadı.') }}</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
