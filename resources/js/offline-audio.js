// «نزّل للاستماع بدون نت» (AUDIO.md §7): Cache Storage, low quality, LRU eviction under the per-device cap.
const CACHE = 'khota-audio-v1', IDX = 'khota-audio-idx';
const idx = () => { try { return JSON.parse(localStorage.getItem(IDX) || '{}'); } catch (e) { return {}; } };
const save = (o) => { try { localStorage.setItem(IDX, JSON.stringify(o)); } catch (e) { /* full */ } };
const capBytes = () => (parseInt(document.documentElement.dataset.audioCap || '150', 10) || 150) * 1048576;

export function usageMb() { return Math.round(Object.values(idx()).reduce((a, x) => a + x.b, 0) / 104857.6) / 10; }

async function evict(c, need) {
    const o = idx(); let total = Object.values(o).reduce((a, x) => a + x.b, 0);
    const keys = Object.keys(o).sort((a, b) => o[a].t - o[b].t);
    while (total + need > capBytes() && keys.length) { const k = keys.shift(); total -= o[k].b; delete o[k]; await c.delete(k); }
    save(o);
}

export async function cachedUrl(url) {
    if (!('caches' in window)) return null;
    const r = await caches.match(url).catch(() => null);
    if (!r) return null;
    const o = idx(); if (o[url]) { o[url].t = Date.now(); save(o); }
    return URL.createObjectURL(await r.blob());
}

export async function downloadSurah(surah, child, onProgress) {
    if (!('caches' in window)) throw new Error('no cache');
    const m = await (await fetch(`/audio-manifest/${surah}` + (child ? `?child=${child}` : ''), { credentials: 'same-origin' })).json();
    const c = await caches.open(CACHE); const o = idx(); let n = 0;
    for (const it of m.items) {
        if (!o[it.l]) {
            const r = await fetch(it.l, { credentials: 'same-origin' });
            if (!r.ok) continue;
            const b = await r.clone().blob();
            await evict(c, b.size);
            await c.put(it.l, r);
            const o2 = idx(); o2[it.l] = { b: b.size, t: Date.now() }; save(o2);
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
        const m = await (await fetch(`/audio-manifest/${g.surah}` + (child ? `?child=${child}` : ''), { credentials: 'same-origin' })).json();
        for (const it of m.items) if (it.a >= (g.from || 1) && it.a <= (g.to || 9999)) jobs.push(it);
    }
    let n = 0;
    for (const it of jobs) {
        const o = idx();
        if (!o[it.l]) {
            const r = await fetch(it.l, { credentials: 'same-origin' });
            if (r.ok) { const b = await r.clone().blob(); await evict(c, b.size); await c.put(it.l, r); const o2 = idx(); o2[it.l] = { b: b.size, t: Date.now() }; save(o2); }
        }
        n++; if (onProgress) onProgress(n, jobs.length);
    }
    return n;
}

window.khotaOffline = { downloadSurah, downloadRanges, usageMb, cachedUrl };
