/* Khota service worker {{ $version }} */
const V = '{{ $version }}', SHELL = 'khota-shell-' + V, PAGES = 'khota-pages-v1', AUDIO = 'khota-audio-v1';
const PRECACHE = @json($assets);
// UPDATE-06 W2: a new version installs quietly and WAITS — the page shows «فيه تحديث جديد — حدّث» (no silent reloads)
self.addEventListener('install', (e) => { e.waitUntil(caches.open(SHELL).then((c) => c.addAll(PRECACHE))); });
self.addEventListener('message', (e) => {
  const d = e.data || {};
  if (d.type === 'skip-waiting') self.skipWaiting();
  // warm the daily screens of the user's learners (small HTML, only when the page asks — online, not data-saver)
  if (d.type === 'warm' && Array.isArray(d.urls)) {
    e.waitUntil(caches.open(PAGES).then((c) => Promise.all(d.urls.slice(0, 40).map((u) => fetch(u, { credentials: 'include', headers: { Accept: 'text/html' } })
      .then((res) => { if (res.ok && res.headers.get('content-type') && res.headers.get('content-type').indexOf('text/html') === 0 && !res.redirected) return c.put(u, res); }).catch(() => {})))));
  }
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k.indexOf('khota-shell-') === 0 && k !== SHELL).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
// UPDATE-03 W5 reminders: show the notification (browser + installed PWA, even closed) and tell open windows
// (they show the in-app banner + the «خُطا» chime). Tap → the exact screen.
self.addEventListener('push', (e) => {
    let d = {};
    try { d = e.data ? e.data.json() : {}; } catch (x) { d = { title: 'خُطا', body: e.data ? e.data.text() : '' }; }
    const url = (d.data && d.data.url) || '/';
    e.waitUntil(Promise.all([
        // UPDATE-05 W0: «آخر تذكير وصل» for the device status panel
        caches.open('khota-meta').then((c) => c.put('/__khota/last-push', new Response(String(Date.now())))).catch(() => {}),
        self.registration.showNotification(d.title || 'خُطا — تذكير', { body: d.body || '', icon: d.icon || '/icons/icon-192.png', badge: d.badge || '/icons/icon-192.png',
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
    e.respondWith(caches.match(r).then((m) => m || fetch(r).then((res) => { if (res.ok) { const c = res.clone(); caches.open(store).then((x) => x.put(r, c)); } return res; })));
    return;
  }
  if (u.pathname.indexOf('/audio/') === 0) {
    e.respondWith(caches.open(AUDIO).then((c) => c.match(r.url).then((m) => m || fetch(r))));
    return;
  }
  if (r.mode === 'navigate') {
    // UPDATE-06 W2: network first but never wait more than 2.5 s — then the cached copy of the page (offline / very slow)
    const cacheable = !/\/(login|logout|invite|kid$|admin|owner|password)/.test(u.pathname);
    e.respondWith(new Promise((resolve) => {
      let done = false;
      const fallback = () => caches.match(r, { ignoreSearch: false }).then((m) => m || caches.match(u.pathname, { ignoreSearch: true })).then((m) => m || caches.match('/offline'));
      const timer = setTimeout(() => { fallback().then((m) => { if (m && !done) { done = true; resolve(m); } }); }, 2500);
      fetch(r).then((res) => {
        if (res.ok && cacheable && !res.redirected) { const c = res.clone(); caches.open(PAGES).then((x) => x.put(r, c)); }
        if (!done) { done = true; clearTimeout(timer); resolve(res); }
      }).catch(() => { clearTimeout(timer); fallback().then((m) => { if (!done) { done = true; resolve(m || Response.error()); } }); });
    }));
  }
});
