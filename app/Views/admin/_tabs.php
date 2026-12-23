<?php /** En-tête et onglets de l'administration. */ ?>
<section class="pagehead">
    <div><h1>Administration</h1><p class="pagehead__sub">Dossiers, tableaux et utilisateurs</p></div>
</section>

<nav class="tabs" role="tablist">
    <a class="tabs__tab<?= ($tab ?? 'folders') === 'folders' ? ' is-active' : '' ?>" href="<?= url('/admin') ?>">Dossiers</a>
    <a class="tabs__tab<?= ($tab ?? '') === 'boards' ? ' is-active' : '' ?>" href="<?= url('/admin/boards') ?>">Tableaux</a>
    <a class="tabs__tab<?= ($tab ?? '') === 'users' ? ' is-active' : '' ?>" href="<?= url('/admin/users') ?>">Utilisateurs</a>
    <a class="tabs__tab<?= ($tab ?? '') === 'maintenance' ? ' is-active' : '' ?>" href="<?= url('/admin/maintenance') ?>">Maintenance</a>
    <a class="tabs__tab<?= ($tab ?? '') === 'deploy' ? ' is-active' : '' ?>" href="<?= url('/admin/deploy') ?>">Déploiement</a>
</nav>
