<?php
declare(strict_types=1);

namespace App\Support;

/**
 * Avatars sans image : initiales + couleur déterministe calculée sur le nom.
 * Le calcul est identique à celui de public/js/core/format.js.
 */
final class Avatar
{
    /** Palette sobre, contraste AA sur texte blanc. */
    private const PALETTE = [
        '#2563eb', '#7c3aed', '#db2777', '#dc2626', '#ea580c',
        '#ca8a04', '#16a34a', '#0d9488', '#0891b2', '#4f46e5',
        '#9333ea', '#c026d3', '#e11d48', '#65a30d', '#0284c7',
    ];

    public static function initials(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        if ($name === '') {
            return '?';
        }
        $parts = array_values(array_filter(
            preg_split('/[\s\-_\']+/u', $name) ?: [],
            static fn(string $part): bool => $part !== ''
        ));
        if ($parts === []) {
            return '?';
        }
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, min(2, mb_strlen($parts[0]))));
        }
        return mb_strtoupper(
            mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1)
        );
    }

    public static function color(string $name): string
    {
        $key = mb_strtolower(trim($name));
        if ($key === '') {
            return self::PALETTE[0];
        }
        return self::PALETTE[crc32($key) % count(self::PALETTE)];
    }

    /** @return array{initials:string, color:string, name:string} */
    public static function of(string $name): array
    {
        return ['initials' => self::initials($name), 'color' => self::color($name), 'name' => $name];
    }
}
