<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Session;

/** Fonctions utilitaires globales (chargées par le contrôleur frontal). */

if (!function_exists('e')) {
    /** Échappement HTML systématique — à utiliser pour toute donnée utilisateur. */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = rtrim((string) Config::get('app.base_url', ''), '/');
        if ($path === '') {
            return $base === '' ? '/' : $base . '/';
        }
        $path = str_starts_with($path, '/') ? $path : '/' . $path;
        return $base . $path;
    }
}

if (!function_exists('asset')) {
    /** URL d'une ressource statique, avec anti-cache basé sur le mtime. */
    function asset(string $path): string
    {
        $path = ltrim($path, '/');
        $file = PUBLIC_PATH . '/' . $path;
        $version = is_file($file) ? (string) filemtime($file) : '1';
        return url('/public/' . $path) . '?v=' . $version . '-' . rawurlencode(\App\Support\Deployment::token());
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(Session::csrfToken()) . '">';
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Session::csrfToken();
    }
}

if (!function_exists('json_encode_safe')) {
    /** JSON destiné à un <script type="application/json"> dans une page HTML. */
    function json_encode_safe(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)
            ?: 'null';
    }
}

if (!function_exists('initials')) {
    function initials(string $name): string
    {
        return App\Support\Avatar::initials($name);
    }
}

if (!function_exists('avatar_color')) {
    function avatar_color(string $name): string
    {
        return App\Support\Avatar::color($name);
    }
}

if (!function_exists('format_date')) {
    /** Formatte une date SQL (ex. « 20/11/2026 »). */
    function format_date(?string $sqlDate, string $format = 'd/m/Y'): string
    {
        if ($sqlDate === null || $sqlDate === '' || str_starts_with($sqlDate, '0000')) {
            return '';
        }
        $timestamp = strtotime($sqlDate);
        return $timestamp ? date($format, $timestamp) : '';
    }
}

if (!function_exists('relative_time')) {
    function relative_time(?string $sqlDate): string
    {
        if (!$sqlDate) {
            return '';
        }
        $diff = time() - (int) strtotime($sqlDate);
        if ($diff < 60) {
            return "à l'instant";
        }
        if ($diff < 3600) {
            return 'il y a ' . intdiv($diff, 60) . ' min';
        }
        if ($diff < 86400) {
            return 'il y a ' . intdiv($diff, 3600) . ' h';
        }
        if ($diff < 172800) {
            return 'hier';
        }
        if ($diff < 2592000) {
            return 'il y a ' . intdiv($diff, 86400) . ' jours';
        }
        return date('d/m/Y', (int) strtotime($sqlDate));
    }
}

if (!function_exists('slugify')) {
    function slugify(string $text): string
    {
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        $text = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $text));
        return trim($text, '-');
    }
}

if (!function_exists('now')) {
    /** Horodatage SQL courant (fuseau de l'application). */
    function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}

if (!function_exists('str_random')) {
    function str_random(int $length = 8): string
    {
        return App\Support\Str::token($length);
    }
}

if (!function_exists('cfg')) {
    function cfg(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('feature')) {
    /** Un module optionnel est-il activé ? */
    function feature(string $name): bool
    {
        return (bool) Config::get('features.' . $name, false);
    }
}
