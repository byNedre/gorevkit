@extends('layouts.app')
@section('title', __('Destek'))
@section('content')
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('support.create') }}" class="btn btn-brand"><i class="bi bi-plus-lg"></i> {{ __('Yeni bilet') }}</a>
    <a href="{{ route('support.create', ['category' => 'offerwall_missing']) }}" class="btn btn-outline-brand"><i class="bi bi-question-circle"></i> {{ __('Kazancım gelmedi') }}</a>
    @if (setting('page_faq'))<a href="{{ route('page', 'faq') }}" class="btn btn-light ms-auto">{{ __('Sık Sorulan Sorular') }}</a>@endif
</div>
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>#</th><th>{{ __('Konu') }}</th><th>{{ __('Durum') }}</th><th>{{ __('Son hareket') }}</th></tr></thead>
    @forelse ($tickets as $t)
        <tr><td>{{ $t->id }}</td><td><a href="{{ route('support.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->subject }}</a></td>
            <td>@include('support._status', ['s' => $t->status])</td><td class="small text-muted">{{ $t->last_reply_at?->diffForHumans() }}</td></tr>
    @empty
        <tr><td colspan="4" class="empty-state"><i class="bi bi-life-preserver"></i>{{ __('Henüz destek biletin yok.') }}</td></tr>
    @endforelse
</table></div></div>
<div class="mt-3">{{ $tickets->links() }}</div>
@endsection
