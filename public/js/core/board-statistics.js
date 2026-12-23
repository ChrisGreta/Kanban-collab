import { api } from './api.js';
import { openModal } from './modal.js';

const colors = ['#2563eb', '#7c3aed', '#0891b2', '#16a34a', '#ea580c', '#db2777'];
let requestId = 0;

export function summarizeColumns(columns) {
    if (!Array.isArray(columns)) throw new Error('Données de statistiques invalides.');
    const items = columns.map((column, index) => {
        if (typeof column?.title !== 'string' || !Number.isSafeInteger(column.count) || column.count < 0) {
            throw new Error('Données de statistiques invalides.');
        }
        return {
            title: column.title,
            count: column.count,
            color: /^#[0-9a-f]{6}$/i.test(column.color || '') ? column.color : colors[index % colors.length],
        };
    });
    const total = items.reduce((sum, item) => sum + item.count, 0);
    if (!Number.isSafeInteger(total)) throw new Error('Total de cartes invalide.');
    return { items, total };
}

export function openBoardStatistics(boardId) {
    return showBoardStatistics(() => api.get(`/boards/${boardId}`));
}

export function summarizeForMember(columns, memberId = '') {
    if (!Array.isArray(columns)) throw new Error('Données du tableau invalides.');
    return summarizeColumns(columns.map((column) => {
        if (!Array.isArray(column.cards)) throw new Error('Données des cartes invalides.');
        const count = column.cards.filter((card) => {
            if (!Array.isArray(card.assignees)) throw new Error('Données des affectations invalides.');
            return memberId === '' || card.assignees.some((member) => String(member.id) === memberId);
        }).length;
        return { title: column.title, color: column.color, count };
    }));
}

export async function showBoardStatistics(loadBoard) {
    const dialog = document.getElementById('modal-board-statistics');
    const status = dialog.querySelector('[data-statistics-status]');
    const content = dialog.querySelector('[data-statistics-content]');
    const filter = dialog.querySelector('[data-statistics-member]');
    const currentRequest = ++requestId;
    status.textContent = 'Chargement…';
    content.hidden = true;
    filter.disabled = true;
    filter.onchange = null;
    if (!dialog.open) openModal(dialog.id);
    try {
        const board = await loadBoard();
        if (currentRequest !== requestId || !dialog.open) return;
        if (!Array.isArray(board?.members)) throw new Error('Données des membres invalides.');
        const all = document.createElement('option');
        all.value = '';
        all.textContent = 'Tous les membres';
        const options = board.members.map((member) => {
            if (!Number.isSafeInteger(member.id) || member.id <= 0 || typeof member.name !== 'string') {
                throw new Error('Données des membres invalides.');
            }
            const option = document.createElement('option');
            option.value = String(member.id);
            option.textContent = member.name;
            return option;
        });
        const update = () => {
            try {
                const summary = summarizeForMember(board.columns, filter.value);
                renderStatistics(dialog, summary);
                status.textContent = `${summary.total} carte(s) non archivée(s).`;
                content.hidden = false;
            } catch (error) {
                content.hidden = true;
                status.textContent = `Statistiques indisponibles : ${error.message}`;
            }
        };
        filter.replaceChildren(all, ...options);
        filter.value = '';
        filter.disabled = false;
        filter.onchange = update;
        update();
    } catch (error) {
        if (currentRequest !== requestId || !dialog.open) return;
        status.textContent = `Statistiques indisponibles : ${error.message}`;
    }
}

function renderStatistics(dialog, { items, total }) {
    const bars = dialog.querySelector('[data-statistics-bars]');
    const pie = dialog.querySelector('[data-statistics-pie]');
    const rows = dialog.querySelector('[data-statistics-rows]');
    bars.replaceChildren();
    rows.replaceChildren();

    const max = items.reduce((largest, item) => Math.max(largest, item.count), 0);
    const segments = [];
    let position = 0;
    const percent = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 });
    for (const item of items) {
        const bar = document.createElement('div');
        bar.className = 'board-statistics__bar';
        const value = document.createElement('strong');
        value.textContent = String(item.count);
        const track = document.createElement('div');
        track.className = 'board-statistics__bar-track';
        const fill = document.createElement('div');
        fill.className = 'board-statistics__bar-fill';
        fill.style.setProperty('--bar-color', item.color);
        fill.style.setProperty('--bar-height', `${max ? item.count / max * 100 : 0}%`);
        track.append(fill);
        const label = document.createElement('span');
        label.className = 'board-statistics__bar-label';
        label.textContent = item.title;
        bar.append(value, track, label);
        bars.append(bar);

        const share = total ? item.count / total * 100 : 0;
        if (item.count > 0) {
            const end = position + share;
            segments.push(`${item.color} ${position}% ${end}%`);
            position = end;
        }
        const row = document.createElement('tr');
        const name = document.createElement('th');
        name.scope = 'row';
        const dot = document.createElement('span');
        dot.className = 'dot';
        dot.style.setProperty('--dot', item.color);
        dot.setAttribute('aria-hidden', 'true');
        name.append(dot, document.createTextNode(item.title));
        const count = document.createElement('td');
        count.textContent = String(item.count);
        const fraction = document.createElement('td');
        fraction.textContent = `${percent.format(share)} %`;
        row.append(name, count, fraction);
        rows.append(row);
    }
    pie.style.background = segments.length ? `conic-gradient(${segments.join(', ')})` : 'var(--surface-3)';
}
