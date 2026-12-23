<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Config;
use App\Core\HttpException;
use App\Core\Session;

final class MemberViewLink extends Model
{
    protected static string $table = 'member_view_links';

    public static function issue(int $memberId, bool $replaceLegacy = false): string
    {
        $token = bin2hex(random_bytes(32));
        $iv = random_bytes(12);
        $tag = '';
        $encrypted = openssl_encrypt($token, 'aes-256-gcm', self::encryptionKey(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($encrypted === false || strlen($tag) !== 16) {
            throw new \RuntimeException('Impossible de chiffrer le lien du membre.');
        }
        $cipher = base64_encode($iv . $tag . $encrypted);
        Database::transaction(static function () use ($memberId, $token, $cipher, $replaceLegacy): void {
            $member = Database::fetch('SELECT id FROM `' . Member::tableName() . '` WHERE id = :id FOR UPDATE', ['id' => $memberId]);
            if ($member === null) {
                throw HttpException::notFound('Membre introuvable.');
            }
            $existing = Database::fetch(
                'SELECT token_cipher FROM `' . self::tableName() . '` WHERE member_id = :member FOR UPDATE',
                ['member' => $memberId]
            );
            if ($existing !== null && (!$replaceLegacy || $existing['token_cipher'] !== null)) {
                throw new HttpException(409, 'Ce membre possède déjà un lien. Actualisez la liste pour le partager.');
            }
            Database::run(
                'INSERT INTO `' . self::tableName() . '` (member_id, token_hash, token_cipher, created_at)
                 VALUES (:member, :hash, :cipher, :created)
                 ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), token_cipher = VALUES(token_cipher), created_at = VALUES(created_at)',
                ['member' => $memberId, 'hash' => hash('sha256', $token), 'cipher' => $cipher, 'created' => now()]
            );
        });
        return $token;
    }

    public static function tokenForMember(int $memberId): string
    {
        $link = Database::fetch(
            'SELECT token_hash, token_cipher FROM `' . self::tableName() . '` WHERE member_id = :member',
            ['member' => $memberId]
        );
        if ($link === null) {
            throw HttpException::notFound('Ce membre ne possède pas de lien.');
        }
        if ($link['token_cipher'] === null) {
            throw new HttpException(409, 'Ce lien ancien ne peut pas être récupéré ; créez-en un nouveau.');
        }
        $raw = base64_decode((string) $link['token_cipher'], true);
        if ($raw === false || strlen($raw) < 29) {
            throw new \RuntimeException('Le lien du membre est illisible.');
        }
        $token = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::encryptionKey(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        if ($token === false || !hash_equals((string) $link['token_hash'], hash('sha256', $token))) {
            throw new \RuntimeException('Le lien du membre ne peut pas être déchiffré. Vérifiez la clé de l’application.');
        }
        return $token;
    }

    public static function viewToken(int $memberId): string
    {
        try {
            return self::tokenForMember($memberId);
        } catch (HttpException $exception) {
            if ($exception->status() === 404) {
                return self::issue($memberId);
            }
            if ($exception->status() === 409) {
                return self::issue($memberId, true);
            }
            throw $exception;
        }
    }

    private static function encryptionKey(): string
    {
        $key = (string) Config::get('security.app_key', '');
        if (strlen($key) < 32) {
            throw new \RuntimeException('La clé de l’application doit comporter au moins 32 caractères.');
        }
        return hash('sha256', $key, true);
    }

    public static function revoke(int $memberId): void
    {
        Database::delete(self::tableName(), 'member_id = :member', ['member' => $memberId]);
    }

    public static function grantSession(string $token): void
    {
        $access = Session::get('member_view_access', []);
        $access[hash('sha256', $token)] = true;
        Session::set('member_view_access', $access);
    }

    public static function sessionHasAccess(string $token): bool
    {
        $access = Session::get('member_view_access', []);
        return ($access[hash('sha256', $token)] ?? false) === true;
    }

    public static function identifyForSession(string $token, array $board, string $name): bool
    {
        $member = Member::findByName((int) $board['id'], $name);
        if ($member === null || (int) $member['id'] !== (int) $board['member_id']) {
            return false;
        }
        self::grantSession($token);
        return true;
    }

    public static function boardForToken(string $token): ?array
    {
        return self::memberForToken($token);
    }

    public static function memberForToken(string $token, bool $lock = false): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }
        return Database::fetch(
            'SELECT b.*, m.id AS member_id, m.name AS member_name, m.initials AS member_initials,
                    m.color AS member_color, m.avatar_path AS member_avatar_path
             FROM `' . self::tableName() . '` l
             INNER JOIN `' . Member::tableName() . '` m ON m.id = l.member_id
             INNER JOIN `' . Board::tableName() . '` b ON b.id = m.board_id
             WHERE l.token_hash = :hash AND b.is_archived = 0 LIMIT 1' . ($lock ? ' FOR UPDATE' : ''),
            ['hash' => hash('sha256', $token)]
        );
    }
}
