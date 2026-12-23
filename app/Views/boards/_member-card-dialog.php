<?php
$cardId = (int) $card['id'];
$assignedIds = array_column($card['assignees'], 'id');
$canEdit = in_array((int) $board['member_id'], $assignedIds, true);
$formId = 'member-card-form-' . $cardId;
?>
<dialog class="modal" id="member-card-<?= $cardId ?>" aria-labelledby="member-card-title-<?= $cardId ?>">
    <input type="hidden" form="<?= e($formId) ?>" name="revision" value="<?= (int) ($card['revision'] ?? 1) ?>">
    <?php if ($canEdit): ?>
        <form id="<?= e($formId) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="card_id" value="<?= $cardId ?>">
            <input type="hidden" name="action" value="save_card">
        </form>
    <?php endif; ?>
    <header class="modal__head">
        <?php if ($canEdit): ?>
            <input class="modal__titleinput" id="member-card-title-<?= $cardId ?>" form="<?= e($formId) ?>" name="title" value="<?= e($card['title']) ?>" maxlength="180" required aria-label="Titre de la carte">
            <input type="hidden" form="<?= e($formId) ?>" name="emoji" value="<?= e($card['emoji'] ?? '') ?>">
            <button class="iconbtn emoji-btn" type="button" data-emoji-btn aria-label="Choisir une émoticône" title="Émoticône"><?= e($card['emoji'] ?: '🙂') ?></button>
            <div class="emoji-picker" data-emoji-panel hidden>
                <input type="search" data-emoji-search placeholder="Rechercher une émoticône…" autocomplete="off">
                <div class="emoji-picker__list" data-emoji-list></div>
                <button class="btn btn--sm" type="button" data-emoji-clear>Retirer l'émoticône</button>
            </div>
        <?php else: ?>
            <h2 id="member-card-title-<?= $cardId ?>"><?= e($card['title']) ?> <?= e($card['emoji'] ?? '') ?></h2>
        <?php endif; ?>
        <button class="iconbtn" type="button" data-action="close-modal" aria-label="Fermer">×</button>
    </header>
    <div class="modal__body">
        <div class="card-fields-row">
            <?php if ($canEdit): ?>
                <label class="field"><span class="field__label">Date d'échéance</span>
                    <input form="<?= e($formId) ?>" type="date" name="due_date" value="<?= e($card['due_date'] ?? '') ?>">
                </label>
                <label class="field"><span class="field__label">Priorité</span>
                    <select form="<?= e($formId) ?>" name="priority">
                        <option value="">Aucune</option>
                        <?php foreach (\App\Models\Card::PRIORITIES as $value => $title): ?>
                            <option value="<?= e($value) ?>"<?= $card['priority'] === $value ? ' selected' : '' ?>><?= e($title) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field"><span class="field__label">Colonne</span>
                    <select form="<?= e($formId) ?>" name="column_id">
                        <?php foreach ($columns as $option): ?>
                            <option value="<?= (int) $option['id'] ?>"<?= (int) $option['id'] === (int) $card['column_id'] ? ' selected' : '' ?>><?= e($option['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php else: ?>
                <div class="field"><span class="field__label">Date d'échéance</span><span><?= !empty($card['due_date']) ? e(format_date($card['due_date'], 'd/m/Y')) : 'Aucune' ?></span></div>
                <div class="field"><span class="field__label">Priorité</span><span><?= $card['priority'] !== null ? e(\App\Models\Card::PRIORITIES[$card['priority']]) : 'Aucune' ?></span></div>
                <div class="field"><span class="field__label">Colonne</span><span><?= e($column['title']) ?></span></div>
            <?php endif; ?>
        </div>
        <div class="modal__main">
            <section class="modal__section" data-member-section="checklist">
                <h3>Checklist</h3>
                <?php if ($card['checklist'] === []): ?>
                    <p class="hint">Aucune sous-tâche.</p>
                <?php else: ?>
                    <div class="progressline"><span style="width:<?= (int) round($card['checklist_done'] / $card['checklist_total'] * 100) ?>%"></span></div>
                    <p class="hint"><?= (int) $card['checklist_done'] ?>/<?= (int) $card['checklist_total'] ?> terminée(s)</p>
                <?php endif; ?>
                <ul class="checklist">
                    <?php foreach ($card['checklist'] as $item): ?>
                        <li class="checklist__item<?= !empty($item['is_done']) ? ' is-done' : '' ?>">
                            <?php if ($canEdit): ?>
                                <form method="post" class="member-checklist-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="card_id" value="<?= $cardId ?>">
                                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                    <input type="hidden" name="content" value="<?= e($item['content']) ?>">
                                    <input type="checkbox" name="is_done" value="1"<?= !empty($item['is_done']) ? ' checked' : '' ?> data-member-checklist-toggle aria-label="Terminer la sous-tâche">
                                    <span><?= e($item['content']) ?></span>
                                    <button class="iconbtn iconbtn--sm" type="submit" name="action" value="checklist_delete" aria-label="Supprimer">×</button>
                                    <button type="submit" name="action" value="checklist_save" data-checklist-save>Enregistrer</button>
                                </form>
                            <?php else: ?>
                                <span><?= !empty($item['is_done']) ? '✓' : '○' ?> <?= e($item['content']) ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($canEdit): ?>
                    <form method="post" class="checklist__add">
                        <?= csrf_field() ?>
                        <input type="hidden" name="card_id" value="<?= $cardId ?>">
                        <input type="hidden" name="action" value="checklist_add">
                        <input type="text" name="content" required maxlength="180" placeholder="Nouvelle sous-tâche" aria-label="Nouvelle sous-tâche">
                        <button class="btn btn--sm" type="submit">Ajouter</button>
                    </form>
                <?php endif; ?>
            </section>
            <section class="modal__section">
                <?php if ($canEdit): ?>
                    <?= \App\Core\View::partial('boards/_description-editor', ['memberEditor' => true, 'description' => $card['description'], 'formId' => $formId]) ?>
                <?php else: ?>
                    <h3>Description</h3>
                    <div class="rich-content"><?= !empty($card['description']) ? \App\Support\Sanitizer::rich((string) $card['description']) : 'Aucune description.' ?></div>
                <?php endif; ?>
            </section>
        </div>
        <aside class="modal__side">
            <?php if ($canEdit): ?>
                <fieldset class="field">
                    <legend class="field__label">Affectée à</legend>
                    <?php $selectedAssigneeIds = array_unique(array_merge($assignedIds, [(int) $board['member_id']])); ?>
                    <div class="assignee-picker" data-member-assignee-picker data-form-id="<?= e($formId) ?>">
                        <button class="assignee-picker__trigger" type="button" data-member-assignee-toggle aria-expanded="false">
                            <span data-member-assignee-summary><?= count($selectedAssigneeIds) ?> membre<?= count($selectedAssigneeIds) > 1 ? 's' : '' ?> affecté<?= count($selectedAssigneeIds) > 1 ? 's' : '' ?></span>
                            <span aria-hidden="true">⌄</span>
                        </button>
                        <div class="assignee-picker__selected" data-member-assignee-selected></div>
                        <div class="assignee-picker__menu" data-member-assignee-menu hidden>
                            <input type="search" data-member-assignee-search placeholder="Rechercher un membre…" autocomplete="off">
                            <div class="assignee-options" data-member-assignee-options role="listbox" aria-label="Membres affectables" aria-multiselectable="true">
                                <?php foreach ($members as $member): ?>
                                    <?php $isSelf = (int) $member['id'] === (int) $board['member_id']; ?>
                                    <?php $selected = $isSelf || in_array((int) $member['id'], $assignedIds, true); ?>
                                    <button class="assignee-option" type="button" role="option" aria-selected="<?= $selected ? 'true' : 'false' ?>"
                                            data-member-assignee-option data-member-id="<?= (int) $member['id'] ?>"<?= $isSelf ? ' disabled' : '' ?>>
                                        <span class="assignee-option__name"><?= e($member['name']) ?></span>
                                        <span class="assignee-option__check" aria-hidden="true">✓</span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div data-member-assignee-inputs>
                            <?php foreach ($members as $member): ?>
                                <?php if (in_array((int) $member['id'], $selectedAssigneeIds, true)): ?>
                                    <input form="<?= e($formId) ?>" type="hidden" name="assigned_member_ids[]" value="<?= (int) $member['id'] ?>">
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <span class="hint">Vous ne pouvez pas retirer votre propre affectation.</span>
                </fieldset>
                <fieldset class="field"><legend class="field__label">Étiquettes</legend><div class="labelset">
                    <?php foreach ($labels as $label): ?>
                        <?php $selected = in_array((int) $label['id'], array_column($card['labels'], 'id'), true); ?>
                        <label class="chip member-label<?= $selected ? ' is-on' : '' ?>" style="--chip: <?= e($label['color']) ?>">
                            <input form="<?= e($formId) ?>" type="checkbox" name="label_ids[]" value="<?= (int) $label['id'] ?>"<?= $selected ? ' checked' : '' ?>> <?= e($label['name']) ?>
                        </label>
                    <?php endforeach; ?>
                </div></fieldset>
                <label class="switch"><input form="<?= e($formId) ?>" type="checkbox" name="completed" value="1"<?= $card['completed_at'] !== null ? ' checked' : '' ?>> Marquer comme terminée</label>
            <?php else: ?>
                <span class="tag tag--muted">Lecture seule</span>
                <div class="field"><span class="field__label">Affectée à</span><span><?= e(implode(', ', array_column($card['assignees'], 'name')) ?: 'Personne') ?></span></div>
                <div class="field"><span class="field__label">Étiquettes</span>
                    <?php foreach ($card['labels'] as $label): ?><span class="chip" style="--chip: <?= e($label['color']) ?>"><?= e($label['name']) ?></span><?php endforeach; ?>
                    <?php if ($card['labels'] === []): ?><span>Aucune</span><?php endif; ?>
                </div>
                <div class="field"><span class="field__label">État</span><span><?= $card['completed_at'] !== null ? 'Terminée' : 'En cours' ?></span></div>
            <?php endif; ?>
            <div class="field" data-member-section="attachments">
                <span class="field__label">Pièces jointes</span>
                <?php if ($card['attachments'] === []): ?><span class="hint">Aucune pièce jointe.</span><?php endif; ?>
                <?php foreach ($card['attachments'] as $file): ?>
                    <div class="attachment">
                        <?php if ($file['is_image']): ?><img class="attachment__thumb" src="<?= e($file['url']) ?>" alt="" loading="lazy"><?php else: ?><span class="attachment__icon" aria-hidden="true">📎</span><?php endif; ?>
                        <a class="attachment__name" href="<?= e($file['url']) ?>" target="_blank" rel="noopener" download="<?= e($file['original_name']) ?>"><?= e($file['original_name']) ?></a>
                        <span class="hint"><?= e(number_format((int) $file['size_bytes'] / 1024, 0, ',', ' ')) ?> Ko</span>
                        <?php if ($canEdit && (int) ($file['member_author_id'] ?? 0) === (int) $board['member_id']): ?>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="card_id" value="<?= $cardId ?>">
                                <input type="hidden" name="attachment_id" value="<?= (int) $file['id'] ?>">
                                <button class="comment__del" type="submit" name="action" value="attachment_delete" aria-label="Supprimer ma pièce jointe">×</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if ($canEdit && $attachmentsEnabled): ?>
                    <form method="post" enctype="multipart/form-data" class="stack">
                        <?= csrf_field() ?>
                        <input type="hidden" name="card_id" value="<?= $cardId ?>">
                        <input type="hidden" name="action" value="attachment_add">
                        <input type="file" name="file" required data-member-attachment-input accept=".pdf,.doc,.docx,.dotx,.odt,.xls,.xlsx,.xltx,.ods,.pptx,.odp,.zip,.jpg,.jpeg,.png,.gif,.webp">
                        <button class="btn btn--sm" type="submit" data-member-attachment-button>+ Ajouter un fichier</button>
                        <span class="hint">Word, Excel, PowerPoint, OpenDocument, PDF, images et ZIP — 20 Mo maximum.</span>
                    </form>
                <?php endif; ?>
            </div>
        </aside>
        <?= \App\Core\View::partial('boards/_member-card-tabs', ['card' => $card, 'cardId' => $cardId, 'canEdit' => $canEdit, 'board' => $board]) ?>
    </div>
    <footer class="modal__foot">
        <span class="modal__meta" data-member-status role="status" aria-live="polite"></span>
        <div class="modal__foot-actions">
            <button class="btn btn--ghost" type="button" data-action="close-modal">Fermer</button>
            <?php if ($canEdit): ?><button class="btn btn--primary" type="submit" form="<?= e($formId) ?>">Enregistrer</button><?php endif; ?>
        </div>
    </footer>
</dialog>
