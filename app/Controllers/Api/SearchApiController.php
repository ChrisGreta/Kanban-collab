<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\Request;
use App\Models\Card;
use App\Models\Label;
use App\Models\Member;

/**
 * Recherche et filtres.
 *
 * /api/boards/{id}/search : dans un tableau.
 * Les filtres par membre, étiquette, statut et échéance sont combinables.
 */
final class SearchApiController extends BaseApiController
{
    public function search(string $boardId): ApiResult
    {
        // boardId = 0 : recherche globale (tous les tableaux accessibles).
        $boardIdInt = ctype_digit($boardId) ? (int) $boardId : 0;
        if ($boardIdInt > 0) {
            $this->requireBoardAccess($boardIdInt);
        }

        $filters = [
            'q'         => Request::query('q', ''),
            'status'    => Request::query('status', ''),
            'due'       => Request::query('due', ''),
            'member_id' => Request::query('member_id', ''),
            'label_id'  => Request::query('label_id', ''),
            'board_id'  => $boardIdInt,
        ];

        $results = Card::search($this->user, $filters);

        return ApiResult::ok($results, [
            'count'   => count($results),
            'filters' => $filters,
        ]);
    }

    /** Résultats groupés par date, pour la vue calendrier (page web). */
    public function calendar(): ApiResult
    {
        $from = Request::query('from', date('Y-m-01'));
        $to = Request::query('to', date('Y-m-t'));
        return ApiResult::ok(Card::forCalendar($this->user, $from, $to));
    }

    /** Facettes de filtrage d'un tableau : membres et étiquettes. */
    public function facets(string $boardId): ApiResult
    {
        $id = $this->boardId($boardId);
        $this->requireBoardAccess($id);

        return ApiResult::ok([
            'members' => Member::listForBoard($id),
            'labels'  => Label::listForBoard($id),
        ]);
    }
}
