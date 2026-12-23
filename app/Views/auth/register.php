<?php /** Création du premier compte administrateur. */ ?>
<section class="authcard">
    <h1><?= !empty($isFirst) ? 'Créer le compte administrateur' : 'Créer un compte contributeur' ?></h1>
    <p class="authcard__sub"><?= !empty($isFirst) ? 'Ce compte pourra gérer les dossiers, tableaux et invitations.' : 'L’adresse email est facultative pour un contributeur.' ?></p>

    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>

    <form method="post" action="<?= url('/register') ?>" class="stack">
        <?= csrf_field() ?>
        <label class="field">
            <span class="field__label">Nom complet</span>
            <input type="text" name="name" required maxlength="120" autocomplete="name">
        </label>
        <label class="field">
            <span class="field__label">Adresse email</span>
            <input type="email" name="email"<?= !empty($isFirst) ? ' required' : '' ?> autocomplete="email">
        </label>
        <label class="field">
            <span class="field__label">Mot de passe (8 caractères minimum)</span>
            <input type="password" name="password" required minlength="8" autocomplete="new-password">
        </label>
        <button class="btn btn--primary btn--block" type="submit">Créer le compte</button>
    </form>
</section>
<?= \App\Core\View::partial('_footer') ?>
