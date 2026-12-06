/*
 * MahWi service worker
 *
 * Scope: app shell + static assets only.
 * Deliberately NOT done here:
 *   - It never caches server-rendered HTML pages. Those embed the session,
 *     the CSRF token and tenant data, and would leak to the next person
 *     using a shared device.
 *   - It never touches IndexedDB. Pending sales/expenses/equipment records
 *     live there, so shipping a new service worker cannot corrupt them.
 *   - It never intercepts non-GET requests or /api/ (sync) traffic.
 *
 * Bump VERSION to roll out a new shell. Old mahwi-* caches are removed on
 * activation. A new worker waits until the page asks it to take over, so an
 * update never reloads a cashier in the middle of a sale.
 */
const VERSION = 'v1';
const SHELL_CACHE = `mahwi-shell-${VERSION}`;
const ASSET_CACHE = `mahwi-assets-${VERSION}`;
const IMAGE_CACHE = `mahwi-images-${VERSION}`;
const CURRENT_CACHES = [SHELL_CACHE, ASSET_CACHE, IMAGE_CACHE];

const OFFLINE_URL = '/offline.html';
const PRECACHE_REQUIRED = [OFFLINE_URL];
const PRECACHE_OPTIONAL = ['/manifest.json', '/icons/icon-192.png', '/icons/icon-512.png'];

const IMAGE_CACHE_LIMIT = 150;

// Requests the worker must leave completely alone.
const BYPASS = [/^\/api\//, /^\/logout/, /\/print(\/|$|\?)/, /\/export(\/|$|\?)/, /\/attachments\//];

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const cache = await caches.open(SHELL_CACHE);
        await cache.addAll(PRECACHE_REQUIRED);
        await Promise.all(PRECACHE_OPTIONAL.map((url) => cache.add(url).catch(() => {})));
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const names = await caches.keys();
        await Promise.all(
            names
                .filter((name) => name.startsWith('mahwi-') && !CURRENT_CACHES.includes(name))
                .map((name) => caches.delete(name))
        );
        await self.clients.claim();
    })());
});

self.addEventListener('message', (event) => {
    const type = event.data && event.data.type;

    if (type === 'SKIP_WAITING') {
        self.skipWaiting();
    }

    // Sent on logout so nothing from one user's session is left behind.
    if (type === 'CLEAR_CACHES') {
        event.waitUntil(
            caches.keys().then((names) =>
                Promise.all(names.filter((n) => n.startsWith('mahwi-')).map((n) => caches.delete(n)))
            )
        );
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;
    if (BYPASS.some((re) => re.test(url.pathname))) return;

    // Page navigations: always try the network; fall back to the offline page.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => {
                const cache = await caches.open(SHELL_CACHE);
                return (await cache.match(OFFLINE_URL)) || Response.error();
            })
        );
        return;
    }

    // Vite build output is content-hashed, so cache-first is safe.
    if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(cacheFirst(request, ASSET_CACHE));
        return;
    }

    // Logos, product images, icons: show what we have, refresh in background.
    if (url.pathname.startsWith('/images/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(staleWhileRevalidate(request, IMAGE_CACHE, event));
        return;
    }

    if (PRECACHE_OPTIONAL.includes(url.pathname)) {
        event.respondWith(staleWhileRevalidate(request, SHELL_CACHE, event));
    }
});

async function cacheFirst(request, cacheName) {
    const cache = await caches.open(cacheName);
    const hit = await cache.match(request);
    if (hit) return hit;

    const response = await fetch(request);
    if (response.ok) cache.put(request, response.clone());
    return response;
}

async function staleWhileRevalidate(request, cacheName, event) {
    const cache = await caches.open(cacheName);
    const hit = await cache.match(request);

    const refresh = fetch(request)
        .then(async (response) => {
            if (response.ok) {
                await cache.put(request, response.clone());
                if (cacheName === IMAGE_CACHE) await trim(cache, IMAGE_CACHE_LIMIT);
            }
            return response;
        })
        .catch(() => null);

    if (hit) {
        event.waitUntil(refresh);
        return hit;
    }

    return (await refresh) || Response.error();
}

async function trim(cache, max) {
    const keys = await cache.keys();
    for (let i = 0; i < keys.length - max; i++) {
        await cache.delete(keys[i]);
    }
}
