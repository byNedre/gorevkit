@extends('layouts.app')
@section('title', __('Görev Ver'))
@section('content')
@foreach ($announcements as $a)
    <div class="alert alert-info"><strong>{{ loc($a, 'title') }}</strong>@if(loc($a, 'body'))<div class="small">{!! nl2br(e(loc($a, 'body'))) !!}</div>@endif</div>
@endforeach
<div class="row g-3 mb-4">
    @foreach ([
        [__('Reklam bakiyesi'), money($user->ad_balance), 'bi-wallet2', 'primary'],
        [__('Yayındaki kampanya'), $stats['active'], 'bi-broadcast', 'success'],
        [__('Onayını bekleyen kanıt'), $stats['pending_review'], 'bi-hourglass-split', 'warning'],
        [__('Tamamlanan işlem'), number_format($stats['completed'], 0, ',', '.'), 'bi-check2-all', 'info'],
    ] as [$l, $v, $i, $c])
        <div class="col-6 col-xl-3"><div class="card p-3 stat"><div class="d-flex gap-3 align-items-center">
            <div class="icon bg-{{ $c }}-subtle text-{{ $c }}"><i class="bi {{ $i }}"></i></div>
            <div><div class="small text-muted">{{ $l }}</div><div class="fw-bold fs-5">{{ $v }}</div></div>
        </div></div></div>
    @endforeach
</div>
<div class="card p-4 mb-4 bg-brand-soft d-flex flex-md-row gap-3 align-items-md-center">
    <div class="flex-grow-1"><div class="fw-bold">{{ __('Hesabını, videonu veya işletmeni gerçek kullanıcılarla büyüt') }}</div>
        <div class="small text-muted">{{ __('Kazancını reklam bakiyesine aktarırsan %:b bonus alırsın.', ['b' => setting('wd_ad_balance_bonus')]) }}</div></div>
    <a href="{{ route('advertiser.campaigns.create') }}" class="btn btn-brand"><i class="bi bi-plus-lg"></i> {{ __('Yeni kampanya') }}</a>
</div>
<div class="card">
    <div class="card-header bg-white fw-semibold">{{ __('Son kampanyalar') }}</div>
    @include('advertiser._table', ['campaigns' => $recent])
</div>
@endsection
