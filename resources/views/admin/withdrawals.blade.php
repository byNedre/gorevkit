@extends('layouts.app')
@section('title', __('Çekim Talepleri'))
@section('content')
@php $labels = ['bank' => __('Banka havalesi'), 'papara' => 'Papara', 'google_play' => 'Google Play', 'app_store' => 'App Store', 'steam' => 'Steam', 'playstation' => 'PlayStation']; @endphp
@include('admin._tabs', ['current' => $status, 'tabs' => ['pending' => __('Bekleyen'), 'paid' => __('Ödenen'), 'rejected' => __('Reddedilen'), 'all' => __('Tümü')]])
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>#</th><th>{{ __('Kullanıcı') }}</th><th>{{ __('Yöntem') }}</th><th>{{ __('Tutar') }}</th><th>{{ __('Bilgiler') }}</th><th>{{ __('Durum') }}</th><th></th></tr></thead>
    @forelse ($withdrawals as $w)
        @php $first = $w->user->withdrawals()->where('status', 'paid')->where('method', '!=', 'ad_balance')->doesntExist(); @endphp
        <tr>
            <td>{{ $w->id }}</td>
            <td><a href="{{ route('admin.users.show', $w->user) }}">{{ $w->user->username }}</a> @include('partials.trust', ['u' => $w->user]) @if($first)<span class="badge text-bg-warning">{{ __('İlk çekim') }}</span>@endif
                <div class="small text-muted">{{ $w->user->approved_tasks }}✓ {{ $w->user->rejected_tasks }}✗ · {{ $w->created_at->format('d.m.Y H:i') }}</div></td>
            <td>{{ $labels[$w->method] ?? $w->method }}</td>
            <td class="fw-bold">{{ money($w->amount) }}</td>
            <td class="small">@foreach ((array) $w->details as $k => $v)<div><span class="text-muted">{{ $k }}:</span> <span class="user-select-all">{{ $v }}</span></div>@endforeach
                @if ($w->payout_code)<div><code>{{ $w->payout_code }}</code></div>@endif @if ($w->admin_note)<div class="text-muted">{{ $w->admin_note }}</div>@endif</td>
            <td>@include('partials.status', ['s' => $w->status])</td>
            <td style="min-width: 230px">
                @if ($w->status === 'pending')
                    <form method="post" action="{{ route('admin.withdrawals.action', $w) }}" class="mb-1 d-flex gap-1">@csrf<input type="hidden" name="action" value="pay">
                        @if (! in_array($w->method, ['bank', 'papara']))<input name="code" class="form-control form-control-sm" placeholder="{{ __('Hediye kodu') }}" required>@endif
                        <button class="btn btn-sm btn-success text-nowrap">{{ __('Ödendi') }}</button></form>
                    <form method="post" action="{{ route('admin.withdrawals.action', $w) }}" class="d-flex gap-1">@csrf<input type="hidden" name="action" value="reject">
                        <input name="note" class="form-control form-control-sm" placeholder="{{ __('Red nedeni') }}" required><button class="btn btn-sm btn-outline-danger">{{ __('Reddet') }}</button></form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="empty-state"><i class="bi bi-inbox"></i>{{ __('Kayıt yok.') }}</td></tr>
    @endforelse
</table></div></div>
<div class="mt-3">{{ $withdrawals->links() }}</div>
@endsection
