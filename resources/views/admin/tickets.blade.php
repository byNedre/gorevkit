@extends('layouts.app')
@section('title', __('Destek Biletleri'))
@section('content')
@include('admin._tabs', ['current' => $status, 'tabs' => ['open' => __('Yanıt bekleyen'), 'answered' => __('Yanıtlandı'), 'closed' => __('Kapalı'), 'all' => __('Tümü')]])
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>#</th><th>{{ __('Konu') }}</th><th>{{ __('Kullanıcı') }}</th><th>{{ __('Tür') }}</th><th>{{ __('Son hareket') }}</th></tr></thead>
    @forelse ($tickets as $t)
        <tr><td>{{ $t->id }}</td><td><a href="{{ route('admin.tickets.show', $t) }}" class="fw-semibold">{{ $t->subject }}</a></td>
            <td>{{ $t->user->username }}</td><td class="small">{{ $labels[$t->category] ?? $t->category }}</td><td class="small text-muted">{{ $t->last_reply_at?->diffForHumans() }}</td></tr>
    @empty
        <tr><td colspan="5" class="empty-state"><i class="bi bi-inbox"></i>{{ __('Kayıt yok.') }}</td></tr>
    @endforelse
</table></div></div>
<div class="mt-3">{{ $tickets->links() }}</div>
@endsection
