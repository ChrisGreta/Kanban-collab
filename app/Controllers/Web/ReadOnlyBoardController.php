<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Database;
use App\Core\Config;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Session;
use App\Models\Activity;
use App\Models\Attachment;
use App\Models\Card;
use App\Models\ChecklistItem;
use App\Models\Column;
use App\Models\Comment;
use App\Models\Label;
use App\Models\Member;
use App\Models\MemberNotification;
use App\Models\MemberViewLink;
use App\Support\AvatarImage;
use App\Support\Sanitizer;
use App\Support\Throttle;
use App\Support\Validator;

final class ReadOnlyBoardController extends BaseController
{
    public function show(string $token = '', string $page = ''): never
    {
        header('Cache-Control: private, no-store');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');

        if (!in_array($page, ['', 'avatar', 'notifications'], true)) {
            throw HttpException::notFound('Page introuvable.');
        }
        $pagePath = '/view/' . $token . ($page !== '' ? '/' . $page : '');
        $board = MemberViewLink::memberForToken($token);
        if ($board === null) {
            throw HttpException::notFound('Ce lien de consultation est invalide ou a été révoqué.');
        }

        if (!MemberViewLink::sessionHasAccess($token)) {
            $error = '';
            if (Request::isWrite()) {
                if (Request::str('action') !== 'member_login') {
                    throw HttpException::forbidden('Saisissez d’abord votre nom de membre.');
                }
                $key = (string) $board['slug'];
                if (Throttle::tooMany('share', $key, (int) Config::get('security.invite_max_attempts', 8), (int) Config::get('security.invite_window', 900))) {
                    $error = 'Trop de tentatives. Réessayez dans quelques minutes.';
                } else {
                    if (MemberViewLink::identifyForSession($token, $board, Request::str('identifier'))) {
                        Throttle::hit('share', $key, true);
                        $this->redirect($pagePath);
                    }
                    Throttle::hit('share', $key, false);
                    $error = 'Ce nom ne correspond pas au membre associé à ce lien.';
                }
            }
            $this->render('boards/access', [
                'pageTitle' => $board['title'],
                'layout' => null,
                'board' => $board,
                'formAction' => $pagePath,
                'personalLink' => true,
                'error' => $error,
            ], $error !== '' ? 403 : 200);
        }
        $board['member_avatar_url'] = AvatarImage::url($board['member_avatar_path'] ?? null);

        if (Request::isWrite()) {
            $action = Request::str('action');
            if (($page === 'avatar' && $action !== 'member_avatar')
                || ($page === 'notifications' && $action !== 'notification_read')) {
                throw HttpException::unprocessable('Action non autorisée sur cette page.');
            }
            $newAvatar = null;
            $oldAvatar = null;
            $failed = false;
            try {
                $oldAvatar = Database::transaction(function () use ($token, &$newAvatar): ?string {
                    $access = MemberViewLink::memberForToken($token, true);
                    if ($access === null) {
                        throw HttpException::forbidden('Ce lien n’est plus valide.');
                    }
                    return $this->applyAction($access, $newAvatar);
                });
            } catch (HttpException $exception) {
                AvatarImage::delete($newAvatar);
                if (!in_array($exception->status(), [403, 422], true)) {
                    throw $exception;
                }
                $failed = true;
                $details = $exception->context();
                Session::flash('error', $details !== [] ? implode(' ', $details) : $exception->getMessage());
            } catch (\Throwable $exception) {
                AvatarImage::delete($newAvatar);
                throw $exception;
            }
            if ($oldAvatar !== null && $oldAvatar !== $newAvatar) {
                AvatarImage::delete($oldAvatar);
            }
            if (!$failed) {
                Session::flash('success', 'Modification enregistrée.');
            }
            $cardId = Request::str('card_id');
            if ($action === 'member_avatar' || $action === 'notification_read') {
                $this->redirect('/view/' . $token . ($action === 'member_avatar' ? '/avatar' : '/notifications'));
            }
            $fragment = $action !== 'move_card' && ctype_digit($cardId) ? '#member-card-' . $cardId : '';
            $this->redirect('/view/' . $token . $fragment);
        }

        if ($page !== '') {
            $this->render('boards/member-page', [
                'layout' => null,
                'board' => $board,
                'token' => $token,
                'page' => $page,
                'notifications' => $page === 'notifications'
                    ? MemberNotification::listForMember((int) $board['member_id']) : [],
            ]);
        }

        $columns = Column::listForBoard((int) $board['id']);
        $cardsByColumn = [];
        foreach (Card::listForBoard((int) $board['id']) as $card) {
            $card['attachments'] = Attachment::listForCard((int) $card['id']);
            $card['comments'] = Comment::listForCard((int) $card['id']);
            $card['activities'] = Activity::listForCard((int) $card['id'], 20);
            $cardsByColumn[$card['column_id']][] = $card;
        }
        foreach ($columns as &$column) {
            $column['cards'] = $cardsByColumn[$column['id']] ?? [];
        }
        unset($column);

        $this->render('boards/read-only', [
            'layout' => null,
            'board' => $board,
            'columns' => $columns,
            'members' => Member::listForBoard((int) $board['id']),
            'labels' => Label::listForBoard((int) $board['id']),
            'attachmentsEnabled' => Attachment::isEnabled(),
            'unreadNotifications' => MemberNotification::unreadCountForMember((int) $board['member_id']),
            'helpKey' => hash('sha256', $token),
            'token' => $token,
        ]);
    }

    private function applyAction(array $access, ?string &$newAvatar = null): ?string
    {
        if (Request::str('action') === 'member_avatar') {
            $file = $_FILES['avatar'] ?? null;
            if (!is_array($file)) {
                throw HttpException::unprocessable('Aucune image reçue.');
            }
            $member = Member::find((int) $access['member_id']);
            if ($member === null) {
                throw HttpException::notFound('Membre introuvable.');
            }
            $newAvatar = AvatarImage::store($file);
            Member::modify((int) $access['member_id'], ['avatar_path' => $newAvatar]);
            return $member['avatar_path'] ?? null;
        }
        if (Request::str('action') === 'notification_read') {
            $notificationId = Request::str('notification_id');
            if (!ctype_digit($notificationId) || (int) $notificationId <= 0) {
                throw HttpException::unprocessable('Notification invalide.');
            }
            MemberNotification::markRead((int) $access['member_id'], (int) $notificationId);
            return null;
        }
        $cardId = Request::str('card_id');
        if (!ctype_digit($cardId) || (int) $cardId <= 0) {
            throw HttpException::unprocessable('Carte invalide.');
        }
        $card = Database::fetch(
            'SELECT c.* FROM `' . Card::tableName() . '` c
             WHERE c.id = :id AND c.board_id = :board AND c.archived_at IS NULL
               AND EXISTS (SELECT 1 FROM `' . Database::table('card_members') . '` cm
                           WHERE cm.card_id = c.id AND cm.member_id = :member) FOR UPDATE',
            ['id' => (int) $cardId, 'board' => (int) $access['id'], 'member' => (int) $access['member_id']]
        );
        if ($card === null) {
            throw HttpException::forbidden('Vous ne pouvez modifier que vos cartes affectées.');
        }

        $action = Request::str('action');
        if ($action === 'move_card') {
            $data = Validator::make(Request::all())
                ->integer('column_id', 'La colonne', 1)
                ->integer('position', 'La position', 0, 9999, 0)
                ->validateOrFail();
            $columnId = (int) ($data['column_id'] ?? 0);
            if (!Column::belongsTo($columnId, (int) $access['id'])) {
                throw HttpException::unprocessable('Colonne invalide.');
            }
            Card::moveTo((int) $cardId, $columnId, (int) $data['position']);
            MemberNotification::cardMoved((int) $cardId, (int) $card['column_id'], $columnId);
            $message = 'a déplacé une carte';
        } elseif ($action === 'save_card') {
            $input = Request::all();
            if (!array_key_exists('priority', $input)) {
                $input['priority'] = $card['priority'];
            } elseif ($input['priority'] === '') {
                $input['priority'] = null;
            }
            $data = Validator::make($input)
                ->requireString('title', 'Le titre', 1, 180)
                ->optionalString('description', 'La description', 20000)
                ->date('due_date', 'La date d’échéance')
                ->in('priority', 'La priorité', [null, 'low', 'medium', 'high'])
                ->integer('column_id', 'La colonne', 1)
                ->validateOrFail();
            $columnId = (int) ($data['column_id'] ?? 0);
            $memberIds = Card::validateAssignees(Request::input('assigned_member_ids', []), (int) $access['id']);
            if (!in_array((int) $access['member_id'], $memberIds, true)) {
                throw HttpException::forbidden('Vous ne pouvez pas retirer votre propre affectation.');
            }
            $oldMembers = array_column(Card::assigneesOf((int) $cardId), 'id');
            if (!Column::belongsTo($columnId, (int) $access['id'])) {
                throw HttpException::unprocessable('Colonne invalide.');
            }
            $description = (string) ($data['description'] ?? '');
            $expectedRevision = Request::int('revision', 0);
            $patch = [
                'title' => $data['title'],
                'emoji' => \App\Support\Emoji::normalize(Request::str('emoji')),
                'description' => Request::str('description_format') === 'html'
                    ? Sanitizer::rich($description)
                    : ($description === Sanitizer::plain((string) $card['description'])
                        ? $card['description'] : nl2br(e($description))),
                'due_date' => $data['due_date'],
                'priority' => $data['priority'],
                'column_id' => $columnId,
                'completed_at' => Request::bool('completed') ? ($card['completed_at'] ?: now()) : null,
                'updated_at' => now(),
            ];
            if ($columnId !== (int) $card['column_id']) {
                $patch['position'] = Card::nextPosition($columnId);
            }
            Card::modify((int) $cardId, $patch, $expectedRevision > 0 ? $expectedRevision : null);
            $labelIds = Request::input('label_ids', []);
            if (!is_array($labelIds)) {
                throw HttpException::unprocessable('Liste d’étiquettes invalide.');
            }
            foreach ($labelIds as $labelId) {
                if ((!is_string($labelId) && !is_int($labelId)) || !ctype_digit((string) $labelId)
                    || !Label::belongsTo((int) $labelId, (int) $access['id'])) {
                    throw HttpException::unprocessable('Une étiquette n’appartient pas au tableau.');
                }
            }
            Card::setLabels((int) $cardId, $labelIds);
            Card::setAssignees((int) $cardId, $memberIds);
            MemberNotification::cardChanges((int) $cardId, $card, $data, $oldMembers, $memberIds);
            if ($columnId !== (int) $card['column_id']) {
                MemberNotification::cardMoved((int) $cardId, (int) $card['column_id'], $columnId);
            }
            $message = 'a modifié une carte';
        } elseif ($action === 'comment') {
            $data = Validator::make(Request::all())->requireString('content', 'Le commentaire', 1, 5000)->validateOrFail();
            Comment::create([
                'card_id' => (int) $cardId,
                'user_id' => null,
                'member_author_id' => (int) $access['member_id'],
                'member_author_name' => $access['member_name'],
                'content' => nl2br(e($data['content'])),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            MemberNotification::commentAdded((int) $cardId);
            $message = 'a commenté une carte';
        } elseif ($action === 'comment_delete') {
            $commentId = Request::str('comment_id');
            $comment = ctype_digit($commentId) ? Comment::find((int) $commentId) : null;
            if ($comment === null || (int) $comment['card_id'] !== (int) $cardId
                || (int) ($comment['member_author_id'] ?? 0) !== (int) $access['member_id']) {
                throw HttpException::forbidden('Vous ne pouvez supprimer que vos propres commentaires.');
            }
            Comment::remove((int) $commentId);
            $message = 'a supprimé un commentaire';
        } elseif ($action === 'attachment_add') {
            $file = $_FILES['file'] ?? null;
            if (!is_array($file)) {
                throw HttpException::unprocessable('Aucun fichier reçu.');
            }
            Attachment::store(
                ['id' => (int) $cardId, 'board_slug' => $access['slug']],
                null,
                $file,
                (int) $access['member_id']
            );
            $message = 'a ajouté une pièce jointe';
        } elseif ($action === 'attachment_delete') {
            $attachmentId = Request::str('attachment_id');
            $attachment = ctype_digit($attachmentId) ? Attachment::find((int) $attachmentId) : null;
            if ($attachment === null || (int) $attachment['card_id'] !== (int) $cardId
                || (int) ($attachment['member_author_id'] ?? 0) !== (int) $access['member_id']) {
                throw HttpException::forbidden('Vous ne pouvez supprimer que vos propres pièces jointes.');
            }
            Attachment::destroyFile($attachment, (string) $access['slug']);
            $message = 'a supprimé une pièce jointe';
        } elseif ($action === 'checklist_add') {
            $data = Validator::make(Request::all())->requireString('content', 'La sous-tâche', 1, 180)->validateOrFail();
            ChecklistItem::add((int) $cardId, (string) $data['content']);
            $message = 'a ajouté une sous-tâche';
        } elseif ($action === 'checklist_save' || $action === 'checklist_delete') {
            $itemId = Request::str('item_id');
            $item = ctype_digit($itemId) ? Database::fetch(
                'SELECT id FROM `' . ChecklistItem::tableName() . '` WHERE id = :id AND card_id = :card FOR UPDATE',
                ['id' => (int) $itemId, 'card' => (int) $cardId]
            ) : null;
            if ($item === null) {
                throw HttpException::unprocessable('Sous-tâche introuvable.');
            }
            if ($action === 'checklist_delete') {
                ChecklistItem::remove((int) $itemId);
                $message = 'a supprimé une sous-tâche';
            } else {
                $data = Validator::make(Request::all())
                    ->requireString('content', 'La sous-tâche', 1, 180)
                    ->boolean('is_done')
                    ->validateOrFail();
                ChecklistItem::modify((int) $itemId, ['content' => $data['content'], 'is_done' => $data['is_done'] ? 1 : 0]);
                $message = 'a modifié une sous-tâche';
            }
        } else {
            throw HttpException::unprocessable('Action non autorisée.');
        }
        Activity::log((int) $access['id'], null, $action === 'comment' ? 'comment.created' : 'card.updated', (int) $cardId,
            $access['member_name'] . ' ' . $message . ' « ' . $card['title'] . ' »');
        return null;
    }
}
