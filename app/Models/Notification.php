<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Notification — architecture prête, envoi réel désactivé.
 *
 * Les notifications sont créées et stockées, mais aucune diffusion (email ou
 * temps réel) n'a lieu tant que features.notifications est à false. C'est ce
 * qui alimente le message « Fonctionnalité disponible prochainement ».
 */
final class Notification extends Model
{
    protected static string $table = 'notifications';
    protected static array $fillable = [
        'user_id', 'board_id', 'card_id', 'type', 'title', 'body',
        'channel', 'is_read', 'sent_at', 'created_at',
    ];

    public static function push(int $userId, string $type, string $title, string $body = '', ?int $boardId = null, ?int $cardId = null): int
    {
        return self::create([
            'user_id'    => $userId,
            'board_id'   => $boardId,
            'card_id'    => $cardId,
            'type'       => mb_substr($type, 0, 40),
            'title'      => mb_substr($title, 0, 180),
            'body'       => $body,
            'channel'    => self::isEnabled() ? 'email' : 'in_app',
            'is_read'    => 0,
            'created_at' => now(),
        ]);
    }

    public static function isEnabled(): bool
    {
        return (bool) \App\Core\Config::get('features.notifications', false);
    }

    public static function listForUser(int $userId, int $limit = 50): array
    {
        return Database::fetchAll(
            'SELECT * FROM `' . self::tableName() . '` WHERE user_id = :u ORDER BY created_at DESC LIMIT ' . max(1, min($limit, 200)),
            ['u' => $userId]
        );
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . self::tableName() . '` WHERE user_id = :u AND is_read = 0',
            ['u' => $userId]
        );
    }

    public static function markAllRead(int $userId): void
    {
        Database::run(
            'UPDATE `' . self::tableName() . '` SET is_read = 1 WHERE user_id = :u AND is_read = 0',
            ['u' => $userId]
        );
    }
}
