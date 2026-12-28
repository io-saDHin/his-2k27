/* HIS service worker — caches hashed static build assets only.
   Never caches HTML pages or API calls: all clinical data stays network-fresh
   and auth-protected responses are never stored. */
const VERSION = 'his-v1';
const STATIC_CACHE = VERSION + '-static';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== STATIC_CACHE).map((k) => caches.delete(k)))
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Only cache fingerprinted build assets and icons — never documents/API.
    const isStaticAsset = url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/icons/') ||
        url.pathname === '/manifest.webmanifest';
    if (!isStaticAsset) return;

    event.respondWith(
        caches.match(req).then((cached) => {
            const network = fetch(req).then((res) => {
                if (res.ok) {
                    const clone = res.clone();
                    caches.open(STATIC_CACHE).then((cache) => cache.put(req, clone));
                }
                return res;
            }).catch(() => cached);
            return cached || network;
        })
    );
});
