/**
 * Service worker minimal (PWA) : mise en cache des ressources statiques.
 * Aucune donnée métier n'est mise en cache — les tableaux restent servis
 * en direct pour éviter d'afficher des cartes obsolètes.
 */

const CACHE = `kanban-static-${new URL(self.location.href).searchParams.get('v') || 'v3'}`;
const ASSETS = [
    './css/app.css',
    './js/app.js',
    './js/core/api.js',
    './js/core/toast.js',
    './js/core/theme.js',
    './js/core/modal.js',
    './js/core/dnd.js',
    './js/core/format.js',
    './img/favicon.svg',
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(ASSETS)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key.startsWith('kanban-static-') && key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.pathname.includes('/api/') || request.mode === 'navigate') return;
    if (url.origin !== self.location.origin) return;
    if (!/\.(?:css|js|svg|png)$/.test(url.pathname) || url.pathname.includes('/upload/')) return;

    event.respondWith(
        fetch(request, { cache: 'no-cache' }).then(async (response) => {
            if (response.ok) {
                try {
                    const cache = await caches.open(CACHE);
                    await cache.put(request, response.clone());
                } catch (error) {
                    console.warn('Mise en cache impossible :', error);
                }
            }
            return response;
        }).catch(async () => {
            const cached = await caches.match(request);
            if (cached) return cached;
            throw new Error('Ressource indisponible hors connexion.');
        }),
    );
});
