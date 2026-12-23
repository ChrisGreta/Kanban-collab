<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Cette commande doit être exécutée en ligne de commande.');
}

$root = dirname(__DIR__);
define('BASE_PATH', $root);
define('APP_PATH', $root . '/app');
define('CONFIG_PATH', $root . '/config');
define('STORAGE_PATH', $root . '/storage');
define('PUBLIC_PATH', $root . '/public');

spl_autoload_register(static function (string $class) use ($root): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = $root . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require_once $root . '/app/helpers.php';
$configFile = $root . '/config/config.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "Configuration introuvable.\n");
    exit(1);
}
\App\Core\Config::load(require $configFile);

$directory = STORAGE_PATH . '/backups';
if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
    fwrite(STDERR, "Dossier de sauvegarde inaccessible.\n");
    exit(1);
}

$lock = fopen($directory . '/.cron.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    if (is_resource($lock)) {
        fclose($lock);
    }
    exit(0);
}

try {
    $sql = \App\Controllers\Web\AdminController::dump();
    $now = new DateTimeImmutable();
    $filename = $directory . '/kanban-15m-' . $now->format('Ymd-His') . '.sql.gz';
    $compressed = function_exists('gzencode') ? gzencode($sql, 6) : false;
    $contents = $compressed === false ? $sql : $compressed;
    if ($compressed === false) {
        $filename = str_replace('.sql.gz', '.sql', $filename);
    }
    $temporary = $filename . '.tmp';
    if (file_put_contents($temporary, $contents, LOCK_EX) === false
        || !rename($temporary, $filename)) {
        @unlink($temporary);
        throw new RuntimeException('Écriture de la sauvegarde impossible.');
    }

    $snapshots = [
        'day' => $directory . '/kanban-day-' . $now->format('Y-m-d') . '.sql',
        'week' => $directory . '/kanban-week-' . $now->format('o-\WW') . '.sql',
        'month' => $directory . '/kanban-month-' . $now->format('Y-m') . '.sql',
    ];
    foreach ($snapshots as $extensionTarget) {
        $extensionTarget .= $compressed === false ? '' : '.gz';
        if (!is_file($extensionTarget) && !copy($filename, $extensionTarget)) {
            throw new RuntimeException('Création du point de conservation périodique impossible.');
        }
    }

    cleanupCurrentDay($directory);
    selfCleanup($directory . '/kanban-day-*.sql*', 15);
    selfCleanup($directory . '/kanban-week-*.sql*', 63);
    selfCleanup($directory . '/kanban-month-*.sql*', 366);
    echo '[' . date('Y-m-d H:i:s') . "] Sauvegarde créée : " . basename($filename) . ' (' . number_format(strlen($contents)) . " octets)\n";
} catch (Throwable $exception) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . '] Échec : ' . $exception->getMessage() . "\n");
    exit(1);
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}

function selfCleanup(string $pattern, int $days): void
{
    $cutoff = (new DateTimeImmutable("-$days days"))->getTimestamp();
    foreach (glob($pattern) ?: [] as $file) {
        $modified = filemtime($file);
        if ($modified !== false && $modified < $cutoff) {
            @unlink($file);
        }
    }
}

function cleanupCurrentDay(string $directory): void
{
    $prefix = 'kanban-15m-' . date('Ymd') . '-';
    foreach (glob($directory . '/kanban-15m-*.sql*') ?: [] as $file) {
        if (!str_starts_with(basename($file), $prefix)) {
            @unlink($file);
        }
    }
}
