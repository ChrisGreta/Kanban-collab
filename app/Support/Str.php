<?php
declare(strict_types=1);

namespace App\Support;

/** Fonctions de chaînes réutilisées dans l'application. */
final class Str
{
    /** Jeton en majuscules/chiffres, sans caractères ambigus (I, O, 0, 1). */
    public static function token(int $length = 8): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $max = strlen($alphabet) - 1;
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }
        return $out;
    }

    public static function randomHex(int $bytes = 16): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function limit(?string $text, int $length = 80): string
    {
        $text = trim((string) $text);
        return mb_strlen($text) <= $length
            ? $text
            : rtrim(mb_substr($text, 0, $length - 1)) . '…';
    }

    public static function exportName(string $prefix, string $extension): string
    {
        return $prefix . '-' . date('Ymd-His') . '.' . $extension;
    }

    /** Chemin de fichier sûr (anti-traversée de répertoire). */
    public static function safePath(string $name): string
    {
        $name = str_replace(["\0", '..'], '', $name);
        return basename($name);
    }
}
