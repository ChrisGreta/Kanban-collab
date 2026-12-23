<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Cette migration doit être exécutée en ligne de commande ou depuis la maintenance.');
}

$root = dirname(__DIR__);
require_once $root . '/app/Core/Config.php';
require_once $root . '/app/Core/Database.php';
$configFile = $root . '/config/config.php';
if (!is_file($configFile)) {
    throw new RuntimeException('Configuration introuvable.');
}
\App\Core\Config::load(require $configFile);
