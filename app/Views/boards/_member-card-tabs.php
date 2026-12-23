<div data-card-tabs>
    <?= \App\Core\View::partial('boards/_card-tabs', ['tabsId' => 'member-' . $cardId]) ?>
    <section class="modal__section tab-panel" id="member-<?= $cardId ?>-comments" role="tabpanel" aria-labelledby="member-<?= $cardId ?>-comments-tab" data-member-section="comments">
        <ul class="comments">
            <?php if ($card['comments'] === []): ?><li class="hint">Aucun commentaire pour l’instant.</li><?php endif; ?>
            <?php foreach ($card['comments'] as $comment): ?>
                <li class="comment">
                    <span class="avatar avatar--sm" style="--avatar:<?= e($comment['color']) ?>" title="<?= e($comment['author_name']) ?>">
                        <?php if (!empty($comment['avatar_url'])): ?><img class="avatar__image" src="<?= e($comment['avatar_url']) ?>" alt=""><?php else: ?><?= e($comment['initials']) ?><?php endif; ?>
                    </span>
                    <div class="comment__body">
                        <div class="comment__head">
                            <strong><?= e($comment['author_name']) ?></strong>
                            <time><?= e(relative_time($comment['created_at'])) ?></time>
                            <span class="spacer" style="flex:1"></span>
                            <?php if ($canEdit && (int) ($comment['member_author_id'] ?? 0) === (int) $board['member_id']): ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="card_id" value="<?= $cardId ?>">
                                    <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
                                    <button class="comment__del" type="submit" name="action" value="comment_delete" aria-label="Supprimer mon commentaire">×</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <div class="comment__text"><?= \App\Support\Sanitizer::rich((string) $comment['content']) ?></div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($canEdit): ?>
            <form method="post" class="comments__add">
                <?= csrf_field() ?>
                <input type="hidden" name="card_id" value="<?= $cardId ?>">
                <input type="hidden" name="action" value="comment">
                <textarea name="content" required maxlength="5000" placeholder="Écrire un commentaire…" aria-label="Commentaire"></textarea>
                <button class="btn btn--primary btn--sm" type="submit">Commenter</button>
            </form>
        <?php endif; ?>
    </section>
    <section class="modal__section tab-panel" id="member-<?= $cardId ?>-activity" role="tabpanel" aria-labelledby="member-<?= $cardId ?>-activity-tab" data-member-section="activity" hidden>
        <ul class="activityfeed activityfeed--sm">
            <?php if ($card['activities'] === []): ?><li class="activityfeed__empty">Aucune activité enregistrée.</li><?php endif; ?>
            <?php foreach ($card['activities'] as $activity): ?>
                <li><strong><?= e($activity['user_name']) ?></strong> <?= e($activity['description']) ?> <time><?= e(relative_time($activity['created_at'])) ?></time></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
