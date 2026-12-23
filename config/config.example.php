<?php
/**
 * Configuration de l'application.
 *
 * INSTALLATION : copiez ce fichier en Â« config.php Â», puis renseignez les
 * identifiants MySQL fournis par o2switch (cPanel > Bases de donnÃ©es MySQL).
 * Sur o2switch, le nom de base et l'utilisateur sont prÃ©fixÃ©s par votre
 * identifiant de compte : Â« moncompte_kanban Â», par exemple.
 *
 * Le fichier config.php ne doit JAMAIS Ãªtre versionnÃ© ni partagÃ©.
 */

return [
    // --- Base de donnÃ©es -------------------------------------------
    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'database' => 'ruki5964_kanban',
        'username' => 'ruki5964_kanban',
        'password' => 'y8WZCDPUW2TUArYUrejG',
        'charset'  => 'utf8mb4',
        'prefix'   => '',           // doit rester vide avec l'installateur fourni
    ],

    // --- Application -----------------------------------------------
    'app' => [
        // URL racine SANS slash final. Laisser '' si l'application est Ã  la
        // racine du domaine, sinon '/kanban'.
        'base_url'   => '',
        'public_url' => '',         // URL HTTPS publique pour partager les liens des membres
        'name'       => 'Kanban Collaboratif',
        'timezone'   => 'Europe/Paris',
        'locale'     => 'fr_FR',
        'debug'      => false,      // true UNIQUEMENT en dÃ©veloppement
        'upload_dir' => 'storage/uploads',
        'max_upload' => 20 * 1024 * 1024,
    ],

    // --- Sessions ---------------------------------------------------
    'session' => [
        'name'     => 'kanban_session',
        'lifetime' => 0,
        'secure'   => true,         // false uniquement sans HTTPS
        'samesite' => 'Lax',
    ],

    // --- SÃ©curitÃ© ---------------------------------------------------
    'security' => [
        // ClÃ© de signature (CSRF, jetons). GÃ©nÃ©rez la vÃ´tre :
        //   php -r "echo bin2hex(random_bytes(32));"
        'app_key'             => '4GrRiEWo6LxRjLDhh5p6Bpnl3sTW7p8n5FR3JwxYzdqK45umHOCrL0MW9MvePLd1',
        'force_https'         => false,
        'invite_max_attempts' => 8,
        'invite_window'       => 900,
        'login_max_attempts'  => 10,
        'login_window'        => 900,
        'session_ip_binding'  => false,
    ],

    // --- Envoi des liens membres via PHP mail() ---------------------
    'mail' => [
        'member_links_enabled' => false,
        'from'      => '',
        'from_name' => 'Kanban Collaboratif',
    ],

    // --- SMTP (notifications email o2switch) ------------------------
    'smtp' => [
        'enabled'   => false,
        'host'      => 'mail.mondomaine.fr',
        'port'      => 587,
        'username'  => 'contact@mondomaine.fr',
        'password'  => '',
        'secure'    => 'tls',       // 'tls' (587) ou 'ssl' (465)
        'from'      => 'contact@mondomaine.fr',
        'from_name' => 'Kanban Collaboratif',
    ],

    // --- Modules optionnels -----------------------------------------
    'features' => [
        'attachments'   => true,    // upload de fichiers (structure prÃªte)
        'notifications' => false,   // envoi rÃ©el des notifications
        'comments'      => true,
        'checklists'    => true,
        'calendar'      => true,
        'export'        => true,
        'pwa'           => true,
        'public_api'    => false,
    ],
];
