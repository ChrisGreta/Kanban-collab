<?php /** Vue calendrier des échéances. */ ?>
<section class="pagehead">
    <div>
        <h1>Calendrier des échéances</h1>
        <p class="pagehead__sub"><?= e($monthLabel) ?><?= $board !== null ? ' · ' . e($board['title']) : '' ?></p>
    </div>
    <div class="pagehead__actions">
        <?php if ($board !== null): ?>
            <a class="btn btn--ghost" href="<?= url('/boards/' . $board['slug']) ?>">Retour au tableau</a>
        <?php endif; ?>
        <a class="btn btn--ghost" href="<?= e(url('/calendar?' . http_build_query(array_filter(['month' => $prevMonth, 'board' => $board['id'] ?? null])))) ?>">← Mois précédent</a>
        <a class="btn btn--ghost" href="<?= e(url('/calendar?' . http_build_query(array_filter(['month' => $nextMonth, 'board' => $board['id'] ?? null])))) ?>">Mois suivant →</a>
    </div>
</section>

<div class="calendar" data-calendar>
    <div class="calendar__weekdays">
        <?php foreach (['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'] as $d): ?><span><?= $d ?></span><?php endforeach; ?>
    </div>
    <div class="calendar__grid">
        <?php foreach ($days as $day): ?>
            <div class="calendar__day<?= $day['isToday'] ? ' is-today' : '' ?><?= $day['inMonth'] ? '' : ' is-outside' ?>"
                 data-date="<?= e($day['date']) ?>">
                <span class="calendar__num"><?= (int) $day['number'] ?></span>
                <ul class="calendar__cards">
                    <?php foreach ($day['cards'] as $card): ?>
                        <li class="calcard calcard--<?= e($card['due_status']) ?>"
                            title="<?= e($card['title']) ?>"
                            data-board="<?= e($card['board_slug']) ?>">
                            <?= e(\App\Support\Str::limit($card['title'], 42)) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </div>
</div>
