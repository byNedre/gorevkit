@if (setting('feature_pwa') === '1' && is_installed())
<script>
if ('serviceWorker' in navigator) { window.addEventListener('load', () => navigator.serviceWorker.register(@json(route('sw')), {scope: '/'}).catch(() => {})); }
let deferredInstall = null;
window.addEventListener('beforeinstallprompt', e => {
    e.preventDefault(); deferredInstall = e;
    document.querySelectorAll('[data-pwa-install]').forEach(b => b.classList.remove('d-none'));
});
document.querySelectorAll('[data-pwa-install]').forEach(b => b.addEventListener('click', async () => {
    if (!deferredInstall) return;
    deferredInstall.prompt(); await deferredInstall.userChoice; deferredInstall = null;
    b.classList.add('d-none');
}));
</script>
@endif
