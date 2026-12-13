// Bar Italia Orders service worker: caches only static assets so the app
// opens fast on the phone. Orders/menu pages always come from the server,
// so staff never see stale orders.
const CACHE = 'bi-orders-v1';
const ASSETS = ['assets/app.css', 'assets/app.js', 'assets/icon.svg', 'manifest.webmanifest'];
self.addEventListener('install', e => {
  e.waitUntil(caches.open(CACHE).then(c => c.addAll(ASSETS)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k)))));
});
self.addEventListener('fetch', e => {
  const url = new URL(e.request.url);
  if (e.request.method !== 'GET') return;
  if (ASSETS.some(a => url.pathname.endsWith(a))) {
    e.respondWith(caches.match(e.request).then(hit => hit || fetch(e.request)));
  }
});
