<?php /** Résultats de recherche globale. */ ?>
<section class="pagehead">
    <div>
        <h1>Recherche</h1>
        <p class="pagehead__sub">
            <?= $q !== '' ? (count($results) . ' résultat(s) pour « ' . e($q) . ' »') : 'Titre, description, membre ou étiquette' ?>
        </p>
    </div>
</section>

<form class="filterbar" method="get" action="<?= url('/search') ?>">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Que cherchez-vous ?" aria-label="Terme recherché">
    <select name="status" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <option value="open"<?= $filters['status'] === 'open' ? ' selected' : '' ?>>Ouvertes</option>
        <option value="done"<?= $filters['status'] === 'done' ? ' selected' : '' ?>>Terminées</option>
        <option value="late"<?= $filters['status'] === 'late' ? ' selected' : '' ?>>En retard</option>
        <option value="soon"<?= $filters['status'] === 'soon' ? ' selected' : '' ?>>Échéance proche</option>
        <option value="unassigned"<?= $filters['status'] === 'unassigned' ? ' selected' : '' ?>>Non affectées</option>
    </select>
    <select name="due" aria-label="Échéance">
        <option value="">Toutes les échéances</option>
        <option value="overdue"<?= $filters['due'] === 'overdue' ? ' selected' : '' ?>>En retard</option>
        <option value="week"<?= $filters['due'] === 'week' ? ' selected' : '' ?>>Cette semaine</option>
        <option value="month"<?= $filters['due'] === 'month' ? ' selected' : '' ?>>Ce mois</option>
        <option value="nodate"<?= $filters['due'] === 'nodate' ? ' selected' : '' ?>>Sans échéance</option>
    </select>
    <button class="btn btn--primary" type="submit">Rechercher</button>
</form>

<?php if ($results === []): ?>
    <div class="empty"><h2>Aucun résultat</h2><p>Essayez un autre mot-clé ou élargissez les filtres.</p></div>
<?php else: ?>
    <ul class="resultlist">
        <?php foreach ($results as $card): ?>
            <li class="result" data-board="<?= e($card['board_slug']) ?>" data-card="<?= (int) $card['id'] ?>">
                <div class="result__head">
                    <strong><?= e($card['title']) ?></strong>
                    <span class="result__where"><?= e($card['board_title']) ?> · <?= e($card['column_title']) ?></span>
                </div>
                <?php if ($card['assignees'] !== []): ?>
                    <span class="result__meta"><?= e(implode(', ', array_column($card['assignees'], 'name'))) ?></span>
                <?php endif; ?>
                <?php if (in_array($card['due_status'], ['ok', 'soon', 'late'], true)): ?>
                    <span class="card__due card__due--<?= e($card['due_status']) ?>"><?= e(format_date($card['due_date'], 'd/m/Y')) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
