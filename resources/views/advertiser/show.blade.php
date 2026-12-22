@extends('layouts.app')
@section('title', $campaign->title)
@section('content')
<div class="card p-4 mb-4">
    <div class="d-flex flex-wrap gap-3 align-items-center">
        @include('partials.platform-icon', ['p' => $campaign->taskType->platform])
        <div class="flex-grow-1"><div class="small text-muted">{{ $campaign->taskType->platform->name }} · {{ $campaign->taskType->name }}</div>
            <div class="fw-bold fs-5">{{ $campaign->title }} @include('partials.status', ['s' => $campaign->status])</div>
            <a href="{{ $campaign->target_url }}" target="_blank" rel="noopener" class="small">{{ $campaign->target_url }}</a></div>
        <div class="d-flex gap-2">
            @if (in_array($campaign->status, ['active', 'paused']))
                <form method="post" action="{{ route('advertiser.campaigns.toggle', $campaign) }}">@csrf<button class="btn btn-light">{{ $campaign->status === 'active' ? __('Durdur') : __('Devam ettir') }}</button></form>
            @endif
            @if (in_array($campaign->status, ['pending', 'active', 'paused']))
                <form method="post" action="{{ route('advertiser.campaigns.cancel', $campaign) }}" data-confirm="{{ __('Kampanya kapatılacak ve kalan bütçe iade edilecek. Emin misin?') }}">@csrf<button class="btn btn-outline-danger">{{ __('Kapat ve iade al') }}</button></form>
            @endif
        </div>
    </div>
    @if ($campaign->reject_reason)<div class="alert alert-danger small mt-3 mb-0">{{ $campaign->reject_reason }}</div>@endif
    <div class="row g-3 mt-2 small">
        <div class="col-6 col-md-3"><div class="bg-light rounded p-2">{{ __('Tamamlanan') }}<div class="fw-bold fs-6">{{ $campaign->completed_count }} / {{ $campaign->quantity }}</div></div></div>
        <div class="col-6 col-md-3"><div class="bg-light rounded p-2">{{ __('Yapılıyor / onay bekliyor') }}<div class="fw-bold fs-6">{{ $campaign->reserved_count }}</div></div></div>
        <div class="col-6 col-md-3"><div class="bg-light rounded p-2">{{ __('Harcanan') }}<div class="fw-bold fs-6">{{ money($campaign->budget_spent) }}</div></div></div>
        <div class="col-6 col-md-3"><div class="bg-light rounded p-2">{{ __('İade edilen') }}<div class="fw-bold fs-6">{{ money($campaign->budget_refunded) }}</div></div></div>
    </div>
</div>
<ul class="nav nav-pills mb-3 small">
    @foreach (['submitted' => __('Onay bekleyen'), 'approved' => __('Onaylanan'), 'rejected' => __('Reddedilen')] as $k => $l)
        <li class="nav-item"><a class="nav-link {{ $status === $k ? 'active bg-brand' : '' }}" href="?status={{ $k }}">{{ $l }}</a></li>
    @endforeach
</ul>
@if ($status === 'submitted' && setting('advertiser_review') === '1')
    <p class="small text-muted">{{ __(':h saat içinde işlem yapmadığın kanıtlar otomatik onaylanır.', ['h' => setting('auto_approve_hours')]) }}</p>
@endif
<form method="post" action="{{ route('advertiser.campaigns.bulk', $campaign) }}" id="bulk">@csrf</form>
<div class="card"><div class="table-responsive"><table class="table mb-0">
    @forelse ($claims as $cl)
        <tr>
            @if ($status === 'submitted')<td><input type="checkbox" class="form-check-input" name="ids[]" value="{{ $cl->id }}" form="bulk"></td>@endif
            <td>@if ($cl->proof_image)<a href="{{ route('proof', $cl) }}" target="_blank"><img src="{{ route('proof', $cl) }}" class="proof-thumb" alt=""></a>@endif</td>
            <td><div class="fw-semibold">{{ $cl->user->username }}</div><div class="small">{{ $cl->proof_text }}</div>
                @if ($cl->account_handle)<div class="small"><i class="bi bi-person-badge"></i> {{ __('Hesap:') }} <strong>{{ '@'.$cl->account_handle }}</strong></div>@endif
                @if ($cl->assigned_comment)<div class="small text-muted">{{ __('Atanan yorum:') }} {{ $cl->assigned_comment }}</div>@endif
                @if ($cl->reject_reason)<div class="small text-danger">{{ $cl->reject_reason }}</div>@endif
                <div class="small text-muted">{{ $cl->submitted_at?->format('d.m.Y H:i') }}</div></td>
            <td class="text-end">
                @if ($status === 'submitted' && setting('advertiser_review') === '1')
                    <form method="post" action="{{ route('advertiser.claims.review', $cl) }}" class="d-inline">@csrf<input type="hidden" name="action" value="approve"><button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i></button></form>
                    <form method="post" action="{{ route('advertiser.claims.review', $cl) }}" class="d-inline-flex gap-1 mt-1">@csrf<input type="hidden" name="action" value="reject">
                        <input name="reason" class="form-control form-control-sm" placeholder="{{ __('Red nedeni') }}" required style="width:140px"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button></form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td class="empty-state"><i class="bi bi-inbox"></i>{{ __('Bu listede kayıt yok.') }}</td></tr>
    @endforelse
</table></div></div>
@if ($status === 'submitted' && $claims->isNotEmpty() && setting('advertiser_review') === '1')
    <button form="bulk" class="btn btn-success mt-3"><i class="bi bi-check2-all"></i> {{ __('Seçilenleri onayla') }}</button>
@endif
<div class="mt-3">{{ $claims->links() }}</div>
@endsection
