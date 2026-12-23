<?php /** Liste des tableaux regroupés par dossier. */ ?>
<section class="pagehead">
    <div>
        <h1>Mes tableaux</h1>
        <p class="pagehead__sub"><?= count($boards) ?> tableau(x) accessible(s)</p>
    </div>
    <div class="pagehead__actions">
        <label class="switch">
            <input type="checkbox" data-action="show-archived"<?= !empty($showArchived) ? ' checked' : '' ?>>
            <span>Afficher les archives</span>
        </label>
        <?php if ($isAdmin): ?>
            <button class="btn btn--primary" type="button" data-action="new-board">+ Nouveau tableau</button>
        <?php endif; ?>
    </div>
</section>

<?php if ($boards === []): ?>
    <div class="empty">
        <h2>Aucun tableau pour l'instant</h2>
        <p>Créez un dossier puis un premier tableau pour organiser vos projets.</p>
        <?php if ($isAdmin): ?>
            <button class="btn btn--primary" type="button" data-action="new-board">Créer un tableau</button>
        <?php endif; ?>
    </div>
<?php else: ?>
    <?php foreach ($grouped as $group): ?>
        <section class="boardgroup">
            <header class="boardgroup__head">
                <span class="dot" style="--dot: <?= e($group['color'] ?? '#64748b') ?>"></span>
                <h2><?= e($group['name']) ?></h2>
                <span class="pill"><?= count($group['boards']) ?></span>
            </header>
            <div class="boardgrid">
                <?php foreach ($group['boards'] as $board): ?>
                    <?= \App\Core\View::partial('boards/_card', ['board' => $board, 'folders' => $folders]) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
