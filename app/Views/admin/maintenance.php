<?php /** Sauvegarde / restauration SQL, exports. */ ?>
<?php if ($isAdmin): ?><?= \App\Core\View::partial('admin/_tabs', ['tab' => 'maintenance']) ?><?php endif; ?>
<?php if ($isAdmin): ?>
<section class="panel">
    <header class="panel__head">
        <h2>Version de la base de données</h2>
        <p class="panel__sub">Migrations enregistrées dans la base. Les migrations déjà exécutées en ligne de commande peuvent apparaître en attente : elles seront rejouées.</p>
    </header>
    <?php if ($migrationStatus['unknown'] !== []): ?>
        <p class="warn">La base contient des versions inconnues : <?= e(implode(', ', $migrationStatus['unknown'])) ?>. Mettez les fichiers de l’application à jour avant de migrer.</p>
    <?php endif; ?>
    <table class="table">
        <thead><tr><th>Version</th><th>Migration</th><th>État</th></tr></thead>
        <tbody>
            <?php foreach ($migrationStatus['migrations'] as $migration): ?>
                <tr>
                    <td><?= e($migration['version']) ?></td>
                    <td><?= e($migration['title']) ?></td>
                    <td><?= $migration['applied_at'] !== null ? 'Appliquée le ' . e($migration['applied_at']) : 'En attente' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <form method="post" action="<?= url('/admin/maintenance/migrate') ?>" class="stack">
        <?= csrf_field() ?>
        <p class="warn">Sauvegardez la base et la configuration avant de continuer. Une migration interrompue peut avoir effectué des changements partiels.</p>
        <label class="switch"><input type="checkbox" name="backup_confirmed" value="1" required> J’ai effectué une sauvegarde.</label>
        <button class="btn btn--primary" type="submit"<?= $migrationStatus['unknown'] !== [] ? ' disabled' : '' ?>>Appliquer les migrations en attente</button>
    </form>
</section>
<?php endif; ?>

<section class="panel">
    <header class="panel__head">
        <h2>Sauvegarde et restauration</h2>
        <p class="panel__sub">Export SQL complet de la base. La restauration est disponible aux administrateurs et contributeurs.</p>
    </header>
    <div class="btnrow">
        <a class="btn btn--primary" href="<?= url('/admin/maintenance/backup') ?>">Télécharger la sauvegarde SQL</a>
        <?php if ($isAdmin): ?><a class="btn btn--ghost" href="<?= url('/api/boards/0/export') ?>">Exporter toutes les cartes (CSV)</a><?php endif; ?>
    </div>
    <form class="stack" method="post" action="<?= url('/admin/maintenance/restore') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label class="field">
            <span class="field__label">Restaurer une sauvegarde (.sql)</span>
            <input type="file" name="backup" accept=".sql,.sql.gz,application/gzip" required>
        </label>
        <p class="warn">La restauration remplace les données existantes. Faites une sauvegarde avant. Les sauvegardes automatiques compressées .sql.gz sont acceptées.</p>
        <label class="field">
            <span class="field__label">Confirmation</span>
            <input type="text" name="restore_confirmation" required pattern="RESTAURER" autocomplete="off"
                   placeholder="Saisissez RESTAURER">
        </label>
        <label class="switch">
            <input type="checkbox" name="restore_confirmed" value="1" required>
            Je confirme que tous les contributeurs sont prévenus et qu’une sauvegarde récente existe.
        </label>
        <button class="btn btn--danger" type="submit"
                onclick="return confirm('Restauration destructive : toutes les données actuelles seront remplacées. Continuer ?');">Restaurer</button>
    </form>
</section>

<?php if ($isAdmin): ?>
<section class="panel">
    <header class="panel__head"><h2>Webhooks / API publique</h2></header>
    <p class="placeholder-note">Fonctionnalité annoncée pour une prochaine version.</p>
</section>

<section class="panel">
    <header class="panel__head"><h2>Notifications email (SMTP)</h2></header>
    <p class="placeholder-note">Prête dans l'architecture — activable dans <code>config/config.php</code> (section <code>smtp</code>).</p>
</section>
<?php endif; ?>
