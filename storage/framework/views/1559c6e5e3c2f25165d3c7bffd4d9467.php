/* Khota service worker <?php echo e($version); ?> */
const V = '<?php echo e($version); ?>', SHELL = 'khota-shell-' + V, PAGES = 'khota-pages-v1', AUDIO = 'khota-audio-v1';
const PRECACHE = <?php echo json_encode($assets, 15, 512) ?>;
self.addEventListener('install', (e) => { e.waitUntil(caches.open(SHELL).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting())); });
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k.indexOf('khota-shell-') === 0 && k !== SHELL).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
  const r = e.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== location.origin) return;
  if (/^\/(build|fonts|icons)\//.test(u.pathname)) {
    e.respondWith(caches.match(r).then((m) => m || fetch(r).then((res) => { const c = res.clone(); caches.open(SHELL).then((x) => x.put(r, c)); return res; })));
    return;
  }
  if (u.pathname.indexOf('/audio/') === 0) {
    e.respondWith(caches.open(AUDIO).then((c) => c.match(r.url).then((m) => m || fetch(r))));
    return;
  }
  if (r.mode === 'navigate') {
    e.respondWith(fetch(r).then((res) => {
      if (res.ok && !/\/(login|logout|invite|kid$)/.test(u.pathname)) { const c = res.clone(); caches.open(PAGES).then((x) => x.put(r, c)); }
      return res;
    }).catch(() => caches.match(r).then((m) => m || caches.match('/offline'))));
  }
});
<?php /**PATH /home/test.khota.app/app/resources/views/pwa/sw.blade.php ENDPATH**/ ?>