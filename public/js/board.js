/**
 * Module de la vue Kanban : rendu des cartes, drag & drop, filtres,
 * modales (carte, colonne, membres, étiquettes, invitation).
 *
 * Toutes les mutations passent par l'API REST ; en cas d'échec réseau,
 * l'interface est remise dans son état précédent (rollback visuel).
 */

import { api } from './core/api.js';
import { toast } from './core/toast.js';
import { openModal, closeModal } from './core/modal.js';
import { DragBoard, relocateCard } from './core/dnd.js';
import { escapeHtml, escapeAttr, formatDate, relativeTime, debounce, colorFor, initials } from './core/format.js';
import { store } from './core/store.js';
import { initRichEditor } from './core/rich-editor.js';
import { initEmojiPicker } from './core/emoji-picker.js';
import { initCardTabs } from './core/card-tabs.js';
import { initLabelDensity } from './core/label-density.js';

function avatarContent(url, fallback) {
    return url
        ? `<img class="avatar__image" src="${escapeAttr(url)}" alt="">`
        : escapeHtml(fallback);
}

const ctx = {
    boardId: 0,
    slug: '',
    columns: [],
    cards: new Map(),
    members: [],
    labels: [],
    users: [],
    filters: { member: '', label: '', due: '', q: '' },
    editing: null,
    editingColumn: null,
};

export default function initBoard(config) {
    const head = document.querySelector('[data-board]');
    const canvas = document.querySelector('[data-board-canvas]');
    if (!head || !canvas) return;

    ctx.boardId = Number(head.dataset.board);
    ctx.slug = head.dataset.boardSlug || '';
    store.set('cards', ctx.cards);

    hydrateFromDom();
    bindToolbar(canvas);
    bindCardEvents(canvas);
    bindModalEvents();
    initCardTabs();
    initLabelDensity();
    initEmojiPicker(document.getElementById('modal-card'), (value) => {
        setModalEmoji(value);
        saveCard();
    });
    new DragBoard(canvas);
    bindDragEvents(canvas);
    loadBoard();
}

// ---------------------------------------------------------------------
// Chargement et rendu
// ---------------------------------------------------------------------

async function loadBoard() {
    try {
        const data = await api.get(`/boards/${ctx.boardId}`);
        ctx.columns = data.columns || [];
        ctx.members = data.members || [];
        ctx.labels = data.labels || [];
        ctx.users = data.users || [];

        ctx.cards.clear();
        ctx.columns.forEach((column) => {
            (column.cards || []).forEach((card) => ctx.cards.set(Number(card.id), card));
        });

        renderColumns();
        fillSelects();
        const focusCard = Number(document.querySelector('[data-board]').dataset.focusCard);
        if (focusCard && ctx.cards.has(focusCard)) {
            document.querySelector('[data-board]').dataset.focusCard = '';
            openCardModal(focusCard);
        }
        if (document.getElementById('modal-members')?.open) renderMembers();
    } catch (error) {
        toast.error(`Chargement du tableau impossible : ${error.message}`);
    }
}

/** Récupère les identifiants déjà écrits dans le HTML (rendu serveur). */
function hydrateFromDom() {
    document.querySelectorAll('.column').forEach((column) => {
        ctx.columns.push({
            id: Number(column.dataset.columnId),
            title: column.querySelector('[data-column-title]')?.textContent || '',
            position: Number(column.dataset.position || 0),
            color: '',
            cards: [],
        });
    });
}

function renderColumns() {
    const canvas = document.querySelector('[data-board-canvas]');
    const tpl = document.getElementById('tpl-card');

    ctx.columns.forEach((column) => {
        const node = canvas.querySelector(`.column[data-column-id="${column.id}"]`);
        if (!node) return;

        const title = node.querySelector('[data-column-title]');
        if (title) title.textContent = column.title;

        const zone = node.querySelector('[data-dropzone]');
        const cards = visibleCards(column);
        const total = (column.cards || []).length;
        zone.querySelectorAll('.card').forEach((card) => card.remove());
        cards.forEach((card) => zone.appendChild(renderCard(card, tpl)));

        const empty = zone.querySelector('[data-column-empty]');
        if (empty) empty.hidden = cards.length > 0;

        updateColumnCount(node, cards.length, total, column.wip_limit);
    });
}

/** Applique les filtres courants à une colonne. */
function visibleCards(column) {
    return (column.cards || []).filter((card) => {
        const { member, label, due, q } = ctx.filters;
        if (member && !(card.assignees || []).some((assignee) => String(assignee.id) === String(member))) return false;
        if (label && !(card.labels || []).some((l) => String(l.id) === String(label))) return false;
        if (due === 'overdue' && card.due_status !== 'late') return false;
        if (due === 'week' && !(card.due_days !== null && card.due_days >= 0 && card.due_days <= 7)) return false;
        if (due === 'month' && !(card.due_days !== null && card.due_days >= 0 && card.due_days <= 30)) return false;
        if (due === 'nodate' && card.due_date) return false;
        if (q) {
            const haystack = `${card.title} ${card.description || ''} ${(card.labels || []).map((l) => l.name).join(' ')}`;
            if (!haystack.toLowerCase().includes(q.toLowerCase())) return false;
        }
        return true;
    });
}

function renderCard(card, template) {
    const node = template.content.firstElementChild.cloneNode(true);
    node.dataset.cardId = String(card.id);
    node.tabIndex = 0;

    const accent = (card.labels && card.labels[0]?.color) || 'transparent';
    node.style.setProperty('--card-accent', accent);

    node.querySelector('[data-card-title]').textContent = card.title;
    const emojiNode = node.querySelector('[data-card-emoji]');
    if (emojiNode && card.emoji) {
        emojiNode.textContent = card.emoji;
        emojiNode.hidden = false;
    }

    const desc = node.querySelector('[data-card-desc]');
    if (card.description) {
        desc.hidden = false;
        desc.textContent = String(card.description).replace(/<[^>]*>/g, ' ').slice(0, 130);
    }

    const labelsBox = node.querySelector('[data-card-labels]');
    labelsBox.innerHTML = (card.labels || [])
        .map((l) => `<span class="chip" style="--chip:${escapeAttr(l.color)}" title="${escapeAttr(l.name)}">${escapeHtml(l.name)}</span>`)
        .join('');

    const due = node.querySelector('[data-card-due]');
    if (['ok', 'soon', 'late'].includes(card.due_status)) {
        due.hidden = false;
        due.classList.add(`card__due--${card.due_status}`);
        due.innerHTML = card.due_status === 'late'
            ? `${escapeHtml(formatDate(card.due_date))} <span class="card__late">${escapeHtml(card.due_label)}</span>`
            : escapeHtml(formatDate(card.due_date));
    }

    const priority = node.querySelector('[data-card-priority]');
    const priorityLabel = { low: 'Basse', medium: 'Moyenne', high: 'Urgente' }[card.priority];
    if (priorityLabel) {
        priority.hidden = false;
        priority.classList.add('card__priority', `card__priority--${card.priority}`);
        priority.textContent = priorityLabel;
        priority.setAttribute('aria-label', `Priorité : ${priorityLabel}`);
    }

    const comments = node.querySelector('[data-card-comments]');
    if (Number(card.comment_count) > 0) {
        comments.hidden = false;
        comments.querySelector('span').textContent = card.comment_count;
    }

    const checklist = node.querySelector('[data-card-checklist]');
    if (Number(card.checklist_total) > 0) {
        checklist.hidden = false;
        checklist.querySelector('span').textContent = `${card.checklist_done}/${card.checklist_total}`;
    }

    node.querySelector('[data-card-assignees]').innerHTML = (card.assignees || [])
        .map((member) => `<span class="avatar avatar--sm" style="--avatar:${escapeAttr(member.color || colorFor(member.name))}" title="${escapeAttr(member.name)}">${avatarContent(member.avatar_url, member.initials || initials(member.name))}</span>`)
        .join('');

    return node;
}

function updateColumnCount(node, visibleCount, totalCount, limit) {
    const badge = node.querySelector('[data-column-count]');
    if (!badge) return;
    const filtered = visibleCount !== totalCount;
    const wipLimit = Number(limit) || 0;
    badge.textContent = filtered ? `${visibleCount}/${totalCount}` : String(totalCount);
    badge.classList.toggle('is-over-limit', wipLimit > 0 && totalCount > wipLimit);
    badge.setAttribute(
        'aria-label',
        wipLimit
            ? `${visibleCount} carte(s) affichée(s) sur ${totalCount}, limite de ${wipLimit}`
            : `${visibleCount} carte(s) affichée(s) sur ${totalCount}`,
    );
    badge.title = filtered ? `${visibleCount} affichée(s) sur ${totalCount}` : `${totalCount} carte(s)`;
}

// ---------------------------------------------------------------------
// Barre d'outils et filtres
// ---------------------------------------------------------------------

function bindToolbar(canvas) {
    const bar = document.querySelector('[data-filters]');
    if (bar) {
        const apply = debounce(() => {
            ctx.filters = {
                member: bar.querySelector('[data-filter="member"]')?.value || '',
                label: bar.querySelector('[data-filter="label"]')?.value || '',
                due: bar.querySelector('[data-filter="due"]')?.value || '',
                q: bar.querySelector('[data-filter="q"]')?.value || '',
            };
            renderColumns();
        }, 180);

        bar.addEventListener('input', apply);
        bar.addEventListener('change', apply);
    }

    document.addEventListener('click', async (event) => {
        const selectedMenu = event.target.closest('[data-board-menu]');
        document.querySelectorAll('[data-board-menu][open]').forEach((menu) => {
            if (menu !== selectedMenu || event.target.closest('.board-menu__panel a, .board-menu__panel button')) {
                menu.open = false;
            }
        });
        const action = event.target.closest('[data-action]')?.dataset.action;
        if (!action) return;

        if (action === 'new-column') return openColumnModal(null);
        if (action === 'column-menu') return openColumnModal(closestColumn(event));
        if (action === 'new-card') return createCard(event.target.closest('[data-action]')?.dataset.column || '0');
        if (action === 'board-statistics') {
            try {
                const url = document.getElementById('modal-board-statistics').dataset.statisticsModule;
                const { openBoardStatistics } = await import(url);
                return await openBoardStatistics(ctx.boardId);
            } catch (error) {
                return toast.error(`Statistiques indisponibles : ${error.message}`);
            }
        }
        if (action === 'share') return openShareModal();
        if (action === 'board-members') return openMembersModal();
        if (action === 'board-labels') return openLabelsModal();
        if (action === 'copy-share') return copyValue('[data-share-url]');
        if (action === 'copy-member-view-link') return copyValue('[data-member-view-link]');
        if (action === 'duplicate-board') return duplicateBoard(Number(event.target.closest('[data-action]').dataset.id));
        if (action === 'archive-board') {
            const el = event.target.closest('[data-action]');
            return toggleArchiveBoard(Number(el.dataset.id), el.dataset.archived === '1');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const menu = document.querySelector('[data-board-menu][open]');
        if (menu) {
            menu.open = false;
            menu.querySelector('summary').focus();
            event.preventDefault();
        }
    });
}

function closestColumn(event) {
    const node = event.target.closest('.column');
    if (!node) return null;
    return ctx.columns.find((column) => column.id === Number(node.dataset.columnId)) || null;
}

async function createCard(columnId) {
    const target = Number(columnId) || ctx.columns[0]?.id;
    if (!target) return toast.error('Créez d’abord une colonne.');
    try {
        const card = await api.post(`/columns/${target}/cards`, { title: 'Nouvelle carte' });
        const column = ctx.columns.find((c) => c.id === target);
        column?.cards.push(card);
        ctx.cards.set(Number(card.id), card);
        renderColumns();
        openCardModal(Number(card.id));
    } catch (error) {
        toast.error(error.message);
    }
}

// ---------------------------------------------------------------------
// Drag & drop appliqué à l'API
// ---------------------------------------------------------------------

function bindDragEvents(canvas) {
    document.addEventListener('kanban:card-moved', async (event) => {
        const { cardId, columnId, position, node, zone } = event.detail;
        const card = ctx.cards.get(cardId);
        if (!card || !columnId) return;

        const previous = { columnId: card.column_id, position: card.position };
        card.column_id = columnId;
        redistribute(cardId, columnId);
        relocateCard({ node, zone, position });

        const payload = { column_id: columnId, position };

        try {
            const response = await api.post(`/cards/${cardId}/move`, payload);
            if (response?.card) {
                Object.assign(card, response.card);
                ctx.cards.set(cardId, card);
            }
            ctx.columns.forEach((column) => updateColumnCount(
                canvas.querySelector(`.column[data-column-id="${column.id}"]`),
                visibleCards(column).length,
                (column.cards || []).length,
                column.wip_limit,
            ));
        } catch (error) {
            card.column_id = previous.columnId;
            redistribute(cardId, previous.columnId);
            renderColumns();
            toast.error(`Déplacement impossible : ${error.message}`);
        }
    });

    document.addEventListener('kanban:columns-moved', async (event) => {
        const order = event.detail.order || [];
        const previous = ctx.columns.map((column) => column.id);
        ctx.columns.sort((a, b) => order.indexOf(a.id) - order.indexOf(b.id));
        try {
            await api.post(`/boards/${ctx.boardId}/columns/reorder`, { order });
        } catch {
            ctx.columns.sort((a, b) => previous.indexOf(a.id) - previous.indexOf(b.id));
            renderColumns();
            toast.error('Réorganisation des colonnes impossible.');
        }
    });
}

/** Reclasse la liste locale après un déplacement de carte. */
function redistribute(cardId, columnId) {
    const card = ctx.cards.get(cardId);
    if (!card) return;
    ctx.columns.forEach((column) => {
        column.cards = (column.cards || []).filter((c) => Number(c.id) !== cardId);
    });
    const target = ctx.columns.find((c) => c.id === columnId);
    if (target && card) target.cards.push(card);
}

// ---------------------------------------------------------------------
// Modale carte
// ---------------------------------------------------------------------

function bindCardEvents() {
    document.addEventListener('click', (event) => {
        const card = event.target.closest('.card');
        if (card && !event.target.closest('[data-action]')) {
            openCardModal(Number(card.dataset.cardId));
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        const card = event.target.closest('.card');
        if (card) openCardModal(Number(card.dataset.cardId));
    });
}

function fillSelects() {
    fillFilterSelects();
    const picker = document.querySelector('[data-card-assignee-select]');
    if (!picker) return;
    const options = picker.querySelector('[data-assignee-options]');
    options.innerHTML = ctx.members.map((member) => `
        <button class="assignee-option" type="button" role="option" aria-selected="false"
                data-assignee-option data-member-id="${Number(member.id)}">
            <span class="avatar avatar--sm" style="--avatar:${escapeAttr(member.color)}" title="${escapeAttr(member.name)}">${avatarContent(member.avatar_url, member.initials)}</span>
            <span class="assignee-option__name">${escapeHtml(member.name)}${member.is_contributor ? ' — contributeur' : ''}</span>
            <span class="assignee-option__check" aria-hidden="true">✓</span>
        </button>`).join('') || '<p class="hint">Aucun membre.</p>';
    renderAssigneeSelection(picker);
}

function fillFilterSelects() {
    const definitions = [
        ['member', 'Tous les membres', ctx.members, (item) => item.name],
        ['label', 'Toutes les étiquettes', ctx.labels, (item) => item.name],
    ];

    definitions.forEach(([key, placeholder, items, label]) => {
        const select = document.querySelector(`[data-filter="${key}"]`);
        if (!select) return;
        const selected = select.value || ctx.filters[key] || '';
        select.innerHTML = `<option value="">${escapeHtml(placeholder)}</option>` + items.map((item) =>
            `<option value="${Number(item.id)}">${escapeHtml(label(item))}</option>`
        ).join('');
        select.value = items.some((item) => String(item.id) === String(selected)) ? selected : '';
        ctx.filters[key] = select.value;
    });
}

async function openCardModal(cardId) {
    try {
        const card = await api.get(`/cards/${cardId}`);
        ctx.editing = card;
        fillCardModal(card);
        openModal('modal-card');
    } catch (error) {
        toast.error(error.message);
    }
}

function fillCardModal(card) {
    const modal = document.getElementById('modal-card');
    modal.querySelector('#modal-card-title').value = card.title || '';
    setModalEmoji(card.emoji || '');

    const editor = modal.querySelector('[data-editor]');
    editor.innerHTML = sanitizeHtml(card.description || '');
    modal.querySelector('[data-editor-input]').value = card.description || '';

    const assigneePicker = modal.querySelector('[data-card-assignee-select]');
    const selectedMemberIds = new Set((card.assignees || []).map((member) => Number(member.id)));
    assigneePicker.querySelectorAll('[data-assignee-option]').forEach((option) => {
        option.setAttribute('aria-selected', String(selectedMemberIds.has(Number(option.dataset.memberId))));
    });
    renderAssigneeSelection(assigneePicker);
    modal.querySelector('[data-card-due-input]').value = card.due_date ? String(card.due_date).slice(0, 10) : '';
    modal.querySelector('[data-card-priority-input]').value = card.priority || '';
    modal.querySelector('[data-card-completed]').checked = Boolean(card.completed_at);

    const columnSelect = modal.querySelector('[data-card-column-select]');
    columnSelect.innerHTML = ctx.columns
        .map((c) => `<option value="${c.id}"${c.id === card.column_id ? ' selected' : ''}>${escapeHtml(c.title)}</option>`)
        .join('');

    const labelset = modal.querySelector('[data-card-labelset]');
    labelset.innerHTML = ctx.labels.map((label) => {
        const on = (card.labels || []).some((l) => Number(l.id) === Number(label.id));
        return `<span class="chip${on ? ' is-on' : ''}" data-label-id="${label.id}" style="--chip:${escapeAttr(label.color)}" role="button" tabindex="0">${escapeHtml(label.name)}</span>`;
    }).join('') || '<span class="hint">Aucune étiquette : créez-en une depuis le bouton « Étiquettes ».</span>';

    renderChecklist(card.checklist || []);
    renderComments(card.comments || []);
    renderCardActivity(card.activities || []);
    renderAttachments(card.attachments || []);
    modal.querySelector('[data-card-meta]').textContent =
        `Créée le ${formatDate(card.created_at, true)} · modifiée ${relativeTime(card.updated_at)}`;
}

/** Nettoyage minimal côté client (le serveur reste l'autorité). */
function sanitizeHtml(html) {
    const allowed = ['P', 'DIV', 'BR', 'HR', 'B', 'STRONG', 'I', 'EM', 'U', 'S', 'UL', 'OL', 'LI', 'BLOCKQUOTE', 'CODE', 'PRE', 'A', 'SPAN', 'H3', 'H4'];
    const frame = document.createElement('div');
    frame.innerHTML = html;
    frame.querySelectorAll('*').forEach((element) => {
        if (!allowed.includes(element.tagName)) {
            element.replaceWith(document.createTextNode(element.textContent));
            return;
        }
        [...element.attributes].forEach((attr) => {
            if (!(element.tagName === 'A' && ['href', 'title'].includes(attr.name.toLowerCase()))) {
                element.removeAttribute(attr.name);
            }
        });
        if (element.tagName === 'A') {
            const href = element.getAttribute('href') || '';
            if (!/^(https?:|mailto:|\/|#)/i.test(href)) element.removeAttribute('href');
            element.setAttribute('rel', 'noopener noreferrer nofollow');
        }
    });
    return frame.innerHTML;
}

function renderChecklist(items) {
    const list = document.querySelector('[data-checklist]');
    const total = items.length;
    const done = items.filter((item) => Number(item.is_done) === 1).length;

    const progress = total
        ? `<div class="progressline"><span style="width:${Math.round((done / total) * 100)}%"></span></div><p class="hint">${done}/${total} terminée(s)</p>`
        : '<p class="hint">Aucune sous-tâche.</p>';

    list.innerHTML = progress + items.map((item) => `
        <li class="checklist__item${Number(item.is_done) === 1 ? ' is-done' : ''}" data-checklist-id="${item.id}" draggable="true">
            <input type="checkbox"${Number(item.is_done) === 1 ? ' checked' : ''} aria-label="Terminer la sous-tâche">
            <span>${escapeHtml(item.content)}</span>
            <button class="iconbtn iconbtn--sm" type="button" data-action="delete-checklist" aria-label="Supprimer">×</button>
        </li>`).join('');
}

function renderAssigneeSelection(picker) {
    const selected = [...picker.querySelectorAll('[data-assignee-option][aria-selected="true"]')];
    picker.querySelector('[data-assignee-summary]').textContent = selected.length
        ? `${selected.length} membre${selected.length > 1 ? 's' : ''} affecté${selected.length > 1 ? 's' : ''}`
        : 'Sélectionner des membres';
    picker.querySelector('[data-assignee-selected]').innerHTML = selected.map((option) => `
        <span class="assignee-chip">
            ${escapeHtml(option.querySelector('.assignee-option__name').textContent)}
            <button type="button" data-assignee-remove="${Number(option.dataset.memberId)}"
                    aria-label="Retirer ${escapeAttr(option.querySelector('.assignee-option__name').textContent)}">×</button>
        </span>`).join('');
}

let checklistBeforeDrag = null;

function formatSize(bytes) {
    if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(1).replace('.', ',')} Mo`;
    return `${Math.max(1, Math.round(bytes / 1024))} Ko`;
}

function renderAttachments(items) {
    const list = document.querySelector('[data-attachments]');
    list.innerHTML = items.length
        ? items.map((file) => `
            <li class="attachment" data-attachment-id="${file.id}">
                ${file.is_image ? `<img class="attachment__thumb" src="${escapeAttr(file.url)}" alt="" loading="lazy">` : '<span class="attachment__icon" aria-hidden="true">📎</span>'}
                <a class="attachment__name" href="${escapeAttr(file.url)}" target="_blank" rel="noopener" download="${escapeAttr(file.original_name)}">${escapeHtml(file.original_name)}</a>
                <span class="hint">${formatSize(Number(file.size_bytes))}</span>
                <button class="comment__del" type="button" data-action="delete-attachment" aria-label="Supprimer la pièce jointe">×</button>
            </li>`).join('')
        : '<li class="hint">Aucune pièce jointe.</li>';
}

async function uploadAttachment(input) {
    const file = input.files?.[0];
    input.value = '';
    if (!file || !ctx.editing) return;
    if (file.size > 20 * 1024 * 1024) return toast.error('Le fichier dépasse 20 Mo.');
    const button = document.querySelector('[data-action="add-attachment"]');
    button.disabled = true;
    try {
        const form = new FormData();
        form.append('file', file);
        const attachment = await api.post(`/cards/${ctx.editing.id}/attachments`, form);
        ctx.editing.attachments = [...(ctx.editing.attachments || []), attachment];
        renderAttachments(ctx.editing.attachments);
        toast.success('Fichier ajouté.');
    } catch (error) {
        toast.error(error.message);
    } finally {
        button.disabled = false;
    }
}

async function deleteAttachment(id) {
    if (!confirm('Supprimer cette pièce jointe ?')) return;
    try {
        await api.remove(`/attachments/${id}`);
        ctx.editing.attachments = (ctx.editing.attachments || []).filter((file) => Number(file.id) !== id);
        renderAttachments(ctx.editing.attachments);
    } catch (error) {
        toast.error(error.message);
    }
}

function renderComments(items) {
    const list = document.querySelector('[data-comments]');
    list.innerHTML = items.length
        ? items.map((comment) => `
            <li class="comment" data-comment-id="${comment.id}">
                <span class="avatar avatar--sm" style="--avatar:${escapeAttr(comment.color || colorFor(comment.author_name || ''))}" title="${escapeAttr(comment.author_name || 'Utilisateur')}">
                    ${avatarContent(comment.avatar_url, comment.initials || initials(comment.author_name || ''))}
                </span>
                <div class="comment__body">
                    <div class="comment__head">
                        <strong>${escapeHtml(comment.author_name || 'Utilisateur')}</strong>
                        <time>${escapeHtml(relativeTime(comment.created_at))}</time>
                        <span class="spacer" style="flex:1"></span>
                        <button class="comment__del" type="button" data-action="delete-comment" aria-label="Supprimer le commentaire">×</button>
                    </div>
                    <div class="comment__text">${sanitizeHtml(comment.content || '')}</div>
                </div>
            </li>`).join('')
        : '<li class="hint">Aucun commentaire pour l’instant.</li>';
}

function renderCardActivity(activities) {
    const list = document.querySelector('[data-card-activity]');
    list.innerHTML = activities.length
        ? activities.map((entry) => `<li><strong>${escapeHtml(entry.user_name || 'Système')}</strong> ${escapeHtml(entry.description || '')} <time>${escapeHtml(relativeTime(entry.created_at))}</time></li>`).join('')
        : '<li class="activityfeed__empty">Aucune activité enregistrée.</li>';
}

function bindModalEvents() {
    const modal = document.getElementById('modal-card');
    if (!modal) return;

    modal.querySelector('[data-action="save-card"]').addEventListener('click', saveCard);
    modal.querySelector('[data-action="duplicate-card"]').addEventListener('click', duplicateCard);
    modal.querySelector('[data-action="archive-card"]').addEventListener('click', () => setCardArchived(true));
    modal.querySelector('[data-action="delete-card"]').addEventListener('click', deleteCard);
    modal.querySelector('[data-action="add-checklist"]').addEventListener('click', addChecklistItem);
    modal.querySelector('[data-action="add-comment"]').addEventListener('click', addComment);
    const fileInput = modal.querySelector('[data-attachment-input]');
    modal.querySelector('[data-action="add-attachment"]').addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => uploadAttachment(fileInput));
    initRichEditor(modal.querySelector('[data-rich-editor]'));

    modal.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            const panel = modal.querySelector('[data-emoji-panel]');
            if (panel && !panel.hidden) {
                event.preventDefault();
                panel.hidden = true;
            }
            return;
        }
        if (event.key !== 'Enter' || event.isComposing) return;
        if (!event.target.matches('#modal-card-title, [data-card-due-input]')) return;
        event.preventDefault();
        saveCard();
    });

    modal.addEventListener('click', async (event) => {
        const toggleAssignees = event.target.closest('[data-assignee-toggle]');
        if (toggleAssignees) {
            const picker = toggleAssignees.closest('[data-card-assignee-select]');
            const menu = picker.querySelector('[data-assignee-menu]');
            menu.hidden = !menu.hidden;
            toggleAssignees.setAttribute('aria-expanded', String(!menu.hidden));
            if (!menu.hidden) picker.querySelector('[data-assignee-search]').focus();
            return;
        }

        const removeAssignee = event.target.closest('[data-assignee-remove]');
        if (removeAssignee) {
            const picker = removeAssignee.closest('[data-card-assignee-select]');
            const option = picker.querySelector(`[data-assignee-option][data-member-id="${Number(removeAssignee.dataset.assigneeRemove)}"]`);
            option?.setAttribute('aria-selected', 'false');
            renderAssigneeSelection(picker);
            return;
        }

        const assigneeOption = event.target.closest('[data-assignee-option]');
        if (assigneeOption) {
            const selected = assigneeOption.getAttribute('aria-selected') === 'true';
            assigneeOption.setAttribute('aria-selected', String(!selected));
            renderAssigneeSelection(assigneeOption.closest('[data-card-assignee-select]'));
            return;
        }

        if (!event.target.closest('[data-card-assignee-select]')) {
            const picker = modal.querySelector('[data-card-assignee-select]');
            picker.querySelector('[data-assignee-menu]').hidden = true;
            picker.querySelector('[data-assignee-toggle]').setAttribute('aria-expanded', 'false');
        }

        const label = event.target.closest('[data-label-id]');
        if (label) {
            label.classList.toggle('is-on');
            return saveLabels();
        }

        const checklistId = event.target.closest('[data-checklist-id]')?.dataset.checklistId;
        if (checklistId && event.target.matches('input[type="checkbox"]')) {
            return toggleChecklistItem(Number(checklistId), event.target.checked);
        }
        if (event.target.closest('[data-action="delete-checklist"]')) {
            return deleteChecklistItem(Number(checklistId));
        }
        if (event.target.closest('[data-action="delete-attachment"]')) {
            return deleteAttachment(Number(event.target.closest('[data-attachment-id]').dataset.attachmentId));
        }
        if (event.target.closest('[data-action="delete-comment"]')) {
            const id = Number(event.target.closest('[data-comment-id]').dataset.commentId);
            return deleteComment(id);
        }
    });

    const checklist = modal.querySelector('[data-checklist]');
    checklist.addEventListener('dragstart', (event) => {
        const item = event.target.closest('.checklist__item');
        if (!item || !ctx.editing) return;
        checklistBeforeDrag = ctx.editing.checklist.slice();
        item.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', item.dataset.checklistId);
    });
    checklist.addEventListener('dragover', (event) => {
        const dragged = checklist.querySelector('.checklist__item.is-dragging');
        const target = event.target.closest('.checklist__item');
        if (!dragged || !target || dragged === target) return;
        event.preventDefault();
        const after = event.clientY > target.getBoundingClientRect().top + target.offsetHeight / 2;
        checklist.insertBefore(dragged, after ? target.nextSibling : target);
    });
    checklist.addEventListener('drop', (event) => {
        if (!checklist.querySelector('.checklist__item.is-dragging')) return;
        event.preventDefault();
        saveChecklistOrder(checklist);
    });
    checklist.addEventListener('dragend', () => {
        checklist.querySelectorAll('.is-dragging').forEach((item) => item.classList.remove('is-dragging'));
    });

    const assigneePicker = modal.querySelector('[data-card-assignee-select]');
    assigneePicker.querySelector('[data-assignee-search]').addEventListener('input', (event) => {
        const query = event.target.value.trim().toLocaleLowerCase('fr-FR');
        assigneePicker.querySelectorAll('[data-assignee-option]').forEach((option) => {
            option.hidden = !option.textContent.toLocaleLowerCase('fr-FR').includes(query);
        });
    });

    ['[data-card-due-input]', '[data-card-priority-input]', '[data-card-column-select]', '[data-card-completed]']
        .forEach((selector) => {
            modal.querySelector(selector)?.addEventListener('change', saveCard);
        });
}

function setModalEmoji(value) {
    const btn = document.querySelector('#modal-card [data-emoji-btn]');
    btn.dataset.emoji = value;
    btn.textContent = value || '🙂';
}

async function saveCard() {
    const modal = document.getElementById('modal-card');
    const cardId = Number(ctx.editing?.id || 0);
    if (!cardId) return;

    const payload = {
        title: modal.querySelector('#modal-card-title').value.trim(),
        description: modal.querySelector('[data-editor-input]').value,
        assigned_member_ids: [...modal.querySelectorAll('[data-assignee-option][aria-selected="true"]')]
            .map((option) => Number(option.dataset.memberId)),
        due_date: modal.querySelector('[data-card-due-input]').value || null,
        priority: modal.querySelector('[data-card-priority-input]').value || null,
        column_id: Number(modal.querySelector('[data-card-column-select]').value || 0),
        completed: modal.querySelector('[data-card-completed]').checked,
        emoji: modal.querySelector('[data-emoji-btn]').dataset.emoji || null,
        revision: Number(ctx.editing.revision || 0),
    };

    if (!payload.title) {
        toast.error('Le titre de la carte est obligatoire.');
        return;
    }

    try {
        const updated = await api.put(`/cards/${cardId}`, payload);
        const previousColumnId = Number(ctx.editing.column_id);
        Object.assign(ctx.editing, updated);
        ctx.cards.set(cardId, updated);
        if (previousColumnId !== Number(updated.column_id)) {
            redistribute(cardId, Number(updated.column_id));
        } else {
            ctx.columns.forEach((column) => {
                column.cards = (column.cards || []).map((card) => Number(card.id) === cardId ? updated : card);
            });
        }
        renderColumns();
        toast.success('Carte enregistrée.');
    } catch (error) {
        if (error.details?.title) return toast.error(error.details.title);
        if (error.status === 409) {
            await openCardModal(cardId);
        }
        toast.error(error.message);
    }
}

async function saveLabels() {
    const cardId = Number(ctx.editing?.id || 0);
    const ids = [...document.querySelectorAll('[data-card-labelset] .chip.is-on')]
        .map((chip) => Number(chip.dataset.labelId));
    try {
        const updated = await api.post(`/cards/${cardId}/labels`, {
            label_ids: ids,
            revision: Number(ctx.editing.revision || 0),
        });
        Object.assign(ctx.editing, updated);
        ctx.cards.set(cardId, updated);
        renderColumns();
    } catch (error) {
        if (error.status === 409) {
            await openCardModal(cardId);
        }
        toast.error(error.message);
    }
}

async function addChecklistItem() {
    const input = document.querySelector('[data-checklist-new]');
    const content = input.value.trim();
    if (!content) return;
    try {
        const item = await api.post(`/cards/${ctx.editing.id}/checklist`, { content });
        ctx.editing.checklist.push(item);
        input.value = '';
        renderChecklist(ctx.editing.checklist);
        refreshChecklistBadge();
    } catch (error) {
        toast.error(error.message);
    }
}

async function saveChecklistOrder(list) {
    const orderedIds = [...list.querySelectorAll('.checklist__item')].map((item) => Number(item.dataset.checklistId));
    const previous = checklistBeforeDrag;
    checklistBeforeDrag = null;
    if (!ctx.editing || !previous || orderedIds.every((id, index) => Number(previous[index]?.id) === id)) return;

    const itemsById = new Map(previous.map((item) => [Number(item.id), item]));
    const reordered = orderedIds.map((id) => itemsById.get(id)).filter(Boolean);
    ctx.editing.checklist = reordered;
    try {
        await api.post(`/cards/${ctx.editing.id}/checklist/reorder`, { ordered_ids: orderedIds });
        reordered.forEach((item, position) => { item.position = position; });
        renderChecklist(reordered);
    } catch (error) {
        ctx.editing.checklist = previous;
        renderChecklist(previous);
        toast.error(error.message);
    }
}

async function toggleChecklistItem(itemId, isDone) {
    try {
        await api.put(`/checklist/${itemId}`, { is_done: isDone });
        const item = (ctx.editing.checklist || []).find((i) => Number(i.id) === itemId);
        if (item) item.is_done = isDone ? 1 : 0;
        renderChecklist(ctx.editing.checklist);
        refreshChecklistBadge();
    } catch (error) {
        toast.error(error.message);
    }
}

async function deleteChecklistItem(itemId) {
    try {
        await api.remove(`/checklist/${itemId}`);
        ctx.editing.checklist = (ctx.editing.checklist || []).filter((i) => Number(i.id) !== itemId);
        renderChecklist(ctx.editing.checklist);
        refreshChecklistBadge();
    } catch (error) {
        toast.error(error.message);
    }
}

function refreshChecklistBadge() {
    const card = ctx.cards.get(Number(ctx.editing.id));
    if (!card) return;
    card.checklist = ctx.editing.checklist;
    card.checklist_total = ctx.editing.checklist.length;
    card.checklist_done = ctx.editing.checklist.filter((i) => Number(i.is_done) === 1).length;
    renderColumns();
}

async function addComment() {
    const textarea = document.querySelector('[data-comment-new]');
    const content = textarea.value.trim();
    if (!content) return;
    try {
        const comment = await api.post(`/cards/${ctx.editing.id}/comments`, { content });
        ctx.editing.comments = ctx.editing.comments || [];
        ctx.editing.comments.push(comment);
        textarea.value = '';
        renderComments(ctx.editing.comments);
    } catch (error) {
        toast.error(error.message);
    }
}

async function deleteComment(commentId) {
    try {
        await api.remove(`/comments/${commentId}`);
        ctx.editing.comments = (ctx.editing.comments || []).filter((c) => Number(c.id) !== commentId);
        renderComments(ctx.editing.comments);
    } catch (error) {
        toast.error(error.message);
    }
}

async function setCardArchived(archived) {
    if (!confirm('Archiver cette carte ? Elle restera consultable dans les archives du tableau.')) return;
    try {
        await api.post(`/cards/${ctx.editing.id}/archive`, { archived });
        const card = ctx.cards.get(Number(ctx.editing.id));
        if (card) {
            ctx.columns.forEach((column) => {
                column.cards = (column.cards || []).filter((c) => Number(c.id) !== Number(ctx.editing.id));
            });
        }
        ctx.cards.delete(Number(ctx.editing.id));
        closeModal('modal-card');
        renderColumns();
        toast.success('Carte archivée.');
    } catch (error) {
        toast.error(error.message);
    }
}

async function duplicateCard() {
    const source = ctx.editing;
    if (!source) return;
    try {
        const copy = await api.post(`/cards/${source.id}/duplicate`, {});
        const column = ctx.columns.find((item) => Number(item.id) === Number(copy.column_id));
        if (!column) {
            await loadBoard();
        } else {
            column.cards = [...(column.cards || []), copy].sort((a, b) => Number(a.position) - Number(b.position));
            ctx.cards.set(Number(copy.id), copy);
            renderColumns();
        }
        closeModal('modal-card');
        toast.success('Carte dupliquée.');
        await openCardModal(Number(copy.id));
    } catch (error) {
        toast.error(error.message);
    }
}

async function deleteCard() {
    if (!confirm('Supprimer définitivement cette carte ? Cette action est irréversible.')) return;
    try {
        await api.remove(`/cards/${ctx.editing.id}`);
        ctx.cards.delete(Number(ctx.editing.id));
        ctx.columns.forEach((column) => {
            column.cards = (column.cards || []).filter((c) => Number(c.id) !== Number(ctx.editing.id));
        });
        closeModal('modal-card');
        renderColumns();
        toast.success('Carte supprimée.');
    } catch (error) {
        toast.error(error.message);
    }
}

// ---------------------------------------------------------------------
// Modale colonne
// ---------------------------------------------------------------------

function openColumnModal(column) {
    ctx.editingColumn = column;
    const modal = document.getElementById('modal-column');
    modal.querySelector('[data-column-modal-title]').textContent = column ? 'Modifier la colonne' : 'Nouvelle colonne';
    modal.querySelector('input[name="title"]').value = column?.title || '';
    modal.querySelector('input[name="color"]').value = column?.color || '#64748b';
    modal.querySelector('input[name="wip_limit"]').value = column?.wip_limit || '';
    modal.querySelector('[data-action="delete-column"]').hidden = !column;

    modal.querySelector('[data-column-form]').onsubmit = async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const payload = {
            title: form.querySelector('input[name="title"]').value.trim(),
            color: form.querySelector('input[name="color"]').value,
            wip_limit: Number(form.querySelector('input[name="wip_limit"]').value || 0),
        };
        if (!payload.title) return toast.error('Le nom de la colonne est obligatoire.');

        try {
            if (ctx.editingColumn) {
                const updated = await api.put(`/columns/${ctx.editingColumn.id}`, payload);
                const column = ctx.columns.find((c) => c.id === ctx.editingColumn.id);
                Object.assign(column, updated);
            } else {
                const created = await api.post(`/boards/${ctx.boardId}/columns`, payload);
                created.cards = [];
                ctx.columns.push(created);
                appendColumnNode(created);
            }
            closeModal('modal-column');
            renderColumns();
            toast.success('Colonne enregistrée.');
        } catch (error) {
            toast.error(error.message);
        }
    };

    modal.querySelector('[data-action="delete-column"]').onclick = async () => {
        if (!confirm('Supprimer définitivement cette colonne ? Les colonnes contenant des cartes sont protégées et ne peuvent pas être supprimées.')) return;
        try {
            await api.remove(`/columns/${ctx.editingColumn.id}`);
            ctx.columns = ctx.columns.filter((c) => c.id !== ctx.editingColumn.id);
            document.querySelector(`.column[data-column-id="${ctx.editingColumn.id}"]`)?.remove();
            closeModal('modal-column');
            toast.success('Colonne supprimée.');
        } catch (error) {
            toast.error(error.message);
        }
    };

    openModal('modal-column');
}

/** Ajoute le DOM d'une nouvelle colonne sans recharger la page. */
function appendColumnNode(column) {
    const canvas = document.querySelector('[data-board-canvas]');
    const clone = document.getElementById('tpl-column')?.content.firstElementChild.cloneNode(true)
        || canvas.querySelector('.column')?.cloneNode(true);
    if (!clone) return;
    clone.dataset.columnId = String(column.id);
    clone.style.setProperty('--column', column.color || '#64748b');
    clone.querySelector('[data-column-title]').textContent = column.title;
    clone.querySelector('[data-column-count]').textContent = '0';
    clone.querySelector('[data-dropzone]').querySelectorAll('.card').forEach((card) => card.remove());
    clone.querySelector('[data-column-empty]').hidden = false;
    clone.querySelector('[data-action="new-card"]').dataset.column = String(column.id);
    canvas.appendChild(clone);
}

// ---------------------------------------------------------------------
// Membres d'équipe, étiquettes, invitations
// ---------------------------------------------------------------------

async function openMembersModal() {
    renderMembers();
    document.querySelector('[data-member-form]').onsubmit = async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const payload = {
            name: form.querySelector('input[name="name"]').value.trim(),
            email: form.querySelector('input[name="email"]').value.trim() || null,
        };
        if (window.Kanban.config.isJunior) delete payload.email;
        if (!payload.name) return toast.error('Le nom du membre est obligatoire.');
        try {
            const member = await api.post(`/boards/${ctx.boardId}/members`, payload);
            ctx.members.push(member);
            form.reset();
            renderMembers();
            fillSelects();
            toast.success('Membre ajouté.');
        } catch (error) {
            if (error.details?.name) return toast.error(error.details.name);
            toast.error(error.message);
        }
    };
    openModal('modal-members');
    try {
        ctx.members = await api.get(`/boards/${ctx.boardId}/members`);
        renderMembers();
    } catch (error) {
        toast.error(`Liste des membres indisponible : ${error.message}`);
    }
}

function renderMembers() {
    const list = document.querySelector('[data-member-list]');
    list.innerHTML = ctx.members.length ? ctx.members.map((member) => `
        <li data-member-id="${member.id}">
            <div class="memberlist__identity">
                <span class="avatar avatar--sm" style="--avatar:${escapeAttr(member.color)}" title="${escapeAttr(member.name)}">${avatarContent(member.avatar_url, member.initials)}</span>
                <span>${escapeHtml(member.name)}</span>
                ${member.is_contributor ? '<small class="hint">Compte contributeur</small>' : ''}
                ${member.email ? `<small class="hint">${escapeHtml(member.email)}</small>` : ''}
            </div>
            ${window.Kanban.config.isJunior || member.is_contributor ? '' : `<div class="memberlist__actions">
                ${member.has_view_link && member.view_link_recoverable
                    ? '<button class="btn btn--sm" type="button" data-action="share-view-link"><svg class="memberlist__action-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="11" height="11" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg>Partager</button>'
                    : `<button class="btn btn--sm" type="button" data-action="create-view-link">${member.has_view_link ? 'Renouveler' : 'Créer'}</button>`}
                ${member.email ? `<button class="btn btn--sm" type="button" data-action="email-view-link"${member.has_view_link && member.view_link_recoverable ? '' : ' disabled'}><svg class="memberlist__action-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>Envoyer</button>` : ''}
                <button class="btn btn--sm" type="button" data-action="revoke-view-link"${member.has_view_link ? '' : ' disabled'}><svg class="memberlist__action-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/></svg>Révoquer</button>
                <button class="btn btn--sm btn--danger" type="button" data-action="delete-member" aria-label="Supprimer le membre ${escapeAttr(member.name)}">
                    <svg class="memberlist__action-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20a8 8 0 0 1 16 0"/></svg>Supprimer
                </button>
            </div>`}
        </li>`).join('') : '<li class="hint">Aucun membre d’équipe.</li>';

    list.onclick = async (event) => {
        const button = event.target.closest('button[data-action]');
        if (!button) return;
        const id = Number(button.closest('[data-member-id]').dataset.memberId);
        const member = ctx.members.find((entry) => Number(entry.id) === id);
        if (!member) return;
        button.disabled = true;
        try {
            if (button.dataset.action === 'create-view-link') {
                if (member.has_view_link && !confirm('Renouveler ce lien ? Le lien précédent sera révoqué.')) return;
                await api.post(`/members/${id}/view-link`, { replace_legacy: Boolean(member.has_view_link) });
                const container = document.querySelector('[data-member-view-link-container]');
                container.hidden = true;
                container.querySelector('[data-member-view-link]').value = '';
                member.has_view_link = true;
                member.view_link_recoverable = true;
                renderMembers();
                toast.success('Lien créé. Utilisez « Partager » pour le copier.');
            } else if (button.dataset.action === 'share-view-link') {
                const result = await api.get(`/members/${id}/view-link`);
                const value = new URL(result.url, window.location.origin).href;
                try {
                    await navigator.clipboard.writeText(value);
                    toast.success('Lien copié dans le presse-papiers.');
                } catch {
                    const container = document.querySelector('[data-member-view-link-container]');
                    container.dataset.memberId = String(id);
                    container.hidden = false;
                    const input = container.querySelector('[data-member-view-link]');
                    input.value = value;
                    input.select();
                    toast.info('Copie automatique indisponible : copiez le lien sélectionné.');
                }
            } else if (button.dataset.action === 'email-view-link') {
                if (!confirm(`Envoyer le lien personnel à ${member.email} ?`)) return;
                await api.post(`/members/${id}/view-link/email`);
                toast.success('Email accepté par le serveur pour envoi.');
            } else if (button.dataset.action === 'revoke-view-link') {
                if (!confirm('Révoquer le lien d’accès de ce membre ?')) return;
                await api.remove(`/members/${id}/view-link`);
                const container = document.querySelector('[data-member-view-link-container]');
                if (container.dataset.memberId === String(id)) {
                    container.hidden = true;
                    container.querySelector('[data-member-view-link]').value = '';
                }
                member.has_view_link = false;
                member.view_link_recoverable = false;
                renderMembers();
                toast.success('Lien révoqué.');
            } else if (button.dataset.action === 'delete-member') {
                if (!confirm('Supprimer ce membre d’équipe ?')) return;
                await api.remove(`/members/${id}`);
                ctx.members = ctx.members.filter((m) => Number(m.id) !== id);
                const container = document.querySelector('[data-member-view-link-container]');
                if (container.dataset.memberId === String(id)) {
                    container.hidden = true;
                    container.querySelector('[data-member-view-link]').value = '';
                }
                renderMembers();
                await loadBoard();
            }
        } catch (error) {
            toast.error(error.message);
        } finally {
            button.disabled = false;
        }
    };
}

function openLabelsModal() {
    renderLabels();
    document.querySelector('[data-label-form]').onsubmit = async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const payload = {
            name: form.querySelector('input[name="name"]').value.trim(),
            color: form.querySelector('input[name="color"]').value,
        };
        if (!payload.name) return toast.error('Le nom de l’étiquette est obligatoire.');
        try {
            const label = await api.post(`/boards/${ctx.boardId}/labels`, payload);
            ctx.labels.push(label);
            form.reset();
            form.querySelector('input[name="color"]').value = '#2563eb';
            renderLabels();
            fillFilterSelects();
            toast.success('Étiquette créée.');
        } catch (error) {
            if (error.details?.name) return toast.error(error.details.name);
            toast.error(error.message);
        }
    };
    openModal('modal-labels');
}

function renderLabels() {
    const list = document.querySelector('[data-label-list]');
    list.innerHTML = ctx.labels.length ? ctx.labels.map((label) => `
        <li data-label-id="${label.id}">
            <span class="chip chip--lg" style="--chip:${escapeAttr(label.color)}">${escapeHtml(label.name)}</span>
            <span class="hint">${Number(label.usage_count || 0)} carte(s)</span>
            <span class="spacer"></span>
            <input type="color" value="${escapeAttr(label.color)}" data-label-color aria-label="Couleur de l’étiquette">
            <button class="btn btn--sm btn--danger" type="button" data-action="delete-label">Supprimer</button>
        </li>`).join('') : '<li class="hint">Aucune étiquette.</li>';

    list.onchange = async (event) => {
        const input = event.target.closest('[data-label-color]');
        if (!input) return;
        const id = Number(input.closest('[data-label-id]').dataset.labelId);
        try {
            const updated = await api.put(`/labels/${id}`, { color: input.value });
            const label = ctx.labels.find((l) => Number(l.id) === id);
            if (label) Object.assign(label, updated);
            ctx.cards.forEach((card) => {
                const cardLabel = (card.labels || []).find((item) => Number(item.id) === id);
                if (cardLabel) Object.assign(cardLabel, updated);
            });
            renderLabels();
            renderColumns();
        } catch (error) {
            toast.error(error.message);
        }
    };

    list.onclick = async (event) => {
        const button = event.target.closest('[data-action="delete-label"]');
        if (!button) return;
        const id = Number(button.closest('[data-label-id]').dataset.labelId);
        if (!confirm('Supprimer cette étiquette ? Elle sera retirée des cartes.')) return;
        try {
            await api.remove(`/labels/${id}`);
            ctx.labels = ctx.labels.filter((l) => Number(l.id) !== id);
            ctx.cards.forEach((card) => {
                card.labels = (card.labels || []).filter((label) => Number(label.id) !== id);
            });
            renderLabels();
            fillFilterSelects();
            renderColumns();
        } catch (error) {
            toast.error(error.message);
        }
    };
}

/** Lien unique du tableau, avec domaine pour pouvoir être transmis. */
function openShareModal() {
    const input = document.querySelector('[data-share-url]');
    input.value = new URL(input.dataset.sharePath, window.location.origin).href;
    openModal('modal-share');
}

async function copyValue(selector) {
    const input = document.querySelector(selector);
    if (!input) return;
    try {
        await navigator.clipboard.writeText(input.value);
        toast.success('Copié dans le presse-papiers.');
    } catch {
        input.select();
        toast.info('Sélectionnez puis copiez manuellement (Ctrl+C).');
    }
}

// ---------------------------------------------------------------------
// Actions de tableau
// ---------------------------------------------------------------------

async function duplicateBoard(boardId) {
    if (!confirm('Dupliquer ce tableau avec ses colonnes et ses cartes ?')) return;
    try {
        const created = await api.post(`/boards/${boardId}/duplicate`, {});
        toast.success('Tableau dupliqué.');
        window.location.href = `${window.Kanban.config.baseUrl}boards/${created.slug}`;
    } catch (error) {
        toast.error(error.message);
    }
}

async function toggleArchiveBoard(boardId, isArchived) {
    try {
        await api.post(`/boards/${boardId}/${isArchived ? 'restore' : 'archive'}`, {});
        toast.success(isArchived ? 'Tableau restauré.' : 'Tableau archivé.');
        window.location.reload();
    } catch (error) {
        toast.error(error.message);
    }
}

// Module auto-enregistré
if (typeof window !== 'undefined' && window.Kanban?.App) {
    window.Kanban.App.register('board', initBoard);
}
