/** Pages d'authentification : validation légère et indicateur de force du mot de passe. */

export default function initAuth(config) {
    document.querySelectorAll('form[action$="/register"], form[action*="/invite/"]').forEach((form) => {
        const password = form.querySelector('input[name="password"]');
        if (!password) return;

        const meter = document.createElement('p');
        meter.className = 'hint';
        password.insertAdjacentElement('afterend', meter);

        password.addEventListener('input', () => {
            const value = password.value;
            let score = 0;
            if (value.length >= 8) score += 1;
            if (/[A-Z]/.test(value)) score += 1;
            if (/[0-9]/.test(value)) score += 1;
            if (/[^A-Za-z0-9]/.test(value)) score += 1;
            const labels = ['trop court', 'faible', 'moyen', 'bon', 'excellent'];
            meter.textContent = value ? `Robustesse : ${labels[score]}` : '';
        });
    });

    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            const submit = form.querySelector('[type="submit"]');
            if (submit) {
                submit.disabled = true;
                submit.dataset.label = submit.textContent;
                submit.textContent = 'Traitement…';
            }
        });
    });
}

// Enregistrement auprès du noyau (app.js exécute ensuite ce module).
if (typeof window !== 'undefined' && window.Kanban?.App) {
    window.Kanban.App.register('auth', initAuth);
}
