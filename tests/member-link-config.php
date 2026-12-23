<?php
declare(strict_types=1);

$root = dirname(__DIR__);
spl_autoload_register(static function (string $class) use ($root): void {
    if (str_starts_with($class, 'App\\')) {
        require $root . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});

$controller = (new ReflectionClass(\App\Controllers\Api\MemberApiController::class))->newInstanceWithoutConstructor();
$method = new ReflectionMethod($controller, 'publicBaseUrl');
foreach ([
    ['', 'https://example.invalid'],
    ['/kancol', 'https://example.invalid/kancol'],
] as [$path, $url]) {
    \App\Core\Config::load(['app' => ['base_url' => $path, 'public_url' => $url]]);
    if ($method->invoke($controller) !== $url) {
        throw new RuntimeException('Adresse publique correcte refusée.');
    }
}
\App\Core\Config::load(['app' => ['base_url' => '/kanban', 'public_url' => 'https://example.invalid/kancol']]);
try {
    $method->invoke($controller);
    throw new RuntimeException('Chemins incompatibles acceptés.');
} catch (\App\Core\HttpException $exception) {
    if ($exception->status() !== 503) {
        throw $exception;
    }
}
echo "Tests de configuration des liens membres réussis.\n";
