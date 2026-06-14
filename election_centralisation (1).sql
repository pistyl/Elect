-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : dim. 12 avr. 2026 à 20:10
-- Version du serveur : 9.1.0
-- Version de PHP : 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `election_centralisation`
--

-- --------------------------------------------------------

--
-- Structure de la table `bureaux_vote`
--

DROP TABLE IF EXISTS `bureaux_vote`;
CREATE TABLE IF NOT EXISTS `bureaux_vote` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `localisation` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `actif` tinyint(1) DEFAULT '1',
  `code_postal` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ville` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lieu_id` int DEFAULT NULL,
  `numero_bureau` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_election` date DEFAULT NULL,
  `type_election` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'présidentielle, municipale, législative...',
  `election_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lieu_id` (`lieu_id`),
  KEY `election_id` (`election_id`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `bureaux_vote`
--

INSERT INTO `bureaux_vote` (`id`, `nom`, `localisation`, `created_at`, `actif`, `code_postal`, `ville`, `lieu_id`, `numero_bureau`, `date_election`, `type_election`, `election_id`) VALUES
(1, 'Bureau Central Mairie', 'Salle du Conseil', '2026-04-06 15:08:36', 1, NULL, NULL, 1, 'Bureau 1', NULL, NULL, NULL),
(2, 'Bureau École Primaire', 'Salle de classe A', '2026-04-06 15:08:36', 1, NULL, NULL, 1, 'Bureau 2', NULL, NULL, NULL),
(6, 'Bureau 1', 'Salle Principale', '2026-04-06 16:28:24', 1, NULL, NULL, 3, '1', NULL, NULL, NULL),
(7, 'Bureau 1', 'Salle du Conseil', '2026-04-06 20:01:56', 1, NULL, NULL, 1, 'Bureau 1', NULL, NULL, NULL),
(8, 'Bureau 2', 'Salle des Mariages', '2026-04-06 20:01:56', 1, NULL, NULL, 1, 'Bureau 2', NULL, NULL, NULL),
(9, 'Bureau 1', 'Classe CP', '2026-04-06 20:01:56', 1, NULL, NULL, 2, 'Bureau 1', NULL, NULL, NULL),
(10, 'Bureau 2', 'Classe CE1', '2026-04-06 20:01:56', 1, NULL, NULL, 2, 'Bureau 2', NULL, NULL, NULL),
(11, 'Bureau 1', 'Grande salle', '2026-04-06 20:01:56', 1, NULL, NULL, 3, 'Bureau 1', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `candidats`
--

DROP TABLE IF EXISTS `candidats`;
CREATE TABLE IF NOT EXISTS `candidats` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parti` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `actif` tinyint(1) DEFAULT '1',
  `ordre_affichage` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `candidats`
--

INSERT INTO `candidats` (`id`, `nom`, `prenom`, `parti`, `created_at`, `actif`, `ordre_affichage`) VALUES
(1, 'Niang', 'Banda', 'Parti de l\'Avenir', '2026-04-06 15:08:36', 1, 0),
(2, 'Martin', 'Sophie', 'Union Démocratique', '2026-04-06 15:08:36', 1, 0),
(3, 'Bernard', 'Lucas', 'Mouvement Citoyen', '2026-04-06 15:08:36', 1, 0),
(4, 'samb', 'Ibrahima', 'kelle', '2026-04-06 15:31:49', 1, 0);

-- --------------------------------------------------------

--
-- Structure de la table `elections`
--

DROP TABLE IF EXISTS `elections`;
CREATE TABLE IF NOT EXISTS `elections` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_election` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_election` date NOT NULL,
  `date_debut_saisie` datetime DEFAULT NULL,
  `date_fin_saisie` datetime DEFAULT NULL,
  `est_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `elections`
--

INSERT INTO `elections` (`id`, `nom`, `type_election`, `date_election`, `date_debut_saisie`, `date_fin_saisie`, `est_active`, `created_at`) VALUES
(1, 'Élection municipale 2027', 'municipale', '2027-03-15', NULL, NULL, 1, '2026-04-07 22:30:08');

-- --------------------------------------------------------

--
-- Structure de la table `lieux_vote`
--

DROP TABLE IF EXISTS `lieux_vote`;
CREATE TABLE IF NOT EXISTS `lieux_vote` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `adresse` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ville` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `code_postal` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `lieux_vote`
--

INSERT INTO `lieux_vote` (`id`, `nom`, `adresse`, `ville`, `code_postal`, `created_at`) VALUES
(1, 'Mairie de Yenne', 'Place de l\'Hôtel de Ville', 'Yenne', '73170', '2026-04-06 16:28:24'),
(2, 'École Élémentaire de kelle', 'Rue Victor Hugo', 'Yenne', '73170', '2026-04-06 16:28:24'),
(3, 'Salle Polyvalente', 'Avenue des Sports', 'Yenne', '73170', '2026-04-06 16:28:24'),
(4, 'Maison des Associations', 'Rue de la Libération', 'Yenne', '73170', '2026-04-06 16:28:24'),
(5, 'Mairie de Yenne', 'Place de l\'Hôtel de Ville', 'Yenne', '73170', '2026-04-06 20:01:56'),
(6, 'École Élémentaire Victor Hugo', 'Rue Victor Hugo', 'Yenne', '73170', '2026-04-06 20:01:56'),
(7, 'Salle Polyvalente', 'Avenue des Sports', 'Yenne', '73170', '2026-04-06 20:01:56');

-- --------------------------------------------------------

--
-- Structure de la table `logs_saisie`
--

DROP TABLE IF EXISTS `logs_saisie`;
CREATE TABLE IF NOT EXISTS `logs_saisie` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `bureau_id` int NOT NULL,
  `action` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `bureau_id` (`bureau_id`)
) ENGINE=MyISAM AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `logs_saisie`
--

INSERT INTO `logs_saisie` (`id`, `user_id`, `bureau_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 0, 'connexion', '{\"username\":\"admin\"}', '::1', '2026-04-06 15:09:05'),
(2, 2, 1, 'connexion', '{\"username\":\"agent1\"}', '::1', '2026-04-06 15:10:27'),
(3, 2, 1, 'saisie', '{\"inscrits\":400,\"votants\":356,\"voix\":{\"1\":\"100\",\"2\":\"100\",\"3\":\"139\"}}', '::1', '2026-04-06 15:12:43'),
(4, 1, 0, 'connexion', '{\"username\":\"admin\"}', '::1', '2026-04-06 15:31:12'),
(5, 2, 1, 'connexion', '{\"username\":\"agent1\"}', '::1', '2026-04-06 15:32:53'),
(6, 2, 1, 'saisie', '{\"inscrits\":502,\"votants\":500,\"voix\":{\"1\":\"100\",\"2\":\"200\",\"3\":\"190\",\"4\":\"0\"}}', '::1', '2026-04-06 16:15:40'),
(7, 2, 1, 'saisie', '{\"inscrits\":502,\"votants\":500,\"voix\":{\"1\":\"100\",\"2\":\"200\",\"3\":\"190\",\"4\":\"0\"}}', '::1', '2026-04-06 16:16:03'),
(8, 1, 0, 'connexion', '{\"username\":\"admin\"}', '::1', '2026-04-06 16:16:39'),
(9, 2, 1, 'connexion', '{\"username\":\"agent1\"}', '::1', '2026-04-06 16:18:09'),
(10, 2, 3, 'saisie', '{\"inscrits\":100,\"votants\":100,\"voix\":{\"1\":\"25\",\"2\":\"25\",\"3\":\"25\",\"4\":\"25\"}}', '::1', '2026-04-06 16:18:53'),
(11, 1, 0, 'connexion', '{\"username\":\"admin\"}', '::1', '2026-04-06 20:11:42'),
(12, 1, 0, 'connexion', '{\"username\":\"admin\"}', '::1', '2026-04-06 20:20:35'),
(13, 2, 1, 'connexion', '{\"username\":\"agent1\"}', '::1', '2026-04-06 20:23:28'),
(14, 1, 0, 'connexion', '{\"username\":\"admin\"}', '::1', '2026-04-06 20:25:36'),
(15, 2, 1, 'connexion', '{\"username\":\"agent1\"}', '::1', '2026-04-06 20:31:37'),
(16, 2, 9, 'saisie', '{\"inscrits\":100,\"votants\":80,\"voix\":{\"1\":\"0\",\"2\":\"0\",\"3\":\"0\",\"4\":\"60\"}}', '::1', '2026-04-06 20:32:40'),
(17, 2, 9, 'saisie', '{\"inscrits\":100,\"votants\":80,\"voix\":{\"1\":\"0\",\"2\":\"0\",\"3\":\"0\",\"4\":\"60\"}}', '::1', '2026-04-07 23:01:25'),
(18, 1, 0, 'connexion', '{\"username\":\"admin\"}', '::1', '2026-04-07 23:12:52');

-- --------------------------------------------------------

--
-- Structure de la table `resultats`
--

DROP TABLE IF EXISTS `resultats`;
CREATE TABLE IF NOT EXISTS `resultats` (
  `id` int NOT NULL AUTO_INCREMENT,
  `bureau_id` int NOT NULL,
  `candidat_id` int NOT NULL,
  `nb_voix` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `date_saisie` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_bureau_candidat` (`bureau_id`,`candidat_id`),
  KEY `candidat_id` (`candidat_id`)
) ENGINE=MyISAM AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `resultats`
--

INSERT INTO `resultats` (`id`, `bureau_id`, `candidat_id`, `nb_voix`, `created_at`, `date_saisie`) VALUES
(1, 1, 1, 100, '2026-04-06 15:12:43', '2026-04-07 22:30:08'),
(2, 1, 2, 200, '2026-04-06 15:12:43', '2026-04-07 22:30:08'),
(3, 1, 3, 190, '2026-04-06 15:12:43', '2026-04-07 22:30:08'),
(4, 1, 4, 0, '2026-04-06 16:15:40', '2026-04-07 22:30:08'),
(5, 3, 1, 25, '2026-04-06 16:18:53', '2026-04-07 22:30:08'),
(6, 3, 2, 25, '2026-04-06 16:18:53', '2026-04-07 22:30:08'),
(7, 3, 3, 25, '2026-04-06 16:18:53', '2026-04-07 22:30:08'),
(8, 3, 4, 25, '2026-04-06 16:18:53', '2026-04-07 22:30:08'),
(9, 9, 1, 0, '2026-04-06 20:32:40', '2026-04-07 23:01:25'),
(10, 9, 2, 0, '2026-04-06 20:32:40', '2026-04-07 23:01:25'),
(11, 9, 3, 0, '2026-04-06 20:32:40', '2026-04-07 23:01:25'),
(12, 9, 4, 60, '2026-04-06 20:32:40', '2026-04-07 23:01:25');

-- --------------------------------------------------------

--
-- Structure de la table `statistiques_bureau`
--

DROP TABLE IF EXISTS `statistiques_bureau`;
CREATE TABLE IF NOT EXISTS `statistiques_bureau` (
  `id` int NOT NULL AUTO_INCREMENT,
  `bureau_id` int NOT NULL,
  `nb_inscrits` int NOT NULL DEFAULT '0',
  `nb_votants` int NOT NULL DEFAULT '0',
  `nb_nuls` int NOT NULL DEFAULT '0',
  `nb_blancs` int NOT NULL DEFAULT '0',
  `est_valide` tinyint(1) DEFAULT '0',
  `valide_le` timestamp NULL DEFAULT NULL,
  `saisi_par` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `photo_pv` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `photo_uploaded_at` timestamp NULL DEFAULT NULL,
  `uploaded_by` int DEFAULT NULL,
  `date_saisie` date DEFAULT NULL,
  `periode_saisie` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '1er tour, 2e tour...',
  PRIMARY KEY (`id`),
  UNIQUE KEY `bureau_id` (`bureau_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `statistiques_bureau`
--

INSERT INTO `statistiques_bureau` (`id`, `bureau_id`, `nb_inscrits`, `nb_votants`, `nb_nuls`, `nb_blancs`, `est_valide`, `valide_le`, `saisi_par`, `created_at`, `updated_at`, `photo_pv`, `photo_uploaded_at`, `uploaded_by`, `date_saisie`, `periode_saisie`) VALUES
(1, 1, 502, 500, 10, 0, 0, NULL, 2, '2026-04-06 15:12:43', '2026-04-06 16:15:40', NULL, NULL, NULL, NULL, NULL),
(2, 3, 100, 100, 0, 0, 0, NULL, 2, '2026-04-06 16:18:53', '2026-04-06 16:18:53', NULL, NULL, NULL, NULL, NULL),
(3, 9, 100, 80, 10, 10, 0, NULL, 2, '2026-04-06 20:32:40', '2026-04-07 23:01:25', NULL, NULL, NULL, '2026-04-07', '1er tour');

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom_complet` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bureau_id` int DEFAULT NULL,
  `role` enum('agent','superviseur','admin') COLLATE utf8mb4_unicode_ci DEFAULT 'agent',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `users_ibfk_1` (`bureau_id`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nom_complet`, `bureau_id`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$CianNdbTlfwTrXFoqgt.eO1FFeJH4L2hGabsmKg/.8TBN4MVJDtnG', 'Administrateur', NULL, 'admin', '2026-04-06 15:08:36'),
(2, 'agent1', '$2y$10$CzmfBtJPxBydxne1QcezD.Qkc0K.nf0YgZK8lHGcCKV3xMT9plL/S', 'Agent Bureau 1', 1, 'agent', '2026-04-06 15:08:36');

-- --------------------------------------------------------

--
-- Structure de la table `user_bureaux`
--

DROP TABLE IF EXISTS `user_bureaux`;
CREATE TABLE IF NOT EXISTS `user_bureaux` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `bureau_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_bureau` (`user_id`,`bureau_id`),
  KEY `bureau_id` (`bureau_id`)
) ENGINE=MyISAM AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `user_bureaux`
--

INSERT INTO `user_bureaux` (`id`, `user_id`, `bureau_id`, `created_at`) VALUES
(1, 1, 1, '2026-04-06 16:12:09'),
(2, 1, 2, '2026-04-06 16:12:09'),
(3, 1, 3, '2026-04-06 16:12:09'),
(4, 1, 4, '2026-04-06 16:28:24'),
(5, 1, 5, '2026-04-06 16:28:24'),
(6, 1, 6, '2026-04-06 16:28:24'),
(7, 1, 7, '2026-04-06 20:01:57'),
(8, 1, 8, '2026-04-06 20:01:57'),
(9, 1, 9, '2026-04-06 20:01:57'),
(10, 1, 10, '2026-04-06 20:01:57'),
(11, 1, 11, '2026-04-06 20:01:57'),
(12, 2, 1, '2026-04-06 20:05:02'),
(13, 2, 2, '2026-04-06 20:05:02'),
(14, 2, 3, '2026-04-06 20:05:02'),
(15, 2, 4, '2026-04-06 20:05:02'),
(16, 2, 5, '2026-04-06 20:05:02'),
(17, 2, 6, '2026-04-06 20:05:02'),
(18, 2, 7, '2026-04-06 20:05:02'),
(19, 2, 8, '2026-04-06 20:05:02'),
(20, 2, 9, '2026-04-06 20:05:02'),
(21, 2, 10, '2026-04-06 20:05:02'),
(22, 2, 11, '2026-04-06 20:05:02');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
