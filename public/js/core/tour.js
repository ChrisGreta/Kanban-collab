/**
 * Assistant de navigation : présente les principaux menus pas à pas.
 * Lancé à chaque nouvelle connexion, puis à la demande via le menu utilisateur.
 */

const STEPS = [
    { selector: '.sidebar__link[href$="/"]', title: 'Tableau de bord', text: 'Votre vue d’ensemble : activité récente, cartes en retard et accès rapide à vos tableaux.' },
    { selector: '.sidebar__link[href$="/boards"]', title: 'Mes tableaux', text: 'La liste de tous les tableaux. Ouvrez-en un pour gérer ses colonnes et ses cartes.' },
    { selector: '.sidebar__link[href$="/calendar"]', title: 'Calendrier', text: 'Les échéances de vos cartes sur un calendrier.' },
    { selector: '.sidebar__link[href$="/admin"]', title: 'Administration', text: 'Gérez les utilisateurs, les dossiers, les tableaux et la maintenance.' },
    { selector: '[data-sidebar-folders]', title: 'Dossiers', text: 'Filtrez les tableaux par dossier. L’administrateur peut en créer avec « + Nouveau dossier ».' },
    { selector: '.searchbar', title: 'Recherche', text: 'Retrouvez une carte, un membre ou une étiquette depuis n’importe quelle page.' },
    { selector: '[data-action="toggle-theme"]', title: 'Thème', text: 'Basculez entre le mode clair et le mode sombre.' },
    { selector: '[data-action="toggle-usermenu"]', title: 'Mon compte', text: 'Accédez à votre compte, au calendrier, relancez cette visite ou déconnectez-vous.' },
];

const isVisible = (node) => node && node.getClientRects().length > 0;

export function startTour() {
    if (document.querySelector('.tour')) return;
    const steps = STEPS
        .map((step) => ({ ...step, node: document.querySelector(step.selector) }))
        .filter((step) => isVisible(step.node));
    if (steps.length === 0) return;

    const overlay = document.createElement('div');
    overlay.className = 'tour';
    overlay.innerHTML = `
        <div class="tour__spot"></div>
        <div class="tour__card" role="dialog" aria-live="polite" aria-label="Visite guidée">
            <p class="tour__count"></p>
            <h2 class="tour__title"></h2>
            <p class="tour__text"></p>
            <div class="tour__actions">
                <button type="button" class="btn btn--ghost btn--sm" data-tour="skip">Passer</button>
                <span class="tour__spacer"></span>
                <button type="button" class="btn btn--sm" data-tour="prev">Précédent</button>
                <button type="button" class="btn btn--primary btn--sm" data-tour="next"></button>
            </div>
        </div>`;
    document.body.appendChild(overlay);

    const spot = overlay.querySelector('.tour__spot');
    const card = overlay.querySelector('.tour__card');
    let index = 0;

    const close = () => {
        overlay.remove();
        window.removeEventListener('resize', render);
        document.removeEventListener('keydown', onKey);
    };

    function render() {
        const step = steps[index];
        step.node.scrollIntoView({ block: 'nearest' });
        const rect = step.node.getBoundingClientRect();
        const pad = 6;
        Object.assign(spot.style, {
            top: `${rect.top - pad}px`,
            left: `${rect.left - pad}px`,
            width: `${rect.width + pad * 2}px`,
            height: `${rect.height + pad * 2}px`,
        });
        overlay.querySelector('.tour__count').textContent = `Étape ${index + 1} sur ${steps.length}`;
        overlay.querySelector('.tour__title').textContent = step.title;
        overlay.querySelector('.tour__text').textContent = step.text;
        overlay.querySelector('[data-tour="prev"]').hidden = index === 0;
        overlay.querySelector('[data-tour="next"]').textContent = index === steps.length - 1 ? 'Terminer' : 'Suivant';

        const cardWidth = card.offsetWidth;
        const left = Math.min(Math.max(12, rect.left), window.innerWidth - cardWidth - 12);
        const below = rect.bottom + pad + 12;
        const top = below + card.offsetHeight > window.innerHeight
            ? Math.max(12, rect.top - pad - 12 - card.offsetHeight)
            : below;
        card.style.left = `${left}px`;
        card.style.top = `${top}px`;
    }

    function onKey(event) {
        if (event.key === 'Escape') close();
        if (event.key === 'ArrowRight') overlay.querySelector('[data-tour="next"]').click();
        if (event.key === 'ArrowLeft' && index > 0) overlay.querySelector('[data-tour="prev"]').click();
    }

    overlay.addEventListener('click', (event) => {
        const action = event.target.closest('[data-tour]')?.dataset.tour;
        if (action === 'skip') return close();
        if (action === 'prev' && index > 0) index -= 1;
        if (action === 'next') {
            if (index === steps.length - 1) return close();
            index += 1;
        }
        if (action) render();
    });
    window.addEventListener('resize', render);
    document.addEventListener('keydown', onKey);
    render();
    overlay.querySelector('[data-tour="next"]').focus();
}
