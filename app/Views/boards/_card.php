<?php /** Carte de tableau (grille) — squelette HTML. */ ?>
<article class="boardcard<?= !empty($board['is_archived']) ? ' boardcard--archived' : '' ?>"
         data-board-id="<?= (int) $board['id'] ?>"
         data-board-slug="<?= e($board['slug']) ?>"
         style="--board: <?= e($board['color'] ?: '#2563eb') ?>">
    <a class="boardcard__link" href="<?= url('/boards/' . $board['slug']) ?>">
        <header class="boardcard__head">
            <h3><?= e($board['title']) ?></h3>
            <?php if (!empty($board['is_archived'])): ?><span class="tag tag--muted">Archivé</span><?php endif; ?>
        </header>
        <?php if (!empty($board['description'])): ?>
            <p class="boardcard__desc"><?= e(\App\Support\Str::limit($board['description'], 110)) ?></p>
        <?php endif; ?>
        <div class="boardcard__meta">
            <span class="boardcard__stat"><?= (int) $board['card_count'] ?> carte(s)</span>
            <span class="boardcard__stat boardcard__stat--done"><?= (int) $board['done_count'] ?> terminée(s)</span>
            <?php if ((int) $board['late_count'] > 0): ?>
                <span class="boardcard__stat boardcard__stat--late">⚠ <?= (int) $board['late_count'] ?> en retard</span>
            <?php endif; ?>
        </div>
        <div class="boardcard__progress" role="progressbar"
             aria-valuemin="0" aria-valuemax="<?= max(1, (int) $board['card_count']) ?>"
             aria-valuenow="<?= (int) $board['done_count'] ?>">
            <span style="width: <?= (int) $board['card_count'] > 0 ? round((int) $board['done_count'] / (int) $board['card_count'] * 100) : 0 ?>%"></span>
        </div>
    </a>
    <?php if ($isAdmin && isset($folders)): ?>
        <label class="boardcard__folder">
            <span>Dossier</span>
            <select data-board-folder data-board-id="<?= (int) $board['id'] ?>"
                    aria-label="Dossier du tableau <?= e($board['title']) ?>">
                <option value="">Sans dossier</option>
                <?php foreach ($folders as $folder): ?>
                    <option value="<?= (int) $folder['id'] ?>"<?= (int) ($board['folder_id'] ?? 0) === (int) $folder['id'] ? ' selected' : '' ?>><?= e($folder['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php endif; ?>
    <div class="boardcard__actions">
        <?php if ($isAdmin): ?>
        <button class="iconbtn iconbtn--sm" type="button" data-action="duplicate-board" data-id="<?= (int) $board['id'] ?>" title="Dupliquer">⧉</button>
        <?php endif; ?>
        <button class="iconbtn iconbtn--sm" type="button" data-action="archive-board" data-id="<?= (int) $board['id'] ?>" data-archived="<?= !empty($board['is_archived']) ? '1' : '0' ?>" title="Archiver / restaurer">▣</button>
    </div>
</article>
