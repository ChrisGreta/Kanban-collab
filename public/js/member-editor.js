import { initRichEditor } from './core/rich-editor.js';
import { initModals, openModal, closeModal } from './core/modal.js';
import { initEmojiPicker } from './core/emoji-picker.js';
import { initCardTabs } from './core/card-tabs.js';
import { initLabelDensity } from './core/label-density.js';

document.querySelectorAll('[data-rich-editor]').forEach(initRichEditor);
initModals();
initCardTabs();
initLabelDensity();
const requestedCard = document.getElementById(location.hash.slice(1));
if (requestedCard?.matches('dialog[id^="member-card-"]')) openModal(requestedCard.id);
document.addEventListener('click', (event) => {
    if (event.target.closest('dialog')) return;
    if (event.target.closest('a, button, input, select, textarea')) return;
    const card = event.target.closest('[data-member-card]');
    if (card) openModal(`member-card-${card.dataset.cardId}`);
});
document.addEventListener('keydown', (event) => {
    const card = event.target.closest('[data-member-card]');
    if (card && (event.key === 'Enter' || event.key === ' ')) {
        event.preventDefault();
        openModal(`member-card-${card.dataset.cardId}`);
    }
});
document.querySelector('[data-member-statistics]')?.addEventListener('click', async () => {
    const dialog = document.getElementById('modal-board-statistics');
    try {
        const { showBoardStatistics } = await import(dialog.dataset.statisticsModule);
        await showBoardStatistics(() => JSON.parse(document.getElementById('member-statistics-data').textContent));
    } catch (error) {
        if (!dialog.open) openModal(dialog.id);
        dialog.querySelector('[data-statistics-status]').textContent = `Statistiques indisponibles : ${error.message}`;
        dialog.querySelector('[data-statistics-content]').hidden = true;
    }
});

const filters = document.querySelector('[data-member-filters]');
const board = document.querySelector('[data-member-board]');
const applyFilters = () => {
    const member = filters.querySelector('[data-filter="member"]').value;
    const label = filters.querySelector('[data-filter="label"]').value;
    const due = filters.querySelector('[data-filter="due"]').value;
    const query = filters.querySelector('[data-filter="q"]').value.trim().toLocaleLowerCase();
    board.querySelectorAll('.column').forEach((column) => {
        let visible = 0;
        column.querySelectorAll('[data-member-card]').forEach((card) => {
            const days = card.dataset.dueDays === '' ? null : Number(card.dataset.dueDays);
            const matches = (!member || card.dataset.members.split(',').includes(member))
                && (!label || card.dataset.labels.split(',').includes(label))
                && (due !== 'overdue' || card.dataset.dueStatus === 'late')
                && (due !== 'week' || (days !== null && days >= 0 && days <= 7))
                && (due !== 'month' || (days !== null && days >= 0 && days <= 30))
                && (due !== 'nodate' || !card.dataset.dueDate)
                && (!query || card.textContent.toLocaleLowerCase().includes(query));
            card.hidden = !matches;
            if (matches) visible++;
        });
        column.querySelector('[data-member-count]').textContent = String(visible);
    });
};
filters.addEventListener('input', applyFilters);
filters.addEventListener('change', applyFilters);

function prepareMemberDialog(dialog) {
    dialog.querySelectorAll('[data-checklist-save]').forEach((button) => { button.hidden = true; });
    dialog.querySelectorAll('[data-member-attachment-input]').forEach((input) => { input.hidden = true; });
    dialog.querySelectorAll('[data-member-attachment-button]').forEach((button) => { button.type = 'button'; });
}

function renderMemberAssigneePicker(picker) {
    const selected = [...picker.querySelectorAll('[data-member-assignee-option][aria-selected="true"]')];
    picker.querySelector('[data-member-assignee-selected]').replaceChildren(...selected.map((option) => {
        const chip = document.createElement('span');
        chip.className = 'assignee-chip';
        chip.append(document.createTextNode(option.querySelector('.assignee-option__name').textContent));
        if (!option.disabled) {
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.dataset.memberAssigneeRemove = option.dataset.memberId;
            remove.setAttribute('aria-label', `Retirer ${option.querySelector('.assignee-option__name').textContent}`);
            remove.textContent = '×';
            chip.append(remove);
        }
        return chip;
    }));

    const count = selected.length;
    picker.querySelector('[data-member-assignee-summary]').textContent =
        `${count} membre${count > 1 ? 's' : ''} affecté${count > 1 ? 's' : ''}`;
    picker.querySelector('[data-member-assignee-inputs]').replaceChildren(...selected.map((option) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'assigned_member_ids[]';
        input.value = option.dataset.memberId;
        input.setAttribute('form', picker.dataset.formId);
        return input;
    }));
}

document.addEventListener('click', (event) => {
    const activePicker = event.target.closest('[data-member-assignee-picker]');
    document.querySelectorAll('[data-member-assignee-picker]').forEach((picker) => {
        if (picker === activePicker) return;
        picker.querySelector('[data-member-assignee-menu]').hidden = true;
        picker.querySelector('[data-member-assignee-toggle]').setAttribute('aria-expanded', 'false');
    });
    if (!activePicker) return;

    const toggle = event.target.closest('[data-member-assignee-toggle]');
    if (toggle) {
        const menu = activePicker.querySelector('[data-member-assignee-menu]');
        menu.hidden = !menu.hidden;
        toggle.setAttribute('aria-expanded', String(!menu.hidden));
        if (!menu.hidden) activePicker.querySelector('[data-member-assignee-search]').focus();
        return;
    }

    const remove = event.target.closest('[data-member-assignee-remove]');
    if (remove) {
        const option = activePicker.querySelector(`[data-member-assignee-option][data-member-id="${Number(remove.dataset.memberAssigneeRemove)}"]`);
        option?.setAttribute('aria-selected', 'false');
        renderMemberAssigneePicker(activePicker);
        return;
    }

    const option = event.target.closest('[data-member-assignee-option]');
    if (option && !option.disabled) {
        option.setAttribute('aria-selected', String(option.getAttribute('aria-selected') !== 'true'));
        renderMemberAssigneePicker(activePicker);
    }
});

document.addEventListener('input', (event) => {
    const search = event.target.closest('[data-member-assignee-search]');
    if (!search) return;
    const query = search.value.trim().toLocaleLowerCase('fr-FR');
    search.closest('[data-member-assignee-picker]').querySelectorAll('[data-member-assignee-option]').forEach((option) => {
        option.hidden = !option.textContent.toLocaleLowerCase('fr-FR').includes(query);
    });
});

document.querySelectorAll('dialog[id^="member-card-"]').forEach((dialog) => {
    prepareMemberDialog(dialog);
    dialog.querySelectorAll('[data-member-assignee-picker]').forEach(renderMemberAssigneePicker);
    initEmojiPicker(dialog, (value) => {
        const form = dialog.querySelector('form[id^="member-card-form-"]');
        form.elements.emoji.value = value;
        dialog.querySelector('[data-emoji-btn]').textContent = value || '🙂';
        form.requestSubmit();
    });
});

const pending = new WeakMap();
document.addEventListener('submit', (event) => {
    const form = event.target;
    const dialog = form.closest('dialog[id^="member-card-"]');
    if (!dialog) return;
    event.preventDefault();
    const submitter = event.submitter;
    if (submitter?.value === 'attachment_delete' && !confirm('Supprimer cette pièce jointe ?')) return;
    const data = new FormData(form, submitter || undefined);
    const action = data.get('action');
    const status = dialog.querySelector('[data-member-status]');
    const previous = pending.get(dialog) || Promise.resolve();
    const next = previous.then(async () => {
        status.textContent = 'Enregistrement…';
        const response = await fetch(form.getAttribute('action') || location.href, { method: 'POST', body: data, credentials: 'same-origin' });
        if (!response.ok) throw new Error(`Enregistrement impossible (HTTP ${response.status}).`);
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const error = page.querySelector('.alert--error');
        if (error) throw new Error(error.textContent.trim());
        const updatedDialog = page.getElementById(dialog.id);
        const cardId = data.get('card_id');
        const updatedCard = page.querySelector(`[data-member-card][data-card-id="${cardId}"]`);
        const currentCard = board.querySelector(`[data-member-card][data-card-id="${cardId}"]`);
        if (!updatedDialog || !updatedCard || !currentCard) {
            throw new Error('La carte ou votre session n’est plus disponible. Rechargez la page.');
        }
        const statistics = page.getElementById('member-statistics-data');
        if (!statistics) throw new Error('Les statistiques du tableau sont indisponibles.');
        document.getElementById('member-statistics-data').textContent = statistics.textContent;
        const newColumnId = updatedCard.closest('[data-column-id]').dataset.columnId;
        const zone = board.querySelector(`[data-column-id="${newColumnId}"] [data-member-dropzone]`);
        if (currentCard.closest('[data-column-id]').dataset.columnId === newColumnId) {
            currentCard.replaceWith(updatedCard);
        } else {
            currentCard.remove();
            zone.appendChild(updatedCard);
        }
        applyFilters();
        if (action === 'save_card' && !updatedDialog.querySelector('form[id^="member-card-form-"]')) {
            closeModal(dialog);
            dialog.replaceWith(updatedDialog);
            openModal(updatedDialog.id);
            return;
        }
        const section = action.startsWith('checklist_') ? 'checklist'
            : action.startsWith('comment') ? 'comments'
                : action.startsWith('attachment_') ? 'attachments' : '';
        if (section) {
            const currentSection = dialog.querySelector(`[data-member-section="${section}"]`);
            const updatedSection = updatedDialog.querySelector(`[data-member-section="${section}"]`);
            updatedSection.hidden = currentSection.hidden;
            currentSection.replaceWith(updatedSection);
            prepareMemberDialog(dialog);
        }
        const currentActivity = dialog.querySelector('[data-member-section="activity"]');
        const updatedActivity = updatedDialog.querySelector('[data-member-section="activity"]');
        updatedActivity.hidden = currentActivity.hidden;
        currentActivity.replaceWith(updatedActivity);
        status.textContent = 'Enregistré.';
    }).catch((error) => {
        status.textContent = error.message || 'Enregistrement impossible.';
    });
    pending.set(dialog, next);
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-member-attachment-button]');
    if (button) button.form.querySelector('[data-member-attachment-input]').click();
});
document.addEventListener('change', (event) => {
    const input = event.target;
    const dialog = input.closest('dialog[id^="member-card-"]');
    if (!dialog) return;
    if (input.matches('[data-member-checklist-toggle]')) {
        input.form.requestSubmit(input.form.querySelector('[data-checklist-save]'));
    } else if (input.matches('[data-member-attachment-input]') && input.files.length) {
        input.form.requestSubmit();
    } else if (input.matches('[name="due_date"], [name="priority"], [name="column_id"], [name="completed"], [name="label_ids[]"]')) {
        input.closest('.member-label')?.classList.toggle('is-on', input.checked);
        input.form.requestSubmit();
    }
});
document.addEventListener('keydown', (event) => {
    const dialog = event.target.closest('dialog[id^="member-card-"]');
    if (!dialog) return;
    const panel = dialog.querySelector('[data-emoji-panel]');
    if (event.key === 'Escape' && panel && !panel.hidden) {
        event.preventDefault();
        panel.hidden = true;
    } else if (event.key === 'Enter' && !event.isComposing && event.target.matches('.modal__titleinput, [name="due_date"]')) {
        event.preventDefault();
        event.target.form.requestSubmit();
    }
});

let dragged = null;
board.addEventListener('dragstart', (event) => {
    const card = event.target.closest('[data-member-card][draggable="true"]');
    if (!card) return;
    dragged = card;
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', card.dataset.cardId);
});
board.addEventListener('dragend', () => { dragged = null; });
board.addEventListener('dragover', (event) => {
    if (dragged && event.target.closest('[data-member-dropzone]')) {
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
    }
});
board.addEventListener('drop', (event) => {
    const zone = event.target.closest('[data-member-dropzone]');
    if (!dragged || !zone) return;
    event.preventDefault();
    const cards = [...zone.querySelectorAll('[data-member-card]')].filter((card) => card !== dragged);
    const target = event.target.closest('[data-member-card]');
    let position = cards.length;
    if (target && target !== dragged) {
        position = cards.indexOf(target);
        if (event.clientY > target.getBoundingClientRect().top + target.offsetHeight / 2) position++;
    }
    const form = document.getElementById('member-move-form');
    form.elements.card_id.value = dragged.dataset.cardId;
    form.elements.column_id.value = zone.closest('[data-column-id]').dataset.columnId;
    form.elements.position.value = String(position);
    form.requestSubmit();
});
