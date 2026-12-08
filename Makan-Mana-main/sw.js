/*
 * sw.js - Makan Mana? service worker (makes the app installable + offline page)
 * -----------------------------------------------------------------------------
 * Lives at the app root so its scope covers every page (works on Render at "/"
 * and in a XAMPP sub-folder such as "/makan-mana/" - all paths are relative).
 *
 * Rules:
 *   - Static files (assets/css, assets/js, assets/vendor, assets/icons, the
 *     manifest) are cached: "stale-while-revalidate" (show cached copy, update
 *     it in the background so new CSS/JS appears on the next visit).
 *   - Page navigations always go to the network. If the network fails we show
 *     offline.html instead.
 *   - PHP pages, API/JSON responses, uploads, POSTs and other sites are NEVER
 *     cached - they hold live, per-user data.
 * Bump CACHE_VERSION when the precache list changes.
 */
const CACHE_VERSION = 'makanmana-static-v10';
const OFFLINE_URL = 'offline.html';

const PRECACHE = [
    OFFLINE_URL,
    'manifest.webmanifest',
    'assets/css/app.css',
    'assets/js/app.js',
    'assets/js/pwa.js',
    'assets/icons/icon-192.png',
    'assets/icons/icon-512.png',
    'assets/icons/favicon-32.png',
];

// Folders (relative to the scope) whose files are safe to cache.
const STATIC_DIRS = ['assets/css/', 'assets/js/', 'assets/vendor/', 'assets/icons/'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_VERSION)
            .then((cache) => cache.addAll(PRECACHE.map((p) => new Request(p, { cache: 'reload' }))))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((k) => k.startsWith('makanmana-') && k !== CACHE_VERSION)
                    .map((k) => caches.delete(k))
            ))
            .then(() => self.clients.claim())
    );
});

function isStaticAsset(url) {
    const scope = new URL(self.registration.scope);
    if (url.origin !== scope.origin || !url.pathname.startsWith(scope.pathname)) return false;
    const rel = url.pathname.slice(scope.pathname.length);
    if (/\.php$/i.test(rel)) return false;                      // never cache PHP output
    if (rel === 'manifest.webmanifest' || rel === OFFLINE_URL) return true;
    return STATIC_DIRS.some((dir) => rel.startsWith(dir));
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;                       // POSTs etc. untouched

    // Page loads: network only, offline page as the fallback.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL, { cacheName: CACHE_VERSION }))
        );
        return;
    }

    const url = new URL(request.url);
    if (!isStaticAsset(url)) return;                            // PHP/API/uploads/other sites: browser default

    event.respondWith(
        caches.open(CACHE_VERSION).then((cache) =>
            cache.match(request).then((cached) => {
                const network = fetch(request)
                    .then((response) => {
                        if (response.ok && response.type === 'basic') {
                            cache.put(request, response.clone());
                        }
                        return response;
                    })
                    .catch(() => cached);
                if (cached) {
                    event.waitUntil(network.catch(() => {}));
                    return cached;
                }
                return network;
            })
        )
    );
});
