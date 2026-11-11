// Shared recitation player — ONE module-level singleton (UPDATE-01 W2/W3, AUDIO.md §4–5).
// - One <audio>, listeners attached ONCE at module load (Alpine/Livewire re-renders never add a second player).
// - Session token `sid`: every start / stop / settings change bumps it; every async callback checks it first.
// - Before every play: the source must belong to the CURRENT reciter + CURRENT item, else rebuild.
// - Errors: buffering ≠ error; retry ×3 (1 s, 3 s, 6 s), quality fallback, then «حاول تاني» — never silent skips.
import { Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { buildQueue } from './queue';
import { post } from './offline-queue';
import { cachedUrl } from './offline-audio';

const AR = '٠١٢٣٤٥٦٧٨٩';
const ar = (n) => String(n).replace(/[0-9]/g, (d) => AR[d]);
const audio = typeof Audio !== 'undefined' ? new Audio() : null;
const tabId = Math.random().toString(36).slice(2);
// feature-detected (older iOS: no cross-tab stop, playback still single per tab)
// eslint-disable-next-line compat/compat
const chan = typeof BroadcastChannel !== 'undefined' ? new BroadcastChannel('khota-player') : null;
window.khotaPlayLog = []; // e2e: every item that actually starts playing {t, sid, r, s, a}

function lite() {
    // feature-detected: missing on iOS / old WebViews → treated as a normal connection
    // eslint-disable-next-line compat/compat
    const c = navigator.connection || {};
    return document.documentElement.dataset.lite === '1' || c.saveData || /2g/.test(c.effectiveType || '');
}

// ---------- DOM sync (pages mark ayat with data-k="s:a" and the text with data-t)
let wrapped = null;
function unwrapWord() { if (wrapped) { wrapped.el.textContent = wrapped.text; wrapped = null; } }
function markAyah(k) {
    document.querySelectorAll('.khota-playing').forEach((e) => e.classList.remove('khota-playing'));
    unwrapWord();
    if (!k) return;
    window.dispatchEvent(new CustomEvent('khota-ayah', { detail: { k } }));
    const el = document.querySelector(`[data-k="${k}"]`);
    if (el) {
        el.classList.add('khota-playing');
        el.classList.remove('khota-hide');
        if (S.follow) {
            const r = el.getBoundingClientRect();
            if (r.top < 80 || r.bottom > window.innerHeight - 140) el.scrollIntoView({ block: 'center' });
        }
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

// ---------- the singleton state (made reactive by Alpine.store in app.js)
const S = Alpine.reactive({
    on: false, open: false, playing: false, loading: false, err: '', failed: false, wait: 0, follow: true,
    m: null, q: [], i: 0, cycle: 0, cycles: 1, ctx: {}, task: null, reciterSlug: null,
    s: { each: 1, range: 1, pause: 0, speed: 1, hide: false, cumulative: false, sleep: 0 },
    sid: 0, ar,
});
let timers = [];
let ctrl = null;          // AbortController for manifest / verify / preload fetches
let tries = 0, quality = null, played = 0, startedAt = 0, lastW = -1, sleepAt = 0, applyT = null, bufferT = null;

function clearTimers() { timers.forEach(clearTimeout); timers = []; clearTimeout(bufferT); }
function later(sid, ms, fn) { timers.push(setTimeout(() => { if (sid === S.sid) fn(); }, ms)); }
function newSession() {
    S.sid++;
    clearTimers();
    if (ctrl) { try { ctrl.abort(); } catch (e) { /* ignore */ } }
    ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
    if (audio) { audio.pause(); audio.removeAttribute('src'); audio.dataset.sid = ''; try { audio.load(); } catch (e) { /* ignore */ } }
    S.wait = 0; S.loading = false; S.failed = false; S.err = ''; tries = 0; lastW = -1;
    return S.sid;
}
const signal = () => (ctrl ? ctrl.signal : undefined);

async function loadManifest(sid, slug) {
    const d = S.ctx;
    const u = `/audio-manifest/${d.surah}?from=${d.from || 1}&to=${d.to || 999}` + (d.child ? `&child=${d.child}` : '') + (slug ? `&reciter=${slug}` : '');
    try {
        const r = await fetch(u, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: signal() });
        if (sid !== S.sid) return null;
        if (r.status === 409) { const j = await r.json().catch(() => ({})); S.err = j.message || 'التلاوة دي لسه بتتجهز'; return null; }
        return r.ok ? await r.json() : null;
    } catch (e) { return null; }
}

function build() {
    const part = S.ctx.wf && S.ctx.wt ? { wf: S.ctx.wf, wt: S.ctx.wt } : null;
    S.q = buildQueue(S.m.items, { each: S.s.each === 0 ? 1 : S.s.each, range: 1, pause: S.s.pause, cumulative: S.s.cumulative, part });
    S.cycles = S.s.range === 0 ? Infinity : S.s.range;
}
const item = () => S.q[S.i];
const ayah = () => { const it = item(); return it && S.m ? S.m.items.find((x) => x.a === it.a) : null; };
const urlFor = (x) => ((quality || (lite() || !navigator.onLine ? 'low' : 'std')) === 'low' ? x.l : x.u);

function play(sid) {
    if (sid !== S.sid || !audio) return;
    clearTimers();
    const it = item(), x = ayah();
    if (!it || !x) return;
    const src = urlFor(x);
    // ASSERT: the source belongs to the current reciter and the current item — else rebuild, never play
    if (src.indexOf(`/audio/${S.reciterSlug}/`) !== 0 || src.indexOf(`/${S.m.surah}/${x.a}.mp3`) === -1) { restart(true); return; }
    audio.dataset.sid = String(sid);
    audio.dataset.k = `${S.m.surah}:${x.a}`;
    audio.src = src;
    audio.playbackRate = S.s.speed; audio.preservesPitch = true;
    if (it.from !== null) audio.currentTime = it.from / 1000;
    S.loading = true;
    bufferT = setTimeout(() => { if (sid === S.sid && S.loading) fail(sid, 'timeout'); }, 25000);
    audio.play().catch(() => {});
    startedAt = Date.now(); lastW = -1;
    markAyah(`${S.m.surah}:${it.a}`);
    if ('mediaSession' in navigator && window.MediaMetadata) {
        navigator.mediaSession.metadata = new MediaMetadata({ title: `سورة ${S.m.name} — آية ${ar(it.a)}`, artist: S.m.reciter.name, album: document.title.split(' · ').pop() || 'Khota' });
    }
    if (!navigator.onLine || lite()) {
        cachedUrl(x.l).then((u) => { if (u && sid === S.sid && audio.dataset.k === `${S.m.surah}:${x.a}`) { const t = audio.currentTime; audio.src = u; audio.currentTime = t; audio.play().catch(() => {}); } });
    }
    // preload the next ayah's file (1 only), abortable with the session
    const nx = S.q[S.i + 1];
    if (nx && nx.a !== it.a) {
        const y = S.m.items.find((z) => z.a === nx.a);
        if (y) fetch(urlFor(y), { credentials: 'same-origin', signal: signal() }).catch(() => {});
    }
}

function fail(sid, code) {
    if (sid !== S.sid) return;
    clearTimeout(bufferT);
    tries++;
    const x = ayah();
    if (tries <= 3) {
        if (tries === 2) quality = (quality || (lite() ? 'low' : 'std')) === 'low' ? 'std' : 'low';   // quality fallback
        S.loading = true;
        later(sid, [1000, 3000, 6000][tries - 1], () => (code === 403 ? restart(true) : play(sid)));
        return;
    }
    S.loading = false; S.failed = true; S.playing = false;
    S.err = `تعذر تشغيل الآية ${ar(x ? x.a : '')} — اضغط «حاول تاني»`;
    // eslint-disable-next-line compat/compat
    const nt = (navigator.connection && navigator.connection.effectiveType) || '';
    post('/audio-error', { reciter: S.reciterSlug, surah: S.m ? S.m.surah : 0, ayah: x ? x.a : 0, quality: quality || 'std', code: String(code || (audio && audio.error && audio.error.code) || ''), net: nt }).catch(() => {});
}

function itemDone(sid) {
    if (sid !== S.sid) return;
    played += (Date.now() - startedAt) / 1000; tries = 0;
    const it = item();
    const go = S.s.each === 0 ? () => play(sid) : () => advance(sid);  // ∞ each: repeat until «التالي»
    if (it.pause) {
        S.wait = Math.ceil(it.pause / 1000);
        const tick = () => { if (sid !== S.sid) return; S.wait--; if (S.wait > 0) timers.push(setTimeout(tick, 1000)); };
        timers.push(setTimeout(tick, 1000));
        later(sid, it.pause, () => { S.wait = 0; go(); });
    } else go();
}
function advance(sid) {
    if (S.i + 1 < S.q.length) { S.i++; play(sid); return; }
    S.cycle++; logListening(1);
    if (S.cycle < S.cycles) { S.i = 0; applyHide(); play(sid); return; }
    stop();
}
function applyHide() {
    if (!S.s.hide || !S.m) return;
    for (const x of S.m.items) { const el = document.querySelector(`[data-k="${S.m.surah}:${x.a}"]`); if (el) el.classList.add('khota-hide'); }
}
function logListening(repeats) {
    if (!S.m) return;
    const secs = Math.round(played); played = 0;
    post('/audio-log', { child: S.ctx.child || null, surah: S.m.surah, from: S.m.items[0].a, to: S.m.items[S.m.items.length - 1].a, repeats, seconds: secs, task: S.task }).catch(() => {});
}

/** Rebuild from the CURRENT ayah with the current settings/reciter (instant apply). */
async function restart(reloadManifest) {
    const a = item() ? item().a : (S.ctx.from || null);
    const sid = newSession();
    if (reloadManifest || !S.m || S.m.reciter.slug !== S.reciterSlug) {
        S.loading = true;
        const m = await loadManifest(sid, S.reciterSlug);
        if (sid !== S.sid) return;
        if (!m || !m.items.length) { S.loading = false; S.failed = true; S.err = S.err || 'التلاوة دي مش متاحة للمدى ده'; return; }
        S.m = m; S.reciterSlug = m.reciter.slug;
    }
    build();
    const j = a === null ? 0 : S.q.findIndex((x) => x.a === a);
    S.i = j < 0 ? 0 : j; S.cycle = 0;
    play(sid);
}

function stop() {
    newSession();
    markAyah(null);
    S.playing = false;
    document.querySelectorAll('.khota-hide').forEach((e) => e.classList.remove('khota-hide'));
}

// ---------- <audio> listeners — attached exactly once
if (audio) {
    window.khotaAudio = audio; // exposed for e2e sync checks
    audio.preload = 'auto';
    const mine = () => audio.dataset.sid === String(S.sid);
    audio.addEventListener('ended', () => { if (mine()) itemDone(S.sid); });
    audio.addEventListener('playing', () => {
        if (!mine()) { audio.pause(); return; }
        clearTimeout(bufferT); S.loading = false; S.playing = true; tries = 0;
        window.khotaPlayLog.push({ t: performance.now(), sid: S.sid, r: S.reciterSlug, k: audio.dataset.k, src: audio.src.split('?')[0] });
        if (window.khotaPlayLog.length > 500) window.khotaPlayLog.shift();
    });
    audio.addEventListener('waiting', () => { if (mine()) S.loading = true; });   // buffering is not an error
    audio.addEventListener('pause', () => { if (mine()) S.playing = false; });
    audio.addEventListener('error', () => {
        if (!mine() || !audio.getAttribute('src')) return;
        const sid = S.sid;
        // 403 → refresh the signed URLs; anything else → retry/back-off
        fetch(audio.src, { method: 'HEAD', credentials: 'same-origin', signal: signal() }).then((r) => fail(sid, r.status === 403 ? 403 : r.status)).catch(() => fail(sid, 'net'));
    });
    audio.addEventListener('timeupdate', () => {
        if (!mine() || !S.m) return;
        const it = item(), x = ayah();
        if (!it || !x) return;
        const ms = audio.currentTime * 1000;
        if (it.to !== null && ms >= it.to - 80) { audio.pause(); itemDone(S.sid); return; }
        if (x.t && !lite()) {
            const w = x.t.find((z) => ms >= z[1] && ms < z[2]);
            if (w && w[0] !== lastW) { lastW = w[0]; markWord(`${S.m.surah}:${x.a}`, w[3], w[4]); }
            const nx = x.t.find((z) => z[1] > ms);
            if (nx && nx[1] - ms < 400) {
                const sid = S.sid;
                timers.push(setTimeout(() => { if (sid === S.sid && !audio.paused && ayah() === x) { lastW = nx[0]; markWord(`${S.m.surah}:${x.a}`, nx[3], nx[4]); } }, Math.max(0, (nx[1] - ms) / (audio.playbackRate || 1))));
            }
        }
        if (sleepAt && Date.now() > sleepAt) api.close();
    });
}
if (chan) chan.onmessage = (e) => { if (e.data && e.data.type === 'play' && e.data.tab !== tabId && S.on) stop(); };
if ('mediaSession' in navigator) {
    const ms = navigator.mediaSession;
    ms.setActionHandler('play', () => api.toggle());
    ms.setActionHandler('pause', () => api.toggle());
    ms.setActionHandler('nexttrack', () => api.next());
    ms.setActionHandler('previoustrack', () => api.prev());
}

// ---------- public API (also the Alpine store)
const api = Object.assign(S, {
    async start(d) {
        const sid = newSession();
        markAyah(null);
        S.ctx = d; S.task = d.task || null; quality = null; played = 0;
        const p = Object.assign({ each: 1, range: 1, pause: 0, cumulative: false }, d.preset || {});
        S.s = Object.assign({}, S.s, p, { hide: !!p.hide });
        S.on = true; S.open = !!d.sheet; S.follow = true; S.loading = true; S.m = null; S.q = []; S.i = 0;
        if (chan) chan.postMessage({ type: 'play', tab: tabId });
        const m = await loadManifest(sid, d.reciter || null);
        if (sid !== S.sid) return;
        if (!m || !m.items.length) { S.loading = false; S.failed = true; S.err = S.err || 'التلاوة دي مش متاحة للمدى ده'; return; }
        S.m = m; S.reciterSlug = m.reciter.slug; S.cycle = 0; S.i = 0;
        build(); applyHide(); play(sid);
    },
    toggle() {
        if (!audio || !S.m) return;
        if (S.failed) { api.retry(); return; }
        if (audio.paused) { S.follow = true; audio.play().catch(() => {}); } else audio.pause();
    },
    retry() { tries = 0; quality = null; S.failed = false; S.err = ''; restart(true); },
    next() { if (!S.m) return; const sid = newSession(); if (S.i + 1 < S.q.length) { S.i++; play(sid); } else advance(sid); },
    prev() { if (!S.m) return; const sid = newSession(); if (S.i > 0) S.i--; play(sid); },
    /** Settings apply at once from the current ayah; rapid toggles debounced (last wins). */
    set(k, v) {
        S.s[k] = v;
        if (k === 'speed' && audio) { audio.playbackRate = v; return; }
        if (k === 'sleep') { sleepAt = v ? Date.now() + v * 60000 : 0; return; }
        if (k === 'hide') { if (v) applyHide(); else document.querySelectorAll('.khota-hide').forEach((e) => e.classList.remove('khota-hide')); return; }
        S.sid++; clearTimers(); if (audio) audio.pause();   // old session stops NOW
        clearTimeout(applyT); applyT = setTimeout(() => restart(false), 150);
    },
    reciter(slug) {
        if (!slug || slug === S.reciterSlug) return;
        S.reciterSlug = slug;                                // UI shows the new reciter immediately
        S.sid++; clearTimers(); if (audio) { audio.pause(); audio.removeAttribute('src'); }
        post('/audio-reciter', { reciter: slug }).catch(() => {});
        clearTimeout(applyT); applyT = setTimeout(() => restart(true), 150);
    },
    jump(a) { const j = S.q.findIndex((x) => x.a === a); if (j < 0) return; const sid = newSession(); S.i = j; S.follow = true; play(sid); },
    close() { stop(); if (played > 5) logListening(0); S.on = false; S.open = false; sleepAt = 0; },
    current() { const it = item(); return it && S.m ? `${S.m.surah}:${it.a}` : null; },
    /** Re-apply the playing-ayah highlight after the page DOM was replaced (Mushaf flip). */
    remark() { const k = api.current(); if (k && S.on) markAyah(k); },
    label() {
        if (!S.m || !item()) return '';
        const c = S.cycles === Infinity ? '∞' : ar(S.cycles);
        return `${S.m.name} ${ar(item().a)}` + (S.cycles > 1 ? ` · ${ar(Math.min(S.cycle + 1, S.cycles === Infinity ? S.cycle + 1 : S.cycles))} من ${c}` : '');
    },
    reciterName() {
        if (!S.m) return '';
        const r = (S.m.reciters || []).find((x) => x[0] === S.reciterSlug);
        return r ? r[1] : S.m.reciter.name;
    },
});

window.addEventListener('khota-play', (e) => api.start(e.detail || {}));
// tap an ayah of the playing range → jump there
document.addEventListener('click', (e) => {
    const el = S.on && S.m && e.target.closest && e.target.closest('[data-k]');
    if (!el) return;
    const [s, a] = el.dataset.k.split(':').map(Number);
    if (s === S.m.surah) api.jump(a);
});

Alpine.store('player', api);
export default api;
