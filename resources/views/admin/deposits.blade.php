@extends('layouts.app')
@section('title', __('Bakiye Yüklemeleri'))
@section('content')
@include('admin._tabs', ['current' => $status, 'tabs' => ['pending' => __('Bekleyen'), 'approved' => __('Onaylanan'), 'rejected' => __('Reddedilen'), 'all' => __('Tümü')]])
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>#</th><th>{{ __('Kullanıcı') }}</th><th>{{ __('Tutar') }}</th><th>{{ __('Gönderen') }}</th><th>{{ __('Durum') }}</th><th></th></tr></thead>
    @forelse ($deposits as $d)
        <tr>
            <td>{{ $d->id }}</td>
            <td><a href="{{ route('admin.users.show', $d->user) }}">{{ $d->user->username }}</a><div class="small text-muted">{{ $d->created_at->format('d.m.Y H:i') }}</div></td>
            <td class="fw-bold">{{ money($d->amount) }}<div class="small text-muted fw-normal">{{ $d->method === 'paytr' ? 'PayTR · '.$d->merchant_oid : __('Havale') }}</div></td>
            <td class="small">{{ $d->sender_name }}<div class="text-muted">{{ $d->reference }}</div></td>
            <td>@include('partials.status', ['s' => $d->status]) <div class="small text-muted">{{ $d->admin_note }}</div></td>
            <td style="min-width: 260px">
                @if ($d->status === 'pending')
                    <form method="post" action="{{ route('admin.deposits.action', $d) }}" class="d-flex gap-1 mb-1">@csrf<input type="hidden" name="action" value="approve">
                        <input type="number" step="0.01" name="amount" value="{{ $d->amount }}" class="form-control form-control-sm" title="{{ __('Hesaba geçen tutar') }}"><button class="btn btn-sm btn-success text-nowrap">{{ __('Onayla') }}</button></form>
                    <form method="post" action="{{ route('admin.deposits.action', $d) }}" class="d-flex gap-1">@csrf<input type="hidden" name="action" value="reject">
                        <input name="note" class="form-control form-control-sm" placeholder="{{ __('Red nedeni') }}"><button class="btn btn-sm btn-outline-danger">{{ __('Reddet') }}</button></form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty-state"><i class="bi bi-inbox"></i>{{ __('Kayıt yok.') }}</td></tr>
    @endforelse
</table></div></div>
<div class="mt-3">{{ $deposits->links() }}</div>
@endsection
