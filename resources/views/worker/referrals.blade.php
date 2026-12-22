@extends('layouts.app')
@section('title', __('Arkadaşını Davet Et'))
@section('content')
@php $link = route('register', ['ref' => $user->referral_code]); @endphp
<div class="card p-4 mb-4">
    <h2 class="h5 fw-bold">{{ __('Davet et, birlikte kazanın') }}</h2>
    <p class="text-muted">{{ __('Davet ettiğin arkadaşların ilk :d gün boyunca kazandığının %:p kadarı site tarafından sana ödenir. Arkadaşının kazancından kesinti yapılmaz.', ['d' => setting('referral_days'), 'p' => setting('referral_percent')]) }}</p>
    <div class="input-group"><input class="form-control" value="{{ $link }}" readonly><button class="btn btn-brand" data-copy="{{ $link }}"><i class="bi bi-clipboard"></i></button></div>
    <div class="row g-3 mt-2">
        <div class="col-6"><div class="bg-light rounded p-3"><div class="small text-muted">{{ __('Davet ettiklerin') }}</div><div class="fs-4 fw-bold">{{ $referrals->total() }}</div></div></div>
        <div class="col-6"><div class="bg-light rounded p-3"><div class="small text-muted">{{ __('Referans kazancın') }}</div><div class="fs-4 fw-bold text-success">{{ money($earned) }}</div></div></div>
    </div>
</div>
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>{{ __('Kullanıcı') }}</th><th>{{ __('Onaylı görev') }}</th><th>{{ __('Katılım') }}</th></tr></thead>
    @forelse ($referrals as $r)
        <tr><td>{{ $r->username }}</td><td>{{ $r->approved_tasks }}</td><td class="text-muted small">{{ $r->created_at->format('d.m.Y') }}</td></tr>
    @empty
        <tr><td colspan="3" class="text-muted">{{ __('Henüz davet ettiğin kimse yok.') }}</td></tr>
    @endforelse
</table></div></div>
<div class="mt-3">{{ $referrals->links() }}</div>
@endsection
