// God's Way Stock Manager — Service Worker (v2)
// Caches the app shell so the installed icon opens instantly.
// All API calls (api/*.php) and any .php file go to the network —
// never cached — so stock, estimates and sales are always live.

const CACHE_NAME = 'gw-stock-v2';

const APP_SHELL = [
  'estimate.html',
  'manifest.json',
  '../assets/css/bootstrap.min.css',
  '../assets/css/bootstrap-icons.css',
  '../assets/js/bootstrap.bundle.min.js',
  '../assets/logo.jpeg',
  '../assets/icon-192.png',
  '../assets/icon-512.png',
  '../assets/apple-touch-icon.png'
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

// Activate: remove old caches and take control of clients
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
// - api/ calls and .php files → network only, never cached (live data)
// - assets/ → cache first, fall back to network (and cache the result)
// - estimate.html → network first (always fresh), fall back to cache offline
self.addEventListener('fetch', function(event) {
  var url = new URL(event.request.url);

  // Never cache API requests or PHP endpoints — always need live data
  if (url.pathname.includes('/api/') || url.pathname.endsWith('.php')) {
    return; // network only
  }

  // Assets: cache first, network fallback, offline cache fallback
  if (url.pathname.includes('/assets/')) {
    event.respondWith(
      caches.match(event.request).then(function(cached) {
        return cached || fetch(event.request).then(function(response) {
          if (response && response.status === 200 && event.request.method === 'GET') {
            var clone = response.clone();
            caches.open(CACHE_NAME).then(function(cache) {
              cache.put(event.request, clone);
            });
          }
          return response;
        }).catch(function() {
          return caches.match(event.request).then(function(cached) {
            return cached || Response.error();
          });
        });
      })
    );
    return;
  }

  // The app page itself: network first so updates arrive, cache offline
  if (url.pathname.endsWith('estimate.html')) {
    event.respondWith(
      fetch(event.request).then(function(response) {
        if (response && response.status === 200 && event.request.method === 'GET') {
          var clone = response.clone();
          caches.open(CACHE_NAME).then(function(cache) {
            cache.put(event.request, clone);
          });
        }
        return response;
      }).catch(function() {
        return caches.match(event.request).then(function(cached) {
          return cached || Response.error();
        });
      })
    );
    return;
  }
});
