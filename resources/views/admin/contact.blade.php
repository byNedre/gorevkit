@extends('layouts.app')
@section('title', __('İletişim Mesajları'))
@section('content')
<div class="card"><div class="table-responsive"><table class="table mb-0 align-top">
    <thead><tr><th>{{ __('Gönderen') }}</th><th>{{ __('Konu') }}</th><th>{{ __('Mesaj') }}</th><th>{{ __('Tarih') }}</th><th></th></tr></thead>
    @forelse ($messages as $m)
        <tr class="{{ $m->read_at ? '' : 'table-warning' }}">
            <td class="small"><div class="fw-semibold">{{ $m->name }}</div><a href="mailto:{{ $m->email }}?subject={{ rawurlencode('Re: '.$m->subject) }}">{{ $m->email }}</a><div class="text-muted">{{ $m->ip }}</div></td>
            <td class="small"><span class="badge text-bg-light border">{{ $topics[$m->topic] ?? $m->topic }}</span><div class="fw-semibold mt-1">{{ $m->subject }}</div></td>
            <td class="small" style="max-width: 420px; white-space: pre-line">{{ $m->message }}</td>
            <td class="small text-muted text-nowrap">{{ $m->created_at->diffForHumans() }}</td>
            <td class="text-nowrap">
                <form method="post" action="{{ route('admin.contact.read', $m) }}" class="d-inline">@csrf<button class="btn btn-sm btn-light" title="{{ $m->read_at ? __('Okunmadı yap') : __('Okundu yap') }}"><i class="bi {{ $m->read_at ? 'bi-envelope' : 'bi-envelope-open' }}"></i></button></form>
                <form method="post" action="{{ route('admin.contact.delete', $m) }}" class="d-inline" onsubmit="return confirm('{{ __('Silinsin mi?') }}')">@csrf<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="empty-state"><i class="bi bi-inbox"></i>{{ __('Kayıt yok.') }}</td></tr>
    @endforelse
</table></div></div>
<div class="mt-3">{{ $messages->links() }}</div>
@endsection
