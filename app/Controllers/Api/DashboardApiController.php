<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\Request;
use App\Models\Board;
use App\Models\Card;
use App\Models\Notification;

/**
 * Statistiques et graphiques du tableau de bord.
 *
 * ?scope=columns  -> répartition des cartes par colonne (graphique en barres)
 * ?scope=members  -> cartes par membre (graphique en anneau)
 * sans scope      -> compteurs affichés sur les cartes de statistiques
 */
final class DashboardApiController extends BaseApiController
{
    public function stats(): ApiResult
    {
        $this->requireAdmin();
        $scope = Request::query('scope', '');

        if ($scope === 'columns') {
            $rows = Card::countsByColumn($this->user);
            return ApiResult::ok([
                'labels' => array_map(static fn(array $r): string => (string) $r['label'], $rows),
                'values' => array_map(static fn(array $r): int => (int) $r['total'], $rows),
            ]);
        }

        if ($scope === 'members') {
            $rows = Card::countsByMember($this->user);
            return ApiResult::ok([
                'labels' => array_map(static fn(array $r): string => (string) $r['label'], $rows),
                'values' => array_map(static fn(array $r): int => (int) $r['total'], $rows),
                'done'   => array_map(static fn(array $r): int => (int) $r['done'], $rows),
                'late'   => array_map(static fn(array $r): int => (int) $r['late'], $rows),
            ]);
        }

        if ($scope === 'boards') {
            $boards = Board::listFor($this->user, false);
            return ApiResult::ok([
                'labels' => array_map(static fn(array $b): string => (string) $b['title'], $boards),
                'values' => array_map(static fn(array $b): int => (int) $b['card_count'], $boards),
                'done'   => array_map(static fn(array $b): int => (int) $b['done_count'], $boards),
            ]);
        }

        return ApiResult::ok(Board::stats());
    }

    /** Notifications stockées (l'interface affiche le message « à venir »). */
    public function notifications(): ApiResult
    {
        return ApiResult::ok(Notification::listForUser((int) $this->user['id']), [
            'enabled'      => Notification::isEnabled(),
            'unread_count' => Notification::unreadCount((int) $this->user['id']),
        ]);
    }
}
