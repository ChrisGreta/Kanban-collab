<?php /** Tableau partagé avec accès limité aux cartes du membre. */ ?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title><?= e($board['title']) ?> · <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="icon" href="<?= url('/public/img/favicon.svg') ?>" type="image/svg+xml">
</head>
<body>
<header class="topbar">
    <div class="topbar__inner member-topbar">
        <span class="brand"><span class="brand__mark" aria-hidden="true">K</span><span class="brand__name"><?= e($appName) ?></span></span>
        <h1 class="member-topbar__title"><span aria-hidden="true"># </span><?= e($board['title']) ?></h1>
        <div class="member-topbar__access">
            <a class="btn btn--ghost btn--sm" href="<?= e(url('/view/' . $token . '/avatar')) ?>">
                <span class="avatar avatar--sm" style="--avatar: <?= e($board['member_color'] ?? '#2563eb') ?>" title="<?= e($board['member_name']) ?>">
                    <?php if (!empty($board['member_avatar_url'])): ?>
                        <img class="avatar__image" src="<?= e($board['member_avatar_url']) ?>" alt="">
                    <?php else: ?>
                        <?= e($board['member_initials'] ?? '') ?>
                    <?php endif; ?>
                </span>
                Gérer mon avatar
            </a>
            <a class="btn btn--ghost" href="<?= e(url('/view/' . $token . '/notifications')) ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 5 2 6 2 6H4s2-1 2-6"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                Notifications<?= $unreadNotifications ? ' (' . (int) $unreadNotifications . ')' : '' ?>
            </a>
            <button class="btn btn--ghost" type="button" data-member-statistics aria-label="Statistiques du tableau" title="Statistiques du tableau">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M12 3v9h9A9 9 0 1 1 12 3Z"/><path d="M15 3.5A9 9 0 0 1 20.5 9H15Z"/>
                </svg>
            </button>
            <span class="tag tag--muted">Accès de <?= e($board['member_name']) ?></span>
            <details class="member-help" data-member-help="<?= e($helpKey) ?>" open>
                <summary aria-label="Informations sur l’accès membre">?</summary>
                <div class="member-help__panel" role="note">Vous pouvez consulter toutes les cartes et modifier uniquement celles qui vous sont affectées.</div>
            </details>
        </div>
    </div>
</header>
<main class="main">
    <?php if (!empty($board['description'])): ?><p class="boardhead__desc"><?= e($board['description']) ?></p><?php endif; ?>
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert--<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
    <div class="boardhead__toolbar">
        <div class="filters" data-member-filters>
            <select data-filter="member" aria-label="Filtrer par membre">
                <option value="">Tous les membres</option>
                <?php foreach ($members as $member): ?><option value="<?= (int) $member['id'] ?>"><?= e($member['name']) ?></option><?php endforeach; ?>
            </select>
            <select data-filter="label" aria-label="Filtrer par étiquette">
                <option value="">Toutes les étiquettes</option>
                <?php foreach ($labels as $label): ?><option value="<?= (int) $label['id'] ?>"><?= e($label['name']) ?></option><?php endforeach; ?>
            </select>
            <select data-filter="due" aria-label="Filtrer par échéance">
                <option value="">Toutes les échéances</option>
                <option value="overdue">En retard</option><option value="week">Cette semaine</option>
                <option value="month">Ce mois</option><option value="nodate">Sans échéance</option>
            </select>
            <input type="search" data-filter="q" placeholder="Filtrer les cartes…" aria-label="Filtrer par texte">
            <button class="btn btn--ghost btn--sm label-density-toggle" type="button"
                    data-label-density-toggle aria-pressed="false"
                    title="Réduire les étiquettes">
                <span aria-hidden="true">▰▰</span> Étiquettes compactes
            </button>
        </div>
    </div>
    <form method="post" id="member-move-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="move_card">
        <input type="hidden" name="card_id">
        <input type="hidden" name="column_id">
        <input type="hidden" name="position">
    </form>
    <div class="board" data-member-board>
        <?php foreach ($columns as $column): ?>
            <section class="column" data-column-id="<?= (int) $column['id'] ?>" style="--column: <?= e($column['color'] ?: '#64748b') ?>">
                <header class="column__head">
                    <h2 class="column__title"><?= e($column['title']) ?></h2>
                    <span class="column__count" data-member-count><?= count($column['cards']) ?></span>
                </header>
                <div class="column__body" data-member-dropzone>
                    <?php foreach ($column['cards'] as $card): ?>
                        <?= \App\Core\View::partial('boards/_card-kanban', ['card' => $card, 'memberView' => true,
                            'canEdit' => in_array((int) $board['member_id'], array_column($card['assignees'], 'id'), true)]) ?>
                        <?= \App\Core\View::partial('boards/_member-card-dialog', [
                            'card' => $card, 'column' => $column, 'board' => $board, 'columns' => $columns,
                            'members' => $members, 'labels' => $labels, 'attachmentsEnabled' => $attachmentsEnabled,
                        ]) ?>
                    <?php endforeach; ?>
                    <?php if ($column['cards'] === []): ?><p class="column__empty">Aucune carte</p><?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
</main>
<?= \App\Core\View::partial('boards/_statistics') ?>
<script type="application/json" id="emoji-data"><?= json_encode_safe(\App\Support\Emoji::catalog()) ?></script>
<script type="application/json" id="member-statistics-data"><?= json_encode_safe([
    'members' => array_map(static fn(array $member): array => ['id' => $member['id'], 'name' => $member['name']], $members),
    'columns' => array_map(static fn(array $column): array => [
        'title' => $column['title'],
        'color' => $column['color'],
        'cards' => array_map(static fn(array $card): array => [
            'assignees' => array_map(static fn(array $member): array => ['id' => $member['id']], $card['assignees']),
        ], $column['cards']),
    ], $columns),
]) ?></script>
<script src="<?= asset('js/member-help.js') ?>" defer></script>
<script type="module" src="<?= asset('js/member-editor.js') ?>"></script>
<?= \App\Core\View::partial('_footer') ?>
</body>
</html>
