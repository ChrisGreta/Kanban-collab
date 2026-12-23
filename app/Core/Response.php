<?php
declare(strict_types=1);

namespace App\Core;

/** Réponses HTTP : JSON normalisé pour l'API, vues HTML pour le web. */
final class Response
{
    public static function json(mixed $data = null, int $status = 200, array $meta = []): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $payload = ['success' => $status >= 200 && $status < 300, 'data' => $data];
        if ($meta !== []) {
            $payload['meta'] = $meta;
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }

    public static function error(string $message, int $status = 400, array $details = [], string $code = ''): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        $error = ['message' => $message];
        if ($code !== '') {
            $error['code'] = $code;
        }
        if ($details !== []) {
            $error['details'] = $details;
        }
        echo json_encode(
            ['success' => false, 'error' => $error],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }

    public static function noContent(): never
    {
        http_response_code(204);
        exit;
    }

    public static function view(string $template, array $params = [], int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo View::render($template, $params);
        exit;
    }

    public static function redirect(string $path, int $status = 302): never
    {
        header('Location: ' . url($path), true, $status);
        exit;
    }

    /** Téléchargement de fichier (export CSV, sauvegarde SQL). */
    public static function download(string $content, string $filename, string $mime = 'text/csv'): never
    {
        http_response_code(200);
        header('Content-Type: ' . $mime . '; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: no-store');
        echo $content;
        exit;
    }
}
