@extends('layouts.app')
@section('title', __('İşlem Kayıtları'))
@section('content')
<div class="card"><div class="table-responsive"><table class="table mb-0 small">
    <thead><tr><th>{{ __('Yönetici') }}</th><th>{{ __('İşlem') }}</th><th>{{ __('Kayıt') }}</th><th>{{ __('Ayrıntı') }}</th><th>IP</th><th>{{ __('Tarih') }}</th></tr></thead>
    @foreach ($logs as $l)
        <tr><td>{{ $l->user?->username ?? '-' }}</td><td><code>{{ $l->action }}</code></td><td>{{ class_basename($l->subject_type) }} {{ $l->subject_id }}</td>
            <td class="text-muted text-break" style="max-width:360px">{{ $l->data ? json_encode($l->data, JSON_UNESCAPED_UNICODE) : '' }}</td><td>{{ $l->ip }}</td><td class="text-nowrap">{{ $l->created_at->format('d.m.Y H:i') }}</td></tr>
    @endforeach
</table></div></div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
