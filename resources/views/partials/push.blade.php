@auth
@if (setting('webpush_enabled') === '1' && setting('vapid_public'))
<script>
(function () {
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return;
    const key = @json(setting('vapid_public'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const btns = () => document.querySelectorAll('[data-push-enable]');
    const toBytes = s => { const p = '='.repeat((4 - s.length % 4) % 4); const b = atob((s + p).replace(/-/g, '+').replace(/_/g, '/')); return Uint8Array.from([...b].map(c => c.charCodeAt(0))); };
    const save = sub => fetch(@json(route('push.subscribe')), {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}, body: JSON.stringify(sub)});
    navigator.serviceWorker.register(@json(route('sw')), {scope: '/'}).then(async reg => {
        const existing = await reg.pushManager.getSubscription();
        if (existing && Notification.permission === 'granted') { save(existing.toJSON()); return; } // anahtar yenilenmişse sunucuyu güncel tut
        if (Notification.permission === 'denied') return;
        btns().forEach(b => b.classList.remove('d-none'));
        btns().forEach(b => b.addEventListener('click', async () => {
            const perm = await Notification.requestPermission();
            if (perm !== 'granted') { btns().forEach(x => x.classList.add('d-none')); return; }
            const sub = await reg.pushManager.subscribe({userVisibleOnly: true, applicationServerKey: toBytes(key)});
            await save(sub.toJSON());
            btns().forEach(x => { x.classList.add('d-none'); });
            document.querySelectorAll('[data-push-done]').forEach(x => x.classList.remove('d-none'));
        }));
    }).catch(() => {});
})();
</script>
@endif
@endauth
