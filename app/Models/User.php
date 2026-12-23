<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Session;
use App\Support\Avatar;
use App\Support\AvatarImage;

/** Utilisateur : administrateur ou contributeur. */
final class User extends Model
{
    protected static string $table = 'users';
    protected static array $fillable = [
        'name', 'email', 'password_hash', 'role', 'theme', 'avatar_initials',
        'avatar_color', 'avatar_path', 'is_active', 'last_login_at', 'invited_by', 'created_at', 'updated_at',
    ];

    public const ROLE_ADMIN = 'admin';
    public const ROLE_CONTRIBUTOR = 'contributor';
    public const ROLE_JUNIOR = 'junior';

    /** Rôles rattachés à un unique tableau. */
    public static function isBoundToBoard(string $role): bool
    {
        return $role === self::ROLE_CONTRIBUTOR || $role === self::ROLE_JUNIOR;
    }
    private static ?array $current = null;
    private static bool $loaded = false;

    /** Utilisateur connecté, présenté pour l'affichage (jamais le hash). */
    public static function current(): ?array
    {
        if (self::$loaded) {
            return self::$current;
        }
        self::$loaded = true;

        $id = (int) Session::get('user_id', 0);
        if ($id <= 0) {
            return self::$current = null;
        }
        $user = self::find($id);
        if ($user === null || (int) $user['is_active'] !== 1) {
            Session::forget('user_id');
            return self::$current = null;
        }
        return self::$current = self::present($user);
    }

    public static function resetCurrent(): void
    {
        self::$current = null;
        self::$loaded = false;
    }

    public static function requireLogin(): array
    {
        $user = self::current();
        if ($user === null) {
            throw HttpException::unauthorized('Vous devez être connecté.');
        }
        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireLogin();
        if ($user['role'] !== self::ROLE_ADMIN) {
            throw HttpException::forbidden('Cette action est réservée aux administrateurs.');
        }
        return $user;
    }

    public static function byEmail(string $email): ?array
    {
        return self::findBy('email', mb_strtolower(trim($email)));
    }

    private static function byLogin(string $identifier): ?array
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }
        $user = self::byEmail($identifier);
        if ($user !== null) {
            return $user;
        }

        $users = Database::fetchAll(
            'SELECT * FROM `' . self::tableName() . '` WHERE name = :name LIMIT 2',
            ['name' => $identifier]
        );
        return count($users) === 1 && self::isBoundToBoard((string) $users[0]['role'])
            ? $users[0]
            : null;
    }

    public static function loginThrottleKey(string $identifier): string
    {
        $user = self::byLogin($identifier);
        return $user !== null && $user['email'] === null
            ? 'user:' . (int) $user['id']
            : mb_strtolower(trim((string) ($user['email'] ?? $identifier)));
    }

    private static function checkLoginIdentity(array $data, ?int $exceptId = null): void
    {
        $name = trim((string) $data['name']);
        $email = $data['email'] ?? null;
        if ($data['role'] === self::ROLE_ADMIN && ($email === null || trim((string) $email) === '')) {
            throw HttpException::unprocessable('L’adresse email est obligatoire pour un administrateur.', ['email' => 'L’adresse email est obligatoire pour un administrateur.']);
        }
        if ($email === null) {
            $existing = self::byEmail($name);
            if ($existing !== null && (int) $existing['id'] !== $exceptId) {
                throw HttpException::unprocessable('Ce nom correspond à l’email d’un autre compte.', ['name' => 'Ce nom correspond à l’email d’un autre compte.']);
            }
        } else {
            $existing = Database::fetch(
                'SELECT id FROM `' . self::tableName() . '` WHERE name = :email AND email IS NULL AND id <> :id LIMIT 1',
                ['email' => $email, 'id' => $exceptId ?? 0]
            );
            if ($existing !== null) {
                throw HttpException::unprocessable('Cet email correspond au nom d’un compte sans email.', ['email' => 'Cet email correspond au nom d’un compte sans email.']);
            }
        }
    }

    private static function checkName(string $name, ?int $exceptId = null): void
    {
        $user = Database::fetch(
            'SELECT id FROM `' . self::tableName() . '` WHERE name = :name AND id <> :id LIMIT 1',
            ['name' => trim($name), 'id' => $exceptId ?? 0]
        );
        if ($user !== null) {
            throw HttpException::unprocessable('Ce nom est déjà utilisé.', ['name' => 'Ce nom est déjà utilisé.']);
        }
    }

    private static function rethrowNameConflict(\PDOException $e): never
    {
        if (($e->errorInfo[1] ?? null) === 1062 && str_contains($e->getMessage(), 'uq_users_name')) {
            throw HttpException::unprocessable('Ce nom est déjà utilisé.', ['name' => 'Ce nom est déjà utilisé.']);
        }
        throw $e;
    }

    public static function create(array $data): int
    {
        if (isset($data['name'])) {
            self::checkName((string) $data['name']);
        }
        self::checkLoginIdentity($data + ['name' => '', 'email' => null, 'role' => self::ROLE_CONTRIBUTOR]);
        try {
            return parent::create($data);
        } catch (\PDOException $e) {
            self::rethrowNameConflict($e);
        }
    }

    public static function modify(int $id, array $data): int
    {
        if (isset($data['name'])) {
            self::checkName((string) $data['name'], $id);
        }
        if (array_key_exists('name', $data) || array_key_exists('email', $data) || array_key_exists('role', $data)) {
            $existing = self::find($id);
            if ($existing !== null) {
                self::checkLoginIdentity(array_replace($existing, $data), $id);
            }
        }
        try {
            return parent::modify($id, $data);
        } catch (\PDOException $e) {
            self::rethrowNameConflict($e);
        }
    }

    public static function createUser(string $name, ?string $email, string $password, string $role = self::ROLE_CONTRIBUTOR, ?int $invitedBy = null): int
    {
        $name = trim($name);
        return self::create([
            'name'            => $name,
            'email'           => $email === null || trim($email) === '' ? null : mb_strtolower(trim($email)),
            'password_hash'   => password_hash($password, PASSWORD_DEFAULT),
            'role'            => $role,
            'avatar_initials' => Avatar::initials($name),
            'avatar_color'    => Avatar::color($name),
            'is_active'       => 1,
            'invited_by'      => $invitedBy,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    }

    public static function verifyPassword(string $identifier, string $password): ?array
    {
        $user = self::byLogin($identifier);
        if ($user === null || (int) $user['is_active'] !== 1) {
            // Hachage factice : uniformise le temps de réponse (anti-énumération)
            password_verify($password, '$2y$12$0000000000000000000000000000000000000000000000000000');
            return null;
        }
        if (!password_verify($password, (string) $user['password_hash'])) {
            return null;
        }
        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            self::modify((int) $user['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        return $user;
    }

    public static function updatePassword(int $id, string $password): void
    {
        self::modify($id, [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'updated_at'    => now(),
        ]);
    }

    public static function touchLogin(int $id): void
    {
        self::modify($id, ['last_login_at' => now()]);
    }

    /** Version exposée à l'API et aux vues : ni mot de passe, ni champ technique. */
    public static function present(?array $user): ?array
    {
        if ($user === null) {
            return null;
        }
        return [
            'id'         => (int) $user['id'],
            'name'       => (string) $user['name'],
            'email'      => $user['email'],
            'role'       => (string) $user['role'],
            'theme'      => (string) ($user['theme'] ?: 'light'),
            'initials'   => (string) ($user['avatar_initials'] ?: Avatar::initials((string) $user['name'])),
            'color'      => (string) ($user['avatar_color'] ?: Avatar::color((string) $user['name'])),
            'avatar_url' => AvatarImage::url($user['avatar_path'] ?? null),
            'is_active'  => (int) $user['is_active'] === 1,
            'last_login_at' => $user['last_login_at'] ?? null,
            'created_at' => $user['created_at'] ?? null,
        ];
    }

    /** Utilisateurs visibles : tous pour un admin, sinon soi + co-équipiers. */
    public static function listFor(array $currentUser): array
    {
        if ($currentUser['role'] === self::ROLE_ADMIN) {
            $rows = Database::fetchAll('SELECT * FROM `' . self::tableName() . '` ORDER BY name ASC');
        } else {
            $rows = Database::fetchAll(
                'SELECT DISTINCT u.* FROM `' . self::tableName() . '` u
                 LEFT JOIN `' . BoardMember::tableName() . '` bm ON bm.user_id = u.id
                 WHERE u.id = :me
                    OR bm.board_id IN (
                        SELECT board_id FROM `' . BoardMember::tableName() . '` WHERE user_id = :me2
                    )
                 ORDER BY u.name ASC',
                ['me' => (int) $currentUser['id'], 'me2' => (int) $currentUser['id']]
            );
        }
        return array_map(static fn(array $row): array => self::present($row), $rows);
    }

    public static function listAll(): array
    {
        return array_map(
            static fn(array $row): array => self::present($row),
            Database::fetchAll('SELECT * FROM `' . self::tableName() . '` ORDER BY name ASC')
        );
    }

    public static function setTheme(int $id, string $theme): void
    {
        if (!in_array($theme, ['light', 'dark'], true)) {
            return;
        }
        self::modify($id, ['theme' => $theme, 'updated_at' => now()]);
    }

    public static function deactivate(int $id): void
    {
        self::modify($id, ['is_active' => 0, 'updated_at' => now()]);
    }

    public static function remove(int $id): int
    {
        $user = self::find($id);
        $removed = parent::remove($id);
        if ($removed > 0) {
            AvatarImage::delete($user['avatar_path'] ?? null);
        }
        return $removed;
    }

    public static function countAdmins(): int
    {
        return self::count('role = :role', ['role' => self::ROLE_ADMIN]);
    }

    public static function countAll(): int
    {
        return self::count();
    }
}
