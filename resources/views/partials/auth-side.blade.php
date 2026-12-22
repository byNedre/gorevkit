@php
    $feedItems = app(\App\Services\CommunityService::class)->liveFeed(8);
    $openIds = \App\Models\Campaign::where('status', 'active')->whereColumn('completed_count', '<', 'quantity')->orderByDesc('worker_reward')->limit(6)->pluck('id');
    $open = \App\Models\Campaign::with('taskType.platform')->whereIn('id', $openIds)->get()->filter(fn ($c) => $c->taskType?->platform);
    $slots = (int) $open->sum(fn ($c) => $c->remaining());
    $authToasts = collect($feedItems)->map(fn ($f) => ['icon' => 'bi-lightning-charge-fill', 'title' => $f['user'], 'text' => $f['text'], 'amount' => '+'.money($f['amount']), 'ago' => $f['ago']])
        ->concat($open->map(fn ($c) => ['icon' => $c->taskType->platform->icon ?: 'bi-globe', 'color' => $c->taskType->platform->color, 'title' => __('Yeni görev'), 'text' => $c->taskType->platform->name.' · '.$c->taskType->name, 'amount' => '+'.money($c->worker_reward), 'ago' => '']))
        ->take(10)->values();
@endphp
<div class="auth-side h-100 p-4 p-lg-5 d-flex flex-column">
    <span class="blob blob-1"></span><span class="blob blob-2"></span>
    <div class="position-relative">
        @if ($slots > 0)<span class="live-pill mb-3"><span class="dot"></span> {{ __('Şu an :n görev yeri açık', ['n' => number_format($slots, 0, ',', '.')]) }}</span>@endif
        <h2 class="h2 fw-bold mb-2">{{ $title }}</h2>
        <p class="opacity-75 mb-4">{{ $subtitle }}</p>
        @foreach ($perks as [$icon, $t, $d])
            <div class="auth-perk"><i class="bi {{ $icon }}"></i><div><div class="fw-semibold">{{ $t }}</div><div class="small opacity-75">{{ $d }}</div></div></div>
        @endforeach
    </div>
    @if ($authToasts->isNotEmpty())
        <div class="mt-auto pt-3 position-relative">
            <div class="small opacity-75 mb-2"><span class="spinner-grow spinner-grow-sm text-success" style="width:.55rem;height:.55rem"></span> {{ __('Şu anda sitede') }}</div>
            <div class="toast-stage" data-toasts="{{ json_encode($authToasts) }}">
                <div class="toast-card"><span class="ti"><i class="bi bi-lightning-charge-fill"></i></span><div class="flex-grow-1 min-w-0"><div class="fw-semibold"></div><div class="small text-muted text-truncate"></div></div><b class="text-success"></b></div>
            </div>
        </div>
    @endif
</div>
@once
@push('scripts')
<script>
document.querySelectorAll('.toast-stage').forEach(st => {
    if (st.dataset.bound) return; st.dataset.bound = 1;
    const items = JSON.parse(st.dataset.toasts), card = st.querySelector('.toast-card'), reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let i = 0;
    const show = () => {
        const it = items[i % items.length]; i++;
        card.classList.remove('show');
        setTimeout(() => {
            card.querySelector('.ti').style.background = it.color || '';
            card.querySelector('.ti i').className = 'bi ' + it.icon;
            card.querySelector('.fw-semibold').textContent = it.title;
            card.querySelector('.text-muted').textContent = it.text + (it.ago ? ' · ' + it.ago : '');
            card.querySelector('b').textContent = it.amount;
            card.classList.add('show');
        }, 350);
    };
    show();
    if (!reduce && items.length > 1) setInterval(() => { if (!document.hidden) show(); }, 3200);
});
</script>
@endpush
@endonce
