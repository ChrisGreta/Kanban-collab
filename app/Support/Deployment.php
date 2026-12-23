<?php
declare(strict_types=1);

namespace App\Support;

/** Version applicative et jeton de déploiement pour invalider les caches clients. */
final class Deployment
{
    public static function version(): string
    {
        $version = trim((string) @file_get_contents(BASE_PATH . '/version.txt'));
        return $version !== '' ? $version : 'inconnue';
    }

    public static function token(): string
    {
        $file = STORAGE_PATH . '/deployment-version.txt';
        $token = is_file($file) ? trim((string) @file_get_contents($file)) : '';
        return $token !== '' ? $token : 'initial';
    }

    public static function bump(): string
    {
        $token = date('YmdHis') . '-' . bin2hex(random_bytes(3));
        $directory = dirname(STORAGE_PATH . '/deployment-version.txt');
        if (!is_dir($directory) && !@mkdir($directory, 0775, true)) {
            throw new \RuntimeException('Impossible de créer le dossier de déploiement.');
        }
        if (@file_put_contents($directory . '/deployment-version.txt', $token, LOCK_EX) === false) {
            throw new \RuntimeException('Impossible d’enregistrer la version de déploiement.');
        }
        return $token;
    }
}
