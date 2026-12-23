<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;
use App\Core\HttpException;
use App\Support\Str;

/**
 * Pièce jointe d'une carte.
 *
 * Les fichiers sont rangés dans public/upload/{slug-du-tableau}/{id-carte}/
 * sous un nom aléatoire ; le nom d'origine n'est conservé qu'en base.
 */
final class Attachment extends Model
{
    protected static string $table = 'attachments';
    protected static array $fillable = [
        'card_id', 'user_id', 'member_author_id', 'original_name', 'stored_name', 'mime_type',
        'size_bytes', 'checksum', 'created_at',
    ];

    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    /** Extensions autorisées et types MIME détectés acceptés. */
    private const OFFICE_MIMES = ['application/zip', 'application/octet-stream'];
    private const ALLOWED = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream'],
        'docx' => [...self::OFFICE_MIMES, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'dotx' => [...self::OFFICE_MIMES, 'application/vnd.openxmlformats-officedocument.wordprocessingml.template'],
        'odt'  => ['application/vnd.oasis.opendocument.text', 'application/zip', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream'],
        'xlsx' => [...self::OFFICE_MIMES, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'xltx' => [...self::OFFICE_MIMES, 'application/vnd.openxmlformats-officedocument.spreadsheetml.template'],
        'ods'  => ['application/vnd.oasis.opendocument.spreadsheet', 'application/zip', 'application/octet-stream'],
        'pptx' => [...self::OFFICE_MIMES, 'application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        'odp'  => ['application/vnd.oasis.opendocument.presentation', 'application/zip', 'application/octet-stream'],
        'zip'  => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
    ];

    public static function isEnabled(): bool
    {
        return (bool) Config::get('features.attachments', false);
    }

    public static function maxSize(): int
    {
        return (int) Config::get('app.max_upload', 20 * 1024 * 1024);
    }

    public static function countForCard(int $cardId): int
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . self::tableName() . '` WHERE card_id = :id',
            ['id' => $cardId]
        );
    }

    /** Dossier de stockage d'une carte : public/upload/{slug}/{id-carte}. */
    public static function directory(string $boardSlug, int $cardId): string
    {
        return PUBLIC_PATH . '/upload/' . $boardSlug . '/' . $cardId;
    }

    public static function listForCard(int $cardId): array
    {
        $rows = Database::fetchAll(
            'SELECT a.*, b.slug AS board_slug, u.name AS author_name
             FROM `' . self::tableName() . '` a
             INNER JOIN `' . Card::tableName() . '` c ON c.id = a.card_id
             INNER JOIN `' . Board::tableName() . '` b ON b.id = c.board_id
             LEFT JOIN `' . User::tableName() . '` u ON u.id = a.user_id
             WHERE a.card_id = :id ORDER BY a.created_at ASC, a.id ASC',
            ['id' => $cardId]
        );
        return array_map(static fn(array $row): array => self::present($row), $rows);
    }

    public static function present(array $row): array
    {
        $extension = strtolower(pathinfo((string) $row['stored_name'], PATHINFO_EXTENSION));
        return [
            'id'            => (int) $row['id'],
            'card_id'       => (int) $row['card_id'],
            'user_id'       => $row['user_id'] !== null ? (int) $row['user_id'] : null,
            'member_author_id' => isset($row['member_author_id']) ? (int) $row['member_author_id'] : null,
            'author_name'   => $row['author_name'] ?? null,
            'original_name' => (string) $row['original_name'],
            'mime_type'     => (string) $row['mime_type'],
            'size_bytes'    => (int) $row['size_bytes'],
            'is_image'      => in_array($extension, self::IMAGE_EXTENSIONS, true),
            'created_at'    => $row['created_at'],
            'url'           => url('/public/upload/' . rawurlencode((string) $row['board_slug']) . '/' . (int) $row['card_id'] . '/' . rawurlencode((string) $row['stored_name'])),
        ];
    }

    /**
     * Valide et enregistre un fichier téléversé ($_FILES['x']).
     *
     * @throws HttpException
     */
    public static function store(array $card, ?int $userId, array $file, ?int $memberId = null): array
    {
        if (!self::isEnabled()) {
            throw HttpException::forbidden('Le module « pièces jointes » n\'est pas activé.');
        }

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw HttpException::unprocessable('Le fichier dépasse la taille autorisée (' . self::maxLabel() . ').');
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw HttpException::unprocessable('Aucun fichier reçu ou envoi interrompu.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if (!is_uploaded_file($tmp)) {
            throw HttpException::unprocessable('Fichier invalide.');
        }
        if ($size <= 0) {
            throw HttpException::unprocessable('Le fichier est vide.');
        }
        if ($size > self::maxSize()) {
            throw HttpException::unprocessable('Le fichier dépasse la taille autorisée (' . self::maxLabel() . ').');
        }

        $originalName = self::cleanName((string) ($file['name'] ?? 'fichier'));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED[$extension])) {
            throw HttpException::unprocessable('Format non autorisé. Formats acceptés : Word, Excel, PowerPoint, OpenDocument, PDF, images et ZIP.');
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!in_array($mime, self::ALLOWED[$extension], true)) {
            throw HttpException::unprocessable('Le contenu du fichier ne correspond pas à son extension.');
        }

        $directory = self::directory((string) $card['board_slug'], (int) $card['id']);
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Impossible de créer le dossier de stockage.');
        }

        $storedName = Str::randomHex(16) . '.' . $extension;
        if (!move_uploaded_file($tmp, $directory . '/' . $storedName)) {
            throw new \RuntimeException('Impossible d\'enregistrer le fichier.');
        }

        $id = self::create([
            'card_id'       => (int) $card['id'],
            'user_id'       => $userId,
            'member_author_id' => $memberId,
            'original_name' => $originalName,
            'stored_name'   => $storedName,
            'mime_type'     => $mime,
            'size_bytes'    => $size,
            'checksum'      => hash_file('sha256', $directory . '/' . $storedName) ?: null,
            'created_at'    => now(),
        ]);

        foreach (self::listForCard((int) $card['id']) as $attachment) {
            if ($attachment['id'] === $id) {
                return $attachment;
            }
        }
        return [];
    }

    /** Supprime l'enregistrement et le fichier. */
    public static function destroyFile(array $attachment, string $boardSlug): void
    {
        $path = self::directory($boardSlug, (int) $attachment['card_id']) . '/' . basename((string) $attachment['stored_name']);
        self::remove((int) $attachment['id']);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /** Supprime tous les fichiers d'une carte (à appeler avant la suppression de la carte). */
    public static function purgeCard(string $boardSlug, int $cardId): void
    {
        self::removeTree(self::directory($boardSlug, $cardId));
    }

    /** Supprime tous les fichiers d'un tableau. */
    public static function purgeBoard(string $boardSlug): void
    {
        self::removeTree(PUBLIC_PATH . '/upload/' . $boardSlug);
    }

    private static function removeTree(string $directory): void
    {
        if (!is_dir($directory) || !preg_match('#/upload/[a-z0-9-]+(/\d+)?$#', str_replace('\\', '/', $directory))) {
            return;
        }
        foreach (new \FilesystemIterator($directory) as $item) {
            if ($item->isDir() && !$item->isLink()) {
                self::removeTree($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($directory);
    }

    private static function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1f\x7f<>:"|?*]+/u', '', $name) ?? '';
        $name = trim($name);
        return mb_substr($name !== '' ? $name : 'fichier', -180);
    }

    private static function maxLabel(): string
    {
        return round(self::maxSize() / 1048576) . ' Mo';
    }
}
