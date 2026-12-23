/** Enregistrement du service worker (installation comme application). */

export default function initPwa(config) {
    if (!('serviceWorker' in navigator)) return;
    if (!config.features?.pwa) return;
    if (location.protocol !== 'https:' && location.hostname !== 'localhost') {
        // Les service workers exigent HTTPS (o2switch fournit un certificat gratuit).
        return;
    }
    window.addEventListener('load', () => {
        navigator.serviceWorker.register(`${config.baseUrl}public/service-worker.js?v=${encodeURIComponent(config.deploymentToken || 'initial')}`, { scope: config.baseUrl })
            .catch(() => { /* installation PWA indisponible : sans conséquence */ });
    });
}

// Enregistrement auprès du noyau (app.js exécute ensuite ce module).
if (typeof window !== 'undefined' && window.Kanban?.App) {
    window.Kanban.App.register('pwa', initPwa);
}
