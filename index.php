<?php
/**
 * Contrôleur frontal unique.
 *
 * Toutes les requêtes passent ici (voir .htaccess) : le fichier distingue les
 * appels API (/api/...) des routes web, puis délègue au routeur concerné.
 *
 * PHP 8.2+ — architecture MVC légère, sans aucune dépendance externe.
 */

declare(strict_types=1);

define('KANBAN_START', microtime(true));
define('BASE_PATH', __DIR__);
define('APP_PATH', BASE_PATH . '/app');
define('CONFIG_PATH', BASE_PATH . '/config');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('PUBLIC_PATH', BASE_PATH . '/public');

if (PHP_VERSION_ID < 80200) {
    http_response_code(500);
    exit('PHP 8.2 ou supérieur est requis (détecté : ' . PHP_VERSION . ').');
}

// ---------------------------------------------------------------------
// Autoloading PSR-4 minimaliste : namespace App\ -> app/
// ---------------------------------------------------------------------
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = APP_PATH . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// ---------------------------------------------------------------------
// Configuration
// ---------------------------------------------------------------------
$configFile = CONFIG_PATH . '/config.php';

// Première installation : le projet est livré avec config.php.dev (identifiants
// d'exemple) et config.example.php. On ne recopie jamais par-dessus un
// config.php existant, qui contient les identifiants de production.
if (!is_file($configFile)) {
    foreach ([CONFIG_PATH . '/config.php.dev', CONFIG_PATH . '/config.example.php'] as $template) {
        if (is_file($template)) {
            @copy($template, $configFile);
            break;
        }
    }
}
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Configuration absente : copiez config/config.example.php vers config/config.php.');
}
$config = require $configFile;
require APP_PATH . '/helpers.php';

// ---------------------------------------------------------------------
// Session + en-têtes de sécurité
// ---------------------------------------------------------------------
App\Core\Config::load($config);
App\Core\Session::start($config);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Powered-By: Kanban');

// Redirection HTTPS forcée si demandée
if (($config['security']['force_https'] ?? false) && empty($_SERVER['HTTPS'])) {
    header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

// ---------------------------------------------------------------------
// Routage
// ---------------------------------------------------------------------
$path = App\Core\Request::path();
$isApi = str_starts_with($path, '/api/') || $path === '/api';

try {
    if ($isApi) {
        App\Core\ApiRouter::dispatch($path, $config);
    } else {
        App\Core\WebRouter::dispatch($path, $config);
    }
} catch (Throwable $e) {
    App\Core\ErrorHandler::handle($e, $config, $isApi);
}
