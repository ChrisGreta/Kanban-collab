<?php
declare(strict_types=1);

namespace App\Core;

/** Gestion centralisée des erreurs : JSON pour l'API, page HTML pour le web. */
final class ErrorHandler
{
    public static function handle(\Throwable $e, array $config, bool $isApi): void
    {
        $debug = (bool) ($config['app']['debug'] ?? false);
        self::log($e);

        if ($e instanceof HttpException) {
            $status = $e->status();
            $message = $e->getMessage();
            $details = $e->context();
        } else {
            $status = 500;
            $message = $debug ? $e->getMessage() : 'Une erreur interne est survenue.';
            $details = [];
        }

        if ($isApi || Request::wantsJson()) {
            Response::error($message, $status, $debug ? array_merge($details, [
                'exception' => $e::class,
                'file'      => $e->getFile() . ':' . $e->getLine(),
            ]) : $details);
        }

        http_response_code($status);

        if ($debug) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<pre style="padding:2rem;font:13px/1.5 ui-monospace,monospace;white-space:pre-wrap">';
            echo htmlspecialchars(
                $e::class . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString(),
                ENT_QUOTES,
                'UTF-8'
            );
            echo '</pre>';
            exit;
        }

        $template = match (true) {
            $status === 403 => 'errors/403',
            $status === 404 => 'errors/404',
            default         => 'errors/500',
        };
        View::share('pageTitle', 'Erreur ' . $status);
        echo View::render($template, ['status' => $status]);
        exit;
    }

    public static function log(\Throwable $e): void
    {
        $directory = STORAGE_PATH . '/logs';
        if (!is_dir($directory)) {
            @mkdir($directory, 0o775, true);
        }
        @file_put_contents(
            $directory . '/app-' . date('Y-m-d') . '.log',
            sprintf(
                "[%s] %s: %s in %s:%d\n%s\n\n",
                date('Y-m-d H:i:s'),
                $e::class,
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
                $e->getTraceAsString()
            ),
            FILE_APPEND | LOCK_EX
        );
    }
}
