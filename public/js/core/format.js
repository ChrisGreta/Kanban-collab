/** Formatage et échappement partagés par les modules de page. */

export function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export function escapeAttr(value) {
    return escapeHtml(value).replace(/`/g, '&#96;');
}

/** Initiales d'un nom : « Martin Boby » => « MB ». */
export function initials(name) {
    const parts = String(name || '').trim().split(/[\s\-_']+/).filter(Boolean);
    if (parts.length === 0) return '?';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

/** Couleur déterministe dérivée du nom (identique au calcul serveur). */
const PALETTE = ['#2563eb', '#7c3aed', '#db2777', '#dc2626', '#ea580c',
    '#ca8a04', '#16a34a', '#0d9488', '#0891b2', '#4f46e5',
    '#9333ea', '#c026d3', '#e11d48', '#65a30d', '#0284c7'];

export function colorFor(name) {
    const key = String(name || '').toLowerCase().trim();
    if (!key) return PALETTE[0];
    let hash = 0;
    for (let i = 0; i < key.length; i += 1) {
        hash = (hash * 31 + key.charCodeAt(i)) >>> 0;
    }
    return PALETTE[hash % PALETTE.length];
}

export function formatDate(value, withYear = false) {
    if (!value) return '';
    const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);
    if (Number.isNaN(date.getTime())) return '';
    return date.toLocaleDateString('fr-FR', withYear
        ? { day: '2-digit', month: '2-digit', year: 'numeric' }
        : { day: '2-digit', month: '2-digit' });
}

export function relativeTime(value) {
    if (!value) return '';
    const date = new Date(String(value).replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return '';
    const seconds = Math.round((Date.now() - date.getTime()) / 1000);
    if (seconds < 60) return "à l'instant";
    if (seconds < 3600) return `il y a ${Math.floor(seconds / 60)} min`;
    if (seconds < 86400) return `il y a ${Math.floor(seconds / 3600)} h`;
    if (seconds < 172800) return 'hier';
    if (seconds < 2592000) return `il y a ${Math.floor(seconds / 86400)} jours`;
    return date.toLocaleDateString('fr-FR');
}

/** Chevauchement du focus dans les formulaires (défilement doux). */
export function focusFirst(container) {
    const target = container?.querySelector('input, select, textarea, button:not([disabled])');
    target?.focus();
}

export function debounce(fn, wait = 250) {
    let timer = null;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), wait);
    };
}
