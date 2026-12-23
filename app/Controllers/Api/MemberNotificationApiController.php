<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\HttpException;
use App\Models\MemberNotification;
use App\Models\User;

final class MemberNotificationApiController extends BaseApiController
{
    public function index(): ApiResult
    {
        $notifications = [];
        foreach (MemberNotification::membersForUser($this->user) as $memberId) {
            $notifications = array_merge($notifications, MemberNotification::listForMember($memberId, $this->user['role'] !== User::ROLE_JUNIOR));
        }
        usort($notifications, static fn(array $a, array $b): int => (int) $b['id'] <=> (int) $a['id']);
        return ApiResult::ok(array_slice($notifications, 0, 100));
    }

    public function unreadCount(): ApiResult
    {
        $count = 0;
        $includeComments = $this->user['role'] !== User::ROLE_JUNIOR;
        foreach (MemberNotification::membersForUser($this->user) as $memberId) {
            $count += MemberNotification::unreadCountForMember($memberId, $includeComments);
        }
        return ApiResult::ok($count);
    }

    public function markRead(string $id): ApiResult
    {
        $notificationId = $this->id($id, 'Notification');
        foreach (MemberNotification::membersForUser($this->user) as $memberId) {
            foreach (MemberNotification::listForMember($memberId, $this->user['role'] !== User::ROLE_JUNIOR) as $notification) {
                if ((int) $notification['id'] === $notificationId) {
                    MemberNotification::markRead($memberId, $notificationId, $this->user['role'] !== User::ROLE_JUNIOR);
                    return ApiResult::noContent();
                }
            }
        }
        throw HttpException::notFound('Notification introuvable.');
    }
}
