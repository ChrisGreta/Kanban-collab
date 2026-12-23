-- Jeu de démonstration facultatif pour une nouvelle installation.
-- À charger uniquement dans des tables Kanban vides après création d'un
-- administrateur. Les adresses example.invalid ne reçoivent pas d'email.

SET NAMES utf8mb4;
SET @demo_admin = (SELECT id FROM `users` WHERE role = 'admin' ORDER BY id LIMIT 1);

INSERT INTO `folders` (`id`, `name`, `slug`, `color`, `position`, `owner_id`) VALUES
(1, 'Projets de démonstration', 'projets-demo', '#2563eb', 0, @demo_admin);

INSERT INTO `boards` (`id`, `folder_id`, `title`, `slug`, `description`, `color`, `owner_id`, `position`) VALUES
(1, 1, 'Lancement du projet', 'lancement-projet-demo', 'Exemple de suivi d’un projet en équipe.', '#2563eb', @demo_admin, 0),
(2, 1, 'Communication', 'communication-demo', 'Exemple de préparation d’une campagne.', '#7c3aed', @demo_admin, 1);

INSERT INTO `board_members` (`board_id`, `user_id`, `role`) VALUES
(1, @demo_admin, 'admin'), (2, @demo_admin, 'admin');

INSERT INTO `columns` (`id`, `board_id`, `title`, `color`, `position`) VALUES
(1, 1, 'À faire', '#2563eb', 0), (2, 1, 'En cours', '#ea580c', 1),
(3, 1, 'À vérifier', '#7c3aed', 2), (4, 1, 'Terminé', '#16a34a', 3),
(5, 2, 'À faire', '#2563eb', 0), (6, 2, 'En cours', '#ea580c', 1),
(7, 2, 'À vérifier', '#7c3aed', 2), (8, 2, 'Terminé', '#16a34a', 3);

INSERT INTO `team_members` (`id`, `board_id`, `name`, `initials`, `color`, `email`, `created_by`) VALUES
(1, 1, 'Alice Martin', 'AM', '#2563eb', 'alice@example.invalid', @demo_admin),
(2, 1, 'Benoît Bernard', 'BB', '#16a34a', 'benoit@example.invalid', @demo_admin),
(3, 1, 'Camille Petit', 'CP', '#7c3aed', NULL, @demo_admin),
(4, 2, 'Alice Martin', 'AM', '#2563eb', 'alice@example.invalid', @demo_admin),
(5, 2, 'David Leroy', 'DL', '#ea580c', NULL, @demo_admin);

INSERT INTO `labels` (`id`, `board_id`, `name`, `color`) VALUES
(1, 1, 'Priorité haute', '#dc2626'), (2, 1, 'Priorité normale', '#f59e0b'),
(3, 1, 'Priorité basse', '#16a34a'), (4, 1, 'Bloqué', '#64748b'),
(5, 2, 'Priorité haute', '#dc2626'), (6, 2, 'Priorité normale', '#f59e0b'),
(7, 2, 'Priorité basse', '#16a34a');

INSERT INTO `cards` (`id`, `board_id`, `column_id`, `title`, `description`, `due_date`, `completed_at`, `position`, `assigned_member_id`, `created_by`) VALUES
(1, 1, 1, 'Définir les objectifs', '<p>Préparer les objectifs et le calendrier du projet.</p>', DATE_ADD(CURDATE(), INTERVAL 3 DAY), NULL, 0, 1, @demo_admin),
(2, 1, 1, 'Lister les besoins', '<p>Recueillir les besoins de l’équipe.</p>', DATE_ADD(CURDATE(), INTERVAL 7 DAY), NULL, 1, 3, @demo_admin),
(3, 1, 2, 'Préparer la réunion de lancement', '<p>Préparer l’ordre du jour.</p>', DATE_ADD(CURDATE(), INTERVAL 1 DAY), NULL, 0, 2, @demo_admin),
(4, 1, 3, 'Valider le planning', '<p>Vérifier les dates et les responsabilités.</p>', DATE_SUB(CURDATE(), INTERVAL 1 DAY), NULL, 0, 1, @demo_admin),
(5, 1, 4, 'Créer l’espace de travail', '<p>Configurer les outils de l’équipe.</p>', DATE_SUB(CURDATE(), INTERVAL 2 DAY), NOW(), 0, 3, @demo_admin),
(6, 2, 5, 'Rédiger les messages', '<p>Préparer les messages de la campagne.</p>', DATE_ADD(CURDATE(), INTERVAL 5 DAY), NULL, 0, 4, @demo_admin),
(7, 2, 6, 'Créer les visuels', '<p>Préparer les supports de communication.</p>', DATE_ADD(CURDATE(), INTERVAL 2 DAY), NULL, 0, 5, @demo_admin),
(8, 2, 8, 'Définir les canaux', '<p>Choisir les canaux de diffusion.</p>', NULL, NOW(), 0, NULL, @demo_admin);

INSERT INTO `card_members` (`card_id`, `member_id`) VALUES
(1, 1), (1, 2), (2, 3), (3, 2), (3, 3), (4, 1), (5, 3),
(6, 4), (6, 5), (7, 5);

INSERT INTO `card_labels` (`card_id`, `label_id`) VALUES
(1, 1), (2, 2), (3, 1), (4, 1), (4, 4), (5, 3),
(6, 5), (7, 6), (8, 7);

INSERT INTO `checklist_items` (`card_id`, `content`, `is_done`, `position`) VALUES
(1, 'Recueillir les idées', 1, 0), (1, 'Valider les objectifs', 0, 1),
(3, 'Préparer l’ordre du jour', 1, 0), (3, 'Inviter les participants', 0, 1),
(6, 'Rédiger un premier brouillon', 0, 0);

INSERT INTO `comments` (`card_id`, `user_id`, `member_author_name`, `content`) VALUES
(1, NULL, 'Alice Martin', 'Les premières propositions sont prêtes.'),
(1, NULL, 'Benoît Bernard', 'Je peux relire les objectifs.'),
(6, NULL, 'David Leroy', 'Je prépare les visuels associés.');

INSERT INTO `activities` (`board_id`, `card_id`, `user_id`, `action`, `description`) VALUES
(1, 1, @demo_admin, 'card.created', 'a créé la carte « Définir les objectifs »'),
(1, 3, @demo_admin, 'card.moved', 'a déplacé la carte « Préparer la réunion de lancement »'),
(2, 6, @demo_admin, 'card.created', 'a créé la carte « Rédiger les messages »');
