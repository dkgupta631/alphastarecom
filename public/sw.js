/*
 * AlphaStarEcom service worker.
 * - Pages (HTML) are never cached: they carry the cart, the login session and CSRF tokens.
 *   When the network is down, the offline page is shown instead.
 * - Static files (theme/vendor CSS and JS, fonts, images) are served from cache and
 *   refreshed in the background, so repeat visits load fast.
 * - Admin, checkout, cart, account, API and payment requests are never touched.
 * Bump VERSION to drop every cache this worker created.
 */
const VERSION = 'alphastarecom-v4';
const STATIC_CACHE = `${VERSION}-static`;
const IMAGE_CACHE = `${VERSION}-images`;
const OFFLINE_URL = '/offline.html';
const MAX_IMAGES = 200;

const PRECACHE = [OFFLINE_URL, '/pwa/icon-192.png'];

// Optional language prefix (/kh/cart, /zh_CN/checkout), then a path that must always hit the server.
// "vendor" here is the marketplace vendor dashboard, not the /vendor/core/ static assets.
const BYPASS = /^\/(?:[a-z]{2}(?:[_-][A-Za-z]{2})?\/)?(?:admin|api|vipp|payment|payments|checkout|cart|customer|vendor(?!\/core\/)|login|logout|register|password|ajax|sanctum|acleda|webhook|callback)(?:\/|$)/;
const STATIC_PATH = /^\/(themes|vendor\/core|pwa)\//;
const FONT_HOSTS = ['fonts.googleapis.com', 'fonts.gstatic.com'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => cache.addAll(PRECACHE))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k)));
        if (self.registration.navigationPreload) {
            await self.registration.navigationPreload.enable();
        }
        await self.clients.claim();
    })());
});

async function trim(cacheName, max) {
    const cache = await caches.open(cacheName);
    const keys = await cache.keys();
    for (let i = 0; i < keys.length - max; i++) {
        await cache.delete(keys[i]);
    }
}

async function staleWhileRevalidate(event, cacheName, max) {
    const cache = await caches.open(cacheName);
    const cached = await cache.match(event.request);
    const network = fetch(event.request)
        .then((response) => {
            if (response && (response.ok || response.type === 'opaque')) {
                cache.put(event.request, response.clone()).then(() => max && trim(cacheName, max));
            }
            return response;
        })
        .catch(() => cached);

    if (cached) {
        event.waitUntil(network);
        return cached;
    }

    return network;
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    const sameOrigin = url.origin === self.location.origin;

    if (!sameOrigin && !FONT_HOSTS.includes(url.hostname)) {
        return;
    }

    if (sameOrigin && BYPASS.test(url.pathname)) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith((async () => {
            try {
                const preloaded = await event.preloadResponse;
                return preloaded || await fetch(request);
            } catch (e) {
                return (await caches.match(OFFLINE_URL)) || Response.error();
            }
        })());
        return;
    }

    if (!sameOrigin || STATIC_PATH.test(url.pathname) || ['style', 'script', 'font'].includes(request.destination)) {
        event.respondWith(staleWhileRevalidate(event, STATIC_CACHE, 0));
        return;
    }

    if (request.destination === 'image' || /^\/storage\//.test(url.pathname)) {
        event.respondWith(staleWhileRevalidate(event, IMAGE_CACHE, MAX_IMAGES));
    }
});
