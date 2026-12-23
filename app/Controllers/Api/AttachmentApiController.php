<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\HttpException;
use App\Models\Attachment;
use App\Models\Card;
use App\Models\User;

/** Pièces jointes des cartes (Word, Excel, PDF, images, ZIP — 20 Mo max). */
final class AttachmentApiController extends BaseApiController
{
    public function index(string $cardId): ApiResult
    {
        $id = $this->id($cardId, 'Carte');
        $this->requireCardAccess($id);
        return ApiResult::ok(Attachment::listForCard($id));
    }

    public function store(string $cardId): ApiResult
    {
        $id = $this->id($cardId, 'Carte');
        $board = $this->requireCardAccess($id);

        $file = $_FILES['file'] ?? null;
        if (!is_array($file)) {
            throw HttpException::unprocessable('Aucun fichier reçu (le fichier dépasse peut-être la limite du serveur).');
        }

        $attachment = Attachment::store(
            ['id' => $id, 'board_slug' => $board['slug']],
            (int) $this->user['id'],
            $file
        );
        $card = Card::find($id);
        $this->log((int) $board['id'], 'card.updated', $id,
            'a ajouté la pièce jointe « ' . $attachment['original_name'] . ' » à la carte « ' . ($card['title'] ?? '') . ' »');

        return ApiResult::created($attachment);
    }

    public function destroy(string $id): ApiResult
    {
        $attachmentId = $this->id($id, 'Pièce jointe');
        $attachment = Attachment::find($attachmentId);
        if ($attachment === null) {
            throw HttpException::notFound('Pièce jointe introuvable.');
        }
        $board = $this->requireCardAccess((int) $attachment['card_id']);

        $isOwner = $attachment['user_id'] !== null && (int) $attachment['user_id'] === (int) $this->user['id'];
        if (!$isOwner && $this->user['role'] !== User::ROLE_ADMIN) {
            throw HttpException::forbidden('Vous ne pouvez supprimer que vos propres pièces jointes.');
        }

        Attachment::destroyFile($attachment, (string) $board['slug']);
        $this->log((int) $board['id'], 'card.updated', (int) $attachment['card_id'],
            'a supprimé la pièce jointe « ' . $attachment['original_name'] . ' »');

        return ApiResult::noContent();
    }
}
