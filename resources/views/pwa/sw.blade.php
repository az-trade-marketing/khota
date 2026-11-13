/* Khota service worker {{ $version }} */
const V = '{{ $version }}', SHELL = 'khota-shell-' + V, PAGES = 'khota-pages-v2', AUDIO = 'khota-audio-v1';
const PRECACHE = @json($assets);
// UPDATE-06 W5: approximate data used per month = bytes of every response the service worker itself got from the NETWORK
// (content-length = what travelled, compressed; else the body size). Kept in memory, flushed to the khota-meta cache.
const month = () => new Date().toISOString().slice(0, 7);
let used = null, usedT = 0;
const usage = () => used ? Promise.resolve(used) : caches.open('khota-meta').then((c) => c.match('/__khota/usage')).then((r) => (r ? r.json() : {})).catch(() => ({})).then((j) => (used = used || j));
function count(res) {
  try {
    const n = +(res.headers.get('content-length') || 0);
    const add = (b) => usage().then((u) => { const m = month(); u[m] = (u[m] || 0) + b + 400; clearTimeout(usedT); usedT = setTimeout(() => caches.open('khota-meta').then((c) => c.put('/__khota/usage', new Response(JSON.stringify(u)))).catch(() => {}), 3000); });
    if (n) add(n); else if (res.type !== 'opaque' && res.status !== 206) res.clone().arrayBuffer().then((b) => add(b.byteLength)).catch(() => {});
  } catch (e) { /* never break a fetch for a counter */ }
  return res;
}
const net = (r, o) => fetch(r, o).then(count);
// UPDATE-06 W2: a new version installs quietly and WAITS — the page shows «فيه تحديث جديد — حدّث» (no silent reloads)
self.addEventListener('install', (e) => { e.waitUntil(caches.open(SHELL).then((c) => Promise.all(PRECACHE.map((u) => net(u, { credentials: 'same-origin' }).then((res) => { if (!res.ok) throw new Error(u); return c.put(u, res); }))))); });
self.addEventListener('message', (e) => {
  const d = e.data || {};
  if (d.type === 'skip-waiting') self.skipWaiting();
  if (d.type === 'usage' && e.ports && e.ports[0]) usage().then((u) => e.ports[0].postMessage({ month: month(), bytes: u[month()] || 0 }));
  // warm the daily screens of the user's learners (small HTML, only when the page asks — online, not data-saver)
  if (d.type === 'warm' && Array.isArray(d.urls)) {
    // UPDATE-06 W6: at most 3 pages at a time (40 parallel requests were a burst on the server and on a weak phone);
    // «warm-done» is written at the end (the airplane test waits for it)
    const list = d.urls.slice(0, 40);
    e.waitUntil(caches.open(PAGES).then((c) => {
      const one = (u) => net(u, { credentials: 'include', headers: { Accept: 'text/html' } })
        .then((res) => { if (res.ok && res.headers.get('content-type') && res.headers.get('content-type').indexOf('text/html') === 0 && !res.redirected) return c.put(u, res); }).catch(() => {});
      const lane = () => (list.length ? one(list.shift()).then(lane) : Promise.resolve());
      return Promise.all([lane(), lane(), lane()]);
    }).then(() => caches.open('khota-meta')).then((m) => m.put('/__khota/warm-done', new Response(String(Date.now())))).catch(() => {}));
  }
});
self.addEventListener('activate', (e) => {
  // rename «خُطى» (2026-11-13): cached pages carry the old name → the old page store (khota-pages-v1) is dropped too
  e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => (k.indexOf('khota-shell-') === 0 && k !== SHELL) || (k.indexOf('khota-pages-') === 0 && k !== PAGES)).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
// UPDATE-03 W5 reminders: show the notification (browser + installed PWA, even closed) and tell open windows
// (they show the in-app banner + the «خُطى» chime). Tap → the exact screen.
self.addEventListener('push', (e) => {
    let d = {};
    try { d = e.data ? e.data.json() : {}; } catch (x) { d = { title: 'خُطى', body: e.data ? e.data.text() : '' }; }
    const url = (d.data && d.data.url) || '/';
    e.waitUntil(Promise.all([
        // UPDATE-05 W0: «آخر تذكير وصل» for the device status panel
        caches.open('khota-meta').then((c) => c.put('/__khota/last-push', new Response(String(Date.now())))).catch(() => {}),
        self.registration.showNotification(d.title || 'خُطى — تذكير', { body: d.body || '', icon: d.icon || '/icons/icon-192.png', badge: d.badge || '/icons/icon-192.png',
            dir: 'rtl', lang: 'ar', tag: d.tag || 'khota-reminder', renotify: true, vibrate: d.vibrate || [120, 60, 120, 60, 260], data: { url } }),
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((cs) => cs.forEach((c) => c.postMessage({ type: 'khota-reminder', title: d.title, body: d.body, url }))),
    ]));
});
self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    const url = (e.notification.data && e.notification.data.url) || '/';
    e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((cs) => {
        for (const c of cs) { if ('focus' in c) { c.navigate(url).catch(() => {}); return c.focus(); } }
        return self.clients.openWindow(url);
    }));
});
self.addEventListener('fetch', (e) => {
  const r = e.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== location.origin) return;
  if (/^\/(build|fonts|icons|quran-pack)\//.test(u.pathname)) {
    // UPDATE-06 W1: fonts + the Quran pack live in STABLE caches (khota-fonts-v1 / khota-quran-*) — never re-downloaded by an app update
    const store = /^\/(fonts|quran-pack)\//.test(u.pathname) ? 'khota-fonts-v1' : SHELL;
    e.respondWith(caches.match(r).then((m) => m || net(r).then((res) => { if (res.ok) { const c = res.clone(); caches.open(store).then((x) => x.put(r, c)); } return res; })));
    return;
  }
  if (u.pathname.indexOf('/audio/') === 0) {
    e.respondWith(caches.open(AUDIO).then((c) => c.match(r.url).then((m) => m || c.match(u.pathname, { ignoreSearch: true })).then((m) => m || net(r)))); // W5: saved files match by path (the query is only the access token)
    return;
  }
  if (r.mode === 'navigate') {
    // UPDATE-06 W2: network first but never wait more than 2.5 s — then the cached copy of the page (offline / very slow)
    const cacheable = !/\/(login|logout|invite|kid$|admin|owner|password)/.test(u.pathname);
    e.respondWith(new Promise((resolve) => {
      let done = false;
      const fallback = () => caches.match(r, { ignoreSearch: false }).then((m) => m || caches.match(u.pathname, { ignoreSearch: true })).then((m) => m || caches.match('/offline'));
      const timer = setTimeout(() => { fallback().then((m) => { if (m && !done) { done = true; resolve(m); } }); }, 2500);
      net(r).then((res) => {
        if (res.ok && cacheable && !res.redirected) { const c = res.clone(); caches.open(PAGES).then((x) => x.put(r, c)); }
        if (!done) { done = true; clearTimeout(timer); resolve(res); }
      }).catch(() => { clearTimeout(timer); fallback().then((m) => { if (!done) { done = true; resolve(m || Response.error()); } }); });
    }));
  }
});
