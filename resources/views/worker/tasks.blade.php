@extends('layouts.app')
@section('title', __('Görevler'))
@section('content')
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('tasks.index', ['sort' => request('sort')]) }}" class="btn btn-sm {{ request('platform') ? 'btn-light' : 'btn-brand' }}">{{ __('Tümü') }}</a>
    @foreach ($platforms as $p)
        <a href="{{ route('tasks.index', ['platform' => $p->id, 'sort' => request('sort')]) }}" class="btn btn-sm {{ request('platform') == $p->id ? 'btn-brand' : 'btn-light' }}"><i class="bi {{ $p->icon }}"></i> {{ $p->name }}</a>
    @endforeach
    <div class="ms-auto">
        <select class="form-select form-select-sm" onchange="location.href=this.value">
            <option value="{{ route('tasks.index', ['platform' => request('platform'), 'sort' => 'reward']) }}" @selected(request('sort', 'reward') === 'reward')>{{ __('En çok kazandıran') }}</option>
            <option value="{{ route('tasks.index', ['platform' => request('platform'), 'sort' => 'new']) }}" @selected(request('sort') === 'new')>{{ __('En yeni') }}</option>
        </select>
    </div>
</div>
@if ($campaigns->isEmpty())
    <div class="card empty-state mb-4"><i class="bi bi-inbox"></i>{{ __('Bu filtrede yapabileceğin görev yok.') }}
        @if ($offerwalls->isNotEmpty())<div class="mt-1">{{ __('Anketlerle kazanmaya devam et:') }}</div>@endif
    </div>
    @if ($offerwalls->isNotEmpty())@include('partials.offerwall-cards')@endif
@else
    <div class="row g-3">
        @foreach ($campaigns as $c)<div class="col-md-6 col-xl-4">@include('partials.task-card', ['c' => $c])</div>@endforeach
    </div>
    <div class="mt-3">{{ $campaigns->links() }}</div>
@endif
@endsection
