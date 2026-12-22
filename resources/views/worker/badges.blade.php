@extends('layouts.app')
@section('title', __('Rozetler'))
@section('content')
<div class="card p-4 mb-4 d-flex flex-row align-items-center gap-3">
    <div class="fs-1">🏅</div>
    <div>
        <div class="fw-bold fs-5">{{ __(':n / :t rozet', ['n' => $mine->count(), 't' => $badges->count()]) }}</div>
        <div class="small text-muted">{{ __('Görev yaptıkça, serini sürdürdükçe ve arkadaş davet ettikçe yeni rozetler açılır.') }}</div>
        @if ($u->hasCrown())<div class="mt-1 badge text-bg-warning">👑 {{ __('Bu hafta Şampiyon Tacı sende!') }}</div>@endif
    </div>
</div>
<div class="row g-3">
    @foreach ($badges as $b)
        @php $have = $mine->has($b->id); $p = $progress[$b->metric] ?? 0; @endphp
        <div class="col-6 col-md-4 col-xl-3">
            <div class="badge-tile {{ $have ? '' : 'locked' }}">
                <div class="ico" style="background: {{ $b->color }}"><i class="bi {{ $b->icon }}"></i></div>
                <div class="fw-semibold">{{ $b->name }}</div>
                <div class="small text-muted">{{ $labels[$b->metric] ?? $b->metric }}: {{ number_format($b->threshold, 0, ',', '.') }}</div>
                @if ($have)
                    <div class="small text-success mt-1"><i class="bi bi-check2-circle"></i> {{ \Carbon\Carbon::parse($mine[$b->id])->format('d.m.Y') }}</div>
                @else
                    <div class="progress mt-2" style="height:6px"><div class="progress-bar bg-brand" style="width: {{ min(100, $b->threshold ? $p / $b->threshold * 100 : 0) }}%"></div></div>
                    <div class="small text-muted mt-1">{{ min($p, $b->threshold) }} / {{ $b->threshold }}</div>
                @endif
            </div>
        </div>
    @endforeach
</div>
@endsection
