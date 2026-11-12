// Khota app entry. Livewire (with Alpine) is bundled here so Vite transpiles it to chrome80.
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { normalizeAr, arDigits, toWestern } from './ar';
import './offline-queue';
import './player';

// helpers used by inline Alpine expressions (must exist before Alpine starts)
window.khotaNorm = normalizeAr;
window.khotaDigits = arDigits;
window.khotaWestern = toWestern;

// THE searchable select (see components/searchable-select.blade.php)
Alpine.data('khotaSelect', (options, nullable) => ({
    options, nullable, value: null, q: '', open: false,
    label() {
        const o = this.options.find((x) => x.v === String(this.value));
        return o ? o.l : '';
    },
    filtered() {
        const q = normalizeAr(this.q);
        if (!q) return this.options.slice(0, 200);
        return this.options.filter((o) => normalizeAr(o.l).indexOf(q) !== -1).slice(0, 200);
    },
    pick(v) { this.value = v === null ? null : (isNaN(Number(v)) ? v : Number(v)); this.open = false; this.q = ''; },
    pickFirst() { const f = this.filtered(); if (f.length) this.pick(f[0].v); },
}));

// PWA (N4): service worker + install banner — progressive enhancement, older browsers simply skip this
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => { navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}); });
}
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    window.khotaInstall = e;
    document.querySelectorAll('[data-install]').forEach((b) => { b.hidden = false; });
});
window.khotaDoInstall = () => { if (window.khotaInstall) { window.khotaInstall.prompt(); window.khotaInstall = null; } };

Livewire.start();

// UPDATE-02 ADD1: no raw «PAGE EXPIRED». Keep the CSRF token fresh on long-open pages (every 10 min, and when the tab
// comes back after > 10 min) — Livewire reads the meta tag live; on a 419 anyway: refresh the token and ask to tap again.
(function () {
    let last = Date.now();
    const refresh = () => {
        last = Date.now();
        return fetch('/csrf-token', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then((r) => (r.ok ? r.json() : null))
            .then((j) => {
                if (!j) return;
                const m = document.querySelector('meta[name=csrf-token]');
                if (m) m.content = j.token;
                document.querySelectorAll('input[name=_token]').forEach((i) => { i.value = j.token; });
            })
            .catch(() => {});
    };
    setInterval(refresh, 600000);
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible' && Date.now() - last > 600000) refresh(); });
    document.addEventListener('livewire:init', () => {
        window.Livewire.hook('request', ({ fail }) => {
            fail(({ status, preventDefault }) => {
                if (status !== 419) return;
                preventDefault(); // never Livewire's native browser dialog
                refresh().then(() => window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'الصفحة فضلت مفتوحة كتير، دوس تاني' } })));
            });
        });
    });
})();

// UPDATE-03 W5 reminders — permission ONLY after the in-app explanation («فعّل التذكير»), never on load.
window.khotaPush = {
    async enable(vapid) {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return false;
        // eslint-disable-next-line compat/compat
        const perm = await Notification.requestPermission();
        if (perm !== 'granted') return false;
        // eslint-disable-next-line compat/compat -- feature-detected above
        const reg = await navigator.serviceWorker.ready;
        const key = Uint8Array.from(atob(vapid.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - (vapid.length % 4)) % 4)), (c) => c.charCodeAt(0));
        let sub = await reg.pushManager.getSubscription();
        if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key });
        const j = sub.toJSON();
        const m = document.querySelector('meta[name=csrf-token]');
        const r = await fetch('/push/subscribe', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': m ? m.content : '' }, body: JSON.stringify({ endpoint: j.endpoint, keys: j.keys }) });
        return r.ok;
    },
};
// in-app banner + the distinctive «خُطا» chime when a reminder arrives while the app is open
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('message', (e) => {
        if (!e.data || e.data.type !== 'khota-reminder') return;
        try { const a = new Audio('/sounds/khota-chime.mp3'); a.volume = 0.8; a.play().catch(() => {}); } catch (x) { /* ignore */ }
        window.dispatchEvent(new CustomEvent('khota-reminder', { detail: e.data }));
    });
}
