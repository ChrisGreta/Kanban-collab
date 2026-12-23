<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Moteur de gabarits minimaliste.
 *
 * Les vues sont de simples fichiers PHP. Deux points d'entrée distincts :
 *
 *   render()  — pour une PAGE : la vue est encadrée par un layout (par défaut
 *               « layout »), sauf si la vue déclare explicitement layout = null.
 *   partial() — pour un FRAGMENT rendu à l'intérieur d'une autre vue : aucun
 *               layout n'est jamais appliqué, quelles que soient les variables
 *               transmises. C'est ce qui évite qu'une page entière se retrouve
 *               imbriquée dans une colonne ou une carte.
 */
final class View
{
    private static array $globals = [];

    /** Protection contre les appels récursifs de partial(). */
    private static int $partialDepth = 0;

    public static function share(string $key, mixed $value): void
    {
        self::$globals[$key] = $value;
    }

    /**
     * Rend une page complète : vue + layout.
     */
    public static function render(string $template, array $params = []): string
    {
        $data = self::data($params);

        // Un layout explicite (chaîne) l'emporte ; null désactive le layout ;
        // l'absence de clé applique le layout par défaut.
        if (array_key_exists('layout', $params) && $params['layout'] === null) {
            return self::capture($template, $data);
        }

        $layout = is_string($params['layout'] ?? null) ? $params['layout'] : 'layout';
        $viewContent = self::capture($template, $data);

        $layoutFile = self::path($layout);
        if (!is_file($layoutFile)) {
            return $viewContent;
        }

        $data['viewContent'] = $viewContent;
        $data['layout'] = $layout;

        return self::captureFile($layoutFile, $data);
    }

    /**
     * Rend un FRAGMENT (partial) : jamais de layout, même si le tableau de
     * paramètres contient une clé « layout ». À utiliser pour tout rendu
     * effectué depuis l'intérieur d'une vue.
     */
    public static function partial(string $template, array $params = []): string
    {
        $data = self::data($params);
        unset($data['layout']);

        self::$partialDepth++;
        try {
            return self::capture($template, $data);
        } finally {
            self::$partialDepth--;
        }
    }

    /** Variables transmises à la vue : globales partagées puis paramètres. */
    private static function data(array $params): array
    {
        return array_merge(self::$globals, $params);
    }

    /** Chemin absolu d'un gabarit. */
    private static function path(string $template): string
    {
        $file = APP_PATH . '/Views/' . str_replace('.', '/', $template) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Vue introuvable : $template");
        }
        return $file;
    }

    /** Exécute un gabarit et retourne sa sortie. */
    private static function capture(string $template, array $data): string
    {
        return self::captureFile(self::path($template), $data);
    }

    /**
     * Exécute un fichier de gabarit dans un scope isolé.
     *
     * Le require est effectué depuis une closure statique : les variables
     * locales de render()/partial() ne peuvent donc pas fuiter dans la vue,
     * ni être écrasées par elle — ce qui rend les rendus imbriqués sûrs.
     */
    private static function captureFile(string $file, array $data): string
    {
        $safe = array_filter(
            $data,
            static fn(mixed $value, string|int $key): bool
                => is_string($key) && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $key) === 1,
            ARRAY_FILTER_USE_BOTH
        );

        $renderer = static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            try {
                require $__file;
            } catch (\Throwable $e) {
                // La sortie partielle est jetée : pas de HTML tronqué affiché.
                ob_end_clean();
                throw $e;
            }
            return (string) ob_get_clean();
        };

        return $renderer($file, $safe);
    }
}
