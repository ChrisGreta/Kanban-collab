<?php /** Vue Kanban complète : colonnes, cartes, drag & drop. */ ?>
<section class="boardhead" data-board="<?= (int) $board['id'] ?>" data-board-slug="<?= e($board['slug']) ?>" data-focus-card="<?= (int) $focusCard ?>">
    <div class="boardhead__title">
        <nav class="boardhead__navigation" aria-label="Actions du tableau">
            <details class="board-menu" data-board-menu>
                <summary class="board-menu__title">
                    <h1><?= e($board['title']) ?></h1>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="board-menu__panel">
                    <button type="button" data-action="new-card" data-column="0"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> + Carte</button>
                    <button type="button" data-restricted data-action="new-column"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="7" height="16" rx="1"/><path d="M17 7v10M12 12h10"/></svg> + Colonne</button>
                </div>
            </details>
            <button class="btn btn--ghost boardhead__share" type="button" data-restricted data-action="share">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 10.5 6.8-4M8.6 13.5l6.8 4"/></svg>
                Partager
            </button>
            <details class="board-menu" data-board-menu>
                <summary class="btn btn--ghost">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    Vue <svg class="board-menu__chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="board-menu__panel">
                    <?php if (empty($isJunior)): ?>
                    <a href="<?= url('/calendar?board=' . (int) $board['id']) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/></svg> Calendrier</a>
                    <?php endif; ?>
                    <button type="button" data-action="board-statistics"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v9h9A9 9 0 1 1 12 3Z"/><path d="M15 3.5A9 9 0 0 1 20.5 9H15Z"/></svg> Statistiques</button>
                </div>
            </details>
            <details class="board-menu" data-board-menu>
                <summary class="btn btn--ghost">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4m0-14.2-1.4 1.4M6.3 17.7l-1.4 1.4"/></svg>
                    Gestion <svg class="board-menu__chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="board-menu__panel">
                    <button type="button" data-action="board-members"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M16 5a3 3 0 0 1 0 6M18 14a5 5 0 0 1 3 5v1"/></svg> Membres</button>
                    <button type="button" data-restricted data-action="board-labels"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12 12 20 3 11V4h7l10 8Z"/><circle cx="7.5" cy="8.5" r="1"/></svg> Étiquettes</button>
                    <a data-restricted href="<?= url('/api/boards/' . (int) $board['id'] . '/export') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4M4 17v3h16v-3"/></svg> Export CSV</a>
                </div>
            </details>
        </nav>
        <?php if (!empty($board['description'])): ?>
            <p class="boardhead__desc"><?= e($board['description']) ?></p>
        <?php endif; ?>
        <?php if ((int) $board['is_archived'] === 1): ?>
            <span class="tag tag--muted">Archivé</span>
        <?php endif; ?>
    </div>

    <div class="boardhead__toolbar">
        <div class="filters" data-filters>
            <select data-filter="member" aria-label="Filtrer par membre">
                <option value="">Tous les membres</option>
                <?php foreach ($members as $member): ?>
                    <option value="<?= (int) $member['id'] ?>"><?= e($member['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select data-filter="label" data-restricted aria-label="Filtrer par étiquette">
                <option value="">Toutes les étiquettes</option>
                <?php foreach ($labels as $label): ?>
                    <option value="<?= (int) $label['id'] ?>"><?= e($label['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select data-filter="due" data-restricted aria-label="Filtrer par échéance">
                <option value="">Toutes les échéances</option>
                <option value="overdue">En retard</option>
                <option value="week">Cette semaine</option>
                <option value="month">Ce mois</option>
                <option value="nodate">Sans échéance</option>
            </select>
            <input type="search" data-filter="q" placeholder="Filtrer les cartes…" aria-label="Filtrer par texte">
            <button class="btn btn--ghost btn--sm label-density-toggle" type="button"
                    data-label-density-toggle aria-pressed="false"
                    title="Réduire les étiquettes">
                <span aria-hidden="true">▰▰</span> Étiquettes compactes
            </button>
        </div>

    </div>
</section>

<div class="board" data-board-canvas>
    <?php foreach ($columns as $column): ?>
        <section class="column" data-column-id="<?= (int) $column['id'] ?>" data-position="<?= (int) $column['position'] ?>"
                 style="--column: <?= e($column['color'] ?: '#64748b') ?>">
            <header class="column__head"<?= empty($isJunior) ? ' draggable="true" data-column-handle' : '' ?>>
                <span class="column__grip" data-restricted aria-hidden="true">⠿</span>
                <h2 class="column__title" data-column-title><?= e($column['title']) ?></h2>
                <span class="column__count" data-column-count><?= count($column['cards']) ?></span>
                <button class="iconbtn iconbtn--sm" type="button" data-restricted data-action="column-menu" aria-label="Options de la colonne">⋯</button>
            </header>

            <div class="column__body" data-dropzone>
                <?php foreach ($column['cards'] as $card): ?>
                    <?= \App\Core\View::partial('boards/_card-kanban', ['card' => $card]) ?>
                <?php endforeach; ?>
                <p class="column__empty" data-column-empty<?= $column['cards'] !== [] ? ' hidden' : '' ?>>Déposez une carte ici</p>
            </div>

            <footer class="column__foot">
                <button class="column__add" type="button" data-action="new-card" data-column="<?= (int) $column['id'] ?>">+ Ajouter une carte</button>
            </footer>
        </section>
    <?php endforeach; ?>
</div>

<template id="tpl-card">
    <article class="card" data-card-id="" draggable="true" tabindex="0">
        <h3 class="card__title"><span data-card-title></span><span class="card__emoji" data-card-emoji hidden></span></h3>
        <div class="card__badges">
            <span class="card__due" data-card-due hidden></span>
            <span class="card__badge" data-card-priority hidden></span>
            <span class="card__badge" data-card-comments hidden>💬 <span></span></span>
            <span class="card__badge" data-card-checklist hidden>☑ <span></span></span>
        </div>
        <p class="card__desc" data-card-desc hidden></p>
        <footer class="card__foot">
            <span class="card__assignees" data-card-assignees></span>
            <span class="card__labels" data-card-labels></span>
        </footer>
    </article>
</template>

<template id="tpl-column">
    <section class="column" data-column-id="" data-position="" style="--column: #64748b">
        <header class="column__head"<?= empty($isJunior) ? ' draggable="true" data-column-handle' : '' ?>>
            <span class="column__grip" data-restricted aria-hidden="true">⠿</span>
            <h2 class="column__title" data-column-title></h2>
            <span class="column__count" data-column-count>0</span>
            <button class="iconbtn iconbtn--sm" type="button" data-restricted data-action="column-menu" aria-label="Options de la colonne">⋯</button>
        </header>
        <div class="column__body" data-dropzone>
            <p class="column__empty" data-column-empty>Déposez une carte ici</p>
        </div>
        <footer class="column__foot">
            <button class="column__add" type="button" data-action="new-card" data-column="">+ Ajouter une carte</button>
        </footer>
    </section>
</template>

<dialog class="modal" id="modal-card" aria-labelledby="modal-card-title">
    <form method="dialog" class="modal__form" data-card-form>
        <header class="modal__head">
            <input class="modal__titleinput" type="text" name="title" id="modal-card-title"
                   placeholder="Titre de la carte" required maxlength="180">
            <button class="iconbtn emoji-btn" type="button" data-emoji-btn aria-label="Choisir une émoticône" title="Émoticône">🙂</button>
            <div class="emoji-picker" data-emoji-panel hidden>
                <input type="search" data-emoji-search placeholder="Rechercher une émoticône…" autocomplete="off">
                <div class="emoji-picker__list" data-emoji-list></div>
                <button class="btn btn--sm" type="button" data-emoji-clear>Retirer l'émoticône</button>
            </div>
            <script type="application/json" id="emoji-data"><?= json_encode_safe(\App\Support\Emoji::catalog()) ?></script>
            <button class="iconbtn" type="submit" value="close" formnovalidate aria-label="Fermer">×</button>
        </header>
        <div class="modal__body">
            <div class="card-fields-row">
                <label class="field" data-restricted>
                    <span class="field__label">Date d'échéance</span>
                    <input type="date" name="due_date" data-card-due-input>
                </label>
                <?= \App\Core\View::partial('boards/_priority-select') ?>
                <label class="field">
                    <span class="field__label">Colonne</span>
                    <select name="column_id" data-card-column-select></select>
                </label>
            </div>
            <div class="modal__main">
                <section class="modal__section">
                    <h3>Checklist</h3>
                    <ul class="checklist" data-checklist></ul>
                    <div class="checklist__add">
                        <input type="text" data-checklist-new placeholder="Ajouter une sous-tâche…" maxlength="180">
                        <button class="btn btn--sm" type="button" data-action="add-checklist">Ajouter</button>
                    </div>
                </section>

                <?= \App\Core\View::partial('boards/_description-editor') ?>

            </div>

            <aside class="modal__side">
                <fieldset class="field">
                    <legend class="field__label">Affectée à</legend>
                    <div class="assignee-picker" data-card-assignee-select>
                        <button class="assignee-picker__trigger" type="button" data-assignee-toggle aria-expanded="false">
                            <span data-assignee-summary>Sélectionner des membres</span>
                            <span aria-hidden="true">⌄</span>
                        </button>
                        <div class="assignee-picker__selected" data-assignee-selected></div>
                        <div class="assignee-picker__menu" data-assignee-menu hidden>
                            <input type="search" data-assignee-search placeholder="Rechercher un membre…" autocomplete="off">
                            <div class="assignee-options" data-assignee-options role="listbox" aria-label="Membres affectables" aria-multiselectable="true"></div>
                        </div>
                    </div>
                    <span class="hint">Sélectionnez les membres puis enregistrez.</span>
                </fieldset>
                <div class="field" data-restricted>
                    <span class="field__label">Étiquettes</span>
                    <div class="labelset" data-card-labelset></div>
                </div>
                <label class="switch" data-restricted>
                    <input type="checkbox" name="completed" data-card-completed>
                    <span>Marquer comme terminée</span>
                </label>
                <div class="field" data-restricted>
                    <span class="field__label">Pièces jointes</span>
                    <ul class="attachments" data-attachments></ul>
                    <input type="file" data-attachment-input hidden
                           accept=".pdf,.doc,.docx,.dotx,.odt,.xls,.xlsx,.xltx,.ods,.pptx,.odp,.zip,.jpg,.jpeg,.png,.gif,.webp,image/*">
                    <button class="btn btn--sm" type="button" data-action="add-attachment">+ Ajouter un fichier</button>
                    <span class="hint">Word, Excel, PowerPoint, OpenDocument, PDF, images et ZIP — 20 Mo maximum.</span>
                </div>
                <div class="modal__side-actions" data-restricted>
                    <button class="btn btn--ghost btn--sm" type="button" data-action="duplicate-card">Dupliquer la carte</button>
                    <button class="btn btn--ghost btn--sm" type="button" data-action="archive-card">Archiver la carte</button>
                    <button class="btn btn--danger btn--sm" type="button" data-action="delete-card">Supprimer</button>
                </div>
            </aside>
            <div data-card-tabs data-restricted>
                <?= \App\Core\View::partial('boards/_card-tabs', ['tabsId' => 'contributor']) ?>
                <section class="modal__section tab-panel" id="contributor-comments" role="tabpanel" aria-labelledby="contributor-comments-tab">
                    <ul class="comments" data-comments></ul>
                    <div class="comments__add">
                        <textarea data-comment-new rows="2" placeholder="Écrire un commentaire…"></textarea>
                        <button class="btn btn--sm btn--primary" type="button" data-action="add-comment">Commenter</button>
                    </div>
                </section>
                <section class="modal__section tab-panel" id="contributor-activity" role="tabpanel" aria-labelledby="contributor-activity-tab" hidden>
                    <ul class="activityfeed activityfeed--sm" data-card-activity></ul>
                </section>
            </div>
        </div>
        <footer class="modal__foot">
            <span class="modal__meta" data-card-meta></span>
            <div class="modal__foot-actions">
                <button class="btn btn--ghost" type="submit" value="close" formnovalidate>Fermer</button>
                <button class="btn btn--primary" type="button" data-action="save-card">Enregistrer</button>
            </div>
        </footer>
    </form>
</dialog>

<?= \App\Core\View::partial('boards/_statistics') ?>

<dialog class="modal modal--sm" id="modal-share">
    <header class="modal__head">
        <h2>Partager ce tableau</h2>
        <button class="iconbtn" type="button" data-action="close-modal" aria-label="Fermer">×</button>
    </header>
    <div class="modal__body modal__body--stack">
        <p class="hint">Transmettez ce lien aux contributeurs et aux membres. S'ils ne sont pas connectés, un membre saisit son nom pour accéder à sa vue ; un contributeur se connecte avec son compte.</p>
        <label class="field">
            <span class="field__label">Lien de partage</span>
            <div class="copyrow">
                <input type="text" data-share-url data-share-path="<?= e(url('/boards/' . $board['slug'])) ?>" readonly>
                <button class="btn btn--sm" type="button" data-action="copy-share">Copier</button>
            </div>
        </label>
    </div>
    <footer class="modal__foot">
        <div class="modal__foot-actions">
            <button class="btn btn--primary" type="button" data-action="close-modal">Fermer</button>
        </div>
    </footer>
</dialog>

<dialog class="modal modal--sm" id="modal-members">
    <header class="modal__head">
        <h2>Membres d'équipe</h2>
        <button class="iconbtn" type="button" data-action="close-modal" aria-label="Fermer">×</button>
    </header>
    <div class="modal__body">
        <form class="inlineform" data-member-form>
            <input type="text" name="name" placeholder="Nom du membre (ex. Martin Boby)" required maxlength="120">
            <input type="email" name="email" data-restricted placeholder="Email (facultatif)">
            <button class="btn btn--primary btn--sm" type="submit">Ajouter</button>
        </form>
        <p class="hint">Les initiales sont affichées par défaut. Chaque membre peut ajouter un avatar depuis son lien personnel.</p>
        <p class="hint" data-restricted>Chaque membre dispose d’un lien personnel : créez-le, partagez-le ou envoyez-le par email, puis révoquez-le si nécessaire. Supprimer retire le membre du tableau.</p>
        <ul class="memberlist" data-member-list></ul>
        <div class="field member-view-link" data-restricted data-member-view-link-container hidden>
            <label class="field__label" for="member-view-link">Lien d'accès du membre</label>
            <div class="copyrow">
                <input type="text" id="member-view-link" data-member-view-link readonly>
                <button class="btn btn--sm" type="button" data-action="copy-member-view-link">Copier</button>
            </div>
            <p class="hint">Toute personne possédant ce lien et connaissant le nom du membre peut consulter le tableau et modifier ses cartes affectées.</p>
        </div>
    </div>
</dialog>

<dialog class="modal modal--sm" id="modal-labels">
    <header class="modal__head">
        <h2>Étiquettes du tableau</h2>
        <button class="iconbtn" type="button" data-action="close-modal" aria-label="Fermer">×</button>
    </header>
    <div class="modal__body">
        <form class="inlineform" data-label-form>
            <input type="text" name="name" placeholder="Nom de l'étiquette" required maxlength="60">
            <input type="color" name="color" value="#2563eb" aria-label="Couleur">
            <button class="btn btn--primary btn--sm" type="submit">Créer</button>
        </form>
        <ul class="labellist" data-label-list></ul>
    </div>
</dialog>

<dialog class="modal modal--sm" id="modal-column">
    <header class="modal__head">
        <h2 data-column-modal-title>Nouvelle colonne</h2>
        <button class="iconbtn" type="button" data-action="close-modal" aria-label="Fermer">×</button>
    </header>
    <form class="modal__body modal__body--stack" data-column-form method="dialog">
        <label class="field">
            <span class="field__label">Nom</span>
            <input type="text" name="title" required maxlength="80" placeholder="En cours">
        </label>
        <label class="field">
            <span class="field__label">Couleur</span>
            <input type="color" name="color" value="#64748b">
        </label>
        <label class="field">
            <span class="field__label">Limite WIP (facultative)</span>
            <input type="number" name="wip_limit" min="0" max="999" placeholder="0 = illimité">
        </label>
        <footer class="modal__foot">
            <div class="modal__foot-actions">
                <button class="btn btn--danger btn--sm" type="button" data-action="delete-column" hidden>Supprimer</button>
                <span class="spacer"></span>
                <button class="btn btn--primary" type="submit">Enregistrer</button>
            </div>
        </footer>
    </form>
</dialog>
