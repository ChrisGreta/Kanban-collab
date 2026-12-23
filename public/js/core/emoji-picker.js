import { escapeHtml, escapeAttr } from './format.js';

export function initEmojiPicker(modal, choose) {
    if (!modal) return;
    const dataNode = document.getElementById('emoji-data');
    const button = modal.querySelector('[data-emoji-btn]');
    if (!dataNode || !button) return;
    const catalog = JSON.parse(dataNode.textContent || '[]');
    const panel = modal.querySelector('[data-emoji-panel]');
    const list = modal.querySelector('[data-emoji-list]');
    const search = modal.querySelector('[data-emoji-search]');
    const norm = (s) => String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

    const render = () => {
        const q = norm(search.value.trim());
        list.innerHTML = catalog.map((cat) => {
            const items = cat.items.filter((item) => !q || norm(item.k).includes(q) || norm(cat.name).includes(q));
            if (!items.length) return '';
            return `<div class="emoji-picker__cat">${escapeHtml(cat.name)}</div><div class="emoji-picker__grid">`
                + items.map((item) => `<button type="button" data-emoji="${escapeAttr(item.e)}" title="${escapeAttr(item.k)}">${escapeHtml(item.e)}</button>`).join('')
                + '</div>';
        }).join('') || '<p class="hint">Aucun résultat.</p>';
    };
    const select = (value) => {
        panel.hidden = true;
        choose(value);
    };
    button.addEventListener('click', () => {
        panel.hidden = !panel.hidden;
        if (!panel.hidden) {
            search.value = '';
            render();
            search.focus();
        }
    });
    search.addEventListener('input', render);
    search.addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
    list.addEventListener('click', (event) => {
        const item = event.target.closest('[data-emoji]');
        if (item) select(item.dataset.emoji);
    });
    modal.querySelector('[data-emoji-clear]').addEventListener('click', () => select(''));
}
