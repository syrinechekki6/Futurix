-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mar. 09 déc. 2025 à 15:00
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `futurix4`
--

-- --------------------------------------------------------

--
-- Structure de la table `categorie`
--

CREATE TABLE `categorie` (
  `id1` int(11) NOT NULL,
  `titre1` varchar(255) DEFAULT NULL,
  `nom_cat` varchar(50) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `categorie`
--

INSERT INTO `categorie` (`id1`, `titre1`, `nom_cat`, `user_id`) VALUES
(55, 'salsaaaaaa', 'creatineee', NULL),
(57, 'lilassssss', 'fille', NULL),
(58, 'lamiaaaaa3', 'famille', NULL),
(60, 'mohseeen', 'chobla9', NULL),
(61, 'lamiaaaa2', 'famille', NULL),
(66, 'mtarrrrrrrrrrrrrr2', '123456789', NULL),
(67, 'yaraaaaaaaaaaaa', 'yara2', NULL),
(68, 'soniaaaaaaa', '3amty', NULL),
(69, 'nheb nkawer', 'koura', NULL),
(71, 'cyrine20062006', 'halwa', NULL),
(77, 'halwaaaaaaaaa', 'futurix', NULL);

--
-- Déclencheurs `categorie`
--
DELIMITER $$
CREATE TRIGGER `trg_delete_idee_on_categorie_delete` AFTER DELETE ON `categorie` FOR EACH ROW BEGIN
    -- Supprimer l'idée correspondante dans la table idee
    DELETE FROM idee WHERE id = OLD.id1;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `idee`
--

CREATE TABLE `idee` (
  `id` int(11) NOT NULL,
  `type` enum('idee','aide') DEFAULT 'idee',
  `titre` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `categorie` varchar(50) DEFAULT NULL,
  `impact` varchar(50) DEFAULT NULL,
  `importance` text DEFAULT NULL,
  `niveau_priorite` int(11) DEFAULT NULL,
  `fichier_joint` varchar(255) DEFAULT NULL,
  `date_soumission` datetime DEFAULT current_timestamp(),
  `email` varchar(255) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `id_categorie` int(11) DEFAULT NULL,
  `statut` enum('Approuvé','Rejeté','En attente','') NOT NULL DEFAULT 'En attente',
  `reponse_admin` text DEFAULT NULL,
  `date_reponse` datetime DEFAULT NULL,
  `lu_par_user` tinyint(1) DEFAULT 0,
  `lu_par_admin` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `idee`
--

INSERT INTO `idee` (`id`, `type`, `titre`, `description`, `categorie`, `impact`, `importance`, `niveau_priorite`, `fichier_joint`, `date_soumission`, `email`, `username`, `user_id`, `id_categorie`, `statut`, `reponse_admin`, `date_reponse`, `lu_par_user`, `lu_par_admin`) VALUES
(53, 'idee', 'salwa2222222', '89465128452184512', 'Éducation', 'Faible', '97984651209/8645120', 50, '', '2025-12-01 23:43:40', 'chekkisyrine@gmail.com', 'salwa', NULL, NULL, 'En attente', NULL, NULL, 0, 0),
(55, 'idee', 'salsaaaaaa', 'xrctybuio,l', 'Autre', 'Élevé', 'xerctvbi,k;lhbjnk,l', 50, '', '2025-12-02 14:03:43', 'gharbinourhouda2006@gmail.com', 'nourrr', NULL, 55, 'Approuvé', NULL, NULL, 0, 0),
(57, 'idee', 'lilassssss', '879465132978645', 'Autre', 'Élevé', '7846513297865', 50, '', '2025-12-02 14:25:33', 'zouaricyrine88@gmail.com', 'cyrine', NULL, 57, 'Rejeté', NULL, NULL, 0, 0),
(58, 'idee', 'lamiaaaaa3', '78964532896532653', 'Autre', 'Élevé', 'xerctgbuhnjktvybuij', 100, '', '2025-12-02 22:25:36', 'chekkisyrine@gmail.com', 'salwa', NULL, 58, 'En attente', NULL, NULL, 0, 0),
(60, 'idee', 'mohseeen', 'xerctbuniogvbhjnk,', 'Autre', 'Élevé', 'xerctvgbhujnkctryguhij', 50, '', '2025-12-02 22:32:44', 'chekkisyrine@gmail.com', 'salwa', NULL, 60, 'En attente', NULL, NULL, 0, 0),
(61, 'idee', 'lamiaaaa2', 'xertcyvubuinoolkjhv', 'Autre', 'Élevé', '79+65327+964532.64532', 50, '', '2025-12-02 23:03:19', 'chekkisyrine@gmail.com', 'ibrahim', NULL, 61, 'Approuvé', NULL, NULL, 0, 0),
(65, 'idee', 'baslaaaaaaaaaaaa', 'sbchfuzejigh\'bzhu\'sbchfuzejigh\'bzhu\'', 'Environnement', 'Faible', 'sbchfuzejigh\'bzhu\'sbchfuzejigh\'bzhu\'', 100, '', '2025-12-02 23:26:39', 'chekkisyrine@gmail.com', 'ibrahim', NULL, NULL, 'Approuvé', NULL, NULL, 0, 0),
(66, 'idee', 'mtarrrrrrrrrrrrrr2', 'tsob wele me tsobech', 'Autre', 'Élevé', '87645329786453126453', 50, '', '2025-12-05 16:01:51', 'bilelbenjazia156@gmail.com', 'lo3ba', NULL, NULL, 'En attente', NULL, NULL, 0, 0),
(67, 'idee', 'yaraaaaaaaaaaaa', '8946531254284512', 'Autre', 'Moyen', '8451207984529874512', 50, '', '2025-12-05 16:04:08', 'bilelbenjazia156@gmail.com', 'lo3ba', NULL, NULL, 'En attente', NULL, NULL, 0, 0),
(68, 'idee', 'soniaaaaaaa', 'rtyugiholjhgtfhyuhio', 'Autre', 'Élevé', '8451298764512652', 50, '', '2025-12-05 16:08:52', 'bilelbenjazia156@gmail.com', 'lo3ba', NULL, NULL, 'En attente', NULL, NULL, 0, 0),
(69, 'idee', 'nheb nkawer', '846512098745129874512', 'Autre', 'Moyen', '9845297845845', 100, '', '2025-12-05 16:12:17', 'bilelbenjazia156@gmail.com', 'lo3ba', NULL, NULL, 'Rejeté', NULL, NULL, 0, 0),
(71, 'idee', 'cyrine20062006', '88465132084512', 'Autre', 'Faible', '88465132084512', 50, '', '2025-12-07 19:50:27', 'chekkisyrine@gmail.com', 'cyrine', NULL, NULL, 'Approuvé', NULL, NULL, 0, 0),
(72, 'aide', 'Message d\'aide', 'nheb nekel', NULL, NULL, NULL, NULL, NULL, '2025-12-08 23:58:34', 'marnaoui.ahmed@esprit.tn', 'admin', NULL, NULL, 'En attente', 'heb ala rouhek', '2025-12-09 00:00:50', 1, 1),
(73, 'aide', 'Message d\'aide', 'je veux jouer', NULL, NULL, NULL, NULL, NULL, '2025-12-09 00:08:20', 'marnaoui.ahmed@esprit.tn', 'admin', NULL, NULL, 'En attente', NULL, NULL, 0, 0),
(74, 'aide', 'Message d\'aide', 'chitheb', NULL, NULL, NULL, NULL, NULL, '2025-12-09 00:08:56', 'chekkisyrine@gmail.com', 'cyrine', NULL, NULL, 'En attente', NULL, NULL, 0, 0),
(75, 'aide', 'Message d\'aide', 'enty', NULL, NULL, NULL, NULL, NULL, '2025-12-09 00:12:06', 'chekkisyrine@gmail.com', 'cyrine', NULL, NULL, 'En attente', 'ene', '2025-12-09 00:12:33', 1, 1),
(76, 'aide', 'Message d\'aide', '2006', NULL, NULL, NULL, NULL, NULL, '2025-12-09 14:30:01', 'chekkisyrine@gmail.com', 'cyrineee', NULL, NULL, 'En attente', 'ok', '2025-12-09 14:30:55', 1, 1),
(77, 'idee', 'halwaaaaaaaaa', '8946512978465310', 'Autre', 'Élevé', '8946512978465310', 50, '', '2025-12-09 14:34:50', 'chekkisyrine@gmail.com', 'cyrineee', NULL, NULL, 'En attente', NULL, NULL, 0, 0),
(78, 'aide', 'Message d\'aide', '...', NULL, NULL, NULL, NULL, NULL, '2025-12-09 14:59:47', 'chekkisyrine@gmail.com', 'cyrineee', NULL, NULL, 'En attente', NULL, NULL, 0, 0);

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `psw` varchar(255) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `type_user` enum('admin','donateur','entreprise','porteur') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`user_id`, `username`, `psw`, `email`, `type_user`, `created_at`) VALUES
(4, 'mohamed', '$2y$10$hv3Uq0/eiWGgXPCu/bysEeY4k7sBTaaBvWjDTMJGLvrOFo57P5fYy', 'syrine.chekki@esprit.tn', 'porteur', '2025-12-02 22:57:03'),
(5, 'lo3ba', '$2y$10$tokvvndRY2eUZpwaIL1JGu8ngTfgpKVXQ043Sh3EY48AMiGzsL/8G', 'bilelbenjazia156@gmail.com', 'porteur', '2025-12-05 13:51:59'),
(6, 'admin', '$2y$10$eyWmV4FY9pITJpFlQUxVmuWyHyXMEjnRpZn8MmHQLRXKFxCsicLf.', 'marnaoui.ahmed@esprit.tn', 'admin', '2025-12-06 15:27:48'),
(8, 'cyrineee', '$2y$10$hLeS6cQqrHTp5hgVWjKd9uKSYQr64N/Uc0sF/Xn/hSyug7Hx0ZozK', 'chekkisyrine@gmail.com', 'porteur', '2025-12-07 18:47:13'),
(9, 'ahmed', '$2y$10$h8Tto5thjK/FmZCDpxjtXOH2NUKdcbEio0brBviQvGl6cHiafb2ty', 'ahmedmarnaoui25@gmail.com', 'donateur', '2025-12-09 13:40:41');

-- --------------------------------------------------------

--
-- Structure de la table `user_details`
--

CREATE TABLE `user_details` (
  `detail_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nom` varchar(100) DEFAULT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `date_naissance` date DEFAULT NULL,
  `nom_entreprise` varchar(100) DEFAULT NULL,
  `lieu` varchar(150) DEFAULT NULL,
  `domaine` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `user_details`
--

INSERT INTO `user_details` (`detail_id`, `user_id`, `nom`, `prenom`, `date_naissance`, `nom_entreprise`, `lieu`, `domaine`) VALUES
(4, 4, 'Mohamed', 'Mohamed', '2025-12-04', NULL, NULL, NULL),
(5, 5, 'Loba', 'Loba', '2025-12-12', NULL, NULL, NULL),
(7, 8, 'Cyrine', 'Cyrine', '2025-12-27', NULL, NULL, NULL),
(8, 9, 'Ahmed', 'Ahmed', '2025-12-05', NULL, NULL, NULL);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `categorie`
--
ALTER TABLE `categorie`
  ADD PRIMARY KEY (`id1`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_categorie_user_id` (`user_id`);

--
-- Index pour la table `idee`
--
ALTER TABLE `idee`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_id_categorie` (`id_categorie`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `user_details`
--
ALTER TABLE `user_details`
  ADD PRIMARY KEY (`detail_id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `categorie`
--
ALTER TABLE `categorie`
  MODIFY `id1` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT pour la table `idee`
--
ALTER TABLE `idee`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=79;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT pour la table `user_details`
--
ALTER TABLE `user_details`
  MODIFY `detail_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `categorie`
--
ALTER TABLE `categorie`
  ADD CONSTRAINT `fk_categorie_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `idee`
--
ALTER TABLE `idee`
  ADD CONSTRAINT `fk_idee_categorie` FOREIGN KEY (`id_categorie`) REFERENCES `categorie` (`id1`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_idee_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `user_details`
--
ALTER TABLE `user_details`
  ADD CONSTRAINT `fk_user_details_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
