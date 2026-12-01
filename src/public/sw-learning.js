/* Learning offline cache.
 * Important: never substitute /learning-offline.html into the /learning URL.
 * That trapped users who clicked 学習 and thought the menu was broken.
 */
const CACHE = 'gemini-learning-v4';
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
    if (data.type === 'CLEAR_LEARNING_CACHE') {
        event.waitUntil(
            caches.keys().then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key.startsWith('gemini-learning-'))
                        .map((key) => caches.delete(key)),
                ),
            ),
        );
        return;
    }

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

async function networkFirst(request) {
    const cache = await caches.open(CACHE);

    try {
        const fresh = await fetch(request);
        if (fresh && fresh.ok) {
            cache.put(request, fresh.clone());
        }
        return fresh;
    } catch (error) {
        const cached = await cache.match(request, { ignoreSearch: true });
        if (cached) {
            return cached;
        }
        throw error;
    }
}

async function networkFirstPack(request) {
    const cache = await caches.open(CACHE);

    try {
        const fresh = await fetch(request);
        if (fresh && fresh.ok) {
            cache.put(request, fresh.clone());
        }
        if (fresh) {
            return fresh;
        }
    } catch (error) {
        // fall through to cache
    }

    const cached = await cache.match(request, { ignoreSearch: true });
    if (cached) {
        return cached;
    }

    return fetch(request);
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

    // Packs: prefer network so question updates are not stuck, cache as fallback.
    if (url.pathname.startsWith('/learning/packs/')) {
        event.respondWith(networkFirstPack(request));
        return;
    }

    // API must always hit the network.
    if (url.pathname.startsWith('/learning/api/')) {
        return;
    }

    // Main Learning app shell. On total failure, redirect to the offline page
    // instead of returning its HTML under the /learning URL.
    if (url.pathname === '/learning') {
        event.respondWith(
            (async () => {
                try {
                    return await networkFirst(request);
                } catch (error) {
                    const cached = await caches.open(CACHE).then((cache) =>
                        cache.match('/learning', { ignoreSearch: true }),
                    );
                    if (cached) {
                        return cached;
                    }
                    return Response.redirect(
                        new URL('/learning-offline.html', url.origin).href,
                        302,
                    );
                }
            })(),
        );
        return;
    }

    if (url.pathname === '/learning-offline.html') {
        event.respondWith(networkFirstPack(request));
        return;
    }

    // Do not cache-first all /build assets globally; it breaks deploys.
    // Only warm-listed assets are cached via WARM_URLS / warmLearningOfflineCache.
});
