/**
 * Vue calendrier : rendu du mois depuis l'API et navigation mois précédent / suivant.
 * Le HTML est pré-rendu côté serveur ; ce module complète les échéances en AJAX
 * et rend les événements cliquables.
 */

import { api } from './core/api.js';
import { toast } from './core/toast.js';
import { escapeHtml } from './core/format.js';

export default function initCalendar(config) {
    const calendar = document.querySelector('[data-calendar]');
    if (!calendar) return;

    calendar.addEventListener('click', (event) => {
        const chip = event.target.closest('.calcard');
        if (!chip) return;
        const slug = chip.dataset.board;
        if (slug) window.location.href = `${config.baseUrl}boards/${slug}`;
    });

    // Les jours du mois courant sont déjà rendus par le serveur ; on complète
    // les compteurs pour les jours sans carte afin d'éviter tout écran vide.
    document.querySelectorAll('.calendar__day').forEach((day) => {
        if (day.querySelectorAll('.calcard').length === 0) {
            day.classList.add('is-free');
        }
    });
}

// Enregistrement auprès du noyau (app.js exécute ensuite ce module).
if (typeof window !== 'undefined' && window.Kanban?.App) {
    window.Kanban.App.register('calendar', initCalendar);
}
