<?php /** CRUD dossiers. */ ?>
<?= \App\Core\View::partial('admin/_tabs', ['tab' => 'folders']) ?>
<section class="panel">
    <header class="panel__head">
        <h2>Dossiers</h2>
        <p class="panel__sub">Un dossier regroupe des tableaux (ex. « Projets Clients »).</p>
    </header>
    <form class="inlineform" data-folder-form>
        <input type="text" name="name" placeholder="Nom du dossier" required maxlength="120">
        <input type="color" name="color" value="#2563eb" aria-label="Couleur">
        <button class="btn btn--primary btn--sm" type="submit">Créer le dossier</button>
    </form>
    <table class="table">
        <thead><tr><th>Nom</th><th>Tableaux</th><th>Position</th><th></th></tr></thead>
        <tbody data-folder-table>
            <?php foreach ($folders as $folder): ?>
                <tr data-folder-id="<?= (int) $folder['id'] ?>">
                    <td>
                        <span class="dot" style="--dot: <?= e($folder['color']) ?>"></span>
                        <input type="text" value="<?= e($folder['name']) ?>" data-inline-name maxlength="120">
                    </td>
                    <td><?= (int) $folder['board_count'] ?></td>
                    <td><?= (int) $folder['position'] ?></td>
                    <td>
                        <div class="row-actions">
                            <button class="iconbtn iconbtn--sm" type="button" data-action="save-folder" aria-label="Enregistrer" title="Enregistrer">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h13l3 3v15H4zM7 3v6h9V3M7 21v-8h10v8"/></svg>
                            </button>
                            <button class="iconbtn iconbtn--sm" type="button" data-action="delete-folder" aria-label="Supprimer le dossier" title="Supprimer">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 3h4M6 7l1 14h10l1-14M10 11v6M14 11v6"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
