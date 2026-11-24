// Khota app entry. Livewire (with Alpine) is bundled here so Vite transpiles it to chrome80.
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { normalizeAr, arDigits, toWestern } from './ar';
import './datasaver'; // UPDATE-06 W5 «توفير البيانات» (before the player / voice / Mushaf read it)
import './offline-queue';
import './player';
import './mushaf'; // UPDATE-06 W4: the Mushaf reader's state lives in the cached bundle
import './v2'; // UPDATE-09 «خُطى v2»: guided session + schedule editor
import './voice'; // UPDATE-06 W3: recordings saved offline upload from ANY screen (≈ 2.6 KB gzip)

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
    window.addEventListener('load', () => { navigator.serviceWorker.register('/sw.js', { scope: '/' }).then((reg) => khotaSwReady(reg)).catch(() => {}); });
}
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    window.khotaInstall = e;
    document.querySelectorAll('[data-install]').forEach((b) => { b.hidden = false; });
});
window.khotaDoInstall = () => { if (window.khotaInstall) { window.khotaInstall.prompt(); window.khotaInstall = null; } };

// UPDATE-06 W3 — plan steps marked LOCALLY first (instant, works offline), uploaded by the outbox
window.khotaPlanMarks = (cfg) => ({
    cfg, done: Object.assign({}, cfg.done), local: {},
    async init() {
        try {
            for (const it of await window.khotaOutbox.all()) {
                if (it.url !== '/sync' || !it.body || it.body.child !== cfg.child || it.body.day !== cfg.day) continue;
                if (it.type === 'mark') { this.done[it.body.kind] = true; this.local[it.body.kind] = 'pending'; }
                if (it.type === 'unmark') { this.done[it.body.kind] = false; this.local[it.body.kind] = null; }
            }
        } catch (e) { /* no idb */ }
    },
    isDone(k) { return !!this.done[k]; },
    doneN() { return this.cfg.kinds.filter((k) => this.done[k]).length; },
    left() { return this.cfg.kinds.filter((k) => !this.done[k]); },
    mins() { return this.left().reduce((a, k) => a + (this.cfg.mins[k] || 0), 0); },
    mark(k) { this.done[k] = true; this.local[k] = 'now'; window.khotaOutbox.queue('mark', { child: this.cfg.child, day: this.cfg.day, kind: k }); },
    unmark(k) { this.done[k] = false; this.local[k] = null; window.khotaOutbox.queue('unmark', { child: this.cfg.child, day: this.cfg.day, kind: k }); },
});

// UPDATE-08 W5 «اقتراح / شكوى / مشكلة»: the photo is shrunk here (≤ 1600 px JPEG); no internet → kept in the outbox and sent later
window.khotaFeedback = () => ({
    busy: false, err: '', done: '', preview: '', img: null,
    pick(e) {
        const f = e.target.files && e.target.files[0]; this.img = null; this.preview = ''; this.err = '';
        if (!f) return;
        if (f.size > 5 * 1024 * 1024) { this.err = 'الصورة أكبر من ٥ ميجا.'; e.target.value = ''; return; }
        const im = new Image(); const url = URL.createObjectURL(f);
        im.onload = () => {
            const k = Math.min(1, 1600 / Math.max(im.width, im.height)); const c = document.createElement('canvas');
            c.width = Math.round(im.width * k); c.height = Math.round(im.height * k);
            const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(im, 0, 0, c.width, c.height);
            this.img = c.toDataURL('image/jpeg', 0.8); this.preview = this.img; URL.revokeObjectURL(url);
        };
        im.onerror = () => { this.err = 'الملف ده مش صورة.'; URL.revokeObjectURL(url); };
        im.src = url;
    },
    async send(e) {
        const f = new FormData(e.target); this.err = '';
        if (String(f.get('message') || '').trim().length < 3) { this.err = 'اكتب رسالتك الأول.'; return; }
        const c = navigator.connection || {};
        const body = { uuid: window.khotaOutbox.uuid4(), type: f.get('type'), message: f.get('message'), name: f.get('name') || null, contact: f.get('contact') || null,
            website: f.get('website') || '', image: this.img,
            meta: { page: f.get('page') || document.referrer || '', viewport: innerWidth + 'x' + innerHeight, net: c.effectiveType || '', ua: navigator.userAgent } };
        if (body.website) { this.done = 'وصلت رسالتك ✓ — شكرًا'; return; }
        const keep = async () => { await window.khotaOutbox.queue('feedback', body); this.done = 'اتحفظت على الموبايل ✓ — هتتبعت لوحدها أول ما النت يرجع.'; };
        this.busy = true;
        try {
            if (!navigator.onLine) { await keep(); return; }
            const r = await fetch(e.target.action, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ ...body, image_data: body.image, image: undefined, page: body.meta.page, viewport: body.meta.viewport, net: body.meta.net }) });
            if (r.ok) { this.done = 'وصلت رسالتك ✓ — شكرًا، هنشوفها ونرد عليك.'; return; }
            const j = await r.json().catch(() => ({})); this.err = (j.errors && Object.values(j.errors)[0][0]) || j.message || 'محصلش — جرّب تاني.';
        } catch (x) { await keep(); } finally { this.busy = false; }
    },
});

// UPDATE-08 W7 «علّم ولوّن»: its own small chunk, only where a Mushaf is on screen
const khotaHlLoad = () => { if (document.querySelector('[data-khota-topbar]')) import('./highlights'); };
document.addEventListener('DOMContentLoaded', khotaHlLoad);
document.addEventListener('livewire:navigated', khotaHlLoad);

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

// UPDATE-03 W5 / UPDATE-05 W0 reminders — permission ONLY from the user's tap on «فعّل» (requestPermission is the FIRST
// call in the handler: no await / Livewire round-trip before it, or Chrome drops the prompt). Every failure returns a
// REASON shown in Arabic — never a silent nothing. State is PER DEVICE (this browser), not per account.
const b64 = (v) => Uint8Array.from(atob(v.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - (v.length % 4)) % 4)), (c) => c.charCodeAt(0));
const csrfTok = () => { const m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; };
window.khotaPush = {
    ios() { return /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1); },
    standalone() { return window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true; },
    /** {sw, perm, sub, last, reason} for THIS device */
    async status() {
        const out = { sw: false, perm: 'Notification' in window ? Notification.permission : 'unsupported', sub: false, last: null, reason: '' };
        if (this.ios() && !this.standalone()) out.reason = 'ios-not-installed';
        else if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) out.reason = 'unsupported';
        else if (!window.isSecureContext) out.reason = 'insecure';
        try {
            const reg = 'serviceWorker' in navigator ? await navigator.serviceWorker.getRegistration('/') : null;
            out.sw = !!(reg && reg.active);
            if (reg && reg.pushManager) out.sub = !!(await reg.pushManager.getSubscription());
            if ('caches' in window) { const r = await caches.match('/__khota/last-push'); if (r) out.last = +(await r.text()); }
        } catch (e) { /* ignore */ }
        return out;
    },
    /** MUST be called directly from a click handler. Resolves {ok, reason}. */
    enable(vapid) {
        if (this.ios() && !this.standalone()) return Promise.resolve({ ok: false, reason: 'ios-not-installed' });
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return Promise.resolve({ ok: false, reason: 'unsupported' });
        if (Notification.permission === 'denied') return Promise.resolve({ ok: false, reason: 'denied' });
        // eslint-disable-next-line compat/compat -- feature-detected above; called synchronously inside the user gesture
        const ask = Notification.permission === 'granted' ? Promise.resolve('granted') : Notification.requestPermission();
        return ask.then(async (perm) => {
            if (perm !== 'granted') return { ok: false, reason: perm === 'denied' ? 'denied' : 'dismissed' };
            try {
                let reg = await navigator.serviceWorker.getRegistration('/');
                if (!reg) reg = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
                reg = await navigator.serviceWorker.ready;
                let sub = await reg.pushManager.getSubscription();
                if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64(vapid) });
                return await this.save(sub);
            } catch (e) { return { ok: false, reason: 'subscribe', detail: String(e && e.message || e) }; }
        });
    },
    async save(sub) {
        const j = sub.toJSON();
        const enc = (window.PushManager && PushManager.supportedContentEncodings || []).includes('aes128gcm') ? 'aes128gcm' : 'aesgcm';
        const r = await fetch('/push/subscribe', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfTok() }, body: JSON.stringify({ endpoint: j.endpoint, keys: j.keys, enc }) });
        return r.ok ? { ok: true } : { ok: false, reason: 'server', detail: 'HTTP ' + r.status };
    },
    /** «اعمل اشتراك من جديد»: drop this device's subscription (server + browser) and subscribe again (from a tap). */
    renew(vapid) {
        const again = () => this.enable(vapid);
        return navigator.serviceWorker.getRegistration('/').then(async (reg) => {
            const sub = reg ? await reg.pushManager.getSubscription() : null;
            if (sub) {
                await fetch('/push/unsubscribe', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfTok() }, body: JSON.stringify({ endpoint: sub.endpoint }) }).catch(() => {});
                await sub.unsubscribe().catch(() => {});
            }
            return again();
        });
    },
};
// in-app banner + the distinctive «خُطى» chime when a reminder arrives while the app is open
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('message', (e) => {
        if (!e.data || e.data.type !== 'khota-reminder') return;
        try { const a = new Audio('/sounds/khota-chime.mp3'); a.volume = 0.8; a.play().catch(() => {}); } catch (x) { /* ignore */ }
        window.dispatchEvent(new CustomEvent('khota-reminder', { detail: e.data }));
    });
}

// UPDATE-06 W1 «حمّل المصحف»: the Quran pack (fonts + text of 604 pages) downloaded ONCE into its own cache, used forever
window.khotaPack = {
    version: null,
    installed() { try { return !!localStorage.getItem('khota-pack') && localStorage.getItem('khota-pack') === this.version; } catch (e) { return false; } },
    async manifest() { const m = await (await fetch('/quran-pack/manifest.json', { credentials: 'same-origin' })).json(); this.version = m.version; return m; },
    async install(onProgress) {
        const m = await this.manifest();
        const cache = 'caches' in window ? await caches.open('khota-quran-' + m.version) : null;
        let done = 0;
        for (const f of m.files) {
            const r = await fetch(f.url, { credentials: 'same-origin' });
            if (!r.ok) throw new Error(f.url + ' ' + r.status);
            if (cache) await cache.put(f.url, r.clone()); else await r.arrayBuffer();
            done += f.bytes; if (onProgress) onProgress(done, m.bytes);
        }
        localStorage.setItem('khota-pack', m.version);
        if (document.documentElement.dataset.lite !== '1') document.documentElement.classList.add('fx-rich');
        return m;
    },
};

// UPDATE-06 W2 — offline-first shell helpers
function khotaUpdateBanner(reg) {
    if (document.getElementById('khota-update')) return;
    const b = document.createElement('div');
    b.id = 'khota-update'; b.setAttribute('role', 'status');
    b.style.cssText = 'position:fixed;top:8px;left:8px;right:8px;z-index:60;max-width:460px;margin:0 auto;background:#12392C;color:#fff;border-radius:14px;padding:10px 14px;display:flex;align-items:center;font:600 14px Cairo,sans-serif;box-shadow:0 6px 20px rgba(0,0,0,.2)';
    b.innerHTML = '<span style="flex:1">فيه تحديث جديد لـ«خُطى»</span><button type="button" style="min-height:40px;padding:0 14px;border-radius:10px;background:#E3A53A;color:#12392C;font-weight:700">حدّث</button>';
    b.querySelector('button').addEventListener('click', () => { if (reg.waiting) reg.waiting.postMessage({ type: 'skip-waiting' }); });
    document.body.appendChild(b);
}
function khotaSwReady(reg) {
    if (reg.waiting && navigator.serviceWorker.controller) khotaUpdateBanner(reg);
    reg.addEventListener('updatefound', () => {
        const w = reg.installing; if (!w) return;
        w.addEventListener('statechange', () => { if (w.state === 'installed' && navigator.serviceWorker.controller) khotaUpdateBanner(reg); });
    });
    let reloaded = false;
    navigator.serviceWorker.addEventListener('controllerchange', () => { if (!reloaded && document.getElementById('khota-update')) { reloaded = true; location.reload(); } });
    // warm the daily screens of my learners — online only, not on data-saver / lite, at most every 6 hours
    const warm = document.body && document.body.dataset.warm;
    const c = navigator.connection || {};
    if (warm && navigator.onLine && !c.saveData && !window.khotaDataSaver() && document.documentElement.dataset.lite !== '1') {
        let last = 0; try { last = +(localStorage.getItem('khota-warm-at') || 0); } catch (e) { /* private */ }
        if (Date.now() - last > 6 * 3600e3) {
            const go = () => navigator.serviceWorker.ready.then((r) => { if (r.active) { r.active.postMessage({ type: 'warm', urls: JSON.parse(warm) }); try { localStorage.setItem('khota-warm-at', String(Date.now())); } catch (e) { /* ignore */ } } });
            if ('requestIdleCallback' in window) requestIdleCallback(go, { timeout: 8000 }); else setTimeout(go, 4000);
        }
    }
}
// a Livewire action without internet → a clear message. Livewire itself absorbs a rejected (offline) fetch without a modal;
// this only tells the user why nothing happened.
Livewire.hook('request', ({ fail }) => {
    fail(({ status, preventDefault }) => {
        if (!navigator.onLine || status === 503) { preventDefault(); window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'محتاج نت — جرّب تاني لما النت يرجع' } })); }
    });
});

