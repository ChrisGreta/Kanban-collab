<?php
/**
 * Écran de connexion.
 *
 * Deux colonnes sur grand écran : un panneau de présentation à gauche,
 * le formulaire à droite. Sur mobile, seul le formulaire reste, centré.
 * Rendu sans layout (layout = null) : la page est autonome.
 */
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title><?= e($pageTitle ?? 'Connexion') ?> · <?= e($appName ?? 'Kanban Collaboratif') ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="icon" href="<?= url('/public/img/favicon.svg') ?>" type="image/svg+xml">
    <script>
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
<body class="app">
<section class="auth">
    <!-- Panneau de présentation (masqué sur mobile) -->
    <aside class="auth__aside">
        <div class="auth__brand">
            <span class="auth__mark" aria-hidden="true">K</span>
            <span class="auth__brandname"><?= e($appName ?? 'Kanban Collaboratif') ?></span>
        </div>

        <div class="auth__pitch">
            <h2>Organisez vos projets, une carte à la fois.</h2>
            <p>Tableaux partagés, colonnes personnalisables, échéances suivies et membres invités en un clic.</p>
        </div>

        <ul class="auth__features">
            <li>
                <span class="auth__ico" aria-hidden="true">▦</span>
                <div><strong>Vue Kanban</strong><small>Glisser-déposer des cartes et des colonnes</small></div>
            </li>
            <li>
                <span class="auth__ico" aria-hidden="true">◔</span>
                <div><strong>Échéances suivies</strong><small>Alertes visuelles avant et après le délai</small></div>
            </li>
            <li>
                <span class="auth__ico" aria-hidden="true">◍</span>
                <div><strong>Équipe invitée</strong><small>Un lien suffit pour rejoindre un tableau</small></div>
            </li>
        </ul>

        <p class="auth__foot"><?= date('Y') ?> · <?= e($appName ?? 'Kanban Collaboratif') ?> · Version <?= e(\App\Support\Deployment::version()) ?></p>
    </aside>

    <!-- Formulaire -->
    <div class="auth__panel">
        <div class="auth__formwrap">
            <header class="auth__head">
                <span class="auth__mark auth__mark--sm" aria-hidden="true">K</span>
                <div>
                    <h1>Connexion</h1>
                    <p class="auth__sub">Accédez à vos tableaux Kanban.</p>
                </div>
            </header>

            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert--<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>

            <form method="post" action="<?= url('/login') ?>" class="auth__form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirect ?? '') ?>">

                <label class="field">
                    <span class="field__label">Adresse email ou nom de contributeur</span>
                    <span class="field__wrap">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>
                        </svg>
                        <input type="text" name="email" id="login-email"
                               placeholder="Nom ou adresse email"
                               required autocomplete="username" autofocus
                               spellcheck="false">
                    </span>
                </label>

                <label class="field">
                    <span class="field__label">
                        Mot de passe
                        <a class="field__aside" href="<?= url('/password') ?>" tabindex="-1">Oublié ?</a>
                    </span>
                    <span class="field__wrap">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                        </svg>
                        <input type="password" name="password" id="login-password"
                               placeholder="••••••••"
                               required autocomplete="current-password">
                        <button class="field__toggle" type="button" data-toggle-password
                                aria-label="Afficher le mot de passe" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </span>
                </label>

                <button class="btn btn--primary btn--block btn--lg auth__submit" type="submit">
                    Se connecter
                </button>
            </form>

            <div class="auth__links">
                <?php if (!empty($allowRegistration)): ?>
                    <p>Pas encore de compte ? <a href="<?= url('/register') ?>">Créer un compte administrateur</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
</body>
</html>
