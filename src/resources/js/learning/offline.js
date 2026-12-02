const PACK_KEY = 'learning.questionPack.v1';
const SESSION_KEY = 'learning.session.v1';
const SYNC_QUEUE_KEY = 'learning.syncQueue.v1';
const TODAY_SET_KEY = 'learning.todaySet.v1';
const CACHE_NAME = 'gemini-learning-v5';

const PACK_URLS = [
    '/learning-packs/catalog.json',
    '/learning-packs/laravel.json',
    '/learning-packs/react.json',
    '/learning-packs/aws.json',
    '/learning-offline.html',
];

export function saveQuestionPack(genres, questionsByGenre) {
    try {
        const payload = {
            savedAt: new Date().toISOString(),
            genres,
            questionsByGenre,
        };
        window.localStorage.setItem(PACK_KEY, JSON.stringify(payload));
        return payload.savedAt;
    } catch (error) {
        return null;
    }
}

export function loadQuestionPack() {
    try {
        const raw = window.localStorage.getItem(PACK_KEY);
        if (!raw) {
            return null;
        }
        const parsed = JSON.parse(raw);
        if (!parsed?.genres || !parsed?.questionsByGenre) {
            return null;
        }
        return parsed;
    } catch (error) {
        return null;
    }
}

export function saveSession(session) {
    try {
        window.localStorage.setItem(
            SESSION_KEY,
            JSON.stringify({
                ...session,
                updatedAt: new Date().toISOString(),
            }),
        );
    } catch (error) {
        // Ignore quota / private mode failures.
    }
}

export function loadSession() {
    try {
        const raw = window.localStorage.getItem(SESSION_KEY);
        if (!raw) {
            return null;
        }
        return JSON.parse(raw);
    } catch (error) {
        return null;
    }
}

export function clearSession() {
    try {
        window.localStorage.removeItem(SESSION_KEY);
    } catch (error) {
        // Ignore.
    }
}

function readSyncQueue() {
    try {
        const raw = window.localStorage.getItem(SYNC_QUEUE_KEY);
        if (!raw) {
            return [];
        }
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed) ? parsed : [];
    } catch (error) {
        return [];
    }
}

function writeSyncQueue(queue) {
    window.localStorage.setItem(SYNC_QUEUE_KEY, JSON.stringify(queue));
}

export function enqueueAttemptSync(payload) {
    const queue = readSyncQueue().filter(
        (item) => item.client_uuid !== payload.client_uuid,
    );
    queue.push(payload);
    writeSyncQueue(queue);
    return queue.length;
}

export function pendingSyncCount() {
    return readSyncQueue().length;
}

export async function flushAttemptSyncQueue() {
    if (!navigator.onLine) {
        return { synced: 0, remaining: pendingSyncCount() };
    }

    const queue = readSyncQueue();
    if (!queue.length) {
        return { synced: 0, remaining: 0 };
    }

    const remaining = [];
    let synced = 0;

    for (const payload of queue) {
        try {
            const response = await window.axios.post(
                route('learning.attempts.store'),
                payload,
            );
            if (response.status === 200 || response.status === 201) {
                synced += 1;
            } else {
                remaining.push(payload);
            }
        } catch (error) {
            remaining.push(payload);
        }
    }

    writeSyncQueue(remaining);
    return { synced, remaining: remaining.length };
}

export async function registerLearningServiceWorker() {
    if (!('serviceWorker' in navigator)) {
        return null;
    }

    try {
        const registration = await navigator.serviceWorker.register(
            '/sw-learning.js',
            { scope: '/' },
        );

        // Drop old learning caches that used to inject offline HTML into /learning.
        const keys = await caches.keys();
        await Promise.all(
            keys
                .filter(
                    (key) =>
                        key.startsWith('gemini-learning-') &&
                        key !== CACHE_NAME,
                )
                .map((key) => caches.delete(key)),
        );

        await registration.update();
        return registration;
    } catch (error) {
        return null;
    }
}

async function collectBuildUrls() {
    try {
        const response = await fetch('/build/manifest.json', {
            credentials: 'same-origin',
        });
        if (!response.ok) {
            return [];
        }
        const manifest = await response.json();
        const urls = new Set();

        Object.values(manifest).forEach((entry) => {
            if (!entry || typeof entry !== 'object') {
                return;
            }
            if (entry.file) {
                urls.add(`/build/${entry.file}`);
            }
            (entry.css || []).forEach((file) => urls.add(`/build/${file}`));
            (entry.assets || []).forEach((file) => urls.add(`/build/${file}`));
        });

        // Prefer learning + shell related chunks when present.
        Object.entries(manifest).forEach(([key, entry]) => {
            if (
                key.includes('Learning') ||
                key.includes('AuthenticatedLayout') ||
                key.includes('app.jsx') ||
                key.includes('app.css')
            ) {
                if (entry?.file) {
                    urls.add(`/build/${entry.file}`);
                }
            }
        });

        return [...urls];
    } catch (error) {
        return [];
    }
}

export async function warmLearningOfflineCache() {
    if (!('caches' in window)) {
        return false;
    }

    try {
        const cache = await caches.open(CACHE_NAME);
        const buildUrls = await collectBuildUrls();
        const urls = [...PACK_URLS, ...buildUrls, '/learning'];

        await Promise.all(
            urls.map(async (url) => {
                try {
                    const request = new Request(url, {
                        credentials: 'same-origin',
                    });
                    const response = await fetch(request);
                    if (response.ok) {
                        await cache.put(request, response.clone());
                    }
                } catch (error) {
                    // Keep going; partial warm is still useful.
                }
            }),
        );

        const registration = await navigator.serviceWorker?.ready;
        registration?.active?.postMessage({
            type: 'WARM_URLS',
            urls: PACK_URLS,
        });

        // Also hydrate localStorage pack from public JSON for offline-first learning UI.
        await hydratePackFromPublicFiles();

        return true;
    } catch (error) {
        return false;
    }
}

async function hydratePackFromPublicFiles() {
    try {
        const [catalog, laravel, react, aws] = await Promise.all([
            fetch('/learning-packs/catalog.json').then((r) => r.json()),
            fetch('/learning-packs/laravel.json').then((r) => r.json()),
            fetch('/learning-packs/react.json').then((r) => r.json()),
            fetch('/learning-packs/aws.json').then((r) => r.json()),
        ]);

        const questionsByGenre = {
            laravel,
            react,
            aws,
            all: [...laravel, ...react, ...aws],
        };

        saveQuestionPack(catalog.genres || [], questionsByGenre);
    } catch (error) {
        // Ignore; Inertia props may still seed the pack later.
    }
}

export function formatSavedAt(iso) {
    if (!iso) {
        return null;
    }

    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return null;
    }

    return new Intl.DateTimeFormat('ja-JP', {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
}

export function createClientUuid() {
    if (window.crypto?.randomUUID) {
        return window.crypto.randomUUID();
    }
    return `attempt-${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

export function clearLocalLearningData() {
    try {
        window.localStorage.removeItem(PACK_KEY);
        window.localStorage.removeItem(SESSION_KEY);
        window.localStorage.removeItem(SYNC_QUEUE_KEY);
        window.localStorage.removeItem(TODAY_SET_KEY);
    } catch (error) {
        // Ignore.
    }
}

export function saveTodaySet(set) {
    try {
        window.localStorage.setItem(
            TODAY_SET_KEY,
            JSON.stringify({
                ...set,
                savedAt: new Date().toISOString(),
            }),
        );
    } catch (error) {
        // Ignore.
    }
}

export function loadTodaySet(genre, mode) {
    try {
        const raw = window.localStorage.getItem(TODAY_SET_KEY);
        if (!raw) {
            return null;
        }
        const parsed = JSON.parse(raw);
        if (!parsed?.questions?.length) {
            return null;
        }
        if (genre && parsed.genre !== genre) {
            return null;
        }
        if (mode && parsed.mode !== mode) {
            return null;
        }
        return parsed;
    } catch (error) {
        return null;
    }
}
