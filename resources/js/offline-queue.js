// Tiny IndexedDB queue for tasmee saves (T2). Idempotent on the server by offline_uuid.
const DB = 'khota', STORE = 'queue', VOICE = 'voice';
function open() {
    return new Promise((res, rej) => {
        if (!('indexedDB' in window)) { rej(new Error('no idb')); return; }
        const r = indexedDB.open(DB, 2); // v2 (UPDATE-06 W3): + «voice» recordings kept on the phone until uploaded
        r.onupgradeneeded = () => { const db = r.result; if (!db.objectStoreNames.contains(STORE)) db.createObjectStore(STORE, { keyPath: 'uuid' }); if (!db.objectStoreNames.contains(VOICE)) db.createObjectStore(VOICE, { keyPath: 'id' }); };
        r.onsuccess = () => res(r.result);
        r.onerror = () => rej(r.error);
    });
}
function tx(mode, fn) {
    return open().then((db) => new Promise((res, rej) => {
        const t = db.transaction(STORE, mode); const s = t.objectStore(STORE); const out = fn(s);
        t.oncomplete = () => res(out && out.result !== undefined ? out.result : out); t.onerror = () => rej(t.error);
    }));
}
function vtx(mode, fn) {
    return open().then((db) => new Promise((res, rej) => {
        const t = db.transaction(VOICE, mode); const s = t.objectStore(VOICE); const out = fn(s);
        t.oncomplete = () => res(out && out.result !== undefined ? out.result : out); t.onerror = () => rej(t.error);
    }));
}
export function voiceSave(rec) { return vtx('readwrite', (s) => s.put(rec)); }
export function voiceAll() { return vtx('readonly', (s) => s.getAll()); }
export function voiceRemove(id) { return vtx('readwrite', (s) => s.delete(id)); }
export function enqueue(item) { return tx('readwrite', (s) => s.put(item)); }
export function all() { return tx('readonly', (s) => s.getAll()); }
export function remove(uuid) { return tx('readwrite', (s) => s.delete(uuid)); }

function csrf() { const m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; }
export function post(url, body) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify(body) });
}

// ---------- UPDATE-06 W3 OUTBOX: every write goes here first (instant UI), uploaded in batches whenever there is internet
function deviceId() { try { let d = localStorage.getItem('khota-device'); if (!d) { d = uuid4(); localStorage.setItem('khota-device', d); } return d; } catch (e) { return null; } }
export function uuid4() {
    if (window.crypto && crypto.getRandomValues) {
        const b = crypto.getRandomValues(new Uint8Array(16)); b[6] = (b[6] & 15) | 64; b[8] = (b[8] & 63) | 128;
        const h = Array.from(b, (x) => x.toString(16).padStart(2, '0')).join('');
        return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
    }
    return 'xxxxxxxx-xxxx-4xxx-8xxx-xxxxxxxxxxxx'.replace(/x/g, () => ((Math.random() * 16) | 0).toString(16));
}
/** queue a typed write (mark / unmark / deed) and try to send it right away */
export async function queue(type, body) {
    const it = { uuid: uuid4(), url: '/sync', type, body, at: new Date().toISOString(), tries: 0 };
    await enqueue(it).catch(() => {});
    status(); setTimeout(flush, 50);
    return it;
}
function failedList() { try { return JSON.parse(localStorage.getItem('khota-sync-failed') || '[]'); } catch (e) { return []; } }
export async function status() {
    let pending = 0; try { pending = (await all()).length + (await voiceAll()).length; } catch (e) { /* no idb */ }
    const d = { pending, failed: failedList().length, online: navigator.onLine };
    window.dispatchEvent(new CustomEvent('khota-sync', { detail: d }));
    return d;
}
export function clearFailed() { try { localStorage.removeItem('khota-sync-failed'); } catch (e) { /* ignore */ } status(); }
let backoff = 0, retryT = null;

let flushing = false;
export async function flush() {
    if (flushing || !navigator.onLine) { status(); return 0; }
    flushing = true; let sent = 0, tasmee = 0, netErr = false;
    try {
        const items = await all();
        // 1) the typed writes in ONE batch request
        const batch = items.filter((x) => x.url === '/sync').slice(0, 100);
        if (batch.length) {
            try {
                const r = await post('/sync', { device: deviceId(), items: batch.map((x) => ({ uuid: x.uuid, type: x.type, body: x.body, at: x.at })) });
                if (r.ok) {
                    const j = await r.json(); const bad = [];
                    for (const res of j.items) { await remove(res.uuid); if (res.status === 'ok') sent++; else bad.push({ uuid: res.uuid, msg: res.message, at: Date.now() }); }
                    if (bad.length) { try { localStorage.setItem('khota-sync-failed', JSON.stringify(failedList().concat(bad).slice(-50))); } catch (e) { /* ignore */ } }
                } else if (r.status === 401 || r.status === 419) { netErr = true; } else if (r.status >= 500) { netErr = true; }
            } catch (e) { netErr = true; }
        }
        // 2) the older per-request items (tasmee saves)
        if (!netErr) {
            for (const it of items.filter((x) => x.url !== '/sync')) {
                try {
                    const r = await post(it.url, it.body);
                    if (r.ok || r.status === 422 || r.status === 403) { await remove(it.uuid); if (r.ok) tasmee++; }
                } catch (e) { netErr = true; break; }
            }
        }
    } catch (e) { /* no idb */ }
    flushing = false;
    clearTimeout(retryT);
    if (netErr) { backoff = Math.min(60000, backoff ? backoff * 2 : 2000); retryT = setTimeout(flush, backoff); } else backoff = 0;
    if (tasmee) window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'اتبعت ' + tasmee + ' تسميع كان مستني النت ✓' } }));
    await status();
    return sent + tasmee;
}
window.khotaOutbox = { queue, uuid4, flush, status, clearFailed, all, voiceSave, voiceAll, voiceRemove };
window.addEventListener('online', flush);
window.addEventListener('offline', status);
document.addEventListener('DOMContentLoaded', () => setTimeout(flush, 1500));
document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') flush(); });
