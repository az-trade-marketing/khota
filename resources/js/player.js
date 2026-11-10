// Shared recitation player (AUDIO.md §4–5): ONE HTMLAudioElement, ayah sync, word underline, «كرّر واحفظ».
import { buildQueue } from './queue';
import { post } from './offline-queue';
import { cachedUrl } from './offline-audio';

const AR = '٠١٢٣٤٥٦٧٨٩';
const ar = (n) => String(n).replace(/[0-9]/g, (d) => AR[d]);
const audio = typeof Audio !== 'undefined' ? new Audio() : null;
if (audio) { audio.preload = 'auto'; window.khotaAudio = audio; } // exposed for e2e sync checks

function lite() {
    // feature-detected: missing on iOS / old WebViews → treated as a normal connection
    // eslint-disable-next-line compat/compat
    const c = navigator.connection || {};
    return document.documentElement.dataset.lite === '1' || c.saveData || /2g/.test(c.effectiveType || '');
}

// ---- DOM sync (Mushaf / tasmee lists mark ayat with data-k="s:a" and the text with data-t)
let wrapped = null;
function unwrapWord() {
    if (wrapped) { wrapped.el.textContent = wrapped.text; wrapped = null; }
}
function markAyah(k, on) {
    document.querySelectorAll('.khota-playing').forEach((e) => e.classList.remove('khota-playing'));
    unwrapWord();
    if (!on) return;
    const el = document.querySelector(`[data-k="${k}"]`);
    if (el) {
        el.classList.add('khota-playing');
        el.classList.remove('khota-hide');
        const r = el.getBoundingClientRect();
        if (r.top < 80 || r.bottom > window.innerHeight - 140) el.scrollIntoView({ block: 'center' });
    }
}
function markWord(k, cs, ce) {
    const host = document.querySelector(`[data-k="${k}"] [data-t]`);
    if (!host) return;
    if (!wrapped || wrapped.el !== host) { unwrapWord(); wrapped = { el: host, text: host.textContent }; }
    const t = wrapped.text;
    host.textContent = '';
    host.append(document.createTextNode(t.slice(0, cs)));
    const w = document.createElement('span'); w.className = 'khota-word'; w.textContent = t.slice(cs, ce); host.append(w);
    host.append(document.createTextNode(t.slice(ce)));
}

window.khotaPlayer = () => ({
    on: false, open: false, playing: false, m: null, q: [], i: 0, cycle: 0, cycles: 1, ctx: {}, wait: 0, err: '', task: null,
    s: { each: 1, range: 1, pause: 0, speed: 1, hide: false, cumulative: false, sleep: 0 },
    played: 0, startedAt: 0, retry: 0, timer: null, sleepAt: 0, lastW: -1, ar,
    init() {
        window.addEventListener('khota-play', (e) => this.start(e.detail || {}));
        if (audio) {
            audio.addEventListener('ended', () => this.itemDone());
            audio.addEventListener('timeupdate', () => this.tick());
            audio.addEventListener('error', () => this.fail());
            audio.addEventListener('pause', () => { this.playing = false; });
            audio.addEventListener('play', () => { this.playing = true; });
        }
        if ('mediaSession' in navigator) {
            const ms = navigator.mediaSession;
            ms.setActionHandler('play', () => this.toggle());
            ms.setActionHandler('pause', () => this.toggle());
            ms.setActionHandler('nexttrack', () => this.next());
            ms.setActionHandler('previoustrack', () => this.prev());
        }
        document.addEventListener('click', (e) => {
            const el = this.on && e.target.closest && e.target.closest('[data-k]');
            if (!el || !this.m) return;
            const [s, a] = el.dataset.k.split(':').map(Number);
            if (s !== this.m.surah) return;
            const j = this.q.findIndex((x) => x.a === a);
            if (j >= 0) { this.i = j; this.play(); }
        });
    },
    async start(d) {
        this.ctx = d; this.err = ''; this.task = d.task || null;
        const p = Object.assign({ each: 1, range: 1, pause: 0, cumulative: false }, d.preset || {});
        this.s = Object.assign({}, this.s, p, { hide: !!p.hide });
        await this.load(d.reciter);
        if (!this.m || !this.m.items.length) { this.err = 'التلاوة دي مش متاحة للمدى ده'; this.on = true; return; }
        this.cycle = 0; this.i = 0; this.build(); this.on = true; this.open = !!d.sheet;
        this.applyHide(); this.play();
    },
    async load(rec) {
        const d = this.ctx;
        const u = `/audio-manifest/${d.surah}?from=${d.from || 1}&to=${d.to || 999}` + (d.child ? `&child=${d.child}` : '') + (rec ? `&reciter=${rec}` : '');
        try { const r = await fetch(u, { credentials: 'same-origin', headers: { Accept: 'application/json' } }); this.m = r.ok ? await r.json() : null; } catch (e) { this.m = null; }
    },
    build() {
        const part = this.ctx.wf && this.ctx.wt ? { wf: this.ctx.wf, wt: this.ctx.wt } : null;
        this.q = buildQueue(this.m.items, { each: this.s.each === 0 ? 1 : this.s.each, range: 1, pause: this.s.pause, cumulative: this.s.cumulative, part });
        this.cycles = this.s.range === 0 ? Infinity : this.s.range;
    },
    item() { return this.q[this.i]; },
    ayah() { const it = this.item(); return it ? this.m.items.find((x) => x.a === it.a) : null; },
    play() {
        clearTimeout(this.timer); this.wait = 0; this.seq = (this.seq || 0) + 1;
        const it = this.item(), x = this.ayah();
        if (!it || !x || !audio) return;
        const src = lite() || !navigator.onLine ? x.l : x.u;
        if (audio.dataset.src !== src) {
            audio.dataset.src = src;
            audio.src = src;
            // offline copy (Cache Storage) wins when present
            cachedUrl(x.l).then((u) => { if (u && audio.dataset.src === src && (!navigator.onLine || lite())) { const t = audio.currentTime; audio.src = u; audio.currentTime = t; audio.play().catch(() => {}); } });
        }
        audio.playbackRate = this.s.speed; audio.preservesPitch = true;
        if (it.from !== null) audio.currentTime = it.from / 1000; else if (audio.currentTime > 0.2 && audio.ended === false && this.retry === 0) audio.currentTime = 0;
        audio.play().catch(() => {});
        this.startedAt = Date.now(); this.lastW = -1;
        markAyah(this.m.surah + ':' + it.a, true);
        if ('mediaSession' in navigator && window.MediaMetadata) {
            navigator.mediaSession.metadata = new MediaMetadata({ title: `سورة ${this.m.name} — آية ${ar(it.a)}`, artist: this.m.reciter.name, album: 'خُطى' });
        }
        const nx = this.q[this.i + 1];
        if (nx && (navigator.deviceMemory || 4) >= 2 && !lite()) {
            const y = this.m.items.find((z) => z.a === nx.a);
            if (y && y.a !== it.a) fetch(y.u, { credentials: 'same-origin' }).catch(() => {});
        }
    },
    tick() {
        const it = this.item(), x = this.ayah();
        if (!it || !x) return;
        const ms = audio.currentTime * 1000;
        if (it.to !== null && ms >= it.to - 80) { audio.pause(); this.itemDone(); return; }
        if (x.t && !lite()) {
            const w = x.t.find((z) => ms >= z[1] && ms < z[2]);
            if (w && w[0] !== this.lastW) { this.lastW = w[0]; markWord(this.m.surah + ':' + x.a, w[3], w[4]); }
            // timeupdate fires ~4×/s: schedule the next word boundary precisely (one timer, no rAF loop)
            const nx = x.t.find((z) => z[1] > ms);
            clearTimeout(this.wt);
            if (nx && nx[1] - ms < 400) {
                this.wt = setTimeout(() => {
                    if (audio.paused || this.ayah() !== x) return;
                    this.lastW = nx[0]; markWord(this.m.surah + ':' + x.a, nx[3], nx[4]);
                }, Math.max(0, (nx[1] - ms) / (audio.playbackRate || 1)));
            }
        }
        if (this.sleepAt && Date.now() > this.sleepAt) { this.close(); }
    },
    itemDone() {
        this.played += (Date.now() - this.startedAt) / 1000; this.retry = 0;
        const it = this.item();
        if (this.s.each === 0) { this.later(it.pause, () => this.play()); return; } // ∞ each: repeat until «التالي»
        this.later(it.pause, () => this.advance());
    },
    later(ms, fn) {
        const tok = this.seq = (this.seq || 0) + 1;
        if (!ms) { fn(); return; }
        this.wait = Math.ceil(ms / 1000);
        const step = () => { if (tok !== this.seq) return; this.wait--; if (this.wait > 0) this.timer = setTimeout(step, 1000); };
        this.timer = setTimeout(step, 1000);
        setTimeout(() => { if (this.on && tok === this.seq) { this.wait = 0; fn(); } }, ms);
    },
    advance() {
        if (this.i + 1 < this.q.length) { this.i++; this.play(); return; }
        this.cycle++; this.log(1);
        if (this.cycle < this.cycles) { this.i = 0; this.applyHide(); this.play(); return; }
        this.stop();
    },
    next() { if (this.i + 1 < this.q.length) { this.i++; this.play(); } else this.advance(); },
    prev() { if (this.i > 0) { this.i--; this.play(); } },
    toggle() { if (!audio) return; if (audio.paused) audio.play().catch(() => {}); else audio.pause(); },
    fail() {
        if (!this.on) return;
        if (this.retry < 1) { this.retry++; setTimeout(() => this.play(), 800); return; }
        this.retry = 0;
        window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'تعذر تشغيل الآية ' + ar(this.item() ? this.item().a : '') } }));
        this.next();
    },
    applyHide() {
        if (!this.s.hide || !this.m) return;
        for (const x of this.m.items) { const el = document.querySelector(`[data-k="${this.m.surah}:${x.a}"]`); if (el) el.classList.add('khota-hide'); }
    },
    set(k, v) { this.s[k] = v; if (k === 'speed' && audio) audio.playbackRate = v; if (k === 'sleep') this.sleepAt = v ? Date.now() + v * 60000 : 0; if (['each', 'pause', 'cumulative'].includes(k)) { const a = this.item() && this.item().a; this.build(); const j = this.q.findIndex((x) => x.a === a); this.i = j < 0 ? 0 : j; } if (k === 'range') this.cycles = v === 0 ? Infinity : v; },
    async reciter(slug) {
        const a = this.item() && this.item().a;
        post('/audio-reciter', { reciter: slug }).catch(() => {});
        await this.load(slug); this.build();
        const j = this.q.findIndex((x) => x.a === a); this.i = j < 0 ? 0 : j; this.play();
    },
    log(repeats) {
        if (!this.m) return;
        const secs = Math.round(this.played); this.played = 0;
        post('/audio-log', { child: this.ctx.child || null, surah: this.m.surah, from: this.m.items[0].a, to: this.m.items[this.m.items.length - 1].a, repeats, seconds: secs, task: this.task }).catch(() => {});
    },
    stop() { if (audio) audio.pause(); markAyah(null, false); this.playing = false; document.querySelectorAll('.khota-hide').forEach((e) => e.classList.remove('khota-hide')); },
    close() { this.stop(); if (this.played > 5) this.log(0); this.on = false; this.open = false; this.sleepAt = 0; },
    label() {
        if (!this.m || !this.item()) return '';
        const c = this.cycles === Infinity ? '∞' : ar(this.cycles);
        return `${this.m.name} ${ar(this.item().a)}` + (this.cycles > 1 ? ` · ${ar(Math.min(this.cycle + 1, this.cycles === Infinity ? this.cycle + 1 : this.cycles))} من ${c}` : '');
    },
});
