// Shared recitation player — ONE module-level singleton (UPDATE-01 W2/W3, AUDIO.md §4–5).
// - One <audio>, listeners attached ONCE at module load (Alpine/Livewire re-renders never add a second player).
// - Session token `sid`: every start / stop / settings change bumps it; every async callback checks it first.
// - Before every play: the source must belong to the CURRENT reciter + CURRENT item, else rebuild.
// - Errors: buffering ≠ error; retry ×3 (1 s, 3 s, 6 s), quality fallback, then «حاول تاني» — never silent skips.
import { Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { buildQueue } from './queue';
import { post } from './offline-queue';
import { cachedUrl, withUrls, savedManifest } from './offline-audio';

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
    return document.documentElement.dataset.lite === '1' || c.saveData || /2g/.test(c.effectiveType || '') || !!(window.khotaDataSaver && window.khotaDataSaver()); // W5: 32 kbps
}

// ---------- DOM sync (pages mark ayat with data-k="s:a" and the text with data-t)
let wrapped = null;
function unwrapWord() { if (wrapped) { wrapped.el.innerHTML = wrapped.html; wrapped = null; } } // UPDATE-08 W7: restores «علّم ولوّن» marks too
let pendingK; // UPDATE-03 W1: highlight / follow-the-recitation flip queued while the page is hidden, applied on return
function markAyah(k) {
    if (typeof document !== 'undefined' && document.hidden && k) { pendingK = k; return; }
    pendingK = undefined;
    document.querySelectorAll('.khota-playing').forEach((e) => e.classList.remove('khota-playing'));
    unwrapWord(); ring(null);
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
    if (document.hidden) return;
    const host = document.querySelector(`[data-k="${k}"] [data-t]`);
    if (!host) return;
    if (!wrapped || wrapped.el !== host) { unwrapWord(); wrapped = { el: host, text: host.textContent, html: host.innerHTML }; }
    const t = wrapped.text;
    host.textContent = '';
    host.append(document.createTextNode(t.slice(0, cs)));
    const w = document.createElement('span'); w.className = 'khota-word'; w.textContent = t.slice(cs, ce); host.append(w);
    host.append(document.createTextNode(t.slice(ce)));
}

// ---------- UPDATE-04 W3: countdown ring on the ayah during the repetition pause (driven by the audio clock, no timer)
let ringEl = null;
function ring(k, left, total) {
    if (!k || !(left > 0) || document.hidden) { if (ringEl) { ringEl.remove(); ringEl = null; } return; }
    const host = document.querySelector(`[data-k="${k}"]`);
    if (!host) return;
    if (!ringEl || ringEl.parentNode !== host) { if (ringEl) ringEl.remove(); unwrapWord(); lastW = -1; ringEl = document.createElement('span'); ringEl.className = 'khota-ring'; ringEl.setAttribute('role', 'timer'); host.append(ringEl); }
    const secs = Math.ceil(left / 1000);
    ringEl.style.setProperty('--p', Math.max(0, Math.min(1, left / total)).toFixed(3));
    if (ringEl.dataset.s !== String(secs)) { ringEl.dataset.s = String(secs); ringEl.textContent = ar(secs); ringEl.setAttribute('aria-label', `ردّد — فاضل ${ar(secs)} ثانية`); }
}

/** Remembered pause per user and per child: <meta name="khota-rp"> = {"_": v, "<childId>": v}; v = seconds | "x1" | "x2". */
function rememberedPause(child) {
    try {
        const m = document.querySelector('meta[name="khota-rp"]');
        const j = m ? JSON.parse(m.content || '{}') : {};
        const v = j[child ? String(child) : '_'];
        return v === undefined ? (child && j._ !== undefined ? j._ : null) : v;
    } catch (e) { return null; }
}
function applyPause(v) {
    if (v === null || v === undefined) return;
    if (v === 'x1' || v === 'x2') { S.s.psec = null; S.s.pause = v === 'x1' ? 1 : 2; } else { S.s.psec = Math.max(0, Math.min(120, +v || 0)); S.s.pause = 0; }
}

// ---------- the singleton state (made reactive by Alpine.store in app.js)
const S = Alpine.reactive({
    on: false, open: false, playing: false, loading: false, err: '', failed: false, wait: 0, follow: true,
    m: null, q: [], i: 0, cycle: 0, cycles: 1, ctx: {}, task: null, reciterSlug: null,
    s: { each: 1, range: 1, pause: 0, psec: null, speed: 1, hide: false, cumulative: false, sleep: 0 },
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
    if (audio) { audio.loop = false; audio.dataset.track = ''; }
    mode = 'chain'; lastT = 0;
    return S.sid;
}
const signal = () => (ctrl ? ctrl.signal : undefined);

async function loadManifest(sid, slug) {
    const d = S.ctx;
    const u = `/audio-manifest/${d.surah}?k=1&from=${d.from || 1}&to=${d.to || 999}` + (d.child ? `&child=${d.child}` : '') + (slug ? `&reciter=${slug}` : ''); // W5: compact (one token per surah)
    try {
        const r = await fetch(u, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: signal() });
        if (sid !== S.sid) return null;
        if (r.status === 409) { const j = await r.json().catch(() => ({})); S.err = j.message || 'التلاوة دي لسه بتتجهز'; return null; }
        return r.ok ? withUrls(await r.json()) : (sid === S.sid ? await savedManifest(d.surah, d.from, d.to) : null);
    } catch (e) { return sid === S.sid ? savedManifest(d.surah, d.from, d.to) : null; } // W6: no internet → a downloaded surah still plays
}

function build() {
    const part = S.ctx.wf && S.ctx.wt ? { wf: S.ctx.wf, wt: S.ctx.wt } : null;
    S.q = buildQueue(S.m.items, { each: S.s.each === 0 ? 1 : S.s.each, range: 1, pause: S.s.pause, psec: S.s.psec, cumulative: S.s.cumulative, part });
    S.cycles = S.s.range === 0 ? Infinity : S.s.range;
}
const item = () => S.q[S.i];
const ayah = () => { const it = item(); return it && S.m ? S.m.items.find((x) => x.a === it.a) : null; };
const urlFor = (x) => ((quality || (lite() || !navigator.onLine ? 'low' : 'std')) === 'low' ? x.l : x.u);

// ---------- UPDATE-03 W1: background-safe engine
// mode 'track': ONE continuous server-built mp3 for the whole queue (no src change / network / timer between ayat →
//               nothing for a hidden tab or a locked screen to throttle). Item index, highlight and follow come from
//               the audio clock (timeupdate) + the timing map; range repeats = audio.loop with wrap counting.
// mode 'chain': per-ayah files (first seconds while the track builds, offline, ∞-repeat of one ayah, fallback).
//               Next 2 files prefetched as blobs (instant src change), pauses = silent mp3 through the SAME element.
let track = null;       // {url, map: [[i, a, startMs, endMs, fromMs]], duration}
let mode = 'chain';     // chain | silence | track
let lastT = 0;
let seekPending = false; // new track src: ignore its currentTime=0 until our seek has landed (no stray «ayah 1» flash / flip)
const blobs = new Map(); // network url → object URL
const q = () => (quality || (lite() || !navigator.onLine ? 'low' : 'std'));
const silenceUrl = (ms) => `/audio-silence/${q()}/${Math.max(250, Math.min(120000, Math.round(ms / 250) * 250))}.mp3`;
const csrf = () => { const m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; };

function prefetch(i) {
    const keep = new Set();
    // UPDATE-06 W5: data saver / mobile data → only the NEXT ayah ahead
    const one = (window.khotaDataSaver && window.khotaDataSaver()) || (window.khotaCellular && window.khotaCellular());
    for (const j of (one ? [i + 1] : [i + 1, i + 2])) {
        const n = S.q[j]; const y = n && S.m.items.find((z) => z.a === n.a);
        if (!y) continue;
        const u = urlFor(y); keep.add(u);
        if (!blobs.has(u)) {
            blobs.set(u, null);
            fetch(u, { credentials: 'same-origin', signal: signal() }).then((r) => (r.ok ? r.blob() : null))
                .then((b) => { if (b && blobs.has(u)) blobs.set(u, URL.createObjectURL(b)); }).catch(() => blobs.delete(u));
        }
    }
    const cur = S.q[i] && S.m.items.find((z) => z.a === S.q[i].a);
    if (cur) keep.add(urlFor(cur));
    for (const [u, o] of blobs) if (!keep.has(u)) { if (o) URL.revokeObjectURL(o); blobs.delete(u); }
}

function meta(a) {
    if (!('mediaSession' in navigator) || !window.MediaMetadata || !S.m) return;
    const ic = document.querySelector('link[rel="apple-touch-icon"]');
    try {
        // eslint-disable-next-line compat/compat -- feature-detected above
        navigator.mediaSession.metadata = new MediaMetadata({ title: `سورة ${S.m.name} — آية ${ar(a)}`, artist: S.m.reciter.name,
            album: 'خُطى', artwork: ic ? [{ src: ic.href, sizes: '180x180', type: 'image/png' }] : [] });
    } catch (e) { /* ignore */ }
    position();
}
function position() {
    if (!('mediaSession' in navigator) || !navigator.mediaSession.setPositionState || !audio) return;
    const d = audio.duration;
    if (!isFinite(d) || d <= 0) return;
    // eslint-disable-next-line compat/compat -- feature-detected above
    try { navigator.mediaSession.setPositionState({ duration: d, playbackRate: audio.playbackRate || 1, position: Math.min(d, audio.currentTime || 0) }); } catch (e) { /* ignore */ }
}
function onItem(i) {
    const it = S.q[i]; if (!it) return;
    S.i = i;
    markAyah(`${S.m.surah}:${it.a}`);
    meta(it.a);
    window.khotaPlayLog.push({ t: performance.now(), sid: S.sid, r: S.reciterSlug, k: `${S.m.surah}:${it.a}`, src: (mode === 'track' && track ? `track:${track.reciter}` : audio.src.split('?')[0]), mode });
    if (window.khotaPlayLog.length > 500) window.khotaPlayLog.shift();
}

/** Ask the server for the continuous track of the current queue (one cycle); handed over at the next item boundary. */
function requestTrack(sid) {
    track = null;
    if (!S.m || S.s.each === 0 || !navigator.onLine || window.khotaNoTrack) return;
    const items = S.q.map((x) => ({ a: x.a, from: x.from, to: x.to, pause: x.pause || 0 }));
    fetch('/audio-range', { method: 'POST', credentials: 'same-origin', signal: signal(),
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ surah: S.m.surah, reciter: S.reciterSlug, q: q(), items }) })
        .then((r) => (r.ok ? r.json() : null))
        .then((t) => { if (t && sid === S.sid && t.reciter === S.reciterSlug && t.map && t.map.length === S.q.length) track = t; })
        .catch(() => {});
}

function playTrackAt(sid, i) {
    if (sid !== S.sid || !track) return;
    clearTimers();
    mode = 'track';
    const m = track.map[i];
    audio.dataset.sid = String(sid);
    audio.loop = S.cycles - S.cycle > 1;
    seekPending = true;
    const go = () => { if (sid !== S.sid) return; audio.currentTime = m[2] / 1000; lastT = m[2]; audio.playbackRate = S.s.speed; audio.play().catch(() => {}); };
    if (audio.dataset.track !== track.url) {
        audio.dataset.track = track.url;
        audio.src = track.url;
        audio.addEventListener('loadedmetadata', go, { once: true });
        audio.play().catch(() => {});
    } else go();
    S.loading = true;
    bufferT = setTimeout(() => { if (sid === S.sid && S.loading) { track = null; mode = 'chain'; audio.dataset.track = ''; play(sid); } }, 20000); // track stalls → per-ayah
    onItem(i);
}
const trackIdx = (ms) => { // last map item that started at or before ms
    let lo = 0, hi = track.map.length - 1, r = 0;
    while (lo <= hi) { const mid = (lo + hi) >> 1; if (track.map[mid][2] <= ms + 30) { r = mid; lo = mid + 1; } else hi = mid - 1; }
    return r;
};

function play(sid) {
    if (sid !== S.sid || !audio) return;
    clearTimers();
    mode = 'chain'; audio.dataset.track = ''; audio.loop = S.s.each === 0;
    const it = item(), x = ayah();
    if (!it || !x) return;
    const src = urlFor(x);
    // ASSERT: the source belongs to the current reciter and the current item — else rebuild, never play
    if (src.indexOf(`/audio/${S.reciterSlug}/`) !== 0 || src.indexOf(`/${S.m.surah}/${x.a}.mp3`) === -1) { restart(true); return; }
    audio.dataset.sid = String(sid);
    audio.dataset.k = `${S.m.surah}:${x.a}`;
    audio.src = blobs.get(src) || src;
    audio.playbackRate = S.s.speed; audio.preservesPitch = true;
    if (it.from !== null) audio.currentTime = it.from / 1000;
    S.loading = true;
    bufferT = setTimeout(() => { if (sid === S.sid && S.loading) fail(sid, 'timeout'); }, 25000);
    audio.play().catch(() => {});
    startedAt = Date.now(); lastW = -1;
    onItem(S.i);
    if (!navigator.onLine || lite()) {
        cachedUrl(x.l).then((u) => { if (u && sid === S.sid && mode === 'chain' && audio.dataset.k === `${S.m.surah}:${x.a}`) { const t = audio.currentTime; audio.src = u; audio.currentTime = t; audio.play().catch(() => {}); } });
    }
    prefetch(S.i);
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

/** chain mode: an item (or its silent pause) ended — decided synchronously inside 'ended', never on a timer. */
function itemDone(sid) {
    if (sid !== S.sid) return;
    played += (Date.now() - startedAt) / 1000; tries = 0;
    const it = item();
    if (S.s.each === 0) { play(sid); return; }      // ∞ each: audio.loop already repeats; safety net
    if (mode === 'chain' && it.pause) {             // pause = silent mp3 through the same element (no timer)
        mode = 'silence';
        S.wait = Math.ceil(it.pause / 1000);
        audio.src = silenceUrl(it.pause);
        audio.play().catch(() => {});
        return;
    }
    S.wait = 0;
    // hand over to the continuous track at this boundary once it is ready
    if (track && S.i + 1 < S.q.length) { playTrackAt(sid, S.i + 1); return; }
    advance(sid);
}
function advance(sid) {
    if (S.i + 1 < S.q.length) { S.i++; play(sid); return; }
    S.cycle++; logListening(1);
    if (S.cycle < S.cycles) { S.i = 0; applyHide(); if (track) playTrackAt(sid, 0); else play(sid); return; }
    finished();
}
/** UPDATE-05-ADD1: a juz (or any multi-surah selection) = a chain of ranges — the next one starts when this one ends. */
function finished() {
    const chain = S.ctx && S.ctx.chain;
    if (chain && chain.length) { const [n, ...rest] = chain; api.start(Object.assign({}, S.ctx, n, { chain: rest, sheet: false, preset: { range: 1 } })); return; }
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
    requestTrack(sid);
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
    audio.addEventListener('ended', () => {
        if (!mine()) return;
        if (mode === 'silence') { mode = 'chain'; S.wait = 0; if (track && S.i + 1 < S.q.length) playTrackAt(S.sid, S.i + 1); else advance(S.sid); return; }
        if (mode === 'track') { // only the LAST cycle ends (earlier cycles loop)
            played += audio.duration || 0; S.cycle++; logListening(1);
            if (S.cycle < S.cycles) { applyHide(); playTrackAt(S.sid, 0); } else finished();
            return;
        }
        itemDone(S.sid);
    });
    audio.addEventListener('playing', () => {
        if (!mine()) { audio.pause(); return; }
        clearTimeout(bufferT); S.loading = false; S.playing = true; tries = 0;
        position();
    });
    audio.addEventListener('seeked', () => { seekPending = false; });
    audio.addEventListener('waiting', () => { if (mine()) S.loading = true; });   // buffering is not an error
    audio.addEventListener('pause', () => { if (mine()) S.playing = false; });
    audio.addEventListener('error', () => {
        if (!mine() || !audio.getAttribute('src')) return;
        const sid = S.sid;
        if (mode === 'track' || mode === 'silence') { track = null; mode = 'chain'; audio.dataset.track = ''; play(sid); return; } // fall back to per-ayah files
        // 403 → refresh the signed URLs; anything else → retry/back-off
        fetch(audio.src, { method: 'HEAD', credentials: 'same-origin', signal: signal() }).then((r) => fail(sid, r.status === 403 ? 403 : r.status)).catch(() => fail(sid, 'net'));
    });
    audio.addEventListener('timeupdate', () => {
        if (!mine() || !S.m) return;
        const ms = audio.currentTime * 1000;
        if (mode === 'track' && track) {
            if (seekPending) return;
            if (ms + 1000 < lastT) { // looped → next cycle of the range
                S.cycle++; logListening(1); applyHide();
                audio.loop = S.cycles - S.cycle > 1;
            }
            lastT = ms;
            const i = trackIdx(ms);
            if (i !== S.i) onItem(i);
            const m = track.map[i];
            S.wait = ms > m[3] && track.map[i + 1] ? Math.ceil((track.map[i + 1][2] - ms) / 1000) : 0;
            const pz = item() && item().pause;
            ring(pz && ms > m[3] && track.map[i + 1] ? `${S.m.surah}:${item().a}` : null, track.map[i + 1] ? track.map[i + 1][2] - ms : 0, pz);
            const x = ayah();
            if (x && x.t && !document.hidden && ms <= m[3]) {
                const inA = ms - m[2] + m[4];
                const w = x.t.find((z) => inA >= z[1] && inA < z[2]);
                if (w && w[0] !== lastW) { lastW = w[0]; markWord(`${S.m.surah}:${x.a}`, w[3], w[4]); }
            }
        } else if (mode === 'silence') {
            const it = item();
            if (it && it.pause) { const left = it.pause - ms; S.wait = Math.max(0, Math.ceil(left / 1000)); ring(`${S.m.surah}:${it.a}`, left, it.pause); }
        } else if (mode === 'chain') {
            const it = item(), x = ayah();
            if (!it || !x) return;
            if (it.to !== null && ms >= it.to - 80) { audio.pause(); itemDone(S.sid); return; }
            if (x.t && !document.hidden) {
                const w = x.t.find((z) => ms >= z[1] && ms < z[2]);
                if (w && w[0] !== lastW) { lastW = w[0]; markWord(`${S.m.surah}:${x.a}`, w[3], w[4]); }
                const nx = x.t.find((z) => z[1] > ms);
                if (nx && nx[1] - ms < 400) {
                    const sid = S.sid;
                    timers.push(setTimeout(() => { if (sid === S.sid && !audio.paused && ayah() === x) { lastW = nx[0]; markWord(`${S.m.surah}:${x.a}`, nx[3], nx[4]); } }, Math.max(0, (nx[1] - ms) / (audio.playbackRate || 1))));
                }
            }
        }
        if (sleepAt && Date.now() > sleepAt) api.close();
    });
    // back in view: apply the queued highlight / page flip and resync the word
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState !== 'visible') return;
        if (pendingK) markAyah(pendingK); else if (S.on) api.remark();
        lastW = -1; position();
    });
}
if (chan) chan.onmessage = (e) => { if (e.data && e.data.type === 'play' && e.data.tab !== tabId && S.on) stop(); };
if ('mediaSession' in navigator) { // lock-screen / notification controls
    const ms = navigator.mediaSession;
    const h = (k, f) => { try { ms.setActionHandler(k, f); } catch (e) { /* unsupported action */ } };
    h('play', () => { if (audio && audio.paused) api.toggle(); });
    h('pause', () => { if (audio && !audio.paused) api.toggle(); });
    h('nexttrack', () => api.next());
    h('previoustrack', () => api.prev());
    h('seekto', (d) => { if (audio && d && isFinite(d.seekTime)) { audio.currentTime = d.seekTime; position(); } });
    h('seekbackward', (d) => { if (audio) { audio.currentTime = Math.max(0, audio.currentTime - ((d && d.seekOffset) || 10)); position(); } });
    h('seekforward', (d) => { if (audio) { audio.currentTime = Math.min(audio.duration || 1e9, audio.currentTime + ((d && d.seekOffset) || 10)); position(); } });
}

/** track mode: prev / next / jump = a seek inside the same src (no new load → works on the lock screen too) */
function seekItem(i) {
    if (!track || !track.map[i]) return;
    audio.currentTime = track.map[i][2] / 1000; lastT = track.map[i][2]; lastW = -1;
    if (audio.paused) audio.play().catch(() => {});
    onItem(i); position();
}

// ---------- public API (also the Alpine store)
const api = Object.assign(S, {
    async start(d) {
        const sid = newSession();
        markAyah(null);
        S.ctx = d; S.task = d.task || null; quality = null; played = 0;
        const p = Object.assign({ each: 1, range: 1, pause: 0, cumulative: false }, d.preset || {});
        S.s = Object.assign({}, S.s, p, { hide: !!p.hide });
        if (!('psec' in p)) S.s.psec = null;
        applyPause(rememberedPause(d.child || null)); // the learner's own choice wins over the screen's preset
        S.on = true; S.open = !!d.sheet; S.follow = true; S.loading = true; S.m = null; S.q = []; S.i = 0;
        if (chan) chan.postMessage({ type: 'play', tab: tabId });
        let saved = null; try { saved = localStorage.getItem('khota-reciter'); } catch (e) { /* ignore */ }
        const m = await loadManifest(sid, d.reciter || saved || null);
        if (sid !== S.sid) return;
        if (!m || !m.items.length) { S.loading = false; S.failed = true; S.err = S.err || 'التلاوة دي مش متاحة للمدى ده'; return; }
        S.m = m; S.reciterSlug = m.reciter.slug; S.cycle = 0; S.i = 0;
        build(); applyHide(); play(sid); requestTrack(sid);
    },
    toggle() {
        if (!audio || !S.m) return;
        if (S.failed) { api.retry(); return; }
        if (audio.paused) { S.follow = true; audio.play().catch(() => {}); } else audio.pause();
    },
    retry() { tries = 0; quality = null; S.failed = false; S.err = ''; restart(true); },
    next() { if (!S.m) return; if (mode === 'track' && track) { if (S.i + 1 < S.q.length) seekItem(S.i + 1); return; } const sid = newSession(); if (S.i + 1 < S.q.length) { S.i++; play(sid); } else advance(sid); },
    prev() { if (!S.m) return; if (mode === 'track' && track) { seekItem(Math.max(0, S.i - 1)); return; } const sid = newSession(); if (S.i > 0) S.i--; play(sid); },
    /** Settings apply at once from the current ayah; rapid toggles debounced (last wins). */
    set(k, v) {
        S.s[k] = v;
        if (k === 'speed' && audio) { audio.playbackRate = v; return; }
        if (k === 'sleep') { sleepAt = v ? Date.now() + v * 60000 : 0; return; }
        if (k === 'hide') { if (v) applyHide(); else document.querySelectorAll('.khota-hide').forEach((e) => e.classList.remove('khota-hide')); return; }
        S.sid++; clearTimers(); if (audio) audio.pause();   // old session stops NOW
        clearTimeout(applyT); applyT = setTimeout(() => restart(false), 150);
    },
    /** UPDATE-04 W3: pause in seconds (0–120) or «قد طول الآية» 'x1' / 'x2' — applied now, remembered per user + child. */
    setPause(v) {
        applyPause(v);
        const child = S.ctx.child || null;
        try { const m = document.querySelector('meta[name="khota-rp"]'); if (m) { const j = JSON.parse(m.content || '{}'); j[child ? String(child) : '_'] = v; if (!child) j._ = v; m.content = JSON.stringify(j); } } catch (e) { /* ignore */ }
        post('/audio-pause', { pause: String(v), child }).catch(() => {});
        S.sid++; clearTimers(); if (audio) audio.pause();
        clearTimeout(applyT); applyT = setTimeout(() => restart(false), 150);
    },
    pauseKey() { return S.s.psec === null ? (S.s.pause ? 'x' + S.s.pause : 0) : S.s.psec; },
    reciter(slug) {
        if (!slug || slug === S.reciterSlug) return;
        S.reciterSlug = slug;                                // UI shows the new reciter immediately
        S.sid++; clearTimers(); if (audio) { audio.pause(); audio.removeAttribute('src'); }
        post('/audio-reciter', { reciter: slug }).catch(() => {});
        try { localStorage.setItem('khota-reciter', slug); } catch (e) { /* private mode */ } // guests (public Mushaf): kept in the browser
        clearTimeout(applyT); applyT = setTimeout(() => restart(true), 150);
    },
    jump(a) { const j = S.q.findIndex((x) => x.a === a); if (j < 0) return; S.follow = true; if (mode === 'track' && track) { seekItem(j); return; } const sid = newSession(); S.i = j; play(sid); },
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
