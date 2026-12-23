/**
 * Kanban collaboratif — amorçage du front-end.
 *
 * Ce module est chargé sur toutes les pages : il initialise l'état global,
 * le client API, le thème, la navigation mobile, les toasts et le menu
 * utilisateur. Les modules de page (board.js, dashboard.js, calendar.js…)
 * viennent s'y greffer via le registre `App.register`.
 */

import { api } from './core/api.js';
import { toast } from './core/toast.js';
import { initTheme } from './core/theme.js';
import { initSidebar } from './core/sidebar.js';
import { initModals, openModal } from './core/modal.js';
import { startTour } from './core/tour.js';

/** Configuration injectée par le serveur dans <script id="app-config">. */
function readConfig() {
    const node = document.getElementById('app-config');
    if (!node) return {};
    try {
        return JSON.parse(node.textContent || '{}');
    } catch {
        return {};
    }
}

const config = readConfig();
api.configure(config);

export const App = {
    config,
    modules: [],
    /** Enregistre un module de page : App.register('board', initBoard). */
    register(name, init) {
        this.modules.push({ name, init });
    },
    /** Démarre un module si l'élément d'ancrage demandé est présent. */
    start(selector, init) {
        if (document.querySelector(selector)) init(config);
    },
};

// Exposition globale limitée (utile aux gestionnaires d'événements inline)
window.Kanban = { App, api, toast, config };

document.addEventListener('DOMContentLoaded', () => {
    initTheme(config);
    initSidebar();
    initModals();
    initUserMenu();
    initNotifications();
    mountPageModules();

    document.querySelectorAll('[data-action="start-tour"]').forEach((button) => {
        button.addEventListener('click', () => {
            const panel = document.querySelector('.usermenu__panel');
            if (panel) panel.hidden = true;
            startTour();
        });
    });
    if (config.showTour) setTimeout(startTour, 400);
    api.onUnauthorized(() => {
        toast.show('Votre session a expiré, reconnectez-vous.', 'error');
        setTimeout(() => { window.location.href = `${config.baseUrl}login`; }, 1200);
    });
});

/** Menu déroulant utilisateur. */
function initUserMenu() {
    const root = document.querySelector('[data-usermenu]');
    if (!root) return;
    const trigger = root.querySelector('[data-action="toggle-usermenu"]');
    const panel = root.querySelector('.usermenu__panel');

    trigger?.addEventListener('click', (event) => {
        event.stopPropagation();
        const open = panel.hidden;
        panel.hidden = !open;
        trigger.setAttribute('aria-expanded', String(open));
    });

    document.addEventListener('click', (event) => {
        if (!root.contains(event.target) && !panel.hidden) {
            panel.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            panel.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        }
    });
}

function initNotifications() {
    const trigger = document.querySelector('[data-action="toggle-notifications"]');
    if (!trigger) return;
    const list = document.querySelector('[data-notification-list]');
    const badge = document.querySelector('[data-notification-badge]');
    async function refresh() {
        const [notifications, unreadCount] = await Promise.all([
            api.get('/me/notifications'),
            api.get('/me/notifications/count'),
        ]);
        badge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
        badge.hidden = unreadCount === 0;
        trigger.setAttribute('aria-label', unreadCount
            ? `Notifications, ${unreadCount} non lue${unreadCount > 1 ? 's' : ''}`
            : 'Notifications');
        list.replaceChildren();
        if (!notifications.length) {
            list.textContent = 'Aucune notification.';
            return;
        }
        notifications.forEach((item) => {
            const entry = document.createElement('div');
            entry.className = 'notification-item';
            const link = document.createElement('a');
            link.href = `${config.baseUrl}boards/${encodeURIComponent(item.board_slug)}?card=${Number(item.card_id)}`;
            link.textContent = `${item.board_title} — ${item.card_title}`;
            const text = document.createElement('p');
            text.textContent = item.body;
            entry.append(link, text);
            if (Number(item.is_read) === 0) {
                const button = document.createElement('button');
                button.className = 'btn btn--sm';
                button.type = 'button';
                button.textContent = 'Marquer comme lu';
                button.addEventListener('click', async () => {
                    try {
                        await api.post(`/me/notifications/${Number(item.id)}/read`);
                        await refresh();
                    } catch (error) {
                        toast.error(error.message);
                    }
                });
                entry.append(button);
            }
            list.append(entry);
        });
    }
    refresh().catch((error) => toast.error(`Notifications indisponibles : ${error.message}`));
    trigger.addEventListener('click', async () => {
        openModal('modal-notifications');
        try {
            await refresh();
        } catch (error) {
            list.textContent = 'Impossible de charger les notifications.';
            toast.error(error.message);
        }
    });
}

/** Charge les dossiers dans la barre latérale. */
async function initSidebarFolders() {
    const list = document.querySelector('[data-sidebar-folders]');
    if (!list) return;
    try {
        const folders = await api.get('/folders');
        if (!Array.isArray(folders) || folders.length === 0) {
            list.innerHTML = '<li class="hint">Aucun dossier</li>';
            return;
        }
        list.innerHTML = folders.map((folder) => `
            <li>
                <a href="${config.baseUrl}boards?folder=${folder.id}">
                    <span class="dot" style="--dot:${escapeAttr(folder.color || '#64748b')}"></span>
                    <span>${escapeHtml(folder.name)}</span>
                    <span class="pill">${Number(folder.board_count || 0)}</span>
                </a>
            </li>`).join('');
    } catch {
        list.innerHTML = '<li class="hint">Dossiers indisponibles</li>';
    }
}

/** Exécute les modules enregistrés par les scripts de page. */
function mountPageModules() {
    App.modules.forEach(({ init }) => {
        try {
            init(config);
        } catch (error) {
            console.error('[kanban] module en erreur', error);
        }
    });
    initSidebarFolders();
}

/** Échappement HTML local (les données viennent de l'API). */
export function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export function escapeAttr(value) {
    return escapeHtml(value).replace(/`/g, '&#96;');
}

/** Charge un script de page et l'exécute. */
export async function loadModule(path) {
    return import(path);
}
