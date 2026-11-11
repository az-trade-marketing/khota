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
