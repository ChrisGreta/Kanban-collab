/** Liste des tableaux : création, duplication, archivage. */

import { api } from './core/api.js';
import { toast } from './core/toast.js';

export default function initBoards(config) {
    document.querySelectorAll('[data-board-folder]').forEach((select) => {
        select.dataset.previousFolder = select.value;
    });

    document.addEventListener('change', async (event) => {
        const select = event.target.closest('[data-board-folder]');
        if (!select) return;
        select.disabled = true;
        try {
            await api.post(`/boards/${select.dataset.boardId}/move`, {
                folder_id: select.value === '' ? null : Number(select.value),
            });
            window.location.reload();
        } catch (error) {
            select.value = select.dataset.previousFolder ?? '';
            select.disabled = false;
            toast.error(error.details?.folder_id || error.message);
        }
    });

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) return;
        const action = button.dataset.action;

        if (action === 'new-board') {
            const title = prompt('Titre du nouveau tableau :');
            if (!title) return;
            try {
                const board = await api.post('/boards', { title: title.trim() });
                toast.success('Tableau créé.');
                window.location.href = `${config.baseUrl}boards/${board.slug}`;
            } catch (error) {
                if (error.details?.title) return toast.error(error.details.title);
                toast.error(error.message);
            }
            return;
        }

        if (action === 'duplicate-board') {
            event.preventDefault();
            if (!confirm('Dupliquer ce tableau ?')) return;
            try {
                const board = await api.post(`/boards/${button.dataset.id}/duplicate`, {});
                toast.success('Tableau dupliqué.');
                window.location.href = `${config.baseUrl}boards/${board.slug}`;
            } catch (error) {
                toast.error(error.message);
            }
            return;
        }

        if (action === 'archive-board') {
            event.preventDefault();
            const archived = button.dataset.archived === '1';
            try {
                await api.post(`/boards/${button.dataset.id}/${archived ? 'restore' : 'archive'}`, {});
                toast.success(archived ? 'Tableau restauré.' : 'Tableau archivé.');
                window.location.reload();
            } catch (error) {
                toast.error(error.message);
            }
            return;
        }

        if (action === 'new-folder') {
            const name = prompt('Nom du dossier :');
            if (!name) return;
            try {
                await api.post('/folders', { name: name.trim() });
                toast.success('Dossier créé.');
                window.location.reload();
            } catch (error) {
                if (error.details?.name) return toast.error(error.details.name);
                toast.error(error.message);
            }
        }
    });

    const toggle = document.querySelector('[data-action="show-archived"]');
    toggle?.addEventListener('change', () => {
        const url = new URL(window.location.href);
        url.searchParams.set('archived', toggle.checked ? '1' : '0');
        window.location.href = url.toString();
    });
}

// Enregistrement auprès du noyau (app.js exécute ensuite ce module).
if (typeof window !== 'undefined' && window.Kanban?.App) {
    window.Kanban.App.register('boards', initBoards);
}
