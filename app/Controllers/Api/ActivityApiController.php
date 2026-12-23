<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\Request;
use App\Models\Activity;
use App\Models\Notification;

/**
 * Journal d'activité et notifications.
 *
 * La route /api/notifications sert aussi de flux d'activité récente au
 * tableau de bord ; l'envoi réel des notifications reste désactivé.
 */
final class ActivityApiController extends BaseApiController
{
    public function index(string $boardId): ApiResult
    {
        $id = $this->boardId($boardId);
        $this->requireBoardAccess($id);

        return ApiResult::ok(Activity::listForBoard($id, Request::int('limit', 50)));
    }

    public function indexForCard(string $cardId): ApiResult
    {
        $id = $this->id($cardId, 'Carte');
        $this->requireCardAccess($id);
        return ApiResult::ok(Activity::listForCard($id, Request::int('limit', 30)));
    }

    /** Activité récente de tous les tableaux accessibles (tableau de bord). */
    public function recent(): ApiResult
    {
        $activities = Activity::recentFor($this->user, Request::int('limit', 20));

        return ApiResult::ok($activities, [
            'notifications_enabled' => Notification::isEnabled(),
            'unread_count'          => Notification::unreadCount((int) $this->user['id']),
            'notice'                => Notification::isEnabled()
                ? ''
                : 'Notifications — fonctionnalité disponible prochainement.',
        ]);
    }
}
