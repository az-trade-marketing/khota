// UPDATE-06 W5 «توفير البيانات». Choice per device: localStorage khota-ds = '1' on · '0' off · absent = automatic
// (ON with Save-Data or a 2G/3G connection). When on: audio 32 kbps, prefetch only the next ayah / next page, no warming
// of other screens, recordings upload on Wi-Fi only, help pictures on tap. Also: data used this month (≈).
const conn = () => navigator.connection || {};
const choice = () => { try { return localStorage.getItem('khota-ds'); } catch (e) { return null; } };
const auto = () => { const c = conn(); return !!(c.saveData || /2g|3g/.test(c.effectiveType || '')); };
window.khotaDataSaver = () => { const ch = choice(); return ch === '1' ? true : ch === '0' ? false : auto(); };
window.khotaDataSaverState = () => ({ choice: choice() || 'auto', auto: auto(), on: window.khotaDataSaver(), type: conn().type || '', eff: conn().effectiveType || '' });
window.khotaDataSaverSet = (v) => { try { if (v === 'auto') localStorage.removeItem('khota-ds'); else localStorage.setItem('khota-ds', v ? '1' : '0'); } catch (e) { /* private mode */ } mark(); };
/** a phone that SAYS it is on mobile data (Android Chrome); unknown (iPhone / desktop) = not cellular */
window.khotaCellular = () => { const t = conn().type; return !!t && t !== 'wifi' && t !== 'ethernet' && t !== 'none'; };
window.khotaVoiceWifiOnly = () => window.khotaDataSaver() && window.khotaCellular();
const mark = () => { document.documentElement.dataset.ds = window.khotaDataSaver() ? '1' : '0'; };
mark();
if (conn().addEventListener) conn().addEventListener('change', () => { mark(); window.dispatchEvent(new Event('khota-net')); });

// ---- data used this month (≈): the service worker counts what IT fetched; the page counts the rest (Livewire / JSON / uploads)
const MONTH = () => new Date().toISOString().slice(0, 7);
const SW_PATHS = /^\/(build|fonts|icons|quran-pack|audio)\//;
function addLocal(b) {
    if (!b) return;
    try { const k = 'khota-usage-' + MONTH(); localStorage.setItem(k, String((+localStorage.getItem(k) || 0) + b)); } catch (e) { /* full */ }
}
try {
    const controlled = () => !!(navigator.serviceWorker && navigator.serviceWorker.controller);
    const take = (e) => {
        if (!e.transferSize) return; // 0 = from a cache
        let path = ''; try { path = new URL(e.name).pathname; } catch (x) { return; }
        if (controlled() && (e.entryType === 'navigation' || SW_PATHS.test(path))) return; // the service worker counted it
        addLocal(e.transferSize);
    };
    new PerformanceObserver((l) => l.getEntries().forEach(take)).observe({ type: 'resource', buffered: true });
    new PerformanceObserver((l) => l.getEntries().forEach(take)).observe({ type: 'navigation', buffered: true });
} catch (e) { /* old browser: no counter */ }
window.khotaCountUpload = addLocal; // chunked uploads (fetch bodies are not in resource timing)
window.khotaUsage = () => new Promise((res) => {
    let local = 0; try { local = +localStorage.getItem('khota-usage-' + MONTH()) || 0; } catch (e) { /* ignore */ }
    const sw = navigator.serviceWorker && navigator.serviceWorker.controller;
    if (!sw || !window.MessageChannel) { res(local); return; }
    const ch = new MessageChannel(); const t = setTimeout(() => res(local), 1500);
    ch.port1.onmessage = (m) => { clearTimeout(t); res(local + ((m.data && m.data.bytes) || 0)); };
    sw.postMessage({ type: 'usage' }, [ch.port2]);
});
window.khotaMb = (b) => String(Math.round(b / 104857.6) / 10).replace('.', '٫').replace(/[0-9]/g, (d) => '٠١٢٣٤٥٦٧٨٩'[d]);
