/** Recherche : rend les résultats cliquables et propose le filtrage à la volée. */

import { escapeHtml, debounce } from './core/format.js';

export default function initSearch(config) {
    const list = document.querySelector('.resultlist');
    if (!list) return;

    list.addEventListener('click', (event) => {
        const result = event.target.closest('.result');
        if (!result) return;
        window.location.href = `${config.baseUrl}boards/${result.dataset.board}?card=${result.dataset.card}`;
    });

    const form = document.querySelector('.filterbar');
    const input = form?.querySelector('input[name="q"]');
    if (input && form) {
        input.addEventListener('input', debounce(() => {
            if (input.value.trim().length >= 2) form.requestSubmit();
        }, 600));
    }
}

// Enregistrement auprès du noyau (app.js exécute ensuite ce module).
if (typeof window !== 'undefined' && window.Kanban?.App) {
    window.Kanban.App.register('search', initSearch);
}
