// «نزّل للاستماع بدون نت» (AUDIO.md §7): Cache Storage, low quality, LRU eviction under the per-device cap.
const CACHE = 'khota-audio-v1', IDX = 'khota-audio-idx';
const idx = () => { try { return JSON.parse(localStorage.getItem(IDX) || '{}'); } catch (e) { return {}; } };
const save = (o) => { try { localStorage.setItem(IDX, JSON.stringify(o)); } catch (e) { /* full */ } };
const capBytes = () => (parseInt(document.documentElement.dataset.audioCap || '150', 10) || 150) * 1048576;

// UPDATE-06 W5: the manifest sends ONE token per surah (k=1) → build the same /audio/… URLs here. Downloads are indexed and
// matched by PATH (the query = access token only), so files saved before this change stay valid offline.
export function withUrls(m) {
    if (m && m.src && m.items) for (const x of m.items) { x.u = `${m.src.b}std/${m.surah}/${x.a}.mp3?${m.src.q}`; x.l = `${m.src.b}low/${m.surah}/${x.a}.mp3?${m.src.q}`; }
    return m;
}
const path = (u) => String(u).split('?')[0];
const has = (o, u) => { const p = path(u); return !!o[p] || Object.keys(o).some((k) => path(k) === p); };
// UPDATE-06 W6: a downloaded surah keeps its manifest too (durations, word timings, URLs) → it PLAYS with no internet
const manifest = async (surah, child) => {
    const m = withUrls(await (await fetch(`/audio-manifest/${surah}?k=1` + (child ? `&child=${child}` : ''), { credentials: 'same-origin' })).json());
    try { await (await caches.open(CACHE)).put(`/__manifest/${surah}`, new Response(JSON.stringify(m), { headers: { 'Content-Type': 'application/json' } })); } catch (e) { /* no cache */ }
    return m;
};
export async function savedManifest(surah, from, to) {
    try {
        const r = await caches.match(`/__manifest/${surah}`); if (!r) return null;
        const m = await r.json(); m.items = m.items.filter((x) => x.a >= (from || 1) && x.a <= (to || 999)); return m.items.length ? m : null;
    } catch (e) { return null; }
}

export function usageMb() { return Math.round(Object.values(idx()).reduce((a, x) => a + x.b, 0) / 104857.6) / 10; }

async function evict(c, need) {
    const o = idx(); let total = Object.values(o).reduce((a, x) => a + x.b, 0);
    const keys = Object.keys(o).sort((a, b) => o[a].t - o[b].t);
    while (total + need > capBytes() && keys.length) { const k = keys.shift(); total -= o[k].b; delete o[k]; await c.delete(k, { ignoreSearch: true }); }
    save(o);
}

export async function cachedUrl(url) {
    if (!('caches' in window)) return null;
    const r = await caches.match(url).catch(() => null) || await caches.match(path(url), { ignoreSearch: true }).catch(() => null);
    if (!r) return null;
    const o = idx(); const k = Object.keys(o).find((x) => path(x) === path(url)); if (k) { o[k].t = Date.now(); save(o); }
    return URL.createObjectURL(await r.blob());
}

export async function downloadSurah(surah, child, onProgress) {
    if (!('caches' in window)) throw new Error('no cache');
    const m = await manifest(surah, child);
    const c = await caches.open(CACHE); const o = idx(); let n = 0;
    for (const it of m.items) {
        if (!has(o, it.l)) {
            const r = await fetch(it.l, { credentials: 'same-origin' });
            if (!r.ok) continue;
            const b = await r.clone().blob();
            await evict(c, b.size);
            await c.put(path(it.l), r);
            const o2 = idx(); o2[path(it.l)] = { b: b.size, t: Date.now() }; save(o2);
        }
        n++; if (onProgress) onProgress(n, m.items.length);
    }
    return n;
}

/** UPDATE-06 W2 «حمّل جزء عمّ / حمّل الخطة»: several ranges [{surah, from, to}] for offline listening (same cap / eviction). */
export async function downloadRanges(ranges, child, onProgress) {
    if (!('caches' in window)) throw new Error('no cache');
    const c = await caches.open(CACHE); const jobs = [];
    for (const g of ranges) {
        const m = await manifest(g.surah, child);
        for (const it of m.items) if (it.a >= (g.from || 1) && it.a <= (g.to || 9999)) jobs.push(it);
    }
    let n = 0;
    for (const it of jobs) {
        const o = idx();
        if (!has(o, it.l)) {
            const r = await fetch(it.l, { credentials: 'same-origin' });
            if (r.ok) { const b = await r.clone().blob(); await evict(c, b.size); await c.put(path(it.l), r); const o2 = idx(); o2[path(it.l)] = { b: b.size, t: Date.now() }; save(o2); }
        }
        n++; if (onProgress) onProgress(n, jobs.length);
    }
    return n;
}

window.khotaOffline = { downloadSurah, downloadRanges, usageMb, cachedUrl };
