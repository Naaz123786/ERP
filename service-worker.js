const CACHE_NAME = 'successworks-cache-v1';
const ASSETS_TO_CACHE = [
  '/',
  '/index.php',
  '/manifest.json',
  '/icons/icon-192.png',
  '/icons/icon-512.png'
];

// self.addEventListener('install', (event) => {
//   event.waitUntil(
//     caches.open(CACHE_NAME).then((cache) => {
//       return cache.addAll(ASSETS_TO_CACHE);
//     })
//   );
//   self.skipWaiting();
// });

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

self.addEventListener('fetch', (event) => {
  // 🚀 FIX: only intercept simple GET page/asset requests. Every other
  // request (POST form submits, PUT/PATCH/DELETE API calls, and any
  // cross-origin request like analytics/fonts/CDN scripts) is left
  // completely alone — the browser handles those directly, exactly as
  // if this service worker didn't exist. Without this check, the old
  // code below was intercepting EVERYTHING, including things like
  // AJAX calls the dashboard's "+" quick-add menu (or other buttons)
  // might make — and any of those failing with no error handling was
  // enough to throw the uncaught "Failed to fetch" you saw in the
  // console, which can disrupt other scripts running on the page.
  if (event.request.method !== 'GET' || !event.request.url.startsWith(self.location.origin)) {
    return; // let the browser handle it natively, untouched
  }

  event.respondWith(
    caches.match(event.request).then((cachedResponse) => {
      if (cachedResponse) {
        return cachedResponse;
      }
      // 🚀 FIX: the original code had no .catch() here at all — if the
      // network request failed for ANY reason (page not cached yet,
      // brief connection drop, server hiccup), the promise rejected
      // with nothing to catch it, producing exactly the "Uncaught (in
      // promise) TypeError: Failed to fetch" error from your console.
      return fetch(event.request).catch(() => {
        // Network failed and nothing was cached for this request.
        // For a page navigation, show the cached homepage instead of
        // a hard browser error — this is the actual "offline" behavior
        // a PWA is supposed to have. For anything else (a background
        // asset request that fails), fail quietly instead of throwing.
        if (event.request.mode === 'navigate') {
          return caches.match('/index.php');
        }
        return new Response('', { status: 504, statusText: 'Offline' });
      });
    })
  );
});