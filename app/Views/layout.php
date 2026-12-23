<?php /** Layout principal : en-tête, navigation, thème clair/sombre. */
// La visite guidée n'est proposée qu'une fois après chaque connexion.
$showTour = !empty($currentUser) && empty($isJunior) && \App\Core\Session::get('show_tour') !== null;
\App\Core\Session::forget('show_tour');
?>
<!DOCTYPE html>
<html lang="fr" data-theme="<?= e($currentUser['theme'] ?? 'light') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title><?= e($pageTitle ?? 'Tableau de bord') ?> · <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="manifest" href="<?= url('/public/manifest.webmanifest') ?>">
    <link rel="icon" href="<?= url('/public/img/favicon.svg') ?>" type="image/svg+xml">
    <script>
        // Anti-flash : applique le thème mémorisé avant le premier rendu.
        (function () {
            var stored = localStorage.getItem('kanban-theme');
            if (stored === 'light' || stored === 'dark') {
                document.documentElement.setAttribute('data-theme', stored);
            } else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
</head>
<body class="app<?= !empty($isJunior) ? ' is-junior' : '' ?>">
<a class="skip-link" href="#main">Aller au contenu</a>

<header class="topbar">
    <div class="topbar__inner">
        <?php if ($isAdmin): ?>
        <button class="iconbtn topbar__burger" type="button" data-action="toggle-sidebar"
                aria-label="Réduire la navigation" aria-controls="sidebar" aria-expanded="true">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
        </button>
        <?php endif; ?>

        <a class="brand" href="<?= url('/') ?>">
            <span class="brand__mark" aria-hidden="true">K</span>
            <span class="brand__name"><?= e($appName) ?></span>
        </a>

        <?php if ($isAdmin): ?>
        <form class="searchbar" role="search" action="<?= url('/search') ?>" method="get">
            <svg class="searchbar__icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            <input type="search" name="q" placeholder="Rechercher une carte, un membre, une étiquette…"
                   value="<?= e($_GET['q'] ?? '') ?>" aria-label="Recherche globale">
        </form>
        <?php endif; ?>

        <div class="topbar__actions">
            <button class="iconbtn" type="button" data-action="toggle-theme" aria-label="Basculer le thème clair / sombre">
                <svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/></svg>
                <svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z"/></svg>
            </button>

            <?php if (!empty($currentUser)): ?>
            <button class="iconbtn" type="button" data-action="toggle-notifications" aria-label="Notifications">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 5 2 6 2 6H4s2-1 2-6"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                <span class="badge badge--count" hidden data-notification-badge></span>
            </button>
            <?php endif; ?>

            <?php if (!empty($currentUser)): ?>
                <div class="usermenu" data-usermenu>
                    <button class="avatar avatar--btn" type="button" data-action="toggle-usermenu"
                            style="--avatar: <?= e($currentUser['color']) ?>" title="<?= e($currentUser['name']) ?>"
                            aria-haspopup="true" aria-expanded="false">
                        <?php if (!empty($currentUser['avatar_url'])): ?>
                            <img class="avatar__image" src="<?= e($currentUser['avatar_url']) ?>" alt="">
                        <?php else: ?>
                            <?= e($currentUser['initials']) ?>
                        <?php endif; ?>
                    </button>
                    <div class="usermenu__panel" hidden>
                        <div class="usermenu__head">
                            <span class="avatar" style="--avatar: <?= e($currentUser['color']) ?>" title="<?= e($currentUser['name']) ?>">
                                <?php if (!empty($currentUser['avatar_url'])): ?>
                                    <img class="avatar__image" src="<?= e($currentUser['avatar_url']) ?>" alt="">
                                <?php else: ?>
                                    <?= e($currentUser['initials']) ?>
                                <?php endif; ?>
                            </span>
                            <div>
                                <strong><?= e($currentUser['name']) ?></strong>
                                <?php if (!empty($currentUser['email'])): ?><small><?= e($currentUser['email']) ?></small><?php endif; ?>
                            </div>
                        </div>
                        <a href="<?= url('/settings') ?>">Mon compte</a>
                        <?php if (empty($isJunior)): ?>
                        <?php if ($isAdmin): ?><a href="<?= url('/admin') ?>">Administration</a><?php endif; ?>
                        <?php if (!$isAdmin): ?><a href="<?= url('/admin/maintenance') ?>">Sauvegarde et restauration</a><?php endif; ?>
                        <a href="<?= url('/calendar') ?>">Calendrier</a>
                        <button type="button" data-action="start-tour">Visite guidée</button>
                        <?php endif; ?>
                        <form method="post" action="<?= url('/logout') ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="link-danger">Se déconnecter</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <a class="btn btn--primary btn--sm" href="<?= url('/login') ?>">Connexion</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="shell">
    <?php if ($isAdmin): ?>
    <aside class="sidebar" id="sidebar" aria-label="Navigation principale">
        <nav class="sidebar__nav">
            <a class="sidebar__link<?= ($activeNav ?? '') === 'dashboard' ? ' is-active' : '' ?>" href="<?= url('/') ?>">
                <span class="sidebar__ico" aria-hidden="true">▦</span> Tableau de bord
            </a>
            <a class="sidebar__link<?= ($activeNav ?? '') === 'boards' ? ' is-active' : '' ?>" href="<?= url('/boards') ?>">
                <span class="sidebar__ico" aria-hidden="true">▤</span> Mes tableaux
            </a>
            <a class="sidebar__link<?= ($activeNav ?? '') === 'calendar' ? ' is-active' : '' ?>" href="<?= url('/calendar') ?>">
                <span class="sidebar__ico" aria-hidden="true">▥</span> Calendrier
            </a>
            <?php if ($isAdmin): ?>
                <a class="sidebar__link<?= ($activeNav ?? '') === 'admin' ? ' is-active' : '' ?>" href="<?= url('/admin') ?>">
                    <span class="sidebar__ico" aria-hidden="true">⚙</span> Administration
                </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar__section">
            <h2 class="sidebar__title">Dossiers</h2>
            <ul class="sidebar__folders" data-sidebar-folders></ul>
        </div>

        <?php if ($isAdmin): ?>
        <div class="sidebar__section sidebar__section--foot">
            <button class="btn btn--ghost btn--block" type="button" data-action="new-folder">+ Nouveau dossier</button>
        </div>
        <?php endif; ?>
    </aside>
    <?php endif; ?>

    <main class="main" id="main">
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert--<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
        <?= $viewContent ?>
    </main>
</div>
<?= \App\Core\View::partial('_footer') ?>

<div class="toasts" data-toasts aria-live="polite" aria-atomic="false"></div>

<dialog class="modal modal--sm" id="modal-notifications" aria-labelledby="notifications-title">
    <header class="modal__head">
        <h2 id="notifications-title">Notifications</h2>
        <button class="iconbtn" type="button" data-action="close-modal" aria-label="Fermer">×</button>
    </header>
    <div class="modal__body modal__body--stack">
        <p class="hint">Les 100 notifications les plus récentes pour vos cartes affectées.</p>
        <div class="notification-list" data-notification-list aria-live="polite"></div>
    </div>
</dialog>

<template id="tpl-toast">
    <div class="toast" role="status">
        <span class="toast__text"></span>
        <button class="toast__close" type="button" aria-label="Fermer">×</button>
    </div>
</template>

<script type="application/json" id="app-config">
    <?= json_encode_safe([
        'baseUrl'    => url('/'),
        'apiUrl'     => url('/api'),
        'csrfToken'  => $csrfToken,
        'theme'      => $currentUser['theme'] ?? 'light',
        'user'       => $currentUser,
        'isAdmin'    => $isAdmin,
        'isJunior'   => !empty($isJunior),
        'features'   => $features,
        'locale'     => 'fr-FR',
        'dueSoonDays'=> 3,
        'showTour'   => $showTour,
        'deploymentToken' => $deploymentToken,
    ]) ?>
</script>

<script src="<?= asset('js/app.js') ?>" type="module"></script>
<?php if (!empty($pageScripts)): foreach ($pageScripts as $script): ?>
<script src="<?= asset('js/' . $script) ?>" type="module"></script>
<?php endforeach; endif; ?>
</body>
</html>
