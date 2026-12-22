// Cihaz parmak izi: tarayıcı özelliklerinden kararlı bir özet üretir, "dfp" çerezine yazar.
(function () {
  function h(str, seed) { let h1 = 0xdeadbeef ^ seed, h2 = 0x41c6ce57 ^ seed;
    for (let i = 0; i < str.length; i++) { const c = str.charCodeAt(i); h1 = Math.imul(h1 ^ c, 2654435761); h2 = Math.imul(h2 ^ c, 1597334677); }
    h1 = Math.imul(h1 ^ (h1 >>> 16), 2246822507) ^ Math.imul(h2 ^ (h2 >>> 13), 3266489909);
    h2 = Math.imul(h2 ^ (h2 >>> 16), 2246822507) ^ Math.imul(h1 ^ (h1 >>> 13), 3266489909);
    return (h2 >>> 0).toString(16).padStart(8, '0') + (h1 >>> 0).toString(16).padStart(8, '0'); }
  let canvas = '';
  try { const c = document.createElement('canvas'), x = c.getContext('2d'); c.width = 220; c.height = 30;
    x.textBaseline = 'top'; x.font = '14px Arial'; x.fillStyle = '#f60'; x.fillRect(100, 1, 60, 20);
    x.fillStyle = '#069'; x.fillText('GörevSitesi ✓ 1.0', 2, 15); canvas = c.toDataURL(); } catch (e) {}
  const parts = [navigator.userAgent, navigator.language, navigator.platform, navigator.hardwareConcurrency, navigator.deviceMemory,
    screen.width + 'x' + screen.height + 'x' + screen.colorDepth, Intl.DateTimeFormat().resolvedOptions().timeZone, canvas].join('|');
  const fp = h(parts, 1) + h(parts, 2);
  if (!document.cookie.includes('dfp=' + fp)) document.cookie = 'dfp=' + fp + ';path=/;max-age=31536000;SameSite=Lax';
})();
