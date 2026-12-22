@extends('layouts.app')
@section('title', __('Anketler'))
@section('content')
@if ($networks->isEmpty())
    <div class="card empty-state"><i class="bi bi-ui-checks"></i>{{ __('Henüz aktif anket duvarı yok.') }}</div>
@else
    <ul class="nav nav-pills mb-3 gap-1">
        @foreach ($networks as $n)
            <li class="nav-item"><a class="nav-link {{ $current?->id === $n->id ? 'active bg-brand' : 'bg-white' }}" href="{{ route('offers', ['n' => $n->slug]) }}">
                <i class="bi {{ $n->category === 'surveys' ? 'bi-clipboard-data' : 'bi-joystick' }}"></i> {{ $n->name }}</a></li>
        @endforeach
    </ul>
    <div class="row g-4">
        <div class="col-xl-9">
            @if ($current && ($url = $current->wallUrl(auth()->user())))
                <iframe src="{{ $url }}" class="wall-frame" allow="clipboard-write" referrerpolicy="no-referrer-when-downgrade"></iframe>
                <div class="small text-muted mt-2">{{ __('Duvar açılmazsa') }} <a href="{{ $url }}" target="_blank" rel="noopener">{{ __('yeni sekmede aç') }}</a>.</div>
            @else
                <div class="card empty-state">{{ __('Bu duvar henüz yapılandırılmadı.') }}</div>
            @endif
        </div>
        <div class="col-xl-3">
            <div class="card p-3">
                <div class="fw-semibold mb-2">{{ __('Son kazançların') }}</div>
                @forelse ($recent as $e)
                    <div class="d-flex justify-content-between small py-1 border-bottom"><span class="text-truncate me-2">{{ $e->description }}</span><span class="{{ $e->amount < 0 ? 'text-danger' : 'text-success' }} fw-semibold">{{ money($e->amount) }}</span></div>
                @empty
                    <div class="small text-muted">{{ __('Henüz kazanç yok. İlk anketini tamamla!') }}</div>
                @endforelse
                <div class="small text-muted mt-3">{{ __('Kazancın, ağ bize bildirdiği anda bakiyene eklenir. Gelmeyen kazançlar için destekle iletişime geç.') }}</div>
            </div>
        </div>
    </div>
@endif
@endsection
