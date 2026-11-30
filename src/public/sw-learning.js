/* Learning offline cache: packs, build assets, /learning shell, offline fallback. */
const CACHE = 'gemini-learning-v3';
const PRECACHE = [
    '/learning/packs/laravel.json',
    '/learning/packs/react.json',
    '/learning/packs/aws.json',
    '/learning/packs/catalog.json',
    '/learning-offline.html',
    '/sw-learning.js',
];

self.addEventListener('install', (event) => {
    self.skipWaiting();
    event.waitUntil(
        caches.open(CACHE).then((cache) =>
            Promise.all(
                PRECACHE.map((url) =>
                    cache.add(url).catch(() => undefined),
                ),
            ),
        ),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter(
                            (key) =>
                                key.startsWith('gemini-learning-') &&
                                key !== CACHE,
                        )
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('message', (event) => {
    const data = event.data || {};
    if (data.type !== 'WARM_URLS' || !Array.isArray(data.urls)) {
        return;
    }

    event.waitUntil(
        caches.open(CACHE).then((cache) =>
            Promise.all(
                data.urls.map((url) =>
                    cache.add(url).catch(() => undefined),
                ),
            ),
        ),
    );
});

async function networkFirst(request, fallbackUrl) {
    const cache = await caches.open(CACHE);

    try {
        const fresh = await fetch(request);
        if (fresh && fresh.ok) {
            cache.put(request, fresh.clone());
        }
        return fresh;
    } catch (error) {
        const cached = await cache.match(request);
        if (cached) {
            return cached;
        }
        if (fallbackUrl) {
            const fallback = await cache.match(fallbackUrl);
            if (fallback) {
                return fallback;
            }
        }
        throw error;
    }
}

async function cacheFirst(request) {
    const cache = await caches.open(CACHE);
    const cached = await cache.match(request);
    if (cached) {
        return cached;
    }

    const fresh = await fetch(request);
    if (fresh && fresh.ok) {
        cache.put(request, fresh.clone());
    }
    return fresh;
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    if (url.pathname === '/learning' || url.pathname.startsWith('/learning/')) {
        if (url.pathname.startsWith('/learning/packs/')) {
            event.respondWith(cacheFirst(request));
            return;
        }
        if (url.pathname.startsWith('/learning/api/')) {
            return;
        }
        event.respondWith(networkFirst(request, '/learning-offline.html'));
        return;
    }

    if (url.pathname === '/learning-offline.html') {
        event.respondWith(cacheFirst(request));
        return;
    }

    if (url.pathname.startsWith('/build/')) {
        event.respondWith(cacheFirst(request));
    }
});
