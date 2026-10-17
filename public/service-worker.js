const CACHE_NAME = 'successworks-cache-v3';
const ASSETS_TO_CACHE = [
  '/manifest.json',
  '/icons/icon-192.png',
  '/icons/icon-512.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.addAll(ASSETS_TO_CACHE);
    })
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => {
      return Promise.all(
        keys.map((key) => {
          if (key !== CACHE_NAME) {
            return caches.delete(key);
          }
        })
      );
    })
  );
  self.clients.claim();
});

// 🚀 SECOND CRITICAL FIX: the previous version called cache.put() on
// every .php request unconditionally — including POST submissions
// (e.g. saving this estimate). The Cache API can ONLY store GET
// requests; calling cache.put() with a POST request throws an
// uncaught "Failed to execute 'put' on 'Cache': Request method
// 'POST' is unsupported" error INSIDE the fetch handler's promise
// chain. That uncaught error corrupted/interrupted the response
// handling for that page load — which is what caused the
// intermittent, seemingly-random rendering (styles sometimes
// applying, sometimes not, changing between reloads) rather than a
// consistent visible bug.
//
// Fixed strategy: PHP pages and navigations are now fetched fresh
// from the network EVERY time, with NO caching read or write
// involved at all — not just network-first-with-cache-fallback.
// Dynamic PHP pages (forms, session state, POST submissions) don't
// meaningfully benefit from being cached anyway, and removing
// caching for them entirely removes this whole class of bug. Only
// truly static assets (icons, manifest) still use cache-first.
self.addEventListener('fetch', (event) => {
  const req = event.request;
  const url = new URL(req.url);
  const isPhpOrNavigation = req.mode === 'navigate' || url.pathname.endsWith('.php');

  if (isPhpOrNavigation) {
    event.respondWith(fetch(req));
  } else {
    event.respondWith(
      caches.match(req).then((cachedResponse) => {
        return cachedResponse || fetch(req);
      })
    );
  }
});