<?php
declare(strict_types=1);

namespace App\Core;

/** Abstraction de la requête HTTP entrante. */
final class Request
{
    private static ?array $jsonCache = null;
    private static bool $jsonRead = false;

    public static function path(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');
        $path = rawurldecode($path);

        $base = (string) Config::get('app.base_url', '');
        if ($base !== '') {
            $basePath = (string) (parse_url($base, PHP_URL_PATH) ?: '');
            if ($basePath !== '' && str_starts_with($path, $basePath)) {
                $path = substr($path, strlen($basePath));
            }
        }
        return '/' . trim($path, '/');
    }

    public static function method(): string
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        if ($method === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper((string) $_POST['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                return $override;
            }
        }
        $header = (string) ($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? '');
        if ($method === 'POST' && $header !== '') {
            $override = strtoupper($header);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                return $override;
            }
        }
        return $method;
    }

    /** Toute mutation (POST/PUT/PATCH/DELETE) exige un jeton CSRF. */
    public static function isWrite(): bool
    {
        return in_array(self::method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }

    public static function json(): ?array
    {
        if (self::$jsonRead) {
            return self::$jsonCache;
        }
        self::$jsonRead = true;
        $raw = (string) (file_get_contents('php://input') ?: '');
        if (trim($raw) === '') {
            return self::$jsonCache = null;
        }
        $decoded = json_decode($raw, true);
        return self::$jsonCache = is_array($decoded) ? $decoded : null;
    }

    public static function input(string $key, mixed $default = null): mixed
    {
        $json = self::json();
        if (is_array($json) && array_key_exists($key, $json)) {
            return $json[$key];
        }
        if (array_key_exists($key, $_POST)) {
            return $_POST[$key];
        }
        if (array_key_exists($key, $_GET)) {
            return $_GET[$key];
        }
        return $default;
    }

    public static function all(): array
    {
        $json = self::json();
        return array_merge($_GET, $_POST, is_array($json) ? $json : []);
    }

    public static function str(string $key, string $default = ''): string
    {
        $value = self::input($key, $default);
        return is_array($value) ? $default : trim((string) $value);
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::input($key, $default);
        return is_array($value) || !is_numeric($value) ? $default : (int) $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::input($key, $default);
        if (is_bool($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return (int) $value === 1;
        }
        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true', 'yes', 'on', 'oui'], true);
        }
        return $default;
    }

    public static function array(string $key): array
    {
        $value = self::input($key, []);
        return is_array($value) ? $value : [];
    }

    public static function csrfToken(): ?string
    {
        $header = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($header !== '') {
            return $header;
        }
        $value = $_POST['_csrf'] ?? null;
        return is_string($value) ? $value : null;
    }

    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public static function userAgent(): string
    {
        return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public static function wantsJson(): bool
    {
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        return str_contains($accept, 'application/json')
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    }

    /** Paramètre de requête pour les URL signées. */
    public static function query(string $key, string $default = ''): string
    {
        $value = $_GET[$key] ?? $default;
        return is_array($value) ? $default : (string) $value;
    }
}
