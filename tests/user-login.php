<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Tests réservés à la ligne de commande.');
}

$root = dirname(__DIR__);
spl_autoload_register(static function (string $class) use ($root): void {
    if (str_starts_with($class, 'App\\')) {
        require $root . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});
require $root . '/app/helpers.php';

$configFile = $root . '/config/config.php';
if (!is_file($configFile)) {
    throw new RuntimeException('Configuration locale introuvable.');
}
$config = require $configFile;
$config['db']['prefix'] = 'test_login_' . bin2hex(random_bytes(6)) . '_';
\App\Core\Config::load($config);
$pdo = \App\Core\Database::pdo();
$table = \App\Models\User::tableName();
$pdo->exec("CREATE TEMPORARY TABLE `$table` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(190) DEFAULT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('admin','contributor','junior') NOT NULL,
    `theme` VARCHAR(10) NOT NULL DEFAULT 'light',
    `avatar_initials` VARCHAR(4) DEFAULT NULL,
    `avatar_color` CHAR(7) DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `invited_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

use App\Core\HttpException;
use App\Controllers\Api\AuthApiController;
use App\Models\User;

$admin = User::createUser('Admin Test', 'admin@example.invalid', 'admin-password', User::ROLE_ADMIN);
$contributor = User::createUser('Élodie Test', 'contributor@example.invalid', 'contributor-password');
$junior = User::createUser('Junior Test', 'junior@example.invalid', 'junior-password', User::ROLE_JUNIOR);
$disabled = User::createUser('Compte désactivé', 'disabled@example.invalid', 'disabled-password');
User::modify($disabled, ['is_active' => 0]);

expect((int) User::verifyPassword(' CONTRIBUTOR@example.invalid ', 'contributor-password')['id'] === $contributor, 'Connexion par email impossible.');
expect((int) User::verifyPassword(' éLODIE TEST ', 'contributor-password')['id'] === $contributor, 'Connexion par nom impossible.');
expect((int) User::verifyPassword('Junior Test', 'junior-password')['id'] === $junior, 'Connexion junior par nom impossible.');
expect((int) User::verifyPassword('admin@example.invalid', 'admin-password')['id'] === $admin, 'Connexion administrateur par email impossible.');
expect(User::verifyPassword('Admin Test', 'admin-password') === null, 'Connexion administrateur par nom autorisée.');
expect(User::verifyPassword('Élodie Test', 'incorrect') === null, 'Mot de passe incorrect accepté.');
expect(User::verifyPassword('Compte désactivé', 'disabled-password') === null, 'Compte désactivé accepté.');
expect(User::loginThrottleKey('élodie test') === User::loginThrottleKey('contributor@example.invalid'), 'Les limites de connexion diffèrent selon l’identifiant.');

$_SESSION['user_id'] = $admin;
User::resetCurrent();
$api = new AuthApiController();
$_POST = ['name' => 'Sans Email', 'password' => 'password-test', 'role' => 'contributor'];
$withoutEmail = $api->register()->data;
$_POST = ['name' => 'Junior Sans Email', 'email' => '', 'password' => 'password-test', 'role' => 'junior'];
$juniorWithoutEmail = $api->register()->data;
expect($withoutEmail['email'] === null && $juniorWithoutEmail['email'] === null, 'L’email vide doit être NULL.');
expect((int) User::verifyPassword('Sans Email', 'password-test')['id'] === $withoutEmail['id'], 'Connexion sans email impossible.');
expect((int) User::verifyPassword('Junior Sans Email', 'password-test')['id'] === $juniorWithoutEmail['id'], 'Connexion junior sans email impossible.');
expect(User::loginThrottleKey('SANS EMAIL') === User::loginThrottleKey('sans email'), 'La limitation du compte sans email varie selon la casse.');

foreach ([
    ['name' => 'Admin Sans Email', 'password' => 'password-test', 'role' => 'admin'],
    ['name' => 'Email invalide', 'email' => 'invalide', 'password' => 'password-test', 'role' => 'contributor'],
] as $input) {
    $_POST = $input;
    try {
        $api->register();
        throw new RuntimeException('Données de compte invalides acceptées.');
    } catch (HttpException $e) {
        expect($e->status() === 422 && isset($e->context()['email']), 'Erreur email attendue.');
    }
}

$_POST = ['role' => 'admin'];
try {
    $api->updateUser((string) $withoutEmail['id']);
    throw new RuntimeException('Promotion sans email acceptée.');
} catch (HttpException $e) {
    expect(isset($e->context()['email']), 'La promotion doit exiger un email.');
}
$_POST = ['role' => 'admin', 'email' => 'new-admin@example.invalid'];
expect($api->updateUser((string) $withoutEmail['id'])->data['role'] === 'admin', 'Promotion avec email refusée.');
$_POST = ['email' => ''];
try {
    $api->updateUser((string) $withoutEmail['id']);
    throw new RuntimeException('Suppression de l’email administrateur acceptée.');
} catch (HttpException $e) {
    expect(isset($e->context()['email']), 'La suppression doit exiger un email.');
}
$_POST = ['email' => ''];
expect($api->updateUser((string) $junior)->data['email'] === null, 'Suppression de l’email junior impossible.');
expect((int) User::verifyPassword('Junior Test', 'junior-password')['id'] === $junior, 'Connexion après suppression de l’email impossible.');

User::createUser('reserved@example.invalid', null, 'password');
foreach ([
    static fn() => User::createUser('admin@example.invalid', null, 'password'),
    static fn() => User::createUser('collision-a', 'reserved@example.invalid', 'password'),
    static fn() => User::modify($contributor, ['email' => 'reserved@example.invalid']),
] as $attempt) {
    try {
        $attempt();
        throw new RuntimeException('Collision entre nom et email acceptée.');
    } catch (HttpException $e) {
        expect($e->status() === 422, 'Erreur de collision inattendue.');
    }
}

foreach ([
    static fn() => User::createUser('elodie test', 'other@example.invalid', 'password'),
    static fn() => User::modify($junior, ['name' => 'Élodie Test']),
] as $attempt) {
    try {
        $attempt();
        throw new RuntimeException('Nom en double accepté.');
    } catch (HttpException $e) {
        expect($e->status() === 422 && isset($e->context()['name']), 'Erreur de nom en double incorrecte.');
    }
}
User::modify($contributor, ['name' => 'ÉLODIE TEST']);

try {
    $pdo->exec("INSERT INTO `$table` (name, email, password_hash, role, created_at, updated_at)
        VALUES ('elodie test', 'direct@example.invalid', 'unused', 'contributor', NOW(), NOW())");
    throw new RuntimeException('La base accepte un nom en double.');
} catch (PDOException $e) {
    expect(($e->errorInfo[1] ?? null) === 1062, 'Erreur de contrainte inattendue.');
}

$collision = User::createUser('admin@example.invalid', 'collision@example.invalid', 'collision-password');
expect(User::verifyPassword('admin@example.invalid', 'collision-password') === null, 'Un nom masque un email existant.');
expect((int) User::verifyPassword('collision@example.invalid', 'collision-password')['id'] === $collision, 'Email du compte en collision refusé.');

$pdo->exec("ALTER TABLE `$table` DROP INDEX `uq_users_name`");
$pdo->exec("INSERT INTO `$table` (name, email, password_hash, role, created_at, updated_at)
    VALUES ('Élodie Test', 'duplicate@example.invalid', 'unused', 'contributor', NOW(), NOW())");
expect(User::verifyPassword('Élodie Test', 'contributor-password') === null, 'Nom ambigu accepté avant migration.');
expect((int) User::verifyPassword('contributor@example.invalid', 'contributor-password')['id'] === $contributor, 'Email refusé avec un nom ambigu.');

try {
    $api->deleteUser((string) $admin);
    throw new RuntimeException('Suppression de son propre compte autorisée.');
} catch (HttpException $e) {
    expect($e->status() === 422, 'La suppression de son propre compte doit être refusée.');
}

$result = $api->deleteUser((string) $junior);
expect($result->status === 204 && User::find($junior) === null, 'Le compte doit être supprimé définitivement.');
expect(User::verifyPassword('Junior Test', 'junior-password') === null, 'Le compte supprimé ne doit plus pouvoir se connecter.');
expect(!in_array($junior, array_column(User::listAll(), 'id'), true), 'Le compte supprimé ne doit plus apparaître dans la liste.');
$replacement = User::createUser('Junior Test', null, 'new-password', User::ROLE_JUNIOR);
expect($replacement !== $junior, 'Le nom du compte supprimé doit pouvoir être réutilisé.');
try {
    $api->deleteUser((string) $junior);
    throw new RuntimeException('Suppression d’un compte inexistant autorisée.');
} catch (HttpException $e) {
    expect($e->status() === 404, 'Un compte inexistant doit être signalé.');
}
$_SESSION['user_id'] = $replacement;
User::resetCurrent();
try {
    (new AuthApiController())->deleteUser((string) $contributor);
    throw new RuntimeException('Suppression autorisée à un non-administrateur.');
} catch (HttpException $e) {
    expect($e->status() === 403, 'La suppression doit être réservée aux administrateurs.');
}

echo "Tests de connexion et d’unicité réussis.\n";
