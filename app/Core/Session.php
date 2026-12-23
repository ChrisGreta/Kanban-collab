<?php
declare(strict_types=1);

namespace App\Core;

/** Session PHP durcie : cookies stricts, messages flash, jeton CSRF. */
final class Session
{
    private static bool $started = false;

    public static function start(array $config): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        $cfg = $config['session'] ?? [];
        $lifetime = (int) ($cfg['lifetime'] ?? 0);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', (string) max($lifetime, 3600));

        session_name((string) ($cfg['name'] ?? 'kanban_session'));
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path'     => '/',
            'domain'   => '',
            'secure'   => (bool) ($cfg['secure'] ?? true),
            'httponly' => true,
            'samesite' => (string) ($cfg['samesite'] ?? 'Lax'),
        ]);

        session_start();
        self::$started = true;

        // Renouvellement périodique de l'identifiant (anti fixation de session)
        $now = time();
        $_SESSION['_created'] ??= $now;
        if (!isset($_SESSION['_refreshed']) || ($now - (int) $_SESSION['_refreshed']) > 900) {
            session_regenerate_id(true);
            $_SESSION['_refreshed'] = $now;
        }

        if ((bool) ($config['security']['session_ip_binding'] ?? false)) {
            $ip = Request::ip();
            if (isset($_SESSION['_ip']) && $_SESSION['_ip'] !== $ip) {
                self::destroy();
                session_start();
            }
            $_SESSION['_ip'] = $ip;
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return array<int, array{type:string, message:string}> */
    public static function takeFlashes(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($messages) ? $messages : [];
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        self::$started = false;
    }

    // -----------------------------------------------------------------
    // CSRF
    // -----------------------------------------------------------------

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf'];
    }

    /** Régénère le jeton CSRF (après connexion, déconnexion, changement de mot de passe). */
    public static function rotateCsrf(): void
    {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    public static function verifyCsrf(?string $token): bool
    {
        $expected = $_SESSION['_csrf'] ?? null;
        if (!is_string($expected) || $token === null || $token === '') {
            return false;
        }
        return hash_equals($expected, $token);
    }

    /** Limitation de débit : s'appuie sur la session (double du contrôle en base). */
    public static function throttle(string $key, int $max, int $window): bool
    {
        $now = time();
        $bucket = $_SESSION['_throttle'][$key] ?? ['count' => 0, 'reset' => $now + $window];
        if ($now > (int) $bucket['reset']) {
            $bucket = ['count' => 0, 'reset' => $now + $window];
        }
        $bucket['count'] = (int) $bucket['count'] + 1;
        $_SESSION['_throttle'][$key] = $bucket;
        return $bucket['count'] <= $max;
    }
}
