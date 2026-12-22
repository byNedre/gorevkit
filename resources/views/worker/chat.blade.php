@extends('layouts.app')
@section('title', __('Ekipler ve Sohbet'))
@section('content')
<div class="row g-4">
    <div class="col-lg-4 col-xl-3">
        <div class="card">
            <div class="card-header bg-white fw-semibold">{{ __('Ekipler') }}</div>
            <div class="list-group list-group-flush">
                @foreach ($rooms as $r)
                    <div class="list-group-item d-flex align-items-center gap-2 {{ $r->id === $room->id ? 'bg-brand-soft' : '' }}">
                        <i class="bi {{ $r->kind === 'main' ? 'bi-chat-dots' : ($r->kind === 'platform' ? 'bi-people' : 'bi-shield-lock') }}"></i>
                        <div class="flex-grow-1 min-w-0">
                            @if ($r->joined)
                                <a href="{{ route('chat', $r) }}" class="stretched-link text-decoration-none text-body fw-semibold">{{ $r->name }}</a>
                            @else
                                <span class="fw-semibold">{{ $r->name }}</span>
                            @endif
                            <div class="small text-muted text-truncate">{{ $r->description }}@if($r->kind !== 'main') · {{ __(':n üye', ['n' => $r->members_count]) }}@endif</div>
                        </div>
                        @if (! $r->joined)
                            @if ($r->locked)
                                <span class="badge text-bg-light" title="{{ __('Bu ekibe katılmak için :l. seviye olmalısın.', ['l' => $r->min_level]) }}"><i class="bi bi-lock"></i> {{ __('Sv. :l', ['l' => $r->min_level]) }}</span>
                            @else
                                <form method="post" action="{{ route('chat.join', $r) }}" class="position-relative" style="z-index:2">@csrf<button class="btn btn-sm btn-brand">{{ __('Katıl') }}</button></form>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-8 col-xl-9">
        <div class="card chat-card">
            <div class="card-header bg-white d-flex align-items-center">
                <div class="fw-semibold">{{ $room->name }}</div>
                @if ($room->allow_links)<span class="badge text-bg-light ms-2">{{ __('Bağlantı paylaşılabilir') }}</span>@endif
                @if ($member && $room->kind !== 'main')
                    <form method="post" action="{{ route('chat.leave', $room) }}" class="ms-auto" data-confirm="{{ __('Ekipten ayrılmak istiyor musun?') }}">@csrf<button class="btn btn-sm btn-light">{{ __('Ayrıl') }}</button></form>
                @endif
            </div>
            @if ($member)
                <div id="chat-log" class="chat-log p-3"><div class="text-muted small text-center">{{ __('Yükleniyor...') }}</div></div>
                <div class="card-footer bg-white">
                    @if ($canPost)
                        <form id="chat-form" class="d-flex gap-2">
                            <input id="chat-input" class="form-control" maxlength="500" autocomplete="off" placeholder="{{ __('Mesajını yaz...') }}">
                            <button class="btn btn-brand"><i class="bi bi-send"></i></button>
                        </form>
                        <div id="chat-error" class="small text-danger mt-1"></div>
                    @else
                        <div class="small text-muted">{{ $blockReason }}</div>
                    @endif
                </div>
            @else
                <div class="p-4 text-center text-muted">{{ __('Mesajları görmek için ekibe katıl.') }}</div>
            @endif
        </div>
        <p class="small text-muted mt-2">{{ __('Kurallar: hakaret, spam ve dolandırıcılık yasak. Yönetici mesajları silebilir ve sohbetten uzaklaştırabilir.') }}</p>
    </div>
</div>
@if ($member)
@push('scripts')
<script>
(() => {
    const log = document.getElementById('chat-log');
    const msgUrl = @json(route('chat.messages', $room));
    const sendUrl = @json(route('chat.send', $room));
    const token = document.querySelector('meta[name=csrf-token]').content;
    let last = 0, first = true;
    const esc = s => s.replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const linkify = s => s.replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="nofollow noopener ugc">$1</a>');
    function render(m) {
        const d = document.createElement('div');
        d.className = 'chat-msg' + (m.mine ? ' mine' : '');
        d.innerHTML = '<div class="chat-meta">' + esc(m.user) + (m.admin ? ' <span class="badge text-bg-danger">{{ __('Yönetici') }}</span>' : '') + ' · ' + esc(m.time || '') + '</div><div class="chat-body">' + linkify(esc(m.body)) + '</div>';
        log.appendChild(d);
    }
    async function poll() {
        try {
            const r = await fetch(msgUrl + '?after=' + last, {headers: {'Accept': 'application/json'}});
            if (!r.ok) return;
            const j = await r.json();
            if (first) { log.innerHTML = ''; if (!j.messages.length) log.innerHTML = '<div class="text-muted small text-center empty">{{ __('Henüz mesaj yok. İlk sen yaz!') }}</div>'; }
            const atBottom = log.scrollHeight - log.scrollTop - log.clientHeight < 80;
            if (j.messages.length) log.querySelector('.empty')?.remove();
            j.messages.forEach(m => { render(m); last = Math.max(last, m.id); });
            if (first || atBottom) log.scrollTop = log.scrollHeight;
            first = false;
        } catch (e) {}
    }
    poll();
    setInterval(() => { if (!document.hidden) poll(); }, 4000);
    const form = document.getElementById('chat-form');
    if (form) form.addEventListener('submit', async e => {
        e.preventDefault();
        const input = document.getElementById('chat-input');
        const body = input.value.trim();
        if (!body) return;
        const err = document.getElementById('chat-error');
        err.textContent = '';
        const r = await fetch(sendUrl, {method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token}, body: JSON.stringify({body})});
        const j = await r.json().catch(() => ({}));
        if (!r.ok) { err.textContent = j.error || j.message || 'Error'; return; }
        input.value = '';
        poll();
    });
})();
</script>
@endpush
@endif
@endsection
