<?php $isAvatarPage = $page === 'avatar'; ?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title><?= $isAvatarPage ? 'Mon avatar' : 'Notifications' ?> · <?= e($board['title']) ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="icon" href="<?= url('/public/img/favicon.svg') ?>" type="image/svg+xml">
</head>
<body>
<header class="topbar">
    <div class="topbar__inner member-topbar">
        <span class="brand"><span class="brand__mark" aria-hidden="true">K</span><span class="brand__name"><?= e($appName) ?></span></span>
        <span class="member-topbar__title"><?= e($board['title']) ?></span>
        <a class="btn btn--ghost" href="<?= e(url('/view/' . $token)) ?>">Retour au tableau</a>
    </div>
</header>
<main class="main">
    <section class="pagehead">
        <div><h1><?= $isAvatarPage ? 'Gérer mon avatar' : 'Notifications' ?></h1></div>
    </section>
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert--<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
    <section class="panel panel--narrow">
        <?php if ($isAvatarPage): ?>
            <div class="avatar-profile">
                <span class="avatar avatar--profile" style="--avatar: <?= e($board['member_color']) ?>" title="<?= e($board['member_name']) ?>">
                    <?php if (!empty($board['member_avatar_url'])): ?>
                        <img class="avatar__image" src="<?= e($board['member_avatar_url']) ?>" alt="">
                    <?php else: ?>
                        <?= e($board['member_initials']) ?>
                    <?php endif; ?>
                </span>
                <strong><?= e($board['member_name']) ?></strong>
            </div>
            <form method="post" action="<?= e(url('/view/' . $token . '/avatar')) ?>" enctype="multipart/form-data" class="stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="member_avatar">
                <label class="field">
                    <span class="field__label">Choisir une image</span>
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                </label>
                <p class="hint">JPG, PNG ou WebP, 4 Mo et 1024 × 1024 pixels maximum.</p>
                <p class="hint">Créez un avatar sur <a href="https://ladigitale.dev/digiface/#/creer" target="_blank" rel="noopener noreferrer">Digiface par La Digitale</a>, puis téléchargez l’image ici.</p>
                <button class="btn btn--primary" type="submit">Enregistrer mon avatar</button>
            </form>
        <?php else: ?>
            <p class="hint">Les 100 notifications les plus récentes pour vos cartes affectées.</p>
            <div class="notification-list">
                <?php if ($notifications === []): ?><p>Aucune notification.</p><?php endif; ?>
                <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item">
                        <a class="btn btn--ghost btn--sm" href="<?= e(url('/view/' . $token . '#member-card-' . (int) $notification['card_id'])) ?>"><?= e($notification['card_title']) ?></a>
                        <p><?= e($notification['body']) ?></p>
                        <?php if (!(bool) $notification['is_read']): ?>
                            <form method="post" action="<?= e(url('/view/' . $token . '/notifications')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="notification_read">
                                <input type="hidden" name="notification_id" value="<?= (int) $notification['id'] ?>">
                                <button class="btn btn--sm" type="submit">Marquer comme lu</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<?= \App\Core\View::partial('_footer') ?>
</body>
</html>
