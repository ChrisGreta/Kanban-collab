<?php
declare(strict_types=1);

namespace App\Support;

use App\Core\HttpException;

final class AvatarImage
{
    private const MAX_SIZE = 4194304;
    private const MAX_DIMENSION = 1024;
    private const MAX_PIXELS = 1048576;

    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function store(array $file): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw HttpException::unprocessable('L’image dépasse la taille maximale de 4 Mo.');
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw HttpException::unprocessable('Aucune image reçue ou envoi interrompu.');
        }

        $temporary = (string) ($file['tmp_name'] ?? '');
        $size = is_uploaded_file($temporary) ? filesize($temporary) : false;
        if ($size === false || $size <= 0 || $size > self::MAX_SIZE) {
            throw HttpException::unprocessable('Image invalide ou supérieure à 4 Mo.');
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($temporary);
        if (!isset(self::MIME_EXTENSIONS[$mime])) {
            throw HttpException::unprocessable('Format non accepté. Utilisez une image JPG, PNG ou WebP.');
        }
        $image = @getimagesize($temporary);
        if ($image === false || ($image['mime'] ?? '') !== $mime) {
            throw HttpException::unprocessable('Le fichier reçu n’est pas une image valide.');
        }
        [$width, $height] = $image;
        if ($width < 1 || $height < 1 || $width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION
            || $width * $height > self::MAX_PIXELS) {
            throw HttpException::unprocessable('Les dimensions de l’image ne doivent pas dépasser 1024 × 1024 pixels.');
        }

        $directory = PUBLIC_PATH . '/upload/avatars';
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Impossible de créer le dossier des avatars.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . self::MIME_EXTENSIONS[$mime];
        if (!move_uploaded_file($temporary, $directory . '/' . $storedName)) {
            throw new \RuntimeException('Impossible d’enregistrer l’avatar.');
        }
        return $storedName;
    }

    public static function url(?string $storedName): ?string
    {
        if ($storedName === null || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $storedName)) {
            return null;
        }
        return url('/public/upload/avatars/' . $storedName);
    }

    public static function delete(?string $storedName): void
    {
        if ($storedName === null || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $storedName)) {
            return;
        }
        $path = PUBLIC_PATH . '/upload/avatars/' . $storedName;
        if (is_file($path) && !@unlink($path)) {
            throw new \RuntimeException('Impossible de supprimer l’ancien avatar.');
        }
    }
}
