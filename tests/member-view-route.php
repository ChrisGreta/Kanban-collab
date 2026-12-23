<?php
declare(strict_types=1);

namespace App\Core {
    final class App {
        public static function boot(array $config): void {}
        public static function isInstalled(): bool { return true; }
    }
    final class Request {
        public static function isWrite(): bool { return false; }
    }
}

namespace App\Models {
    final class User {
        public const ROLE_JUNIOR = 'junior';
        public static function current(): ?array { return null; }
    }
}

namespace App\Controllers\Web {
    final class ReadOnlyBoardController {
        public static string $token = '';
        public static string $page = '';
        public function show(string $token, string $page = ''): void { self::$token = $token; self::$page = $page; }
    }
}

namespace {
    require dirname(__DIR__) . '/app/Core/WebRouter.php';
    \App\Core\WebRouter::dispatch('/view/test-token', []);
    if (\App\Controllers\Web\ReadOnlyBoardController::$token !== 'test-token') {
        throw new \RuntimeException('La route du lien membre ne transmet pas le jeton au contrôleur.');
    }
    foreach (['avatar', 'notifications'] as $page) {
        \App\Core\WebRouter::dispatch('/view/test-token/' . $page, []);
        if (\App\Controllers\Web\ReadOnlyBoardController::$token !== 'test-token'
            || \App\Controllers\Web\ReadOnlyBoardController::$page !== $page) {
            throw new \RuntimeException('La sous-page membre ne transmet pas le jeton et la page demandée.');
        }
    }
    echo "Test de routage membre réussi.\n";
}
