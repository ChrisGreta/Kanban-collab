/**
 * Drag & Drop natif (HTML5) sans bibliothèque externe.
 *
 * Deux usages :
 *  - cartes : déplacement entre colonnes avec indicateur d'insertion ;
 *  - colonnes : réorganisation horizontale du plateau.
 *
 * Le module publie des événements personnalisés sur document :
 *   kanban:card-moved     { cardId, columnId, position }
 *   kanban:columns-moved  { order: number[] }
 */

const DRAG_TYPE = 'application/x-kanban';

export class DragBoard {
    constructor(root) {
        this.root = root;
        this.dragKind = null;   // 'card' | 'column'
        this.dragNode = null;
        this.placeholder = document.createElement('div');
        this.placeholder.className = 'card is-ghost';
        this.placeholder.style.pointerEvents = 'none';
        this.bind();
    }

    bind() {
        this.root.addEventListener('dragstart', (event) => this.onDragStart(event));
        this.root.addEventListener('dragover', (event) => this.onDragOver(event));
        this.root.addEventListener('dragleave', (event) => this.onDragLeave(event));
        this.root.addEventListener('drop', (event) => this.onDrop(event));
        this.root.addEventListener('dragend', () => this.onDragEnd());
        // Accessibilité clavier : Alt + flèches pour déplacer une carte
        this.root.addEventListener('keydown', (event) => this.onKeyDown(event));
    }

    // ----------------------------------------------------------------
    // Cartes
    // ----------------------------------------------------------------
    onDragStart(event) {
        const card = event.target.closest('.card');
        const columnHead = event.target.closest('[data-column-handle]');

        if (card && !columnHead) {
            this.dragKind = 'card';
            this.dragNode = card;
            card.classList.add('is-dragging');
        } else if (columnHead) {
            this.dragKind = 'column';
            this.dragNode = columnHead.closest('.column');
            this.dragNode?.classList.add('is-dragging');
        } else {
            return;
        }

        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData(DRAG_TYPE, String(this.dragNode.dataset.cardId || this.dragNode.dataset.columnId || ''));
        event.dataTransfer.setData('text/plain', '');
    }

    onDragOver(event) {
        if (!this.dragKind) return;

        if (this.dragKind === 'card') {
            const zone = event.target.closest('[data-dropzone]');
            if (!zone) return;
            event.preventDefault();
            event.dataTransfer.dropEffect = 'move';

            const siblings = [...zone.querySelectorAll('.card:not(.is-dragging):not(.is-ghost)')];
            const after = siblings.find((sibling) => {
                const rect = sibling.getBoundingClientRect();
                return event.clientY < rect.top + rect.height / 2;
            });

            if (after) {
                zone.insertBefore(this.placeholder, after);
            } else {
                zone.appendChild(this.placeholder);
            }
            this.placeholder.dataset.targetColumn = zone.closest('.column')?.dataset.columnId || '';
            return;
        }

        // Colonnes : on n'échange que l'ordre visuel
        const column = event.target.closest('.column');
        if (!column || column === this.dragNode) return;
        event.preventDefault();

        const rect = column.getBoundingClientRect();
        const after = event.clientX > rect.left + rect.width / 2;
        this.root.insertBefore(this.dragNode, after ? column.nextSibling : column);
    }

    onDragLeave(event) {
        const zone = event.target.closest('[data-dropzone]');
        if (zone && !zone.contains(event.relatedTarget)) {
            zone.classList.remove('is-over');
        }
    }

    onDrop(event) {
        if (!this.dragKind) return;
        event.preventDefault();

        if (this.dragKind === 'column') {
            const order = [...this.root.querySelectorAll('.column')]
                .map((column) => Number(column.dataset.columnId));
            document.dispatchEvent(new CustomEvent('kanban:columns-moved', { detail: { order } }));
            return;
        }

        const zone = event.target.closest('[data-dropzone]') || this.placeholder.parentElement;
        if (!zone) return;

        const columnId = Number(zone.closest('.column')?.dataset.columnId || 0);
        const cards = [...zone.querySelectorAll('.card:not(.is-ghost)')];
        let position = cards.indexOf(this.placeholder);
        if (position < 0) position = cards.length;

        document.dispatchEvent(new CustomEvent('kanban:card-moved', {
            detail: {
                cardId: Number(this.dragNode.dataset.cardId || 0),
                columnId,
                position,
                node: this.dragNode,
                zone,
            },
        }));
    }

    onDragEnd() {
        this.dragNode?.classList.remove('is-dragging');
        this.root.querySelectorAll('.column').forEach((column) => column.classList.remove('is-over'));
        this.root.querySelectorAll('[data-dropzone]').forEach((zone) => zone.classList.remove('is-over'));
        this.placeholder.remove();
        this.dragKind = null;
        this.dragNode = null;
    }

    /** Alt + flèche gauche/droite : déplace la carte au clavier. */
    onKeyDown(event) {
        if (!event.altKey) return;
        const card = event.target.closest('.card');
        if (!card) return;

        const directions = { ArrowLeft: -1, ArrowRight: 1 };
        if (!(event.key in directions)) return;
        event.preventDefault();

        const columns = [...this.root.querySelectorAll('.column')];
        const currentColumn = card.closest('.column');
        const index = columns.indexOf(currentColumn) + directions[event.key];
        if (index < 0 || index >= columns.length) return;

        const zone = columns[index].querySelector('[data-dropzone]');
        const position = [...zone.querySelectorAll('.card')].length;
        document.dispatchEvent(new CustomEvent('kanban:card-moved', {
            detail: {
                cardId: Number(card.dataset.cardId || 0),
                columnId: Number(columns[index].dataset.columnId),
                position,
                node: card,
                zone,
            },
        }));
    }
}

/** Déplace le nœud DOM d'une carte à sa nouvelle place (retour visuel immédiat). */
export function relocateCard({ node, zone, position }) {
    if (!node || !zone) return;
    const cards = [...zone.querySelectorAll('.card:not(.is-ghost)')].filter((card) => card !== node);
    const reference = cards[position] || null;
    zone.insertBefore(node, reference);
    zone.querySelector('[data-column-empty]')?.setAttribute('hidden', '');
}
