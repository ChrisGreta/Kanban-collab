<?php
declare(strict_types=1);

namespace App\Core;

/** Accès en lecture à la configuration, en notation pointée (« db.host »). */
final class Config
{
    private static array $data = [];

    public static function load(array $config): void
    {
        self::$data = $config;
    }

    public static function get(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return self::$data;
        }
        $value = self::$data;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public static function all(): array
    {
        return self::$data;
    }

    /** Active/désactive une option à chaud (utilisé par l'installateur). */
    public static function set(string $key, mixed $value): void
    {
        $segments = explode('.', $key);
        $ref = &self::$data;
        foreach ($segments as $segment) {
            if (!isset($ref[$segment]) || !is_array($ref[$segment])) {
                $ref[$segment] = [];
            }
            $ref = &$ref[$segment];
        }
        $ref = $value;
    }
}
