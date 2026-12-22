@extends('layouts.app')
@section('title', __('Şans Çarkı'))
@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card p-4 text-center">
            <div class="d-flex justify-content-center gap-3 mb-3">
                <span class="badge text-bg-light fs-6"><i class="bi bi-key-fill text-warning"></i> <span id="keys">{{ $u->wheel_keys }}</span> {{ __('anahtar') }}</span>
                @if ($draw)<span class="badge text-bg-light fs-6">🎫 {{ $myTickets }} {{ __('Altın Bilet') }}</span>@endif
            </div>
            <div class="wheel-wrap mb-3">
                <div class="wheel-pointer"><i class="bi bi-caret-down-fill"></i></div>
                <canvas id="wheel" width="640" height="640"></canvas>
            </div>
            <div><button id="spin" class="btn btn-brand btn-lg" @disabled($u->wheel_keys < 1)><i class="bi bi-arrow-repeat"></i> {{ __('Çevir (1 anahtar)') }}</button></div>
            <div id="result" class="fw-semibold mt-3" style="min-height:1.5em"></div>
            <p class="small text-muted mb-0">{{ __('Her :n onaylı görevde 1 anahtar kazanırsın. Günlük hedeflerden de anahtar çıkabilir.', ['n' => $perKey]) }} {{ __('Sıradaki anahtara :n görev kaldı.', ['n' => max(0, $perKey - $u->key_progress)]) }}</p>
        </div>
    </div>
    <div class="col-lg-5">
        @if ($draw)
            <div class="card p-4 mb-4 bg-warning-subtle">
                <h2 class="h6 fw-bold">🎫 {{ __('Haftalık Altın Çekiliş') }}</h2>
                <div class="fs-4 fw-bold">{{ money($draw->prize) }}</div>
                <div class="small">{{ __('Çekiliş: :d', ['d' => $draw->draw_at->translatedFormat('d F l H:i')]) }}</div>
                <div class="small mt-2">{{ __('Toplam bilet: :t · Senin biletin: :m', ['t' => $draw->tickets_total, 'm' => $myTickets]) }}</div>
                @if ($draw->tickets_total > 0 && $myTickets > 0)<div class="small text-muted">{{ __('Kazanma şansın: %:p', ['p' => number_format($myTickets / $draw->tickets_total * 100, 1, ',', '.')]) }}</div>@endif
                <div class="small text-muted mt-2">{{ __('Altın Bilet çarktan ve günlük hedeflerden kazanılır. Her bilet bir çekiliş hakkıdır.') }}</div>
            </div>
            @if ($pastDraws->isNotEmpty())
                <div class="card p-4 mb-4"><h2 class="h6 fw-bold">{{ __('Son kazananlar') }}</h2>
                    @foreach ($pastDraws as $d)<div class="d-flex justify-content-between small py-1 border-bottom"><span>{{ $d->draw_at->format('d.m.Y') }} · {{ $d->winner?->username }}</span><span class="text-success">{{ money($d->prize) }}</span></div>@endforeach
                </div>
            @endif
        @endif
        <div class="card p-4">
            <h2 class="h6 fw-bold">{{ __('Son çevirişlerin') }}</h2>
            @forelse ($spins as $s)
                <div class="d-flex justify-content-between small py-1 border-bottom"><span>{{ $s->segment?->label ?? $s->type }}</span><span class="text-muted">{{ $s->created_at->format('d.m H:i') }}</span></div>
            @empty
                <div class="small text-muted">{{ __('Henüz çevirmedin.') }}</div>
            @endforelse
        </div>
    </div>
</div>
@push('scripts')
<script>
(() => {
    const segs = @json($segments->map(fn ($s) => ['label' => $s->label, 'color' => $s->color])->values());
    const cv = document.getElementById('wheel'), ctx = cv.getContext('2d'), n = segs.length, R = 310, C = 320;
    segs.forEach((s, i) => {
        const a0 = -Math.PI / 2 + i * 2 * Math.PI / n - Math.PI / n, a1 = a0 + 2 * Math.PI / n;
        ctx.beginPath(); ctx.moveTo(C, C); ctx.arc(C, C, R, a0, a1); ctx.closePath(); ctx.fillStyle = s.color; ctx.fill();
        ctx.strokeStyle = '#fff'; ctx.lineWidth = 4; ctx.stroke();
        ctx.save(); ctx.translate(C, C); ctx.rotate((a0 + a1) / 2); ctx.fillStyle = '#fff'; ctx.font = 'bold 26px system-ui'; ctx.textAlign = 'right';
        ctx.fillText(s.label, R - 24, 9); ctx.restore();
    });
    ctx.beginPath(); ctx.arc(C, C, 40, 0, 2 * Math.PI); ctx.fillStyle = '#fff'; ctx.fill();
    let rot = 0;
    const btn = document.getElementById('spin'), out = document.getElementById('result');
    btn.addEventListener('click', async () => {
        btn.disabled = true; out.textContent = '';
        const r = await fetch(@json(route('wheel.spin')), {method: 'POST', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}});
        const j = await r.json().catch(() => ({}));
        if (!r.ok) { out.textContent = j.error || 'Error'; btn.disabled = false; return; }
        const target = 360 - j.index * 360 / n;
        rot += 360 * 5 + ((target - rot % 360) + 360) % 360;
        cv.style.transform = 'rotate(' + rot + 'deg)';
        setTimeout(() => {
            out.textContent = j.type === 'none' ? @json(__('Bu sefer olmadı, bir dahakine!')) : @json(__('Kazandın:')) + ' ' + j.label;
            document.getElementById('keys').textContent = j.keys;
            btn.disabled = j.keys < 1;
        }, 5100);
    });
})();
</script>
@endpush
@endsection
