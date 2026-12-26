// Minimal offline shell: static assets are cached, pages go to the network first.
const V = 'vps-v1';
const CORE = ['assets/css/style.css', 'assets/css/fonts.css', 'assets/js/app.js', 'assets/fonts/bricolage-grotesque.woff2', 'assets/fonts/figtree.woff2', 'assets/img/icon.svg', 'offline.html'];
self.addEventListener('install', e => { e.waitUntil(caches.open(V).then(c => c.addAll(CORE)).then(() => self.skipWaiting())); });
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(k => Promise.all(k.filter(x => x !== V).map(x => caches.delete(x)))).then(() => self.clients.claim())); });
self.addEventListener('fetch', e => {
  const r = e.request;
  if (r.method !== 'GET' || new URL(r.url).origin !== location.origin || /\/(api|admin)\//.test(r.url)) return;
  if (r.mode === 'navigate') { e.respondWith(fetch(r).catch(() => caches.match('offline.html'))); return; }
  e.respondWith(caches.match(r).then(hit => hit || fetch(r).then(res => { const copy = res.clone(); caches.open(V).then(c => c.put(r, copy)); return res; })));
});
