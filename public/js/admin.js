/** Administration : CRUD dossiers / tableaux / utilisateurs, sauvegarde SQL. */

import { api } from './core/api.js';
import { toast } from './core/toast.js';
import { escapeHtml } from './core/format.js';

export default function initAdmin(config) {
    bindFolderForm();
    bindUserForm();
    bindTables();
}

function bindFolderForm() {
    const form = document.querySelector('[data-folder-form]');
    if (!form) return;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = {
            name: form.querySelector('input[name="name"]').value.trim(),
            color: form.querySelector('input[name="color"]').value,
        };
        if (!payload.name) return toast.error('Le nom du dossier est obligatoire.');
        try {
            const folder = await api.post('/folders', payload);
            const tbody = document.querySelector('[data-folder-table]');
            tbody?.insertAdjacentHTML('beforeend', `
                <tr data-folder-id="${folder.id}">
                    <td>
                        <span class="dot" style="--dot:${escapeHtml(folder.color)}"></span>
                        <input type="text" value="${escapeHtml(folder.name)}" data-inline-name maxlength="120">
                    </td>
                    <td>0</td>
                    <td>${folder.position ?? 0}</td>
                    <td>
                        <div class="row-actions">
                            <button class="iconbtn iconbtn--sm" type="button" data-action="save-folder" aria-label="Enregistrer" title="Enregistrer">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h13l3 3v15H4zM7 3v6h9V3M7 21v-8h10v8"/></svg>
                            </button>
                            <button class="iconbtn iconbtn--sm" type="button" data-action="delete-folder" aria-label="Supprimer le dossier" title="Supprimer">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 3h4M6 7l1 14h10l1-14M10 11v6M14 11v6"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>`);
            form.reset();
            form.querySelector('input[name="color"]').value = '#2563eb';
            toast.success('Dossier créé.');
        } catch (error) {
            if (error.details?.name) return toast.error(error.details.name);
            toast.error(error.message);
        }
    });
}

function bindUserForm() {
    const form = document.querySelector('[data-user-form]');
    if (!form) return;
    const role = form.querySelector('select[name="role"]');
    const email = form.querySelector('input[name="email"]');
    const syncEmailRequirement = () => { email.required = role.value === 'admin'; };
    role.addEventListener('change', syncEmailRequirement);
    syncEmailRequirement();
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(form).entries());
        try {
            await api.post('/auth/register', payload);
            toast.success('Utilisateur créé.');
            window.location.reload();
        } catch (error) {
            if (error.details) return toast.validation(error.details);
            toast.error(error.message);
        }
    });
}

function setUserEditing(row, editing) {
    row.querySelectorAll('[data-user-display]').forEach((element) => { element.hidden = editing; });
    row.querySelectorAll('[data-user-edit]').forEach((element) => { element.hidden = !editing; });
    row.querySelector('[data-action="edit-user"]').hidden = editing;
    row.querySelector('[data-action="save-user"]').hidden = !editing;
    row.querySelector('[data-action="cancel-user"]').hidden = !editing;
}

function setBoardEditing(row, editing) {
    row.querySelector('[data-board-display]').hidden = editing;
    row.querySelector('[data-board-edit]').hidden = !editing;
    row.querySelector('[data-action="edit-board"]').hidden = editing;
    row.querySelector('[data-action="save-board"]').hidden = !editing;
    row.querySelector('[data-action="cancel-board"]').hidden = !editing;
}

function bindTables() {
    document.addEventListener('change', async (event) => {
        const role = event.target.closest('[data-user-role]');
        if (role) {
            role.closest('tr').querySelector('[data-user-email]').required = role.value === 'admin';
            return;
        }
        const select = event.target.closest('[data-user-board]');
        if (!select) return;
        const row = select.closest('tr');
        const previous = select.querySelector('option[selected]')?.value ?? '';
        try {
            await api.put(`/users/${Number(row.dataset.userId)}/board`, { board_id: select.value === '' ? null : Number(select.value) });
            toast.success(select.value === '' ? 'Responsabilité retirée.' : 'Tableau attribué.');
            window.location.reload();
        } catch (error) {
            select.value = previous;
            toast.error(error.message);
        }
    });
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) return;
        const row = button.closest('tr');
        const action = button.dataset.action;

        try {
            if (action === 'save-folder') {
                const id = Number(row.dataset.folderId);
                const name = row.querySelector('[data-inline-name]').value.trim();
                await api.put(`/folders/${id}`, { name });
                toast.success('Dossier enregistré.');
            } else if (action === 'delete-folder') {
                const id = Number(row.dataset.folderId);
                if (!confirm('Supprimer ce dossier ? Les tableaux qu’il contient seront conservés.')) return;
                await api.remove(`/folders/${id}`);
                row.remove();
                toast.success('Dossier supprimé.');
            } else if (action === 'archive-board') {
                const id = Number(button.dataset.id);
                const archived = button.dataset.archived === '1';
                await api.post(`/boards/${id}/${archived ? 'restore' : 'archive'}`, {});
                toast.success(archived ? 'Tableau restauré.' : 'Tableau archivé.');
                window.location.reload();
            } else if (action === 'delete-board') {
                const id = Number(button.dataset.id);
                if (!confirm('Supprimer définitivement ce tableau et toutes ses cartes ?')) return;
                await api.remove(`/boards/${id}`);
                row.remove();
                toast.success('Tableau supprimé.');
            } else if (action === 'edit-board') {
                setBoardEditing(row, true);
                row.querySelector('[data-board-title]').focus();
            } else if (action === 'cancel-board') {
                const input = row.querySelector('[data-board-title]');
                input.value = input.defaultValue;
                setBoardEditing(row, false);
            } else if (action === 'save-board') {
                const input = row.querySelector('[data-board-title]');
                if (!input.reportValidity()) return;
                await api.put(`/boards/${Number(row.dataset.boardId)}`, {
                    title: input.value.trim(),
                    description: row.dataset.description,
                    color: row.dataset.color,
                });
                toast.success('Tableau enregistré.');
                window.location.reload();
            } else if (action === 'edit-user') {
                setUserEditing(row, true);
                row.querySelector('[data-user-name]').focus();
            } else if (action === 'cancel-user') {
                row.querySelector('[data-user-name]').value = row.querySelector('[data-user-name]').defaultValue;
                row.querySelector('[data-user-email]').value = row.querySelector('[data-user-email]').defaultValue;
                row.querySelector('[data-user-role]').value = row.querySelector('[data-user-role] option[selected]')?.value || 'contributor';
                row.querySelector('[data-user-email]').required = row.querySelector('[data-user-role]').value === 'admin';
                row.querySelector('[data-user-password]').value = '';
                setUserEditing(row, false);
            } else if (action === 'save-user') {
                const id = Number(row.dataset.userId);
                const fields = ['[data-user-name]', '[data-user-email]', '[data-user-password]'].map((selector) => row.querySelector(selector));
                for (const field of fields) {
                    if (!field.reportValidity()) return;
                }
                const payload = {
                    name: fields[0].value.trim(),
                    email: fields[1].value.trim(),
                    role: row.querySelector('[data-user-role]').value,
                };
                if (fields[2].value !== '') payload.password = fields[2].value;
                button.disabled = true;
                try {
                    await api.put(`/users/${id}`, payload);
                    toast.success('Utilisateur mis à jour.');
                    window.location.reload();
                } finally {
                    button.disabled = false;
                }
            } else if (action === 'delete-user') {
                const id = Number(row.dataset.userId);
                if (!confirm('Supprimer définitivement ce compte ? Les tableaux et cartes sont conservés, mais son accès sera retiré. Les membres d’équipe et leurs liens restent actifs.')) return;
                await api.remove(`/users/${id}`);
                row.remove();
                toast.success('Utilisateur supprimé.');
            }
        } catch (error) {
            if (error.details && Object.keys(error.details).length) return toast.validation(error.details);
            toast.error(error.message);
        }
    });
}

// Enregistrement auprès du noyau (app.js exécute ensuite ce module).
if (typeof window !== 'undefined' && window.Kanban?.App) {
    window.Kanban.App.register('admin', initAdmin);
}
