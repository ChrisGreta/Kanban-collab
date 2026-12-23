<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\Database;
use App\Core\HttpException;
use App\Models\Card;
use App\Models\Comment;
use App\Models\MemberNotification;
use App\Support\Sanitizer;
use App\Support\Validator;

/** Commentaires des cartes. */
final class CommentApiController extends BaseApiController
{
    public function index(string $cardId): ApiResult
    {
        $id = $this->id($cardId, 'Carte');
        $this->requireCardAccess($id);
        return ApiResult::ok(Comment::listForCard($id));
    }

    public function store(string $cardId): ApiResult
    {
        $id = $this->id($cardId, 'Carte');
        $board = $this->requireCardAccess($id);

        $data = Validator::make($this->input())
            ->requireString('content', 'Le commentaire', 1, 5000)
            ->validateOrFail();

        $comment = Database::transaction(function () use ($id, $data): array {
            Database::fetch('SELECT id FROM `' . Card::tableName() . '` WHERE id = :id FOR UPDATE', ['id' => $id]);
            $comment = Comment::add($id, (int) $this->user['id'], Sanitizer::rich((string) $data['content']));
            MemberNotification::commentAdded($id);
            return $comment;
        });
        $card = Card::find($id);

        $this->log((int) $board['id'], 'comment.created', $id,
            'a commenté la carte « ' . ($card['title'] ?? '') . ' »');

        return ApiResult::created($comment);
    }

    public function destroy(string $id): ApiResult
    {
        $commentId = $this->id($id, 'Commentaire');
        $comment = Comment::find($commentId);
        if ($comment === null) {
            throw HttpException::notFound('Commentaire introuvable.');
        }
        $board = $this->requireCardAccess((int) $comment['card_id']);

        if (!Comment::canDelete($comment, $this->user)) {
            throw HttpException::forbidden('Vous ne pouvez supprimer que vos propres commentaires.');
        }

        Comment::remove($commentId);
        $this->log((int) $board['id'], 'comment.deleted', (int) $comment['card_id'], 'a supprimé un commentaire');

        return ApiResult::noContent();
    }
}
