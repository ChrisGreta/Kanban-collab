<?php /** Administration des tableaux (renommage, archivage, suppression). */ ?>
<?= \App\Core\View::partial('admin/_tabs', ['tab' => 'boards']) ?>
<section class="panel">
    <header class="panel__head">
        <h2>Tous les tableaux</h2>
        <p class="panel__sub">Archiver conserve le tableau consultable ; supprimer est définitif.</p>
    </header>
    <div class="users-table-wrap">
    <table class="table users-table">
        <thead><tr><th>Titre</th><th>Dossier</th><th>Cartes</th><th>Propriétaire</th><th>État</th><th></th></tr></thead>
        <tbody>
            <?php foreach ($boards as $board): ?>
                <?php $archived = !empty($board['is_archived']); ?>
                <tr data-board-id="<?= (int) $board['id'] ?>"
                    data-description="<?= e((string) ($board['description'] ?? '')) ?>"
                    data-color="<?= e((string) ($board['color'] ?? '#2563eb')) ?>">
                    <td>
                        <a data-board-display href="<?= url('/boards/' . $board['slug']) ?>"><?= e($board['title']) ?></a>
                        <input type="text" data-board-title data-board-edit value="<?= e($board['title']) ?>" aria-label="Titre du tableau" required minlength="2" maxlength="150" hidden>
                    </td>
                    <td><?= e($board['folder_name'] ?? '—') ?></td>
                    <td><?= (int) $board['card_count'] ?></td>
                    <td><?= e($board['owner_name'] ?? '—') ?></td>
                    <td>
                        <?php if ($archived): ?>
                            <span class="tag tag--muted">Archivé</span>
                        <?php else: ?>
                            <span class="tag tag--ok">Actif</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <button class="iconbtn iconbtn--sm" type="button" data-action="edit-board" aria-label="Modifier le titre" title="Modifier">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4z"/></svg>
                            </button>
                            <button class="iconbtn iconbtn--sm" type="button" data-action="save-board" aria-label="Enregistrer" title="Enregistrer" hidden>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h13l3 3v15H4zM7 3v6h9V3M7 21v-8h10v8"/></svg>
                            </button>
                            <button class="iconbtn iconbtn--sm" type="button" data-action="cancel-board" aria-label="Annuler" title="Annuler" hidden>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                            </button>
                            <button class="iconbtn iconbtn--sm" type="button" data-action="archive-board"
                                    data-id="<?= (int) $board['id'] ?>" data-archived="<?= $archived ? '1' : '0' ?>"
                                    aria-label="<?= $archived ? 'Restaurer le tableau' : 'Archiver le tableau' ?>" title="<?= $archived ? 'Restaurer' : 'Archiver' ?>">
                                <?php if ($archived): ?>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5"/></svg>
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h18v4H3zM5 8v12h14V8M10 12h4"/></svg>
                                <?php endif; ?>
                            </button>
                            <button class="iconbtn iconbtn--sm" type="button" data-action="delete-board" data-id="<?= (int) $board['id'] ?>" aria-label="Supprimer le tableau" title="Supprimer">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 3h4M6 7l1 14h10l1-14M10 11v6M14 11v6"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
