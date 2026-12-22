@extends('layouts.app')
@section('title', __('Kampanyalar'))
@section('content')
@include('admin._tabs', ['current' => $status, 'tabs' => ['pending' => __('Onay bekleyen'), 'active' => __('Yayında'), 'paused' => __('Durdurulan'), 'completed' => __('Tamamlanan'), 'all' => __('Tümü')]])
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>{{ __('Kampanya') }}</th><th>{{ __('Görev veren') }}</th><th>{{ __('Adet') }}</th><th>{{ __('Fiyat / Ödül') }}</th><th>{{ __('Durum') }}</th><th></th></tr></thead>
    @forelse ($campaigns as $c)
        <tr>
            <td><div class="small text-muted">{{ $c->taskType->platform->name }} · {{ $c->taskType->name }}</div><div class="fw-semibold">{{ $c->title }}</div>
                <a href="{{ $c->target_url }}" target="_blank" rel="noopener" class="small text-break">{{ \Illuminate\Support\Str::limit($c->target_url, 60) }}</a>
                @if ($c->description)<div class="small text-muted">{{ \Illuminate\Support\Str::limit($c->description, 120) }}</div>@endif</td>
            <td><a href="{{ route('admin.users.show', $c->user) }}">{{ $c->user->username }}</a></td>
            <td>{{ $c->completed_count }}/{{ $c->quantity }}</td>
            <td class="small">{{ money($c->unit_price) }}<br><span class="text-success">{{ money($c->worker_reward) }}</span></td>
            <td>@include('partials.status', ['s' => $c->status])</td>
            <td class="text-end text-nowrap">
                @php $actions = match($c->status) { 'pending' => ['approve' => ['success', __('Onayla')], 'reject' => ['outline-danger', __('Reddet')]], 'active' => ['pause' => ['light', __('Durdur')], 'cancel' => ['outline-danger', __('Kapat')]], 'paused' => ['resume' => ['success', __('Yayına al')], 'cancel' => ['outline-danger', __('Kapat')]], default => [] }; @endphp
                @foreach ($actions as $a => [$cls, $label])
                    <form method="post" action="{{ route('admin.campaigns.action', $c) }}" class="d-inline" @if(in_array($a, ['reject', 'cancel'])) onsubmit="const r = prompt('{{ __('Neden?') }}'); if (r === null) return false; this.reason.value = r;" @endif>
                        @csrf<input type="hidden" name="action" value="{{ $a }}"><input type="hidden" name="reason"><button class="btn btn-sm btn-{{ $cls }}">{{ $label }}</button></form>
                @endforeach
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty-state"><i class="bi bi-inbox"></i>{{ __('Kayıt yok.') }}</td></tr>
    @endforelse
</table></div></div>
<div class="mt-3">{{ $campaigns->links() }}</div>
@endsection
