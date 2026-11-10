// Tiny IndexedDB queue for tasmee saves (T2). Idempotent on the server by offline_uuid.
const DB = 'khota', STORE = 'queue';
function open() {
    return new Promise((res, rej) => {
        if (!('indexedDB' in window)) { rej(new Error('no idb')); return; }
        const r = indexedDB.open(DB, 1);
        r.onupgradeneeded = () => r.result.createObjectStore(STORE, { keyPath: 'uuid' });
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
export function enqueue(item) { return tx('readwrite', (s) => s.put(item)); }
export function all() { return tx('readonly', (s) => s.getAll()); }
export function remove(uuid) { return tx('readwrite', (s) => s.delete(uuid)); }

function csrf() { const m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; }
export function post(url, body) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify(body) });
}

let flushing = false;
export async function flush() {
    if (flushing || !navigator.onLine) return 0;
    flushing = true; let sent = 0;
    try {
        for (const it of await all()) {
            try {
                const r = await post(it.url, it.body);
                if (r.ok || r.status === 422 || r.status === 403) { await remove(it.uuid); if (r.ok) sent++; }
            } catch (e) { break; }
        }
    } catch (e) { /* no idb */ }
    flushing = false;
    if (sent) window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'اتبعت ' + sent + ' تسميع كان مستني النت ✓' } }));
    return sent;
}
window.addEventListener('online', flush);
document.addEventListener('DOMContentLoaded', () => setTimeout(flush, 1500));
