<div class="row g-3">
    @foreach ($offerwalls as $n)
        <div class="col-6 col-md-4 col-xl-3">
            <a href="{{ route('offers', ['n' => $n->slug]) }}" class="card p-3 text-decoration-none text-body h-100 task-card">
                <i class="bi {{ $n->category === 'surveys' ? 'bi-clipboard-data' : 'bi-joystick' }} fs-3 text-brand"></i>
                <div class="fw-semibold mt-1">{{ $n->name }}</div>
                <div class="small text-muted">{{ $n->category === 'surveys' ? __('Anketler') : __('Oyun ve uygulamalar') }}</div>
            </a>
        </div>
    @endforeach
</div>
