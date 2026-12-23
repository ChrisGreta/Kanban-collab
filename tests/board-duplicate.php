<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Tests réservés à la ligne de commande.');
}

$root = dirname(__DIR__);
define('APP_PATH', $root . '/app');
define('PUBLIC_PATH', $root . '/public');
spl_autoload_register(static function (string $class) use ($root): void {
    if (str_starts_with($class, 'App\\')) {
        require $root . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});
require $root . '/app/helpers.php';

$configFile = $root . '/config/config.php';
if (!is_file($configFile)) {
    throw new RuntimeException('Configuration locale introuvable.');
}
$config = require $configFile;
$config['db']['prefix'] = 'test_duplicate_' . bin2hex(random_bytes(6)) . '_';
\App\Core\Config::load($config);
$pdo = \App\Core\Database::pdo();
$schema = file_get_contents($root . '/database/schema.sql');
if ($schema === false || !preg_match_all('/CREATE TABLE IF NOT EXISTS `([^`]+)` \\(.*?\\) ENGINE=InnoDB[^;]+;/s', $schema, $tables, PREG_SET_ORDER)) {
    throw new RuntimeException('Schéma de test introuvable.');
}
foreach ($tables as $table) {
    $sql = preg_replace('/^\\s*CONSTRAINT [^\\r\\n]+/m', '', $table[0]);
    $sql = preg_replace('/,\\s*\\) ENGINE=/', "\n) ENGINE=", $sql);
    $sql = str_replace('CREATE TABLE IF NOT EXISTS `' . $table[1] . '`', 'CREATE TEMPORARY TABLE `' . \App\Core\Database::table($table[1]) . '`', $sql);
    $pdo->exec($sql);
}

use App\Core\Database;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Card;
use App\Models\ChecklistItem;
use App\Models\Column;
use App\Models\Label;
use App\Models\Member;
use App\Models\MemberNotification;
use App\Models\MemberViewLink;
use App\Models\User;

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$adminId = User::createUser('Admin test', 'admin@example.invalid', 'test-password', User::ROLE_ADMIN);
$contributorId = User::createUser('Contributeur test', 'user@example.invalid', 'test-password');
$secondContributorId = User::createUser('Autre contributeur', 'second@example.invalid', 'test-password');
$juniorId = User::createUser('Junior test', null, 'test-password', User::ROLE_JUNIOR);
$admin = User::find($adminId);
$title = str_repeat('T', 150);
$sourceId = Board::create([
    'title' => $title, 'slug' => 'tableau-test', 'description' => 'Description',
    'color' => '#123456', 'owner_id' => $adminId, 'is_archived' => 1,
    'archived_at' => '2025-01-02 03:04:05',
]);
BoardMember::add($sourceId, $adminId, 'admin');
BoardMember::add($sourceId, $contributorId);
BoardMember::add($sourceId, $secondContributorId);
BoardMember::add($sourceId, $juniorId);
expect(BoardMember::isMember($sourceId, $contributorId) && BoardMember::isMember($sourceId, $secondContributorId), 'Plusieurs contributeurs doivent pouvoir partager un tableau.');
$_SESSION['user_id'] = $adminId;
User::resetCurrent();
$_POST = ['role' => 'contributor'];
(new \App\Controllers\Api\AuthApiController())->updateUser((string) $juniorId);
expect(User::find($juniorId)['role'] === User::ROLE_CONTRIBUTOR, 'La promotion du junior sur un tableau partagé a échoué.');
$assignableContributors = array_values(array_filter(
    Member::listForBoard($sourceId),
    static fn(array $member): bool => $member['is_contributor']
));
expect(count($assignableContributors) === 3, 'Les comptes contributeurs du tableau doivent être présents parmi les membres assignables.');
$linkedContributor = Database::fetch(
    'SELECT id FROM `' . Member::tableName() . '` WHERE board_id = :board AND user_id = :user',
    ['board' => $sourceId, 'user' => $contributorId]
);
expect($linkedContributor !== null
    && Card::validateAssignees([(int) $linkedContributor['id']], $sourceId) === [(int) $linkedContributor['id']],
    'Un contributeur doit pouvoir être affecté à une carte.');
$avatarFile = str_repeat('a', 32) . '.png';
User::modify($contributorId, ['avatar_path' => $avatarFile]);
$linkedMember = array_values(array_filter(
    Member::listForBoard($sourceId),
    static fn(array $member): bool => $member['name'] === 'Contributeur test'
))[0];
expect($linkedMember['avatar_url'] === url('/public/upload/avatars/' . $avatarFile),
    'L’avatar du compte contributeur doit être utilisé par son membre assignable.');
expect(\App\Support\AvatarImage::url('../avatar.png') === null,
    'Un chemin d’avatar invalide ne doit pas être exposé.');
$columnId = Column::create([
    'board_id' => $sourceId, 'title' => 'Colonne', 'color' => '#112233',
    'position' => 7, 'wip_limit' => 3,
]);
$secondColumnId = Column::create([
    'board_id' => $sourceId, 'title' => 'Autre colonne', 'color' => '#445566', 'position' => 7,
]);
$memberId = Member::create([
    'board_id' => $sourceId, 'name' => 'Membre test', 'initials' => 'MT',
    'color' => '#123456', 'email' => 'member@example.invalid', 'created_by' => $adminId,
]);
$secondMemberId = Member::create([
    'board_id' => $sourceId, 'name' => 'Autre membre', 'initials' => 'AM', 'color' => '#654321',
]);
expect((int) Member::findByName($sourceId, 'Membre test')['id'] === $memberId, 'Le nom du membre doit être reconnu.');
expect(Member::findByName($sourceId, 'member@example.invalid') === null, 'L’email ne doit pas servir de nom de membre.');
$token = str_repeat('a', 64);
$access = ['id' => $sourceId, 'member_id' => $memberId];
expect(!MemberViewLink::sessionHasAccess($token), 'Le lien doit demander une identification initiale.');
expect(!MemberViewLink::identifyForSession($token, $access, 'Autre membre'), 'Le nom d’un autre membre ne doit pas autoriser ce lien.');
expect(!MemberViewLink::sessionHasAccess($token), 'Une identification incorrecte ne doit pas autoriser la session.');
expect(MemberViewLink::identifyForSession($token, $access, 'Membre test'), 'Le nom du membre associé doit être accepté.');
expect(MemberViewLink::sessionHasAccess($token), 'L’identification doit autoriser la session pour ce lien.');
expect(!MemberViewLink::sessionHasAccess(str_repeat('b', 64)), 'L’accès ne doit pas s’étendre aux autres liens.');
$labelId = Label::create(['board_id' => $sourceId, 'name' => 'Important', 'color' => '#abcdef']);
$cardIds = [];
foreach ([null, '2025-02-01 10:00:00'] as $index => $archivedAt) {
    $cardId = Card::create([
        'board_id' => $sourceId, 'column_id' => $index === 0 ? $columnId : $secondColumnId, 'title' => 'Carte ' . $index,
        'description' => '<p>Texte</p>', 'emoji' => '✅', 'due_date' => '2026-03-04', 'priority' => 'high',
        'completed_at' => '2025-01-03 04:05:06', 'position' => $index,
        'created_by' => $adminId, 'archived_at' => $archivedAt,
        'created_at' => '2025-01-01 01:02:03', 'updated_at' => '2025-01-04 01:02:03',
    ]);
    Card::setAssignees($cardId, [$memberId, $secondMemberId]);
    Card::attachLabel($cardId, $labelId);
    ChecklistItem::create(['card_id' => $cardId, 'content' => 'Étape', 'is_done' => 1, 'position' => 2]);
    Database::insert('comments', ['card_id' => $cardId, 'content' => 'Commentaire']);
    Database::insert('attachments', ['card_id' => $cardId, 'original_name' => 'file.pdf', 'stored_name' => 'file.pdf']);
    $cardIds[] = $cardId;
}

$copyId = Board::duplicate($sourceId, $admin);
$copy = Board::find($copyId);
expect($copy['title'] === str_repeat('T', 142) . ' (copie)', 'Le suffixe du titre long est absent.');
expect($copy['slug'] !== 'tableau-test' && (int) $copy['is_archived'] === 1 && $copy['archived_at'] === '2025-01-02 03:04:05', 'Propriétés du tableau incorrectes.');
expect(BoardMember::isMember($copyId, $adminId) && !BoardMember::isMember($copyId, $contributorId), 'Les accès sont incorrects.');
$columns = Column::listForBoard($copyId);
expect(count($columns) === 2 && $columns[0]['position'] === 7 && $columns[0]['wip_limit'] === 3 && $columns[0]['color'] === '#112233', 'Colonne incorrecte.');
$cards = Database::fetchAll('SELECT * FROM `' . Card::tableName() . '` WHERE board_id = :board ORDER BY position', ['board' => $copyId]);
expect(count($cards) === 2, 'Toutes les cartes ne sont pas copiées.');
foreach ($cards as $index => $card) {
    $original = Card::find($cardIds[$index]);
    foreach (['title', 'description', 'emoji', 'due_date', 'priority', 'completed_at', 'position', 'archived_at', 'created_by', 'created_at', 'updated_at'] as $field) {
        expect($card[$field] === $original[$field], 'Propriété de carte incorrecte : ' . $field);
    }
    $detail = Card::detail((int) $card['id']);
    expect(count($detail['assignees']) === 2 && array_column($detail['assignees'], 'name') === ['Autre membre', 'Membre test'], 'Affectations absentes.');
    expect((int) $card['column_id'] === $columns[$index]['id'], 'La carte est dans la mauvaise colonne.');
    expect((int) $card['assigned_member_id'] === $detail['assignees'][1]['id'], 'Affectation principale incorrecte.');
    expect(count($detail['labels']) === 1 && $detail['labels'][0]['name'] === 'Important', 'Étiquette absente.');
    expect(count($detail['checklist']) === 1 && $detail['checklist'][0]['is_done'] === 1, 'Checklist absente.');
    expect($detail['comments'] === [] && $detail['attachments'] === [], 'Commentaire ou pièce jointe copié.');
}

try {
    BoardMember::add($copyId, $secondContributorId);
    throw new RuntimeException('Un contributeur a été affecté à deux tableaux.');
} catch (\App\Core\HttpException $e) {
    expect($e->status() === 409, 'La limite d’un tableau par contributeur doit être conservée.');
}

$cardApi = new \App\Controllers\Api\CardApiController();
$_POST = ['title' => 'Carte source avec historique', 'priority' => 'medium'];
$cardApi->update((string) $cardIds[0]);
$firstChecklistItem = ChecklistItem::listForCard($cardIds[0])[0];
$secondChecklistItem = ChecklistItem::add($cardIds[0], 'Deuxième étape');
$_POST = ['ordered_ids' => [$secondChecklistItem['id'], $firstChecklistItem['id']]];
$reorderedChecklist = $cardApi->reorderChecklist((string) $cardIds[0])->data;
expect(array_column($reorderedChecklist, 'id') === [$secondChecklistItem['id'], $firstChecklistItem['id']],
    'Le réordonnancement de la checklist doit être persisté.');

$cardCopy = $cardApi->duplicate((string) $cardIds[0])->data;
expect($cardCopy['title'] === 'Copie de Carte source avec historique', 'Le titre de la carte dupliquée est incorrect.');
expect(count($cardCopy['checklist']) === 2 && $cardCopy['checklist'][0]['content'] === 'Deuxième étape',
    'La checklist et son ordre doivent être copiés.');
expect(count($cardCopy['labels']) === 1 && count($cardCopy['assignees']) === 2,
    'Les étiquettes et affectations de la carte doivent être copiées.');
expect($cardCopy['comments'] === [] && $cardCopy['attachments'] === [],
    'Les commentaires et pièces jointes ne doivent pas être copiés.');
$copyActivities = \App\Models\Activity::listForCard((int) $cardCopy['id']);
expect(count($copyActivities) === 1 && $copyActivities[0]['action'] === 'card.duplicated',
    'L’historique de la carte source ne doit pas être copié.');

$_POST = ['title' => 'Carte prioritaire', 'priority' => 'medium'];
$created = $cardApi->store((string) $columnId)->data;
expect($created['priority'] === 'medium', 'La priorité doit être enregistrée à la création.');
$_POST = ['title' => 'Carte prioritaire', 'priority' => 'medium', 'assigned_member_ids' => [$memberId]];
$cardApi->update((string) $created['id']);
expect((int) Database::fetchColumn(
    'SELECT COUNT(*) FROM `' . MemberNotification::tableName() . '` WHERE card_id = :card AND member_id = :member AND type = :type',
    ['card' => $created['id'], 'member' => $memberId, 'type' => 'assigned']
) === 1, 'Une nouvelle affectation doit être notifiée.');
$_POST = ['title' => 'Carte modifiée', 'priority' => 'low'];
$updated = $cardApi->update((string) $cardIds[0])->data;
expect($updated['priority'] === 'low', 'La priorité doit être enregistrée.');
$priorityNotifications = Database::fetchAll(
    'SELECT * FROM `' . MemberNotification::tableName() . '` WHERE card_id = :card AND member_id = :member AND type = :type',
    ['card' => $cardIds[0], 'member' => $memberId, 'type' => 'priority']
);
expect(count($priorityNotifications) === 2 && str_contains(end($priorityNotifications)['body'], 'basse'),
    'Toute priorité indiquée doit notifier les membres affectés.');
$_POST = ['title' => 'Carte modifiée'];
$updated = $cardApi->update((string) $cardIds[0])->data;
expect($updated['priority'] === 'low', 'Une mise à jour sans priorité doit conserver sa valeur.');
$unchangedPriorityCount = (int) Database::fetchColumn(
    'SELECT COUNT(*) FROM `' . MemberNotification::tableName() . '` WHERE card_id = :card AND member_id = :member AND type = :type',
    ['card' => $cardIds[0], 'member' => $memberId, 'type' => 'priority']
);
expect($unchangedPriorityCount === 2, 'Une priorité inchangée ne doit pas générer une nouvelle notification.');
$_POST = ['title' => 'Carte modifiée', 'priority' => null];
$updated = $cardApi->update((string) $cardIds[0])->data;
expect($updated['priority'] === null, 'La priorité doit pouvoir être effacée.');
$_POST = ['title' => 'Carte modifiée', 'priority' => 'invalid'];
try {
    $cardApi->update((string) $cardIds[0]);
    throw new RuntimeException('Priorité invalide acceptée.');
} catch (\App\Core\HttpException $e) {
    expect($e->status() === 422, 'Une priorité invalide doit être refusée.');
}

$memberAction = new ReflectionMethod(\App\Controllers\Web\ReadOnlyBoardController::class, 'applyAction');
$memberController = new \App\Controllers\Web\ReadOnlyBoardController();
$access = ['id' => $sourceId, 'member_id' => $memberId, 'member_name' => 'Membre test'];
$_POST = [
    'action' => 'save_card', 'card_id' => (string) $cardIds[0], 'title' => 'Carte membre',
    'column_id' => (string) $columnId, 'priority' => 'high', 'assigned_member_ids' => [$memberId, $secondMemberId],
];
$memberAction->invoke($memberController, $access);
expect(Card::find($cardIds[0])['priority'] === 'high', 'La priorité doit pouvoir être modifiée par un membre affecté.');
$_POST['priority'] = 'invalid';
try {
    $memberAction->invoke($memberController, $access);
    throw new RuntimeException('Priorité membre invalide acceptée.');
} catch (\App\Core\HttpException $e) {
    expect($e->status() === 422, 'La priorité membre invalide doit être refusée.');
}
$_POST['priority'] = '';
$memberAction->invoke($memberController, $access);
expect(Card::find($cardIds[0])['priority'] === null, 'Un membre doit pouvoir effacer la priorité.');
$access['member_id'] = 99999;
try {
    $memberAction->invoke($memberController, $access);
    throw new RuntimeException('Modification autorisée à un membre non affecté.');
} catch (\App\Core\HttpException $e) {
    expect($e->status() === 403, 'Un membre non affecté doit être refusé.');
}

$memberCardId = Card::create([
    'board_id' => $sourceId, 'column_id' => $columnId, 'title' => 'Carte membre test',
    'position' => Card::nextPosition($columnId),
]);
Card::setAssignees($memberCardId, [$memberId]);
$access = ['id' => $sourceId, 'slug' => 'tableau-test', 'member_id' => $memberId, 'member_name' => 'Membre test'];
$_POST = [
    'action' => 'save_card', 'card_id' => (string) $memberCardId, 'title' => 'Carte complète',
    'column_id' => (string) $columnId, 'priority' => '', 'emoji' => '✅', 'completed' => '1',
    'assigned_member_ids' => [$memberId], 'label_ids' => [$labelId],
];
Database::transaction(static fn() => $memberAction->invoke($memberController, $access));
$memberCard = Card::detail($memberCardId);
expect($memberCard['emoji'] === '✅' && $memberCard['completed_at'] !== null && count($memberCard['labels']) === 1,
    'Le membre doit pouvoir modifier les champs et étiquettes de sa carte.');
$_POST['assigned_member_ids'] = [$secondMemberId];
try {
    Database::transaction(static fn() => $memberAction->invoke($memberController, $access));
    throw new RuntimeException('Désaffectation personnelle autorisée.');
} catch (\App\Core\HttpException $e) {
    expect($e->status() === 403, 'Un membre ne doit pas pouvoir retirer sa propre affectation.');
}
expect(array_column(Card::assigneesOf($memberCardId), 'id') === [$memberId], 'La désaffectation refusée ne doit rien modifier.');
$_POST['assigned_member_ids'] = [$memberId];
$_POST['title'] = 'Modification annulée';
$_POST['label_ids'] = [999999];
try {
    Database::transaction(static fn() => $memberAction->invoke($memberController, $access));
    throw new RuntimeException('Étiquette étrangère acceptée.');
} catch (\App\Core\HttpException $e) {
    expect($e->status() === 422, 'Une étiquette étrangère doit être refusée.');
}
expect(Card::find($memberCardId)['title'] === 'Carte complète', 'Une erreur doit annuler toute la modification.');
$_POST = ['action' => 'move_card', 'card_id' => (string) $memberCardId, 'column_id' => (string) $secondColumnId, 'position' => '0'];
Database::transaction(static fn() => $memberAction->invoke($memberController, $access));
expect((int) Card::find($memberCardId)['column_id'] === $secondColumnId, 'Le déplacement de la carte affectée a échoué.');
foreach (['move_card', 'save_card', 'comment', 'attachment_add', 'archive_card', 'delete_card'] as $action) {
    $_POST = ['action' => $action, 'card_id' => (string) $memberCardId, 'column_id' => (string) $columnId, 'position' => '0'];
    $foreignAccess = $access;
    $foreignAccess['member_id'] = $secondMemberId;
    try {
        Database::transaction(static fn() => $memberAction->invoke($memberController, $foreignAccess));
        throw new RuntimeException('Action non affectée autorisée : ' . $action);
    } catch (\App\Core\HttpException $e) {
        expect($e->status() === 403, 'Une carte non affectée doit rester en lecture seule.');
    }
}
foreach (['archive_card', 'delete_card'] as $action) {
    $_POST = ['action' => $action, 'card_id' => (string) $memberCardId];
    try {
        Database::transaction(static fn() => $memberAction->invoke($memberController, $access));
        throw new RuntimeException('Action de suppression ou archivage autorisée.');
    } catch (\App\Core\HttpException $e) {
        expect($e->status() === 422, 'Le membre ne doit pas archiver ou supprimer de carte.');
    }
}
$_POST = ['action' => 'comment', 'card_id' => (string) $memberCardId, 'content' => 'Commentaire membre'];
Database::transaction(static fn() => $memberAction->invoke($memberController, $access));
$memberComment = \App\Models\Comment::listForCard($memberCardId)[0];
expect((int) $memberComment['member_author_id'] === $memberId, 'L’auteur membre du commentaire doit être conservé.');
$_POST = ['action' => 'comment_delete', 'card_id' => (string) $memberCardId, 'comment_id' => (string) $memberComment['id']];
Database::transaction(static fn() => $memberAction->invoke($memberController, $access));
expect(\App\Models\Comment::listForCard($memberCardId) === [], 'Le membre doit pouvoir supprimer son propre commentaire.');
Card::setAssignees($memberCardId, [$memberId, $secondMemberId]);
$otherCommentId = \App\Models\Comment::create([
    'card_id' => $memberCardId, 'member_author_id' => $secondMemberId,
    'member_author_name' => 'Autre membre', 'content' => 'Commentaire étranger',
]);
$otherAttachmentId = \App\Models\Attachment::create([
    'card_id' => $memberCardId, 'member_author_id' => $secondMemberId,
    'original_name' => 'autre.pdf', 'stored_name' => 'autre.pdf',
]);
foreach (['comment_delete' => ['comment_id' => $otherCommentId], 'attachment_delete' => ['attachment_id' => $otherAttachmentId]] as $action => $id) {
    $_POST = array_merge(['action' => $action, 'card_id' => (string) $memberCardId], $id);
    try {
        Database::transaction(static fn() => $memberAction->invoke($memberController, $access));
        throw new RuntimeException('Suppression d’un contenu étranger autorisée.');
    } catch (\App\Core\HttpException $e) {
        expect($e->status() === 403, 'Un membre ne doit pas supprimer le contenu d’un autre auteur.');
    }
}
Card::setAssignees($memberCardId, [$memberId]);
Database::delete(MemberNotification::tableName(), 'card_id = :card', ['card' => $memberCardId]);

$memberCard = Card::detail($memberCardId);
$memberCard['activities'] = \App\Models\Activity::listForCard($memberCardId, 20);
$viewParams = [
    'card' => $memberCard, 'column' => Column::find($secondColumnId), 'columns' => Column::listForBoard($sourceId),
    'board' => ['member_id' => $secondMemberId], 'members' => Member::listForBoard($sourceId),
    'labels' => Label::listForBoard($sourceId), 'attachmentsEnabled' => true,
];
$readOnlyHtml = \App\Core\View::partial('boards/_member-card-dialog', $viewParams);
expect(!preg_match('/<(?:form|input|textarea|select)\b/i', $readOnlyHtml), 'La carte en lecture seule ne doit présenter aucun formulaire.');
$viewParams['board']['member_id'] = $memberId;
$editableHtml = \App\Core\View::partial('boards/_member-card-dialog', $viewParams);
expect(str_contains($editableHtml, 'name="title"') && str_contains($editableHtml, 'name="label_ids[]"'),
    'La carte affectée doit présenter les champs modifiables.');
expect(str_contains($editableHtml, 'disabled') && str_contains($editableHtml, 'Vous ne pouvez pas retirer votre propre affectation.'),
    'L’affectation du membre doit être verrouillée dans son formulaire.');
expect(str_contains($readOnlyHtml, 'role="tab"') && str_contains($readOnlyHtml, 'role="tabpanel"'),
    'La carte doit proposer les onglets commentaires et activités.');
foreach (['low' => 'Basse', 'medium' => 'Moyenne', 'high' => 'Urgente'] as $priority => $label) {
    $memberCard['priority'] = $priority;
    $preview = \App\Core\View::partial('boards/_card-kanban', ['card' => $memberCard, 'memberView' => true]);
    expect(str_contains($preview, 'card__priority--' . $priority) && str_contains($preview, '>' . $label . '</span>'),
        'La priorité doit apparaître avec sa couleur et sans préfixe dans l’aperçu.');
}

Board::modify($sourceId, ['is_archived' => 0, 'archived_at' => null]);
expect(in_array((int) $linkedContributor['id'], \App\Models\MemberNotification::membersForUser(User::find($contributorId)), true),
    'Les notifications d’une affectation contributeur doivent être associées au bon compte.');
$_POST = ['column_id' => (string) $secondColumnId, 'position' => 0];
$cardApi->move((string) $created['id']);
$movedNotifications = array_filter(
    MemberNotification::listForMember($memberId),
    static fn(array $notification): bool => (int) $notification['card_id'] === (int) $created['id'] && $notification['type'] === 'moved'
);
expect(count($movedNotifications) === 1, 'Un changement de colonne doit notifier les membres affectés.');
$_POST = [
    'title' => 'Carte notifiée', 'priority' => 'high', 'due_date' => '2027-01-02',
    'assigned_member_ids' => [$memberId, $secondMemberId],
];
$cardApi->update((string) $cardIds[0]);
$notifications = MemberNotification::listForMember($memberId);
expect(count(array_filter($notifications, static fn(array $n): bool => $n['type'] === 'due_date')) === 1, 'Échéance non notifiée.');
$priorityCount = count(array_filter($notifications, static fn(array $n): bool => $n['type'] === 'priority'));
$cardApi->update((string) $cardIds[0]);
expect(count(array_filter(MemberNotification::listForMember($memberId), static fn(array $n): bool => $n['type'] === 'priority')) === $priorityCount, 'Priorité inchangée notifiée deux fois.');
$_POST = ['content' => 'Commentaire de test'];
(new \App\Controllers\Api\CommentApiController())->store((string) $cardIds[0]);
$notifications = MemberNotification::listForMember($memberId);
expect($notifications[0]['type'] === 'comment', 'Commentaire non notifié.');
expect(count(MemberNotification::listForMember($memberId, false)) === count($notifications) - 1, 'Un junior ne doit pas voir les commentaires.');
MemberNotification::markRead($memberId, (int) $notifications[0]['id']);
expect((int) MemberNotification::listForMember($memberId)[0]['is_read'] === 1, 'Notification non marquée comme lue.');
try {
    MemberNotification::markRead(99999, (int) $notifications[0]['id']);
    throw new RuntimeException('Lecture autorisée pour un autre membre.');
} catch (\App\Core\HttpException $e) {
    expect($e->status() === 404, 'Une notification étrangère doit être inaccessible.');
}
$matchingUser = User::createUser('Membre test', null, 'test-password');
BoardMember::add($sourceId, $matchingUser);
expect(in_array($memberId, MemberNotification::membersForUser(User::find($matchingUser)), true), 'Correspondance de nom introuvable.');
$_SESSION['user_id'] = $matchingUser;
User::resetCurrent();
$notificationApi = new \App\Controllers\Api\MemberNotificationApiController();
$accountNotifications = $notificationApi->index()->data;
expect(count($accountNotifications) > 0, 'Le compte associé doit voir les notifications du membre.');
expect($notificationApi->unreadCount()->data === count(array_filter(
    $accountNotifications,
    static fn(array $notification): bool => (int) $notification['is_read'] === 0
)), 'Le compteur de notifications non lues est incorrect.');
$foreignNotification = MemberNotification::listForMember($secondMemberId)[0];
try {
    $notificationApi->markRead((string) $foreignNotification['id']);
    throw new RuntimeException('Lecture autorisée pour un autre compte.');
} catch (\App\Core\HttpException $e) {
    expect($e->status() === 404, 'Un compte ne doit pas modifier une notification étrangère.');
}
BoardMember::removeMember($sourceId, $matchingUser);
expect(MemberNotification::membersForUser(User::find($matchingUser)) === [], 'Notifications visibles sans accès au tableau.');
expect($notificationApi->index()->data === [], 'Les notifications doivent disparaître après retrait de l’accès.');
BoardMember::add($sourceId, $matchingUser);
Member::create(['board_id' => $sourceId, 'name' => 'Membre test', 'initials' => 'MT', 'color' => '#123456']);
expect(Member::findByName($sourceId, 'Membre test') === null, 'Un nom de membre ambigu doit être refusé.');
expect(count(MemberNotification::membersForUser(User::find($matchingUser))) === 1,
    'Un contributeur lié à un compte doit rester associé même si un membre homonyme existe.');
Card::setAssignees($cardIds[0], [$secondMemberId]);
expect(count(array_filter(MemberNotification::listForMember($memberId), static fn(array $n): bool => (int) $n['card_id'] === $cardIds[0])) === 0, 'Les notifications d’une carte désaffectée doivent être masquées.');

try {
    Board::duplicate($sourceId, User::find($contributorId));
    throw new RuntimeException('Duplication autorisée à un contributeur.');
} catch (\App\Core\HttpException $e) {
    expect($e->status() === 403, 'Erreur de droits inattendue.');
}

Card::create(['board_id' => $sourceId, 'column_id' => 99999, 'title' => 'Colonne invalide']);
$before = Board::count();
try {
    Board::duplicate($sourceId, $admin);
    throw new RuntimeException('Une duplication invalide a réussi.');
} catch (RuntimeException $e) {
    expect(str_contains($e->getMessage(), 'colonne appartient'), 'Erreur de duplication inattendue.');
}
expect(Board::count() === $before, 'La duplication partielle n’a pas été annulée.');
echo "Tests de duplication réussis.\n";
