-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : lun. 27 avr. 2026 à 11:41
-- Version du serveur : 8.4.7
-- Version de PHP : 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `bd_unify`
--

-- --------------------------------------------------------

--
-- Structure de la table `priority`
--

DROP TABLE IF EXISTS `priority`;
CREATE TABLE IF NOT EXISTS `priority` (
  `priority_id` int NOT NULL AUTO_INCREMENT,
  `priority_name` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`priority_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `priority`
--

INSERT INTO `priority` (`priority_id`, `priority_name`) VALUES
(1, 'minimum'),
(2, 'medium'),
(3, 'important'),
(4, 'urgent');

-- --------------------------------------------------------

--
-- Structure de la table `project`
--

DROP TABLE IF EXISTS `project`;
CREATE TABLE IF NOT EXISTS `project` (
  `project_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deadline` date DEFAULT NULL,
  PRIMARY KEY (`project_id`),
  KEY `fk_project_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=101 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `project`
--

INSERT INTO `project` (`project_id`, `user_id`, `name`, `description`, `created_at`, `updated_at`, `deadline`) VALUES
(3, 3, 'Projet de Camille', 'Voici la description du projet de Camille', '2026-01-05 13:52:34', '2026-03-02 15:19:35', '2026-03-26'),
(4, 4, 'Projet de Bastien', '', '2026-01-05 13:55:03', '2026-03-19 20:42:31', NULL),
(5, 2, 'test', 'test', '2026-01-19 18:43:54', '2026-01-19 18:46:04', NULL),
(100, 3, 'Déploiement Réseau - Bâtiment B', 'Mise en place de l\'infrastructure réseau (câblage, switchs, routeurs) et configuration du réseau local pour la nouvelle aile du lycée.', '2026-03-02 18:16:25', '2026-03-02 18:16:25', '2026-05-30');

-- --------------------------------------------------------

--
-- Structure de la table `project_deliverable`
--

DROP TABLE IF EXISTS `project_deliverable`;
CREATE TABLE IF NOT EXISTS `project_deliverable` (
  `deliverable_id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `user_id` int NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `uploaded_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`deliverable_id`),
  KEY `project_id` (`project_id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `project_deliverable`
--

INSERT INTO `project_deliverable` (`deliverable_id`, `project_id`, `user_id`, `file_name`, `file_path`, `uploaded_at`) VALUES
(2, 4, 4, '2023.jpg', 'uploads/projects/068d827890031230a24d3ccc3a7aeab9.jpg', '2026-03-17 18:37:05');

-- --------------------------------------------------------

--
-- Structure de la table `project_favorite`
--

DROP TABLE IF EXISTS `project_favorite`;
CREATE TABLE IF NOT EXISTS `project_favorite` (
  `user_id` int NOT NULL,
  `project_id` int NOT NULL,
  PRIMARY KEY (`user_id`,`project_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `project_invitation`
--

DROP TABLE IF EXISTS `project_invitation`;
CREATE TABLE IF NOT EXISTS `project_invitation` (
  `invitation_id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` enum('pending','accepted','refused') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`invitation_id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `project_log`
--

DROP TABLE IF EXISTS `project_log`;
CREATE TABLE IF NOT EXISTS `project_log` (
  `log_id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `user_id` int NOT NULL,
  `action_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `project_id` (`project_id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `project_log`
--

INSERT INTO `project_log` (`log_id`, `project_id`, `user_id`, `action_type`, `details`, `created_at`) VALUES
(1, 100, 4, 'edit', 'a modifié l\'échéance de \'Achat du matériel réseaue\'', '2026-03-18 18:46:42'),
(2, 100, 4, 'edit', 'a modifié la tâche \'Configuration des VLANs\'', '2026-03-19 18:21:44'),
(3, 100, 4, 'edit', 'a changé le statut de \'Tirage des câbles\'', '2026-03-19 18:21:50'),
(4, 100, 4, 'edit', 'a changé le statut de \'Tirage des câbles\'', '2026-03-19 18:21:51'),
(5, 4, 4, 'edit', 'a changé le statut de \'ds\'', '2026-03-19 20:53:42'),
(6, 4, 4, 'edit', 'a changé le statut de \'dsq\'', '2026-03-19 20:53:44'),
(7, 4, 4, 'edit', 'a modifié la tâche \'dsq\'', '2026-03-19 20:53:46'),
(8, 4, 4, 'edit', 'a modifié la tâche \'ds\'', '2026-03-24 14:44:04'),
(9, 4, 4, 'edit', 'a modifié la tâche \'ds\'', '2026-03-24 14:44:06'),
(10, 3, 4, 'edit', 'a changé le statut de \'dsq\'', '2026-03-24 15:02:51'),
(11, 100, 4, 'edit', 'a changé le statut de \'Tirage des câbles\'', '2026-03-30 13:49:41'),
(12, 100, 4, 'edit', 'a changé le statut de \'Tests de connectivité et débit\'', '2026-03-30 13:49:44'),
(13, 100, 4, 'edit', 'a changé le statut de \'Achat du matériel réseaue\'', '2026-03-30 13:49:47'),
(14, 100, 4, 'edit', 'a changé le statut de \'Tests de connectivité et débit\'', '2026-03-30 13:49:48'),
(15, 100, 4, 'edit', 'a changé le statut de \'Tirage des câbles\'', '2026-03-30 13:49:49'),
(16, 100, 4, 'edit', 'a modifié la tâche \'Achat du matériel réseaue\'', '2026-03-30 13:59:54'),
(17, 100, 4, 'edit', 'a changé le statut de \'Tests de connectivité et débit\'', '2026-03-30 14:04:28'),
(18, 100, 4, 'edit', 'a changé le statut de \'Tests de connectivité et débit\'', '2026-03-30 14:04:29'),
(19, 100, 4, 'edit', 'a changé le statut de \'Configuration des VLANs\'', '2026-03-30 14:18:38'),
(20, 100, 4, 'edit', 'a changé le statut de \'Configuration des VLANs\'', '2026-03-30 14:18:43'),
(21, 100, 3, 'file', 'a joint le fichier \'cours-guerres-mondiales.pdf\'', '2026-04-21 14:33:24'),
(22, 4, 3, 'edit', 'a changé le statut de \'dsq\'', '2026-04-21 15:13:35'),
(23, 4, 3, 'edit', 'a changé le statut de \'dsq\'', '2026-04-21 15:13:36'),
(24, 4, 3, 'edit', 'a changé le statut de \'ds\'', '2026-04-21 15:13:39'),
(25, 4, 3, 'edit', 'a changé le statut de \'dsq\'', '2026-04-21 15:13:43'),
(26, 4, 3, 'edit', 'a changé le statut de \'dsq\'', '2026-04-21 15:13:45');

-- --------------------------------------------------------

--
-- Structure de la table `project_user`
--

DROP TABLE IF EXISTS `project_user`;
CREATE TABLE IF NOT EXISTS `project_user` (
  `project_user_id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `user_id` int NOT NULL,
  `role` enum('owner','member') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'member',
  `added_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`project_user_id`),
  UNIQUE KEY `unique_project_user` (`project_id`,`user_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `project_user`
--

INSERT INTO `project_user` (`project_user_id`, `project_id`, `user_id`, `role`, `added_at`) VALUES
(12, 3, 4, 'member', '2026-03-02 15:14:19'),
(13, 100, 4, 'member', '2026-03-02 18:16:25'),
(14, 4, 3, 'member', '2026-03-16 14:32:31');

-- --------------------------------------------------------

--
-- Structure de la table `review`
--

DROP TABLE IF EXISTS `review`;
CREATE TABLE IF NOT EXISTS `review` (
  `review_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `rating` int NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`review_id`),
  KEY `user_id` (`user_id`)
) ;

-- --------------------------------------------------------

--
-- Structure de la table `status`
--

DROP TABLE IF EXISTS `status`;
CREATE TABLE IF NOT EXISTS `status` (
  `status_id` int NOT NULL AUTO_INCREMENT,
  `status_name` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`status_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `status`
--

INSERT INTO `status` (`status_id`, `status_name`) VALUES
(1, 'to do'),
(2, 'in progress'),
(3, 'completed'),
(4, 'testing'),
(5, 'blocked');

-- --------------------------------------------------------

--
-- Structure de la table `task`
--

DROP TABLE IF EXISTS `task`;
CREATE TABLE IF NOT EXISTS `task` (
  `task_id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `user_id` int NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `status_id` int NOT NULL,
  `priority_id` int NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deadline` date DEFAULT NULL,
  PRIMARY KEY (`task_id`),
  KEY `fk_task_project` (`project_id`),
  KEY `fk_task_user` (`user_id`),
  KEY `fk_task_status` (`status_id`),
  KEY `fk_task_priority` (`priority_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `task`
--

INSERT INTO `task` (`task_id`, `project_id`, `user_id`, `name`, `description`, `status_id`, `priority_id`, `created_at`, `updated_at`, `deadline`) VALUES
(3, 3, 3, 'Tâche 1', 'test', 4, 2, '2026-01-05 13:53:14', '2026-03-02 18:08:07', '2026-03-12'),
(4, 4, 4, 'ds', 'dsdsqdfdsf', 2, 4, '2026-02-24 15:12:36', '2026-04-21 15:13:39', NULL),
(5, 4, 3, 'dsq', 'dsqdd', 1, 1, '2026-02-25 18:47:53', '2026-04-21 15:13:45', NULL),
(6, 4, 3, 'dsq', 'dsqdsq', 4, 2, '2026-02-25 18:53:40', '2026-04-21 15:13:43', NULL),
(7, 3, 4, 'dsq', 'dsq', 4, 1, '2026-03-02 14:53:07', '2026-03-24 15:02:51', NULL),
(8, 3, 3, 'r', 'r', 1, 4, '2026-03-02 18:08:04', '2026-03-02 18:08:04', NULL),
(9, 100, 3, 'Achat du matériel réseau', 'Commander 5 switchs Cisco, un routeur et 500m de câble RJ45 Cat 6a.', 1, 4, '2026-03-02 18:16:25', '2026-03-30 13:59:54', '2026-03-23'),
(10, 100, 4, 'Tirage des câbles', 'Passer les câbles dans les goulottes des salles B101 à B105.', 4, 2, '2026-03-02 18:16:25', '2026-03-30 13:49:49', '2026-03-25'),
(11, 100, 3, 'Configuration des VLANs', 'Créer les VLAN 10 (Profs), VLAN 20 (Élèves) et VLAN 30 (Admin).', 1, 1, '2026-03-02 18:16:25', '2026-03-30 14:18:43', '2026-04-05'),
(12, 100, 4, 'Tests de connectivité et débit', 'Vérifier le ping vers le serveur principal et tester le débit sur chaque prise murale.', 2, 4, '2026-03-02 18:16:25', '2026-03-30 14:04:29', '2026-04-15');

-- --------------------------------------------------------

--
-- Structure de la table `task_deliverable`
--

DROP TABLE IF EXISTS `task_deliverable`;
CREATE TABLE IF NOT EXISTS `task_deliverable` (
  `deliverable_id` int NOT NULL AUTO_INCREMENT,
  `task_id` int NOT NULL,
  `user_id` int NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `uploaded_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`deliverable_id`),
  KEY `task_id` (`task_id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `task_deliverable`
--

INSERT INTO `task_deliverable` (`deliverable_id`, `task_id`, `user_id`, `file_name`, `file_path`, `uploaded_at`) VALUES
(1, 4, 4, '20251229_115228.jpg', 'uploads/tasks/030b31616c3f258aa25699b88f88b126.jpg', '2026-03-17 18:44:37'),
(2, 9, 3, 'cours-guerres-mondiales.pdf', 'uploads/tasks/9d0c75cbf4dfb550bb0fad155850170d.pdf', '2026-04-21 14:33:24');

-- --------------------------------------------------------

--
-- Structure de la table `user`
--

DROP TABLE IF EXISTS `user`;
CREATE TABLE IF NOT EXISTS `user` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `plan` enum('starter','pro','business') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'starter',
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `user`
--

INSERT INTO `user` (`user_id`, `name`, `email`, `password_hash`, `created_at`, `plan`) VALUES
(0, 'admin', 'admin@mail.com', '$2y$10$bDJG007UkrCw3vpvhzfGtOSSHDs792lJkutwQBvnaF8QCFCvsXgEC', '2026-03-17 18:26:25', 'starter'),
(2, 'Andy', 'andy@mail.com', '$2y$12$S1xpiYCaCIx.3LDnvlOW2.xw/Awb9wC1.QMG6LyIrP8o5S/hRKO9.', '2026-01-05 13:49:22', 'starter'),
(3, 'Camille', 'camille@mail.com', '$2y$12$kGeGtJWwXaZhKKYpsHhfBe6hhDMGVFD8ryvqQjygMHfAGEOjrfiiC', '2026-01-05 13:46:58', 'pro'),
(4, 'Bastien', 'bastien@mail.com', '$2y$12$WW/HPhhXwSN8bSWxRdk3ReFgU2eklQdRnFd7EZsU1Zf8x.TzpLsoa', '2026-01-05 13:47:44', 'pro'),
(5, 'test', 'test@mail.com', '$2y$12$LluwUUJCWZMdBSY4SKJEOu/usrrlN9YTNVnJmoNNrXcv5jZalgWL2', '2026-01-13 15:01:59', 'starter');

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `project`
--
ALTER TABLE `project`
  ADD CONSTRAINT `fk_project_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `project_user`
--
ALTER TABLE `project_user`
  ADD CONSTRAINT `project_user_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `project` (`project_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `project_user_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `task`
--
ALTER TABLE `task`
  ADD CONSTRAINT `fk_task_priority` FOREIGN KEY (`priority_id`) REFERENCES `priority` (`priority_id`),
  ADD CONSTRAINT `fk_task_project` FOREIGN KEY (`project_id`) REFERENCES `project` (`project_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_task_status` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`),
  ADD CONSTRAINT `fk_task_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
