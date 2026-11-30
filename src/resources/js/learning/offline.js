const PACK_KEY = 'learning.questionPack.v1';
const SESSION_KEY = 'learning.session.v1';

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

export async function registerLearningServiceWorker() {
    if (!('serviceWorker' in navigator)) {
        return false;
    }

    try {
        await navigator.serviceWorker.register('/sw-learning.js', {
            scope: '/learning',
        });
        return true;
    } catch (error) {
        return false;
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
