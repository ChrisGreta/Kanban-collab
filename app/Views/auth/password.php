<?php /** Changement de mot de passe. */ ?>
<section class="pagehead">
    <div><h1>Mon compte</h1><p class="pagehead__sub">Profil et mot de passe</p></div>
</section>

<section class="panel panel--narrow">
    <h2>Mon avatar</h2>
    <div class="avatar-profile">
        <span class="avatar avatar--profile" style="--avatar: <?= e($profile['color']) ?>" title="<?= e($profile['name']) ?>">
            <?php if (!empty($profile['avatar_url'])): ?>
                <img class="avatar__image" src="<?= e($profile['avatar_url']) ?>" alt="">
            <?php else: ?>
                <?= e($profile['initials']) ?>
            <?php endif; ?>
        </span>
        <p class="hint">JPG, PNG ou WebP, 4 Mo et 1024 × 1024 pixels maximum.</p>
    </div>
    <form method="post" action="<?= url('/settings') ?>" enctype="multipart/form-data" class="stack">
        <?= csrf_field() ?>
        <label class="field">
            <span class="field__label">Choisir une image</span>
            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
        </label>
        <p class="hint">Vous pouvez créer un avatar sur <a href="https://ladigitale.dev/digiface/#/creer" target="_blank" rel="noopener noreferrer">Digiface par La Digitale</a>, puis télécharger l’image ici.</p>
        <button class="btn btn--primary" type="submit">Enregistrer mon avatar</button>
    </form>
</section>

<section class="panel panel--narrow">
    <h2>Mot de passe</h2>
    <form method="post" action="<?= url('/password') ?>" class="stack">
        <?= csrf_field() ?>
        <label class="field">
            <span class="field__label">Mot de passe actuel</span>
            <input type="password" name="current_password" required autocomplete="current-password">
        </label>
        <label class="field">
            <span class="field__label">Nouveau mot de passe (8 caractères minimum)</span>
            <input type="password" name="password" required minlength="8" autocomplete="new-password">
        </label>
        <label class="field">
            <span class="field__label">Confirmation</span>
            <input type="password" name="password_confirm" required minlength="8" autocomplete="new-password">
        </label>
        <button class="btn btn--primary" type="submit">Enregistrer</button>
    </form>
</section>
