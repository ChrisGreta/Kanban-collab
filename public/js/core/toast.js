/** Notifications éphémères en bas à droite (succès, erreur, information). */

const container = () => document.querySelector('[data-toasts]');

function build(message, type) {
    const template = document.getElementById('tpl-toast');
    const node = template
        ? template.content.firstElementChild.cloneNode(true)
        : document.createElement('div');

    node.classList.add('toast', `toast--${type}`);
    node.querySelector('.toast__text').textContent = message;
    node.querySelector('.toast__close').addEventListener('click', () => node.remove());
    return node;
}

export const toast = {
    show(message, type = 'info', duration = 4200) {
        const host = container();
        if (!host) {
            console.warn(message);
            return;
        }
        const node = build(message, type);
        host.appendChild(node);
        if (duration > 0) {
            setTimeout(() => node.remove(), duration);
        }
    },
    success(message) { this.show(message, 'success'); },
    error(message) { this.show(message, 'error', 6000); },
    info(message) { this.show(message, 'info'); },
    /** Affiche les erreurs de validation renvoyées par l'API. */
    validation(details, fallback = 'Données invalides.') {
        const messages = Object.values(details || {});
        this.error(messages.length ? messages.join(' ') : fallback);
    },
};
