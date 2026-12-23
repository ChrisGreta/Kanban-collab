<?php /** Carte affichée dans une colonne. */ $memberView = !empty($memberView); ?>
<article class="card<?= (int) $card['checklist_total'] > 0 && (int) $card['checklist_total'] === (int) $card['checklist_done'] ? ' card--complete' : '' ?><?= $memberView && empty($canEdit) ? ' card--readonly' : '' ?>"
         data-card-id="<?= (int) $card['id'] ?>"<?= $memberView ? ' data-member-card role="button" aria-label="Ouvrir la carte ' . e($card['title']) . '"' : ' draggable="true"' ?>
         <?php if ($memberView): ?>
         data-members="<?= e(implode(',', array_column($card['assignees'], 'id'))) ?>"
         data-labels="<?= e(implode(',', array_column($card['labels'], 'id'))) ?>"
         data-due-status="<?= e($card['due_status']) ?>" data-due-days="<?= e((string) ($card['due_days'] ?? '')) ?>"
         data-due-date="<?= e($card['due_date'] ?? '') ?>"<?= !empty($canEdit) ? ' draggable="true"' : '' ?>
         <?php endif; ?> tabindex="0"
         style="--card-accent: <?= e($card['labels'][0]['color'] ?? 'transparent') ?>">
    <h3 class="card__title"><span><?= e($card['title']) ?></span><?php if (!empty($card['emoji'])): ?><span class="card__emoji"><?= e($card['emoji']) ?></span><?php endif; ?></h3>

    <div class="card__badges">
        <?php if ($memberView && empty($canEdit)): ?><span class="card__badge">Lecture seule</span><?php endif; ?>
        <?php if (in_array($card['due_status'], ['ok', 'soon', 'late'], true)): ?>
            <span class="card__due card__due--<?= e($card['due_status']) ?>">
                <?= e(format_date($card['due_date'], 'd/m')) ?>
                <?php if ($card['due_status'] === 'late'): ?><span class="card__late"><?= e($card['due_label']) ?></span><?php endif; ?>
            </span>
        <?php endif; ?>
        <?php if ($card['priority'] !== null): ?>
            <span class="card__badge card__priority card__priority--<?= e($card['priority']) ?>" aria-label="Priorité : <?= e(\App\Models\Card::PRIORITIES[$card['priority']]) ?>"><?= e(\App\Models\Card::PRIORITIES[$card['priority']]) ?></span>
        <?php endif; ?>
        <?php if ((int) $card['comment_count'] > 0): ?>
            <span class="card__badge">💬 <?= (int) $card['comment_count'] ?></span>
        <?php endif; ?>
        <?php if ((int) $card['checklist_total'] > 0): ?>
            <span class="card__badge">☑ <?= (int) $card['checklist_done'] ?>/<?= (int) $card['checklist_total'] ?></span>
        <?php endif; ?>
    </div>

    <?php if (!empty($card['description'])): ?>
        <p class="card__desc"><?= e(\App\Support\Str::limit(\App\Support\Sanitizer::plain((string) $card['description']), 120)) ?></p>
    <?php endif; ?>

    <?php if ($card['assignees'] !== [] || $card['labels'] !== []): ?>
        <footer class="card__foot">
            <?php if ($card['assignees'] !== []): ?>
                <span class="card__assignees">
                    <?php foreach ($card['assignees'] as $assignee): ?>
                        <span class="avatar avatar--sm" style="--avatar: <?= e($assignee['color']) ?>"
                              title="<?= e($assignee['name']) ?>">
                            <?php if (!empty($assignee['avatar_url'])): ?><img class="avatar__image" src="<?= e($assignee['avatar_url']) ?>" alt=""><?php else: ?><?= e($assignee['initials']) ?><?php endif; ?>
                        </span>
                    <?php endforeach; ?>
                </span>
            <?php endif; ?>
            <?php if ($card['labels'] !== []): ?>
                <span class="card__labels">
                    <?php foreach ($card['labels'] as $label): ?>
                        <span class="chip" style="--chip: <?= e($label['color']) ?>" title="<?= e($label['name']) ?>"><?= e($label['name']) ?></span>
                    <?php endforeach; ?>
                </span>
            <?php endif; ?>
        </footer>
    <?php endif; ?>
</article>
