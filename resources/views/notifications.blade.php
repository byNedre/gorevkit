@extends('layouts.app')
@section('title', __('Bildirimler'))
@section('content')
@if (setting('webpush_enabled') === '1')
<div class="card p-3 mb-3 d-flex flex-row align-items-center gap-3 flex-wrap">
    <i class="bi bi-phone-vibrate fs-3 text-brand"></i>
    <div class="flex-grow-1"><div class="fw-bold">{{ __('Yeni görev çıkınca haberin olsun') }}</div><div class="small text-muted">{{ __('Onaylar, ödemeler ve yeni görevler site kapalıyken bile telefonuna gelsin.') }}</div></div>
    <button type="button" data-push-enable class="btn btn-brand d-none"><i class="bi bi-bell-fill"></i> {{ __('Bildirimleri aç') }}</button>
    <span data-push-done class="text-success fw-semibold d-none"><i class="bi bi-check-circle-fill"></i> {{ __('Açıldı') }}</span>
</div>
@endif
<div class="card"><div class="list-group list-group-flush">
    @forelse ($items as $n)
        <a href="{{ $n->data['url'] ?? '#' }}" class="list-group-item list-group-item-action d-flex gap-3 {{ $n->read_at ? '' : 'bg-brand-soft' }}">
            <i class="bi {{ $n->data['icon'] ?? 'bi-bell' }} fs-5 text-brand"></i>
            <div class="flex-grow-1">{{ \App\Notifications\SiteNotification::render($n->data) }}<div class="small text-muted">{{ $n->created_at->diffForHumans() }}</div></div>
        </a>
    @empty
        <div class="empty-state"><i class="bi bi-bell"></i>{{ __('Bildirimin yok.') }}</div>
    @endforelse
</div></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
