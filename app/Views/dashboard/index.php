<?php /** Tableau de bord : statistiques + graphiques Chart.js. */ ?>
<section class="pagehead">
    <div>
        <h1>Tableau de bord</h1>
        <p class="pagehead__sub">Vue d'ensemble de vos projets · <?= e(date('d/m/Y')) ?></p>
    </div>
    <?php if ($isAdmin): ?>
        <div class="pagehead__actions">
            <button class="btn btn--primary" type="button" data-action="new-board">+ Nouveau tableau</button>
        </div>
    <?php endif; ?>
</section>

<div class="statgrid" data-dashboard-stats>
    <article class="statcard">
        <span class="statcard__label">Tableaux</span>
        <strong class="statcard__value" data-stat="boards">—</strong>
        <span class="statcard__hint" data-stat="boardsArchived"></span>
    </article>
    <article class="statcard statcard--open">
        <span class="statcard__label">Cartes ouvertes</span>
        <strong class="statcard__value" data-stat="openCards">—</strong>
    </article>
    <article class="statcard statcard--done">
        <span class="statcard__label">Cartes terminées</span>
        <strong class="statcard__value" data-stat="doneCards">—</strong>
    </article>
    <article class="statcard statcard--late">
        <span class="statcard__label">Cartes en retard</span>
        <strong class="statcard__value" data-stat="lateCards">—</strong>
    </article>
</div>

<div class="grid grid--2">
    <section class="panel">
        <header class="panel__head">
            <h2>Répartition des tâches</h2>
            <p class="panel__sub">Nombre de cartes par colonne, tous tableaux confondus.</p>
        </header>
        <div class="panel__body chartbox">
            <canvas id="chart-columns" height="260" aria-label="Répartition des tâches par colonne" role="img"></canvas>
        </div>
    </section>

    <section class="panel">
        <header class="panel__head">
            <h2>Tâches par membre</h2>
            <p class="panel__sub">Charge de travail des membres d'équipe.</p>
        </header>
        <div class="panel__body chartbox">
            <canvas id="chart-members" height="260" aria-label="Tâches par membre" role="img"></canvas>
        </div>
    </section>
</div>

<section class="panel">
    <header class="panel__head">
        <h2>Activité récente</h2>
        <p class="panel__sub">Journal automatique des actions sur vos tableaux.</p>
    </header>
    <ul class="activityfeed" data-dashboard-activity>
        <li class="activityfeed__empty">Chargement…</li>
    </ul>
</section>
