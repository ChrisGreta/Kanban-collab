<?php
/** Page d'installation guidée. */
$steps = [1 => 'Environnement', 2 => 'Base de données', 3 => 'Administrateur'];
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Installation · Kanban Collaboratif</title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="icon" href="<?= url('/public/img/favicon.svg') ?>" type="image/svg+xml">
</head>
<body class="app">
<main class="main" style="max-width:920px;margin:0 auto;padding:var(--space-6) var(--space-4)">
    <header class="pagehead" style="margin-bottom:var(--space-5)">
        <div>
            <h1>Installation de Kanban Collaboratif</h1>
            <p class="pagehead__sub">Trois étapes, aucune dépendance serveur complexe.</p>
        </div>
    </header>

    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert--<?= e($flash['type']) ?>" style="margin-bottom:var(--space-4)"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>

    <nav class="tabs" style="margin-bottom:var(--space-5)">
        <?php foreach ($steps as $number => $label): ?>
            <span class="tabs__tab<?= $number === (int) $step ? ' is-active' : '' ?>">
                <?= $number ?>. <?= e($label) ?>
            </span>
        <?php endforeach; ?>
    </nav>

    <?php if ($step === 1): ?>
        <section class="panel">
            <header class="panel__head">
                <h2>1. Vérification de l'environnement</h2>
                <p class="panel__sub">PHP 8.2+, extensions PDO, dossiers accessibles en écriture.</p>
            </header>
            <table class="table">
                <thead><tr><th>Contrôle</th><th>État</th></tr></thead>
                <tbody>
                <?php foreach ($checked['rows'] as $row): ?>
                    <tr>
                        <td><?= e($row['label']) ?></td>
                        <td>
                            <span class="tag <?= $row['ok'] ? 'tag--ok' : 'tag--muted' ?>">
                                <?= $row['ok'] ? 'OK' : 'À corriger' ?>
                            </span>
                            <?= e($row['value']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($checked['errors'] !== []): ?>
                <div style="margin:var(--space-5)">
                    <h3>Points à corriger</h3>
                    <ul>
                        <?php foreach ($checked['errors'] as $message): ?>
                            <li class="warn"><?= e($message) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <div style="margin:var(--space-5)">
                <?php if ($checked['ok']): ?>
                    <a class="btn btn--primary" href="<?= url('/install?step=2') ?>">Continuer</a>
                <?php else: ?>
                    <a class="btn" href="<?= url('/install?step=1') ?>">Revérifier</a>
                <?php endif; ?>
            </div>
        </section>

    <?php elseif ($step === 2): ?>
        <section class="panel">
            <header class="panel__head">
                <h2>2. Création de la base de données</h2>
                <p class="panel__sub">
                    Les identifiants MySQL sont lus dans <code>config/config.php</code>.
                    La base doit déjà exister (cPanel &gt; Bases de données MySQL).
                </p>
            </header>
            <div style="margin:var(--space-5)">
                <p>
                    Base visée : <strong><?= e(\App\Core\Config::get('db.database', '')) ?></strong>
                    sur <strong><?= e(\App\Core\Config::get('db.host', '')) ?></strong>,
                    utilisateur <strong><?= e(\App\Core\Config::get('db.username', '')) ?></strong>.
                </p>
                <form method="post" action="<?= url('/install?step=2') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="database">
                    <button class="btn btn--primary" type="submit">Créer les tables</button>
                </form>
            </div>
        </section>

    <?php elseif ($step === 3): ?>
        <section class="panel">
            <header class="panel__head">
                <h2>3. Compte administrateur</h2>
                <p class="panel__sub">Ce compte pourra gérer les dossiers, tableaux, utilisateurs et invitations.</p>
            </header>
            <form method="post" action="<?= url('/install?step=3') ?>" style="margin:var(--space-5);display:flex;flex-direction:column;gap:var(--space-4)">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="admin">
                <label class="field">
                    <span class="field__label">Nom complet</span>
                    <input type="text" name="name" required maxlength="120" autocomplete="name">
                </label>
                <label class="field">
                    <span class="field__label">Adresse email</span>
                    <input type="email" name="email" required autocomplete="email">
                </label>
                <label class="field">
                    <span class="field__label">Mot de passe (8 caractères minimum)</span>
                    <input type="password" name="password" required minlength="8" autocomplete="new-password">
                </label>
                <label class="switch">
                    <input type="checkbox" name="with_demo" value="1">
                    <span>Ajouter des données de démonstration</span>
                </label>
                <p class="hint">Tableaux, cartes, priorités et membres fictifs. Option réservée à une base Kanban vide ; ne crée aucun compte de démonstration.</p>
                <div><button class="btn btn--primary" type="submit">Créer le compte</button></div>
            </form>
        </section>
    <?php endif; ?>
</main>
<?= \App\Core\View::partial('_footer') ?>
</body>
</html>
