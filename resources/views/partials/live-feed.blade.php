@if (setting('feature_live_feed') === '1')
<div class="card p-3 {{ $class ?? '' }}">
    <div class="fw-semibold mb-2"><span class="spinner-grow spinner-grow-sm text-success" style="width:.6rem;height:.6rem"></span> {{ __('Canlı kazanç akışı') }}</div>
    <div class="live-feed" data-feed="{{ route('live-feed') }}"><div class="small text-muted">{{ __('Yükleniyor...') }}</div></div>
</div>
@once
@push('scripts')
<script>
document.querySelectorAll('[data-feed]').forEach(box => {
    const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    let seen = '';
    async function load() {
        try {
            const j = await (await fetch(box.dataset.feed, {headers: {Accept: 'application/json'}})).json();
            const key = JSON.stringify(j.items[0] || {});
            if (key === seen) return;
            seen = key;
            box.innerHTML = j.items.length ? j.items.map(i => '<div class="item"><span><strong>' + esc(i.user) + '</strong> ' + esc(i.text) + ' <span class="text-muted small">· ' + esc(i.ago || '') + '</span></span><span class="text-success fw-semibold text-nowrap">+' + esc(i.amount) + '</span></div>').join('')
                : '<div class="small text-muted">{{ __('Henüz hareket yok.') }}</div>';
        } catch (e) {}
    }
    load();
    setInterval(() => { if (!document.hidden) load(); }, 30000);
});
</script>
@endpush
@endonce
@endif
