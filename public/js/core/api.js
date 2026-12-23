/**
 * Client HTTP de l'API REST.
 *
 * - Ajoute automatiquement le jeton CSRF sur les écritures.
 * - Normalise les réponses { success, data } / { success, error }.
 * - Déclenche un rappel global en cas de 401 (session expirée).
 */

const state = {
    baseUrl: '',
    csrfToken: '',
    onUnauthorized: null,
};

export function configureApi(config) {
    state.baseUrl = (config.apiUrl || '/api').replace(/\/$/, '');
    state.csrfToken = config.csrfToken || '';
}

class ApiError extends Error {
    constructor(message, status, details) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.details = details || {};
    }
}

async function request(method, path, body, options = {}) {
    const url = `${state.baseUrl}${path}`;
    const headers = { Accept: 'application/json' };
    const init = { method, headers, credentials: 'same-origin' };

    if (body !== undefined && body !== null) {
        if (body instanceof FormData) {
            init.body = body;
        } else {
            headers['Content-Type'] = 'application/json';
            init.body = JSON.stringify(body);
        }
    }
    if (method !== 'GET' && method !== 'HEAD') {
        headers['X-CSRF-Token'] = state.csrfTokenFromDom || state.csrfToken;
        headers['X-Requested-With'] = 'XMLHttpRequest';
    }

    let response;
    try {
        response = await fetch(url, init);
    } catch (networkError) {
        throw new ApiError('Connexion au serveur impossible. Vérifiez votre réseau.', 0);
    }

    if (response.status === 204) return null;

    let payload = null;
    const text = await response.text();
    if (text) {
        try {
            payload = JSON.parse(text);
        } catch {
            throw new ApiError('Réponse inattendue du serveur.', response.status);
        }
    }

    if (response.status === 401) {
        state.onUnauthorized?.();
        throw new ApiError(payload?.error?.message || 'Session expirée.', 401);
    }
    if (!response.ok || payload?.success === false) {
        throw new ApiError(
            payload?.error?.message || `Erreur ${response.status}`,
            response.status,
            payload?.error?.details || {}
        );
    }
    return payload?.data ?? null;
}

export const api = {
    configure: configureApi,
    get: (path) => request('GET', path),
    post: (path, body) => request('POST', path, body ?? {}),
    put: (path, body) => request('PUT', path, body ?? {}),
    patch: (path, body) => request('PATCH', path, body ?? {}),
    remove: (path, body) => request('DELETE', path, body ?? {}),
    onUnauthorized(callback) {
        state.onUnauthorized = callback;
    },
    /** Rafraîchit le jeton CSRF (après rotation côté serveur). */
    setCsrfToken(token) {
        state.csrfToken = token;
    },
    error: ApiError,
};

// Récupère le jeton CSRF depuis la configuration injectée dans la page.
document.addEventListener('DOMContentLoaded', () => {
    const node = document.getElementById('app-config');
    if (!node) return;
    try {
        const config = JSON.parse(node.textContent || '{}');
        state.csrfTokenFromDom = config.csrfToken || '';
    } catch { /* configuration absente : l'API refusera les écritures */ }
});
