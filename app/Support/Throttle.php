<?php
declare(strict_types=1);

namespace App\Support;

use App\Core\Database;
use App\Core\Request;

/**
 * Limitation de débit persistante (table login_attempts).
 *
 * Protège les codes d'invitation et la connexion contre le force brute :
 * le compteur est par IP + par « clé » d'action, fenêtre glissante simple.
 */
final class Throttle
{
    public static function hit(string $scope, string $key, bool $success = false): void
    {
        Database::insert('login_attempts', [
            'scope'      => $scope,
            'attempt_key'=> mb_substr($key, 0, 190),
            'ip'         => Request::ip(),
            'user_agent' => Request::userAgent(),
            'success'    => $success ? 1 : 0,
            'created_at' => now(),
        ]);
    }

    /** Nombre de tentatives échouées récentes pour cette clé et cette IP. */
    public static function failures(string $scope, string $key, int $window): int
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . Database::table('login_attempts') . '`
             WHERE scope = :scope AND attempt_key = :key AND ip = :ip
               AND success = 0 AND created_at > :since',
            [
                'scope' => $scope,
                'key'   => mb_substr($key, 0, 190),
                'ip'    => Request::ip(),
                'since' => date('Y-m-d H:i:s', time() - $window),
            ]
        );
    }

    public static function tooMany(string $scope, string $key, int $max, int $window): bool
    {
        return self::failures($scope, $key, $window) >= $max;
    }

    /** Purge des enregistrements anciens (appelée par l'installateur/cron). */
    public static function prune(int $days = 30): void
    {
        Database::run(
            'DELETE FROM `' . Database::table('login_attempts') . '` WHERE created_at < :since',
            ['since' => date('Y-m-d H:i:s', time() - $days * 86400)]
        );
    }
}
