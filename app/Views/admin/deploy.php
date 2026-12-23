<?php /** Déploiement, invalidation du cache et documentation. */ ?>
<?= \App\Core\View::partial('admin/_tabs', ['tab' => 'deploy']) ?>
<section class="panel">
    <header class="panel__head">
        <h2>Déploiement de l’application</h2>
        <p class="panel__sub">Version <?= e($appVersion) ?> · jeton actuel <?= e($deploymentToken) ?></p>
    </header>
    <p>Récupérez immédiatement la branche <code>main</code>, puis renouvelez les ressources CSS, JavaScript et PWA.</p>
    <p class="hint">Le déploiement utilise <code>git pull --ff-only</code> : il s’arrête si le serveur contient des modifications locales. Il ne remplace ni la configuration ni la base de données.</p>
    <div class="btnrow">
        <form method="post" action="<?= url('/admin/deploy/pull') ?>">
            <?= csrf_field() ?>
            <button class="btn btn--primary" type="submit"
                    onclick="return confirm('Récupérer et déployer la dernière version de main ?');">Récupérer la mise à jour</button>
        </form>
        <form method="post" action="<?= url('/admin/deploy/refresh') ?>">
            <?= csrf_field() ?>
            <button class="btn btn--ghost" type="submit">Renouveler seulement le cache</button>
        </form>
    </div>
    <?php if ($pullResult !== null): ?>
        <div class="deploy-result<?= !empty($pullResult['success']) ? ' deploy-result--success' : ' deploy-result--error' ?>">
            <strong><?= !empty($pullResult['success']) ? 'Mise à jour réussie' : 'Échec de la mise à jour' ?></strong>
            <span>Code de sortie : <?= (int) ($pullResult['exit_code'] ?? 1) ?></span>
            <pre><?= e($pullResult['output'] ?? '') ?></pre>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <header class="panel__head">
        <h2>Sauvegardes automatiques récentes</h2>
        <p class="panel__sub">Toutes les 15 minutes du jour, puis 15 jours, 9 semaines et 1 an.</p>
    </header>
    <?php if ($backups === []): ?>
        <p class="placeholder-note">Aucune sauvegarde automatique n’a encore été créée.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Niveau</th><th>Fichier</th><th>Date</th><th>Taille</th></tr></thead>
            <tbody>
                <?php foreach ($backups as $backup): ?>
                    <tr>
                        <td><?= e($backup['tier']) ?></td>
                        <td><a href="<?= url('/admin/deploy/download/' . rawurlencode($backup['name'])) ?>"><?= e($backup['name']) ?></a></td>
                        <td><?= e($backup['modified']) ?></td>
                        <td><?= number_format($backup['size'] / 1048576, 1, ',', ' ') ?> Mo</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="panel">
    <header class="panel__head">
        <h2>Journal de déploiement</h2>
        <p class="panel__sub">
            <?= $deployLogUpdatedAt ? 'Dernière écriture le ' . e($deployLogUpdatedAt) : 'Aucun journal disponible' ?>
        </p>
    </header>
    <?php if ($deployLog === ''): ?>
        <p class="placeholder-note">Le fichier <code>kanban-deploy.log</code> n’existe pas encore ou est vide.</p>
    <?php else: ?>
        <details class="readme-viewer" open>
            <summary>Afficher / masquer le journal</summary>
            <pre class="deploy-log"><?= e($deployLog) ?></pre>
        </details>
        <p class="hint">Affichage limité à la fin du journal (500 Ko maximum). Les archives sont conservées 30 jours par la tâche de rotation.</p>
    <?php endif; ?>
</section>

<section class="panel">
    <header class="panel__head">
        <h2>README du projet</h2>
        <p class="panel__sub">Documentation livrée avec la version installée.</p>
    </header>
    <?php if ($readme === ''): ?>
        <p class="placeholder-note">Le fichier README.md est introuvable.</p>
    <?php else: ?>
        <details class="readme-viewer" open>
            <summary>Afficher / masquer le README</summary>
            <pre><?= e($readme) ?></pre>
        </details>
    <?php endif; ?>
</section>
