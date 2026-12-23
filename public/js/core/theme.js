/** Thème clair / sombre : bascule, mémorisation locale et synchronisation serveur. */

const STORAGE_KEY = 'kanban-theme';
let current = 'light';

export function applyTheme(theme) {
    current = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', current);
    localStorage.setItem(STORAGE_KEY, current);
    document.dispatchEvent(new CustomEvent('kanban:theme', { detail: { theme: current } }));
    return current;
}

export function toggleTheme() {
    return applyTheme(current === 'dark' ? 'light' : 'dark');
}

export function getTheme() {
    return current;
}

export function initTheme(config) {
    const stored = localStorage.getItem(STORAGE_KEY);
    if (stored === 'light' || stored === 'dark') {
        current = stored;
    } else if (config?.theme === 'dark' || window.matchMedia('(prefers-color-scheme: dark)').matches) {
        current = 'dark';
    }
    document.documentElement.setAttribute('data-theme', current);

    document.querySelectorAll('[data-action="toggle-theme"]').forEach((button) => {
        button.addEventListener('click', () => {
            const theme = toggleTheme();
            // Persistance côté serveur (facultative : échec silencieux)
            import('./api.js').then(({ api }) => {
                api.patch('/auth/me', { theme }).catch(() => {});
            });
        });
    });
}
