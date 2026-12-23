<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\HttpException;
use App\Models\Label;
use App\Support\Validator;

/** Étiquettes libres (nom + couleur) propres à un tableau. */
final class LabelApiController extends BaseApiController
{
    public function index(string $boardId): ApiResult
    {
        $id = $this->boardId($boardId);
        $this->requireBoardAccess($id);
        return ApiResult::ok(Label::listForBoard($id));
    }

    public function store(string $boardId): ApiResult
    {
        $id = $this->boardId($boardId);
        $this->requireBoardAccess($id);

        $data = Validator::make($this->input())
            ->requireString('name', 'Le nom de l\'étiquette', 1, 60)
            ->color('color', 'La couleur', '#2563eb')
            ->validateOrFail();

        if (Label::nameExists($id, (string) $data['name'])) {
            throw HttpException::unprocessable('Données invalides.', ['name' => 'Cette étiquette existe déjà sur ce tableau.']);
        }

        $labelId = Label::create([
            'board_id'   => $id,
            'name'       => $data['name'],
            'color'      => $data['color'],
            'created_at' => now(),
        ]);
        $this->log($id, 'label.created', null, 'a créé l\'étiquette « ' . $data['name'] . ' »');

        $label = Label::find($labelId) ?? [];
        $label['usage_count'] = 0;
        return ApiResult::created($label);
    }

    public function update(string $id): ApiResult
    {
        $labelId = $this->id($id, 'Étiquette');
        $board = $this->requireLabelAccess($labelId);
        $label = Label::find($labelId);
        if ($label === null) {
            throw HttpException::notFound('Étiquette introuvable.');
        }

        $data = Validator::make($this->input())
            ->optionalString('name', 'Le nom de l\'étiquette', 60)
            ->color('color', 'La couleur', (string) $label['color'])
            ->validateOrFail();

        $name = !empty($data['name']) ? (string) $data['name'] : (string) $label['name'];
        if ($name !== $label['name'] && Label::nameExists((int) $board['id'], $name, $labelId)) {
            throw HttpException::unprocessable('Données invalides.', ['name' => 'Cette étiquette existe déjà sur ce tableau.']);
        }

        Label::modify($labelId, ['name' => $name, 'color' => $data['color']]);
        $updated = Label::find($labelId) ?? [];
        $updated['usage_count'] = 0;

        return ApiResult::ok($updated);
    }

    public function destroy(string $id): ApiResult
    {
        $labelId = $this->id($id, 'Étiquette');
        $board = $this->requireLabelAccess($labelId);
        $label = Label::find($labelId);

        // Les liens carte <-> étiquette sont supprimés par cascade.
        Label::remove($labelId);
        $this->log((int) $board['id'], 'label.deleted', null, 'a supprimé l\'étiquette « ' . ($label['name'] ?? '') . ' »');

        return ApiResult::noContent();
    }
}
