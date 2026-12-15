// God's Way Stock Manager — Service Worker
// Caches the app shell so the installed icon opens instantly.
// All API calls (api/*.php) go to the network — never cached,
// so stock and estimates are always live.

const CACHE_NAME = 'gw-stock-v1';

const APP_SHELL = [
  '/mobile/estimate.html',
  '/mobile/manifest.json',
  '/assets/css/bootstrap.min.css',
  '/assets/css/bootstrap-icons.css',
  '/assets/js/bootstrap.bundle.min.js',
  '/assets/logo.jpeg'
];

// Install: cache the app shell
self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open(CACHE_NAME).then(function(cache) {
      return cache.addAll(APP_SHELL);
    }).then(function() {
      return self.skipWaiting();
    })
  );
});

// Activate: remove old caches
self.addEventListener('activate', function(event) {
  event.waitUntil(
    caches.keys().then(function(keys) {
      return Promise.all(
        keys.filter(function(k) { return k !== CACHE_NAME; })
            .map(function(k) { return caches.delete(k); })
      );
    }).then(function() {
      return self.clients.claim();
    })
  );
});

// Fetch strategy:
// - API calls (api/) → network only, never cache
// - Everything else → cache first, fall back to network
self.addEventListener('fetch', function(event) {
  var url = new URL(event.request.url);

  // Never cache API requests — always need live data
  if (url.pathname.includes('/api/')) {
    event.respondWith(fetch(event.request));
    return;
  }

  // App shell: cache first
  event.respondWith(
    caches.match(event.request).then(function(cached) {
      return cached || fetch(event.request).then(function(response) {
        // Cache new resources we encounter
        if (response && response.status === 200 && event.request.method === 'GET') {
          var clone = response.clone();
          caches.open(CACHE_NAME).then(function(cache) {
            cache.put(event.request, clone);
          });
        }
        return response;
      });
    })
  );
});
