-- =====================================================================
--  Kanban collaboratif — schéma complet
--  MySQL 5.7+ / MariaDB 10.3+ (o2switch : MySQL 8 ou MariaDB 10.6)
--  Encodage utf8mb4, moteur InnoDB (clés étrangères et transactions)
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `schema_migrations` (
    `version` VARCHAR(64) NOT NULL,
    `applied_at` DATETIME NOT NULL,
    PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 1. Utilisateurs
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`            VARCHAR(120)  NOT NULL,
    `email`           VARCHAR(190)  DEFAULT NULL,
    `password_hash`   VARCHAR(255)  NOT NULL,
    `role`            ENUM('admin','contributor','junior') NOT NULL DEFAULT 'contributor',
    `theme`           ENUM('light','dark') NOT NULL DEFAULT 'light',
    `avatar_initials` VARCHAR(4)    DEFAULT NULL,
    `avatar_color`    CHAR(7)       DEFAULT NULL,
    `avatar_path`     VARCHAR(80)   DEFAULT NULL,
    `is_active`       TINYINT(1)    NOT NULL DEFAULT 1,
    `last_login_at`   DATETIME      DEFAULT NULL,
    `invited_by`      INT UNSIGNED  DEFAULT NULL,
    `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_name` (`name`),
    KEY `idx_users_role` (`role`),
    KEY `idx_users_active` (`is_active`),
    CONSTRAINT `fk_users_invited_by` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Dossiers / projets
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `folders` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(120) NOT NULL,
    `slug`       VARCHAR(140) NOT NULL,
    `color`      CHAR(7)      NOT NULL DEFAULT '#2563eb',
    `position`   INT          NOT NULL DEFAULT 0,
    `owner_id`   INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_folders_slug` (`slug`),
    KEY `idx_folders_position` (`position`),
    CONSTRAINT `fk_folders_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Tableaux Kanban
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `boards` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `folder_id`   INT UNSIGNED DEFAULT NULL,
    `title`       VARCHAR(150) NOT NULL,
    `slug`        VARCHAR(170) NOT NULL,
    `description` TEXT         DEFAULT NULL,
    `color`       CHAR(7)      NOT NULL DEFAULT '#2563eb',
    `owner_id`    INT UNSIGNED DEFAULT NULL,
    `position`    INT          NOT NULL DEFAULT 0,
    `is_archived` TINYINT(1)   NOT NULL DEFAULT 0,
    `archived_at` DATETIME     DEFAULT NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_boards_slug` (`slug`),
    KEY `idx_boards_folder` (`folder_id`, `position`),
    KEY `idx_boards_archived` (`is_archived`),
    KEY `idx_boards_owner` (`owner_id`),
    CONSTRAINT `fk_boards_folder` FOREIGN KEY (`folder_id`) REFERENCES `folders` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_boards_owner`  FOREIGN KEY (`owner_id`)  REFERENCES `users` (`id`)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Membres utilisateurs d'un tableau
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `board_members` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `board_id`   INT UNSIGNED NOT NULL,
    `user_id`    INT UNSIGNED NOT NULL,
    `role`       ENUM('admin','contributor') NOT NULL DEFAULT 'contributor',
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_board_members` (`board_id`, `user_id`),
    KEY `idx_board_members_user` (`user_id`),
    CONSTRAINT `fk_board_members_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_board_members_user`  FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Codes / liens d'invitation
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `invitation_codes` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `board_id`     INT UNSIGNED NOT NULL,
    `code`         CHAR(8)      NOT NULL,
    `role`         ENUM('admin','contributor') NOT NULL DEFAULT 'contributor',
    `max_uses`     INT UNSIGNED NOT NULL DEFAULT 0,      -- 0 = illimité
    `used_count`   INT UNSIGNED NOT NULL DEFAULT 0,
    `expires_at`   DATETIME     DEFAULT NULL,            -- NULL = pas d'expiration
    `revoked_at`   DATETIME     DEFAULT NULL,
    `created_by`   INT UNSIGNED DEFAULT NULL,
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_used_at` DATETIME     DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_invitation_code` (`code`),
    KEY `idx_invitation_board` (`board_id`, `revoked_at`),
    CONSTRAINT `fk_invitation_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_invitation_user`  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. Colonnes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `columns` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `board_id`   INT UNSIGNED NOT NULL,
    `title`      VARCHAR(80)  NOT NULL,
    `color`      CHAR(7)      NOT NULL DEFAULT '#64748b',
    `position`   INT          NOT NULL DEFAULT 0,
    `wip_limit`  INT UNSIGNED DEFAULT NULL,   -- NULL = pas de limite
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_columns_board` (`board_id`, `position`),
    CONSTRAINT `fk_columns_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. Membres d'équipe (entités légères, sans compte utilisateur)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `team_members` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `board_id`   INT UNSIGNED NOT NULL,
    `user_id`    INT UNSIGNED DEFAULT NULL,
    `name`       VARCHAR(120) NOT NULL,
    `initials`   VARCHAR(4)   NOT NULL,
    `color`      CHAR(7)      NOT NULL DEFAULT '#2563eb',
    `avatar_path` VARCHAR(80) DEFAULT NULL,
    `email`      VARCHAR(190) DEFAULT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_team_members_board` (`board_id`, `name`),
    UNIQUE KEY `uq_team_members_user_board` (`board_id`, `user_id`),
    CONSTRAINT `fk_team_members_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_team_members_user`  FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_team_members_account` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `member_view_links` (
    `member_id` INT UNSIGNED NOT NULL,
    `token_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `token_cipher` VARCHAR(160) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`member_id`),
    UNIQUE KEY `uq_member_view_token` (`token_hash`),
    CONSTRAINT `fk_member_view_link_member` FOREIGN KEY (`member_id`) REFERENCES `team_members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. Étiquettes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `labels` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `board_id`   INT UNSIGNED NOT NULL,
    `name`       VARCHAR(60)  NOT NULL,
    `color`      CHAR(7)      NOT NULL DEFAULT '#2563eb',
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_labels_board_name` (`board_id`, `name`),
    CONSTRAINT `fk_labels_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. Cartes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cards` (
    `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `board_id`           INT UNSIGNED NOT NULL,
    `column_id`          INT UNSIGNED NOT NULL,
    `title`              VARCHAR(180) NOT NULL,
    `description`        MEDIUMTEXT   DEFAULT NULL,
    `emoji`              VARCHAR(16)  CHARACTER SET utf8mb4 DEFAULT NULL,
    `due_date`           DATE         DEFAULT NULL,
    `priority`           ENUM('low','medium','high') DEFAULT NULL,
    `completed_at`       DATETIME     DEFAULT NULL,
    `position`           INT          NOT NULL DEFAULT 0,
    `assigned_member_id` INT UNSIGNED DEFAULT NULL,
    `created_by`         INT UNSIGNED DEFAULT NULL,
    `archived_at`        DATETIME     DEFAULT NULL,
    `created_at`         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `revision`           BIGINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `idx_cards_column` (`column_id`, `position`),
    KEY `idx_cards_board` (`board_id`, `archived_at`),
    KEY `idx_cards_due` (`due_date`),
    KEY `idx_cards_member` (`assigned_member_id`),
    KEY `idx_cards_completed` (`completed_at`),
    CONSTRAINT `fk_cards_board`  FOREIGN KEY (`board_id`)  REFERENCES `boards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cards_column` FOREIGN KEY (`column_id`) REFERENCES `columns` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cards_member` FOREIGN KEY (`assigned_member_id`) REFERENCES `team_members` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_cards_user`   FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Membres affectés aux cartes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `card_members` (
    `card_id` INT UNSIGNED NOT NULL,
    `member_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`card_id`, `member_id`),
    KEY `idx_card_members_member` (`member_id`),
    CONSTRAINT `fk_card_members_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_card_members_member` FOREIGN KEY (`member_id`) REFERENCES `team_members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications en application destinées aux membres affectés
CREATE TABLE IF NOT EXISTS `member_notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `member_id` INT UNSIGNED NOT NULL,
    `card_id` INT UNSIGNED NOT NULL,
    `type` VARCHAR(40) NOT NULL,
    `body` VARCHAR(255) NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_member_notifications_member` (`member_id`, `is_read`, `id`),
    KEY `idx_member_notifications_card` (`card_id`),
    CONSTRAINT `fk_member_notifications_member` FOREIGN KEY (`member_id`) REFERENCES `team_members` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_member_notifications_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. Table pivot : étiquettes des cartes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `card_labels` (
    `card_id`    INT UNSIGNED NOT NULL,
    `label_id`   INT UNSIGNED NOT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`card_id`, `label_id`),
    KEY `idx_card_labels_label` (`label_id`),
    CONSTRAINT `fk_card_labels_card`  FOREIGN KEY (`card_id`)  REFERENCES `cards` (`id`)  ON DELETE CASCADE,
    CONSTRAINT `fk_card_labels_label` FOREIGN KEY (`label_id`) REFERENCES `labels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. Checklist (sous-tâches)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `checklist_items` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `card_id`    INT UNSIGNED NOT NULL,
    `content`    VARCHAR(180) NOT NULL,
    `is_done`    TINYINT(1)   NOT NULL DEFAULT 0,
    `position`   INT          NOT NULL DEFAULT 0,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_checklist_card` (`card_id`, `position`),
    CONSTRAINT `fk_checklist_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. Commentaires
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `comments` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `card_id`    INT UNSIGNED NOT NULL,
    `user_id`    INT UNSIGNED DEFAULT NULL,
    `member_author_id` INT UNSIGNED DEFAULT NULL,
    `member_author_name` VARCHAR(120) DEFAULT NULL,
    `content`    TEXT         NOT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_comments_card` (`card_id`, `created_at`),
    CONSTRAINT `fk_comments_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_comments_member_author` FOREIGN KEY (`member_author_id`) REFERENCES `team_members` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 13. Pièces jointes (upload non développé, structure prête)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `attachments` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `card_id`       INT UNSIGNED NOT NULL,
    `user_id`       INT UNSIGNED DEFAULT NULL,
    `member_author_id` INT UNSIGNED DEFAULT NULL,
    `original_name` VARCHAR(190) NOT NULL,
    `stored_name`   VARCHAR(190) NOT NULL,
    `mime_type`     VARCHAR(120) NOT NULL DEFAULT 'application/octet-stream',
    `size_bytes`    BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `checksum`      CHAR(64)     DEFAULT NULL,
    `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_attachments_card` (`card_id`),
    CONSTRAINT `fk_attachments_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_attachments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_attachments_member_author` FOREIGN KEY (`member_author_id`) REFERENCES `team_members` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 14. Journal d'activité
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activities` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `board_id`    INT UNSIGNED DEFAULT NULL,
    `card_id`     INT UNSIGNED DEFAULT NULL,
    `user_id`     INT UNSIGNED DEFAULT NULL,
    `action`      VARCHAR(40)  NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `meta`        JSON         DEFAULT NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_activities_board` (`board_id`, `created_at`),
    KEY `idx_activities_card` (`card_id`, `created_at`),
    KEY `idx_activities_user` (`user_id`),
    CONSTRAINT `fk_activities_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_activities_card`  FOREIGN KEY (`card_id`)  REFERENCES `cards` (`id`)  ON DELETE CASCADE,
    CONSTRAINT `fk_activities_user`  FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 15. Notifications (architecture prête, envoi désactivé)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `board_id`   INT UNSIGNED DEFAULT NULL,
    `card_id`    INT UNSIGNED DEFAULT NULL,
    `type`       VARCHAR(40)  NOT NULL,
    `title`      VARCHAR(180) NOT NULL,
    `body`       TEXT         DEFAULT NULL,
    `channel`    ENUM('in_app','email') NOT NULL DEFAULT 'in_app',
    `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
    `sent_at`    DATETIME     DEFAULT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notifications_user` (`user_id`, `is_read`, `created_at`),
    CONSTRAINT `fk_notifications_user`  FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`)  ON DELETE CASCADE,
    CONSTRAINT `fk_notifications_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_notifications_card`  FOREIGN KEY (`card_id`)  REFERENCES `cards` (`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 16. Tentatives de connexion / codes d'invitation (anti force brute)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `scope`       VARCHAR(20)  NOT NULL,
    `attempt_key` VARCHAR(190) NOT NULL,
    `ip`          VARCHAR(45)  NOT NULL,
    `user_agent`  VARCHAR(255) DEFAULT NULL,
    `success`     TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_attempts_lookup` (`scope`, `attempt_key`, `ip`, `created_at`),
    KEY `idx_attempts_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  Note technique : MySQL interdit ON DELETE CASCADE sur une colonne
--  auto-référencée (users.invited_by) — on utilise SET NULL. Toutes les
--  autres relations utilisent la suppression en cascade.
-- =====================================================================
