const STORAGE_KEY = 'kanban-compact-labels';

export function initLabelDensity() {
    const buttons = [...document.querySelectorAll('[data-label-density-toggle]')];
    if (!buttons.length) return;

    let compact = false;
    try {
        compact = localStorage.getItem(STORAGE_KEY) === 'true';
    } catch {
        compact = false;
    }

    const render = () => {
        document.body.classList.toggle('labels-compact', compact);
        buttons.forEach((button) => {
            button.setAttribute('aria-pressed', String(compact));
            button.classList.toggle('is-active', compact);
            button.title = compact ? 'Afficher les noms des étiquettes' : 'Réduire les étiquettes';
        });
    };

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            compact = !compact;
            try {
                localStorage.setItem(STORAGE_KEY, String(compact));
            } catch {
                // Le choix reste actif jusqu'au prochain chargement si le stockage est bloqué.
            }
            render();
        });
    });

    render();
}
