<?php /** Accès membre via le lien de partage d'un tableau (/boards/slug). */ ?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle ?? 'Tableau') ?> · <?= e($appName ?? 'Kanban Collaboratif') ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="icon" href="<?= url('/public/img/favicon.svg') ?>" type="image/svg+xml">
</head>
<body class="app">
<main class="auth">
    <div class="auth__panel">
        <div class="auth__formwrap">
            <header class="auth__head">
                <span class="auth__mark auth__mark--sm" aria-hidden="true">K</span>
                <div>
                    <h1><?= e($board['title']) ?></h1>
                    <p class="auth__sub">Saisissez votre nom de membre pour accéder au tableau.</p>
                </div>
            </header>

            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert--<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert--error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= e(url($formAction ?? ('/boards/' . $board['slug']))) ?>" class="auth__form">
                <?= csrf_field() ?>
                <?php if (!empty($personalLink)): ?><input type="hidden" name="action" value="member_login"><?php endif; ?>
                <label class="field">
                    <span class="field__label">Nom de membre</span>
                    <input type="text" name="identifier" required maxlength="190" autocomplete="username" autofocus>
                </label>
                <button class="btn btn--primary btn--block btn--lg auth__submit" type="submit">Accéder au tableau</button>
            </form>
            <div class="auth__links">
                <p>Contributeur ou administrateur ? <a href="<?= url('/login?redirect=' . urlencode('/boards/' . $board['slug'])) ?>">Se connecter</a></p>
            </div>
        </div>
    </div>
</main>
<?= \App\Core\View::partial('_footer') ?>
</body>
</html>
