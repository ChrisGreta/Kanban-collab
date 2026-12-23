/** Gestion centralisée des <dialog> : ouverture, fermeture, clic extérieur, Échap. */

export function openModal(id) {
    const dialog = document.getElementById(id);
    if (!dialog) return null;
    if (typeof dialog.showModal === 'function') {
        dialog.showModal();
    } else {
        dialog.setAttribute('open', '');
    }
    document.body.style.overflow = 'hidden';
    return dialog;
}

export function closeModal(target) {
    const dialog = typeof target === 'string' ? document.getElementById(target) : target;
    if (!dialog) return;
    if (typeof dialog.close === 'function' && dialog.open) {
        dialog.close();
    } else {
        dialog.removeAttribute('open');
    }
    if (!document.querySelector('dialog[open]')) {
        document.body.style.overflow = '';
    }
}

export function initModals() {
    document.addEventListener('click', (event) => {
        const el = event.target.closest('[data-action="close-modal"]');
        if (el) {
            closeModal(el.closest('dialog'));
            return;
        }
        // Clic sur le fond de la modale : fermeture
        if (event.target instanceof HTMLDialogElement && event.target.open) {
            const rect = event.target.getBoundingClientRect();
            const outside = event.clientY < rect.top || event.clientY > rect.bottom
                || event.clientX < rect.left || event.clientX > rect.right;
            if (outside) closeModal(event.target);
        }
    });

    document.addEventListener('close', (event) => {
        if (event.target instanceof HTMLDialogElement && !document.querySelector('dialog[open]')) {
            document.body.style.overflow = '';
        }
    }, true);
}

/** Formulaire de secours : soumission AJAX générique d'un <form> HTML. */
export async function submitForm(form, { method = 'POST', url = form.action, body = null, onSuccess } = {}) {
    const { api } = await import('./api.js');
    const { toast } = await import('./toast.js');
    const formData = body instanceof FormData ? body : new FormData(form);
    // FormData -> objet JSON en conservant les cases à cocher
    const payload = body ?? Object.fromEntries(formData.entries());
    try {
        const result = await api[method.toLowerCase()](url, payload);
        toast.success('Enregistré.');
        onSuccess?.(result);
        return result;
    } catch (error) {
        if (error.status === 422 && error.details) {
            toast.validation(error.details);
        } else {
            toast.error(error.message);
        }
        throw error;
    }
}
