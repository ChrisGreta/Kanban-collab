<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\Config;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Board;
use App\Models\Card;
use App\Support\Sanitizer;

/** Export CSV des cartes (par tableau, ou toutes les cartes accessibles). */
final class ExportApiController extends BaseApiController
{
    /** /api/boards/{id}/export — id = 0 pour un export global. */
    public function boardCsv(string $boardId): never
    {
        if (!Config::get('features.export', true)) {
            throw HttpException::forbidden('Le module d\'export n\'est pas activé.');
        }

        $id = ctype_digit($boardId) ? (int) $boardId : 0;

        if ($id > 0) {
            $this->requireBoardAccess($id);
            $board = Board::find($id);
            $cards = Card::listForBoard($id);
            $filenamePrefix = 'kanban-' . ($board['slug'] ?? 'tableau');
        } else {
            $this->requireAdmin();
            $cards = Card::search($this->user, []);
            $filenamePrefix = 'kanban-toutes-les-cartes';
        }

        $rows = [];
        $rows[] = [
            'Tableau', 'Colonne', 'Titre', 'Description', 'Membres affectés',
            'Date d\'achèvement', 'État', 'Étiquettes', 'Checklist',
            'Commentaires', 'Créée le', 'Modifiée le',
        ];

        foreach ($cards as $card) {
            [$done, $total] = [ (int) $card['checklist_done'], (int) $card['checklist_total'] ];
            $rows[] = [
                (string) ($card['board_title'] ?? ''),
                (string) ($card['column_title'] ?? ''),
                (string) $card['title'],
                Sanitizer::plain((string) ($card['description'] ?? '')),
                implode(', ', array_column($card['assignees'], 'name')),
                (string) ($card['due_date'] ?? ''),
                self::statusLabel((string) $card['due_status']),
                implode(', ', array_map(static fn(array $l): string => (string) $l['name'], $card['labels'] ?? [])),
                $total > 0 ? $done . '/' . $total : '',
                (string) (int) ($card['comment_count'] ?? 0),
                (string) ($card['created_at'] ?? ''),
                (string) ($card['updated_at'] ?? ''),
            ];
        }

        Response::download(
            self::toCsv($rows),
            \App\Support\Str::exportName($filenamePrefix, 'csv'),
            'text/csv'
        );
    }

    private static function statusLabel(string $status): string
    {
        return match ($status) {
            'late' => 'En retard',
            'soon' => 'Échéance proche',
            'ok'   => 'Dans les délais',
            'done' => 'Terminée',
            default => 'Sans échéance',
        };
    }

    /**
     * Génère un CSV compatible Excel FR : séparateur point-virgule,
     * BOM UTF-8 pour préserver les accents.
     * @param array<int, array<int, string>> $rows
     */
    private static function toCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }
        foreach ($rows as $row) {
            fputcsv($handle, $row, ';', '"', '\\');
        }
        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);
        return "\xEF\xBB\xBF" . $content;
    }
}
