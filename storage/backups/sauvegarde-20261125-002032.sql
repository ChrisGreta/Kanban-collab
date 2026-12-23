-- Sauvegarde Kanban — 2026-11-25 00:20:32
-- Base : kanban
-- Généré par l'application (aucune dépendance externe)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `activities`;
CREATE TABLE `activities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `board_id` int unsigned DEFAULT NULL,
  `card_id` int unsigned DEFAULT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `action` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `meta` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activities_board` (`board_id`,`created_at`),
  KEY `idx_activities_card` (`card_id`,`created_at`),
  KEY `idx_activities_user` (`user_id`),
  CONSTRAINT `fk_activities_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_activities_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_activities_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `activities` (`id`, `board_id`, `card_id`, `user_id`, `action`, `description`, `meta`, `created_at`) VALUES
('16', '9', NULL, '1', 'board.created', 'a créé le tableau « CDG Groupe 3 »', NULL, '2026-11-22 23:18:17'),
('17', '9', NULL, '1', 'invitation.created', 'a créé un code d\'invitation', NULL, '2026-11-22 23:18:22'),
('18', '9', NULL, '1', 'member.joined', 'A rejoint le tableau via une invitation', NULL, '2026-11-22 23:18:43'),
('19', '9', NULL, '1', 'member.joined', 'A rejoint le tableau via une invitation', NULL, '2026-11-22 23:18:50'),
('20', '9', NULL, '1', 'member.joined', 'A rejoint le tableau via une invitation', NULL, '2026-11-22 23:19:18'),
('21', '9', NULL, '1', 'member.joined', 'A rejoint le tableau via une invitation', NULL, '2026-11-22 23:19:18'),
('22', '9', NULL, '1', 'member.joined', 'A rejoint le tableau via une invitation', NULL, '2026-11-22 23:19:19'),
('23', '9', NULL, '1', 'member.joined', 'A rejoint le tableau via une invitation', NULL, '2026-11-22 23:19:19'),
('24', '9', NULL, '1', 'member.joined', 'A rejoint le tableau via une invitation', NULL, '2026-11-22 23:19:27'),
('25', '9', NULL, '1', 'member.joined', 'A rejoint le tableau via une invitation', NULL, '2026-11-22 23:19:37'),
('26', '9', NULL, '1', 'member.joined', 'A rejoint le tableau via une invitation', NULL, '2026-11-22 23:19:37'),
('27', '9', NULL, '1', 'member.joined', 'A rejoint le tableau via une invitation', NULL, '2026-11-22 23:19:37'),
('28', '9', NULL, '1', 'member.joined', 'A rejoint le tableau via une invitation', NULL, '2026-11-22 23:20:25'),
('29', NULL, NULL, '1', 'board.created', 'a créé le dossier « CDG »', NULL, '2026-11-22 23:28:30'),
('30', '10', NULL, '1', 'board.created', 'a créé le tableau « CDG - Groupe A »', NULL, '2026-11-22 23:28:40'),
('31', '10', '22', '1', 'card.created', 'a créé la carte « Nouvelle carte »', NULL, '2026-11-22 23:29:13'),
('32', '10', '22', '1', 'card.completed', 'a terminé la carte « Nouvelle carte »', NULL, '2026-11-22 23:29:18'),
('33', '10', '22', '1', 'card.reopened', 'a réouvert la carte « Nouvelle carte »', NULL, '2026-11-22 23:29:19'),
('34', '10', NULL, '1', 'invitation.created', 'a créé un code d\'invitation', NULL, '2026-11-22 23:29:29'),
('35', '10', NULL, '4', 'member.joined', 'A rejoint le tableau via une invitation', NULL, '2026-11-22 23:30:21'),
('36', '10', NULL, '4', 'member.created', 'a ajouté le membre AZ', NULL, '2026-11-22 23:30:43'),
('37', '10', '22', '4', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-22 23:30:50'),
('38', '10', '22', '4', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-22 23:30:51'),
('39', '10', '22', '4', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-22 23:39:08'),
('40', '10', '22', '4', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-22 23:39:10'),
('41', '10', '22', '4', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-22 23:39:13'),
('42', '10', '22', '4', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-22 23:40:39'),
('43', '10', '22', '4', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-22 23:40:40'),
('44', '10', NULL, '4', 'label.created', 'a créé l\'étiquette « Faible »', NULL, '2026-11-22 23:41:10'),
('45', '10', NULL, '4', 'label.created', 'a créé l\'étiquette « Moyen »', NULL, '2026-11-22 23:41:19'),
('46', '10', NULL, '4', 'label.created', 'a créé l\'étiquette « Urgent »', NULL, '2026-11-22 23:41:25'),
('47', '10', '22', '4', 'label.attached', 'a mis à jour les étiquettes de « Nouvelle carte »', NULL, '2026-11-22 23:41:28'),
('48', '10', '22', '4', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-22 23:41:29'),
('49', '10', '22', NULL, 'comment.created', 'AZ a commenté une carte « Nouvelle carte »', NULL, '2026-11-22 23:48:52'),
('50', '10', '22', NULL, 'card.updated', 'AZ a modifié une carte « Nouvelle carte »', NULL, '2026-11-22 23:49:02'),
('51', '10', NULL, '4', 'member.created', 'a ajouté le membre BO', NULL, '2026-11-22 23:49:42'),
('52', '10', '22', '4', 'card.completed', 'a terminé la carte « Nouvelle carte »', NULL, '2026-11-23 00:12:55'),
('53', '10', '22', '4', 'card.reopened', 'a réouvert la carte « Nouvelle carte »', NULL, '2026-11-23 00:12:56'),
('54', '10', '22', '4', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-23 00:20:06'),
('55', '10', '22', '4', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-23 00:20:07'),
('56', '10', '22', '4', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-23 00:28:32'),
('57', '10', '22', '4', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-23 00:28:47'),
('58', '10', '22', '4', 'card.moved', 'a déplacé la carte « Nouvelle carte » vers « Terminé »', NULL, '2026-11-23 00:28:57'),
('59', '10', '22', '4', 'card.moved', 'a déplacé la carte « Nouvelle carte » vers « En cours »', NULL, '2026-11-23 00:28:58'),
('65', '11', NULL, '1', 'board.created', 'a créé le tableau « CDG - GROUPE B »', NULL, '2026-11-24 23:01:34'),
('66', '10', '23', '4', 'card.created', 'a créé la carte « Nouvelle carte »', NULL, '2026-11-24 23:07:14'),
('67', '10', '24', '4', 'card.created', 'a créé la carte « Nouvelle carte »', NULL, '2026-11-24 23:07:17'),
('68', '10', '24', '4', 'card.updated', 'a modifié la carte « Test »', NULL, '2026-11-24 23:07:21'),
('69', '10', '24', '4', 'card.updated', 'a modifié la carte « Test »', NULL, '2026-11-24 23:07:28'),
('70', '10', '25', '4', 'card.created', 'a créé la carte « Nouvelle carte »', NULL, '2026-11-24 23:15:10'),
('71', '10', '24', '4', 'card.updated', 'a ajouté la pièce jointe « Evaluation_rattrapage_reseau-3ème.pdf » à la carte « Test »', NULL, '2026-11-24 23:22:44'),
('72', '10', '24', '4', 'card.updated', 'a modifié la carte « Test »', NULL, '2026-11-24 23:22:46'),
('73', '11', '26', '1', 'card.created', 'a créé la carte « Nouvelle carte »', NULL, '2026-11-24 23:46:03'),
('74', '12', NULL, '1', 'board.created', 'a créé le tableau « Collège - 3A - Groupe 1 »', NULL, '2026-11-25 00:04:59'),
('75', '12', '27', '5', 'card.created', 'a créé la carte « Nouvelle carte »', NULL, '2026-11-25 00:06:07'),
('76', '12', '28', '5', 'card.created', 'a créé la carte « Nouvelle carte »', NULL, '2026-11-25 00:07:42'),
('77', '12', NULL, '5', 'member.created', 'a ajouté le membre Max', NULL, '2026-11-25 00:09:39'),
('78', '12', NULL, '5', 'member.created', 'a ajouté le membre Arthur', NULL, '2026-11-25 00:09:44'),
('79', '12', '29', '5', 'card.created', 'a créé la carte « Nouvelle carte »', NULL, '2026-11-25 00:09:46'),
('80', '12', '29', '5', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-25 00:09:53'),
('81', '12', '30', '5', 'card.created', 'a créé la carte « Nouvelle carte »', NULL, '2026-11-25 00:11:14'),
('82', '12', '29', '5', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-25 00:13:17'),
('83', '12', '29', '5', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-25 00:13:18'),
('84', '12', '29', '5', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-25 00:13:19'),
('85', '12', '28', '5', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-25 00:13:34'),
('86', '12', '28', '5', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-25 00:13:35'),
('87', '12', '28', '5', 'card.moved', 'a déplacé la carte « Nouvelle carte » vers « Terminé »', NULL, '2026-11-25 00:13:38'),
('88', '12', '28', '5', 'card.moved', 'a déplacé la carte « Nouvelle carte » vers « En cours »', NULL, '2026-11-25 00:13:40'),
('89', '12', '31', '5', 'card.created', 'a créé la carte « Nouvelle carte »', NULL, '2026-11-25 00:13:49'),
('90', '12', '32', '5', 'card.created', 'a créé la carte « Nouvelle carte »', NULL, '2026-11-25 00:15:20'),
('91', '12', '32', '5', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-25 00:15:27'),
('92', '12', '32', '5', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-25 00:15:28'),
('93', '12', '27', '5', 'checklist.added', 'a ajouté une sous-tâche', NULL, '2026-11-25 00:15:46'),
('94', '12', '32', '5', 'card.updated', 'a modifié la carte « Conception »', NULL, '2026-11-25 00:16:02'),
('95', '12', '27', '5', 'card.updated', 'a modifié la carte « Lire l\'énonce »', NULL, '2026-11-25 00:17:32'),
('96', '12', '27', '5', 'card.updated', 'a modifié la carte « Lire l\'énoncé »', NULL, '2026-11-25 00:17:34'),
('97', '12', '27', '5', 'card.moved', 'a déplacé la carte « Lire l\'énoncé » vers « À faire »', NULL, '2026-11-25 00:17:38'),
('98', '12', '32', '5', 'card.moved', 'a déplacé la carte « Conception » vers « À faire »', NULL, '2026-11-25 00:17:40'),
('99', '12', '27', '5', 'card.moved', 'a déplacé la carte « Lire l\'énoncé » vers « À faire »', NULL, '2026-11-25 00:17:43'),
('100', '12', '33', '5', 'card.created', 'a créé la carte « Nouvelle carte »', NULL, '2026-11-25 00:17:59'),
('101', '12', '30', '5', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-25 00:18:07'),
('102', '12', '30', '5', 'card.updated', 'a modifié la carte « Nouvelle carte »', NULL, '2026-11-25 00:18:08');

DROP TABLE IF EXISTS `attachments`;
CREATE TABLE `attachments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `card_id` int unsigned NOT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `original_name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'application/octet-stream',
  `size_bytes` bigint unsigned NOT NULL DEFAULT '0',
  `checksum` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attachments_card` (`card_id`),
  KEY `fk_attachments_user` (`user_id`),
  CONSTRAINT `fk_attachments_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attachments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `attachments` (`id`, `card_id`, `user_id`, `original_name`, `stored_name`, `mime_type`, `size_bytes`, `checksum`, `created_at`) VALUES
('1', '24', '4', 'Evaluation_rattrapage_reseau-3ème.pdf', 'e280ebea1e6ef72edcd2592b7e30772a.pdf', 'application/pdf', '253662', 'e0b98194ae438df0b18e3dab942cc165ef503830dc96d5774ca4618e1f282fec', '2026-11-24 23:22:44');

DROP TABLE IF EXISTS `board_members`;
CREATE TABLE `board_members` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `board_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `role` enum('admin','contributor') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'contributor',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_board_members` (`board_id`,`user_id`),
  KEY `idx_board_members_user` (`user_id`),
  CONSTRAINT `fk_board_members_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_board_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `board_members` (`id`, `board_id`, `user_id`, `role`, `created_at`) VALUES
('14', '9', '1', 'contributor', '2026-11-22 23:18:17'),
('15', '10', '1', 'admin', '2026-11-22 23:28:40'),
('16', '10', '4', 'contributor', '2026-11-22 23:30:21'),
('17', '11', '1', 'admin', '2026-11-24 23:01:34'),
('18', '12', '1', 'admin', '2026-11-25 00:04:59'),
('19', '12', '5', 'contributor', '2026-11-25 00:05:09');

DROP TABLE IF EXISTS `boards`;
CREATE TABLE `boards` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `folder_id` int unsigned DEFAULT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(170) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `color` char(7) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#2563eb',
  `owner_id` int unsigned DEFAULT NULL,
  `position` int NOT NULL DEFAULT '0',
  `is_archived` tinyint(1) NOT NULL DEFAULT '0',
  `archived_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_boards_slug` (`slug`),
  KEY `idx_boards_folder` (`folder_id`,`position`),
  KEY `idx_boards_archived` (`is_archived`),
  KEY `idx_boards_owner` (`owner_id`),
  CONSTRAINT `fk_boards_folder` FOREIGN KEY (`folder_id`) REFERENCES `folders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_boards_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `boards` (`id`, `folder_id`, `title`, `slug`, `description`, `color`, `owner_id`, `position`, `is_archived`, `archived_at`, `created_at`, `updated_at`) VALUES
('9', '4', 'CDG Groupe 3', 'cdg-groupe-3', NULL, '#2563eb', '1', '0', '0', NULL, '2026-11-22 23:18:17', '2026-11-24 22:49:24'),
('10', '4', 'CDG - Groupe A', 'cdg-groupe-a', NULL, '#2563eb', '1', '0', '0', NULL, '2026-11-22 23:28:40', '2026-11-24 22:48:59'),
('11', NULL, 'CDG - GROUPE B', 'cdg-groupe-b', NULL, '#2563eb', '1', '0', '0', NULL, '2026-11-24 23:01:34', '2026-11-24 23:01:34'),
('12', NULL, 'Collège - 3A - Groupe 1', 'coll-ege-3a-groupe-1', NULL, '#2563eb', '1', '1', '0', NULL, '2026-11-25 00:04:59', '2026-11-25 00:04:59');

DROP TABLE IF EXISTS `card_labels`;
CREATE TABLE `card_labels` (
  `card_id` int unsigned NOT NULL,
  `label_id` int unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`card_id`,`label_id`),
  KEY `idx_card_labels_label` (`label_id`),
  CONSTRAINT `fk_card_labels_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_card_labels_label` FOREIGN KEY (`label_id`) REFERENCES `labels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `card_labels` (`card_id`, `label_id`, `created_at`) VALUES
('22', '13', '2026-11-22 23:41:28');

DROP TABLE IF EXISTS `card_members`;
CREATE TABLE `card_members` (
  `card_id` int unsigned NOT NULL,
  `member_id` int unsigned NOT NULL,
  PRIMARY KEY (`card_id`,`member_id`),
  KEY `idx_card_members_member` (`member_id`),
  CONSTRAINT `card_members_ibfk_1` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `card_members_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `team_members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `card_members` (`card_id`, `member_id`) VALUES
('22', '11'),
('24', '11'),
('22', '12'),
('29', '13'),
('29', '14');

DROP TABLE IF EXISTS `cards`;
CREATE TABLE `cards` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `board_id` int unsigned NOT NULL,
  `column_id` int unsigned NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` mediumtext COLLATE utf8mb4_unicode_ci,
  `emoji` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `position` int NOT NULL DEFAULT '0',
  `assigned_member_id` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cards_column` (`column_id`,`position`),
  KEY `idx_cards_board` (`board_id`,`archived_at`),
  KEY `idx_cards_due` (`due_date`),
  KEY `idx_cards_member` (`assigned_member_id`),
  KEY `idx_cards_completed` (`completed_at`),
  KEY `fk_cards_user` (`created_by`),
  CONSTRAINT `fk_cards_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cards_column` FOREIGN KEY (`column_id`) REFERENCES `columns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cards_member` FOREIGN KEY (`assigned_member_id`) REFERENCES `team_members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cards_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cards` (`id`, `board_id`, `column_id`, `title`, `description`, `emoji`, `due_date`, `completed_at`, `position`, `assigned_member_id`, `created_by`, `archived_at`, `created_at`, `updated_at`) VALUES
('22', '10', '36', 'Nouvelle carte', NULL, NULL, '2026-11-23', NULL, '0', '11', '1', NULL, '2026-11-22 23:29:13', '2026-11-23 00:28:58'),
('23', '10', '37', 'Nouvelle carte', NULL, NULL, NULL, NULL, '0', NULL, '4', NULL, '2026-11-24 23:07:14', '2026-11-24 23:07:14'),
('24', '10', '37', 'Test', NULL, NULL, NULL, NULL, '1', '11', '4', NULL, '2026-11-24 23:07:17', '2026-11-24 23:22:46'),
('25', '10', '35', 'Nouvelle carte', NULL, NULL, NULL, NULL, '0', NULL, '4', NULL, '2026-11-24 23:15:10', '2026-11-24 23:15:10'),
('26', '11', '42', 'Nouvelle carte', NULL, NULL, NULL, NULL, '0', NULL, '1', NULL, '2026-11-24 23:46:03', '2026-11-24 23:46:03'),
('27', '12', '43', 'Lire l\'énoncé', NULL, NULL, NULL, NULL, '1', NULL, '5', NULL, '2026-11-25 00:06:07', '2026-11-25 00:17:43'),
('28', '12', '44', 'Nouvelle carte', NULL, '🍷', NULL, NULL, '0', NULL, '5', NULL, '2026-11-25 00:07:42', '2026-11-25 00:13:40'),
('29', '12', '45', 'Nouvelle carte', NULL, '😍', NULL, NULL, '0', '14', '5', NULL, '2026-11-25 00:09:46', '2026-11-25 00:13:19'),
('30', '12', '46', 'Nouvelle carte', NULL, '🟢', NULL, NULL, '0', NULL, '5', NULL, '2026-11-25 00:11:14', '2026-11-25 00:18:08'),
('31', '12', '45', 'Nouvelle carte', NULL, NULL, NULL, NULL, '1', NULL, '5', NULL, '2026-11-25 00:13:49', '2026-11-25 00:13:49'),
('32', '12', '43', 'Conception', NULL, '🍅', NULL, NULL, '0', NULL, '5', NULL, '2026-11-25 00:15:20', '2026-11-25 00:17:43'),
('33', '12', '43', 'Nouvelle carte', NULL, NULL, NULL, NULL, '2', NULL, '5', NULL, '2026-11-25 00:17:59', '2026-11-25 00:17:59');

DROP TABLE IF EXISTS `checklist_items`;
CREATE TABLE `checklist_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `card_id` int unsigned NOT NULL,
  `content` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_done` tinyint(1) NOT NULL DEFAULT '0',
  `position` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_checklist_card` (`card_id`,`position`),
  CONSTRAINT `fk_checklist_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `checklist_items` (`id`, `card_id`, `content`, `is_done`, `position`, `created_at`) VALUES
('10', '27', 'Vue 3d', '0', '0', '2026-11-25 00:15:46');

DROP TABLE IF EXISTS `columns`;
CREATE TABLE `columns` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `board_id` int unsigned NOT NULL,
  `title` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `color` char(7) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#64748b',
  `position` int NOT NULL DEFAULT '0',
  `wip_limit` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_columns_board` (`board_id`,`position`),
  CONSTRAINT `fk_columns_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `columns` (`id`, `board_id`, `title`, `color`, `position`, `wip_limit`, `created_at`, `updated_at`) VALUES
('31', '9', 'À faire', '#2563eb', '0', NULL, '2026-11-22 23:18:17', '2026-11-22 23:18:17'),
('32', '9', 'En cours', '#ea580c', '1', NULL, '2026-11-22 23:18:17', '2026-11-22 23:18:17'),
('33', '9', 'À vérifier', '#7c3aed', '2', NULL, '2026-11-22 23:18:17', '2026-11-22 23:18:17'),
('34', '9', 'Terminé', '#16a34a', '3', NULL, '2026-11-22 23:18:17', '2026-11-22 23:18:17'),
('35', '10', 'À faire', '#2563eb', '0', NULL, '2026-11-22 23:28:40', '2026-11-23 00:28:55'),
('36', '10', 'En cours', '#ea580c', '1', NULL, '2026-11-22 23:28:40', '2026-11-23 00:28:55'),
('37', '10', 'À vérifier', '#7c3aed', '2', NULL, '2026-11-22 23:28:40', '2026-11-23 00:28:55'),
('38', '10', 'Terminé', '#16a34a', '3', NULL, '2026-11-22 23:28:40', '2026-11-23 00:28:55'),
('39', '11', 'À faire', '#2563eb', '0', NULL, '2026-11-24 23:01:34', '2026-11-24 23:01:34'),
('40', '11', 'En cours', '#ea580c', '1', NULL, '2026-11-24 23:01:34', '2026-11-24 23:01:34'),
('41', '11', 'À vérifier', '#7c3aed', '2', NULL, '2026-11-24 23:01:34', '2026-11-24 23:01:34'),
('42', '11', 'Terminé', '#16a34a', '3', NULL, '2026-11-24 23:01:34', '2026-11-24 23:01:34'),
('43', '12', 'À faire', '#2563eb', '0', NULL, '2026-11-25 00:04:59', '2026-11-25 00:04:59'),
('44', '12', 'En cours', '#ea580c', '1', NULL, '2026-11-25 00:04:59', '2026-11-25 00:04:59'),
('45', '12', 'À vérifier', '#7c3aed', '2', NULL, '2026-11-25 00:04:59', '2026-11-25 00:04:59'),
('46', '12', 'Terminé', '#16a34a', '3', NULL, '2026-11-25 00:04:59', '2026-11-25 00:04:59');

DROP TABLE IF EXISTS `comments`;
CREATE TABLE `comments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `card_id` int unsigned NOT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `member_author_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comments_card` (`card_id`,`created_at`),
  KEY `fk_comments_user` (`user_id`),
  CONSTRAINT `fk_comments_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `comments` (`id`, `card_id`, `user_id`, `member_author_name`, `content`, `created_at`, `updated_at`) VALUES
('5', '22', NULL, 'AZ', 'Coucou', '2026-11-22 23:48:52', '2026-11-22 23:48:52');

DROP TABLE IF EXISTS `folders`;
CREATE TABLE `folders` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(140) COLLATE utf8mb4_unicode_ci NOT NULL,
  `color` char(7) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#2563eb',
  `position` int NOT NULL DEFAULT '0',
  `owner_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_folders_slug` (`slug`),
  KEY `idx_folders_position` (`position`),
  KEY `fk_folders_owner` (`owner_id`),
  CONSTRAINT `fk_folders_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `folders` (`id`, `name`, `slug`, `color`, `position`, `owner_id`, `created_at`, `updated_at`) VALUES
('2', 'Formation', 'formation', '#16a34a', '1', '1', '2026-11-22 21:53:33', '2026-11-22 21:53:33'),
('4', 'CDG', 'cdg', '#2563eb', '3', '1', '2026-11-22 23:28:30', '2026-11-22 23:28:30');

DROP TABLE IF EXISTS `invitation_codes`;
CREATE TABLE `invitation_codes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `board_id` int unsigned NOT NULL,
  `code` char(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','contributor') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'contributor',
  `max_uses` int unsigned NOT NULL DEFAULT '0',
  `used_count` int unsigned NOT NULL DEFAULT '0',
  `expires_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_used_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invitation_code` (`code`),
  KEY `idx_invitation_board` (`board_id`,`revoked_at`),
  KEY `fk_invitation_user` (`created_by`),
  CONSTRAINT `fk_invitation_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_invitation_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `invitation_codes` (`id`, `board_id`, `code`, `role`, `max_uses`, `used_count`, `expires_at`, `revoked_at`, `created_by`, `created_at`, `last_used_at`) VALUES
('4', '9', 'VUW3VG3B', 'contributor', '0', '11', NULL, NULL, '1', '2026-11-22 23:18:22', '2026-11-22 23:20:25'),
('5', '10', 'DRB4ZQGA', 'contributor', '0', '1', NULL, NULL, '1', '2026-11-22 23:29:28', '2026-11-22 23:30:21');

DROP TABLE IF EXISTS `labels`;
CREATE TABLE `labels` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `board_id` int unsigned NOT NULL,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `color` char(7) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#2563eb',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_labels_board_name` (`board_id`,`name`),
  CONSTRAINT `fk_labels_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `labels` (`id`, `board_id`, `name`, `color`, `created_at`) VALUES
('12', '10', 'Faible', '#54967d', '2026-11-22 23:41:10'),
('13', '10', 'Moyen', '#c9eb24', '2026-11-22 23:41:19'),
('14', '10', 'Urgent', '#eb2455', '2026-11-22 23:41:25');

DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `scope` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempt_key` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempts_lookup` (`scope`,`attempt_key`,`ip`,`created_at`),
  KEY `idx_attempts_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `login_attempts` (`id`, `scope`, `attempt_key`, `ip`, `user_agent`, `success`, `created_at`) VALUES
('1', 'login', 'admin@exemple.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '0', '2026-11-22 21:56:37'),
('2', 'login', 'christophe.leydier@ext.uca.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '0', '2026-11-22 21:59:10'),
('3', 'login', 'admin@exemple.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '0', '2026-11-22 21:59:52'),
('4', 'login', 'admin@exemple.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '0', '2026-11-22 22:00:00'),
('5', 'login', 'admin@exemple.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '0', '2026-11-22 22:00:22'),
('6', 'login', 'admin@exemple.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '0', '2026-11-22 22:00:49'),
('7', 'login', 'admin@exemple.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '0', '2026-11-22 22:02:13'),
('8', 'login', 'admin@exemple.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '0', '2026-11-22 23:07:25'),
('9', 'login', 'admin@exemple.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '0', '2026-11-22 23:13:49'),
('10', 'login', 'admin@exemple.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-22 23:15:21'),
('11', 'invite', 'VUW3VG3B', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-22 23:18:43'),
('12', 'invite', 'VUW3VG3B', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-22 23:18:50'),
('13', 'invite', 'VUW3VG3B', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-22 23:19:18'),
('14', 'invite', 'VUW3VG3B', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-22 23:19:18'),
('15', 'invite', 'VUW3VG3B', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-22 23:19:19'),
('16', 'invite', 'VUW3VG3B', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-22 23:19:19'),
('17', 'invite', 'VUW3VG3B', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-22 23:19:27'),
('18', 'invite', 'VUW3VG3B', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-22 23:19:37'),
('19', 'invite', 'VUW3VG3B', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-22 23:19:37'),
('20', 'invite', 'VUW3VG3B', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-22 23:19:37'),
('21', 'invite', 'VUW3VG3B', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-22 23:20:25'),
('22', 'invite', 'DRB4ZQGA', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '1', '2026-11-22 23:30:21'),
('23', 'login', 'admin@exemple.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '0', '2026-11-24 21:40:22'),
('24', 'login', 'admin@exemple.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-24 21:40:34'),
('25', 'login', 'christophe.leydier.mail@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-24 22:55:54'),
('26', 'login', 'admin@exemple.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '0', '2026-11-24 23:41:16'),
('27', 'login', 'christophe.leydier.mail@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-25 00:03:34'),
('28', 'share', 'coll-ege-3a-groupe-1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '0', '2026-11-25 00:05:45'),
('29', 'login', 'lily@college.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-25 00:05:59'),
('30', 'login', 'lily@college.fr', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '1', '2026-11-25 00:15:10');

DROP TABLE IF EXISTS `member_view_links`;
CREATE TABLE `member_view_links` (
  `member_id` int unsigned NOT NULL,
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `token_cipher` varchar(160) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`member_id`),
  UNIQUE KEY `uq_member_view_token` (`token_hash`),
  CONSTRAINT `member_view_links_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `team_members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `member_view_links` (`member_id`, `token_hash`, `token_cipher`, `created_at`) VALUES
('11', '4e9eb1e3aae9f602b6be4dfdfcb2b6ad0423fadb511329479ac26acd87556635', '5LqsrPh942of7VlPLBYD4Kr22fy6cnojq7featRxY4cmvilgFmIDiocZm5bDEhihEAqed0VOdR2b1pezeJNEQOSD/m+Q8PGMGvPNn+5tgoZS6B3MQFKvwcvtOto=', '2026-11-23 00:03:14'),
('12', '92c97342ee9e80626671360c97f246b650bace5d8c4a13b38dca1a0028d3c760', 'qmEHmO1dBjc5cwnQcmbVgAm47+1HHL2dHrPc+1Kojb1S4y+UmWUm4xSvpC7KpEzOJi+b5EYJVZFXzJRQWezfmpAMXrjb5GBKitFsklo3sGr4GKUjM5WFCgJX2xI=', '2026-11-23 00:13:11');

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `board_id` int unsigned DEFAULT NULL,
  `card_id` int unsigned DEFAULT NULL,
  `type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci,
  `channel` enum('in_app','email') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'in_app',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `sent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user` (`user_id`,`is_read`,`created_at`),
  KEY `fk_notifications_board` (`board_id`),
  KEY `fk_notifications_card` (`card_id`),
  CONSTRAINT `fk_notifications_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notifications_card` FOREIGN KEY (`card_id`) REFERENCES `cards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `team_members`;
CREATE TABLE `team_members` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `board_id` int unsigned NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `initials` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  `color` char(7) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#2563eb',
  `email` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_team_members_board` (`board_id`,`name`),
  KEY `fk_team_members_user` (`created_by`),
  CONSTRAINT `fk_team_members_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_team_members_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `team_members` (`id`, `board_id`, `name`, `initials`, `color`, `email`, `created_by`, `created_at`) VALUES
('11', '10', 'AZ', 'AZ', '#db2777', 'christophe_leydier@hotmail.com', '4', '2026-11-22 23:30:43'),
('12', '10', 'BO', 'BO', '#c026d3', NULL, '4', '2026-11-22 23:49:42'),
('13', '12', 'Max', 'MA', '#c026d3', NULL, '5', '2026-11-25 00:09:39'),
('14', '12', 'Arthur', 'AR', '#9333ea', NULL, '5', '2026-11-25 00:09:44');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','contributor','junior') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'contributor',
  `theme` enum('light','dark') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'light',
  `avatar_initials` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar_color` char(7) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` datetime DEFAULT NULL,
  `invited_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_active` (`is_active`),
  KEY `fk_users_invited_by` (`invited_by`),
  CONSTRAINT `fk_users_invited_by` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `theme`, `avatar_initials`, `avatar_color`, `is_active`, `last_login_at`, `invited_by`, `created_at`, `updated_at`) VALUES
('1', 'Martin Boby', 'admin@exemple.fr', '$2y$10$rl7SLKsY7daph9qO4Sg00ejfWsK4hrGIx5y4oRDKR7BJLe06weIYa', 'admin', 'light', 'MB', '#2563eb', '1', '2026-11-24 21:40:34', NULL, '2026-11-22 21:53:33', '2026-11-24 21:40:34'),
('2', 'Sophie Martin', 'sophie@exemple.fr', '$2y$10$2qT4Xs5r9uK7wV3nY8pQeOa1bC2dE3fG4hI5jK6lM7nO8pQ9rS0tU', 'contributor', 'dark', 'SM', '#16a34a', '1', NULL, NULL, '2026-11-22 21:53:33', '2026-11-22 21:53:33'),
('3', 'Pierre Durand', 'pierre@exemple.fr', '$2y$10$3qT4Xs5r9uK7wV3nY8pQeOa1bC2dE3fG4hI5jK6lM7nO8pQ9rS0tU', 'contributor', 'light', 'PD', '#ea580c', '1', NULL, NULL, '2026-11-22 21:53:33', '2026-11-22 21:53:33'),
('4', 'Christophe Leydier', 'christophe.leydier.mail@gmail.com', '$2y$10$795bCAfe/2k9OcrOQPlz8OlX4TojzaYxzP46uNOH4UlusZVMPKWVS', 'contributor', 'dark', 'CL', '#db2777', '1', '2026-11-25 00:03:34', NULL, '2026-11-22 23:30:21', '2026-11-25 00:03:34'),
('5', 'Lily', 'lily@college.fr', '$2y$10$dd95OTmUqy6gHEoPl9UsfesJoTQI1fIM0MkwzlrQ2BrG1DWMqvIim', 'junior', 'light', 'LI', '#0284c7', '1', '2026-11-25 00:15:10', NULL, '2026-11-25 00:04:39', '2026-11-25 00:15:10');

SET FOREIGN_KEY_CHECKS = 1;
