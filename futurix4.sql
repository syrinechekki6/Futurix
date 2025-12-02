-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : lun. 01 déc. 2025 à 21:25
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
  `nom_cat` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `categorie`
--

INSERT INTO `categorie` (`id1`, `titre1`, `nom_cat`) VALUES
(40, 'zizouuuuuuuuuuuu', 'frerot'),
(41, 'hamzaaaaaa333', 'ene'),
(42, 'rimmmmm', 'omiii'),
(43, 'adibbbbbb', 'etudiant'),
(44, 'adibbbbbb', 'etudiant'),
(45, 'adibbbbbb', 'etudiant'),
(46, 'adibbbbbb', 'etudiant'),
(47, 'adibbbbbb', 'etudiant'),
(48, 'syrinaa', 'enty'),
(49, 'jarbou333333', 'hayawen'),
(50, 'jarbou333333', 'hayawen');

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
  `titre` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `categorie` varchar(50) DEFAULT NULL,
  `impact` varchar(50) DEFAULT NULL,
  `importance` text DEFAULT NULL,
  `niveau_priorite` int(11) DEFAULT NULL,
  `fichier_joint` varchar(255) DEFAULT NULL,
  `date_soumission` datetime DEFAULT current_timestamp(),
  `email` varchar(255) DEFAULT NULL,
  `id_categorie` int(11) DEFAULT NULL,
  `statut` enum('Approuvé','Rejeté','En attente','') NOT NULL DEFAULT 'En attente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `idee`
--

INSERT INTO `idee` (`id`, `titre`, `description`, `categorie`, `impact`, `importance`, `niveau_priorite`, `fichier_joint`, `date_soumission`, `email`, `id_categorie`, `statut`) VALUES
(11, 'NHEB NEKEEEEEEEEEEEEEEEEEEL', '9786519876513289+652', 'Autre', 'Élevé', '79864512798452', 50, '', '2025-11-27 23:14:29', NULL, NULL, 'Approuvé'),
(18, 'ENEEEEEEE', '123456789101112', 'Autre', 'Élevé', '7984653129653289+56', 50, '', '2025-11-27 23:14:29', NULL, NULL, 'En attente'),
(21, 'salwaaaaaaaaa', '987465312978645312', 'Autre', 'Moyen', '78946513289465312', 50, '', '2025-11-27 23:14:29', 'chekkisyrine@gmail.com', NULL, 'Approuvé'),
(23, 'ene wnty yojhoooo', '74521987465312665', 'Autre', 'Moyen', '7894651329864532', 50, '', '2025-11-27 23:14:29', 'syrine.chekki@esprit.tn', NULL, 'Rejeté'),
(24, 'chbikkkkk', '\r\n8745129/\r\n8645312', 'Éducation', 'Moyen', 'swexrctjikopl^mlopiojhygtrd', 50, '', '2025-11-27 23:14:29', 'chekkisyrine@gmail.com', NULL, 'Approuvé'),
(25, 'yaloooo', '7784521\r\n8745128946532', 'Éducation', 'Moyen', '798645312978465312', 50, '', '2025-11-27 23:14:29', 'syrine.chekki@esprit.tn', NULL, 'Approuvé'),
(26, 'enty89451320', '894651320996532.0', 'Environnement', 'Faible', '7/9846513209784653120', 50, '', '2025-11-27 23:14:29', 'syrine.chekki@esprit.tn', NULL, 'En attente'),
(27, 'koutaaaaaaaaaaaaaa', '45128956329+56398652', 'Autre', 'Moyen', '9784653279645329+56320', 50, '', '2025-11-27 23:14:29', 'syrine.chekki@esprit.tn', NULL, 'En attente'),
(28, 'chbi babaaaa', '8465132.9+4653120', 'Environnement', 'Moyen', '79846513279846532653', 50, '', '2025-11-27 23:14:29', 'syrine.chekki@esprit.tn', NULL, 'Approuvé'),
(30, 'erxtcfgbhjknhbgvftcrexxrdcfgvbhjk', '9463298465312.08465312.0', 'Santé', 'Moyen', '8*+9563279846531279465312', 50, '', '2025-11-27 23:14:29', 'syrine.chekki@esprit.tn', NULL, 'Approuvé'),
(31, '7845127986532', '84651320986532.0', 'Santé', 'Moyen', '7946312.079+46312.0653', 50, '', '2025-11-27 23:14:29', 'syrine.chekki@esprit.tn', NULL, 'Approuvé'),
(32, '7845127986532', '84651320986532.0', 'Santé', 'Moyen', '7946312.079+46312.0653', 50, '', '2025-11-27 23:25:10', 'syrine.chekki@esprit.tn', NULL, 'En attente'),
(33, 'salmaaaaaa1', 'chbik1234567892558552', 'Autre', 'Élevé', '798645129645321', 50, '', '2025-11-29 13:55:22', 'syrine.chekki@esprit.tn', NULL, 'Approuvé'),
(40, 'zizouuuuuuuuuuuu', 'khouya 7451485219/84521', 'Autre', 'Élevé', 'tres important dans ma vie', 100, '', '2025-11-30 19:40:06', 'chekkisyrine@gmail.com', NULL, 'Approuvé'),
(41, 'hamzaaaaaa333', '798645218946519784651846512', 'Autre', 'Faible', '8946521864512', 0, '', '2025-11-30 20:18:50', 'syrine.chekki@esprit.tn', NULL, 'Rejeté'),
(42, 'rimmmmm', 'omiiiiiiiiiiiiii', 'Autre', 'Élevé', '9846517986532*/9653298652', 100, '', '2025-11-30 20:24:59', 'rimt2684@gmail.com', NULL, 'Approuvé'),
(43, 'adibbbbbb', 'etduiant en esprit ingenirie', 'Autre', 'Élevé', 'tres tres tres important', 100, '', '2025-12-01 09:44:00', 'adibarbi31@gmail.com', NULL, 'Approuvé'),
(44, 'adibbbbbb', 'etduiant en esprit ingenirie', 'Autre', 'Élevé', 'tres tres tres important', 100, '', '2025-12-01 09:47:02', 'adibarbi31@gmail.com', NULL, 'En attente'),
(45, 'adibbbbbb', 'etduiant en esprit ingenirie', 'Autre', 'Élevé', 'tres tres tres important', 100, '', '2025-12-01 09:47:40', 'adibarbi31@gmail.com', NULL, 'En attente'),
(46, 'adibbbbbb', 'etduiant en esprit ingenirie', 'Autre', 'Élevé', 'tres tres tres important', 100, '', '2025-12-01 09:48:09', 'adibarbi31@gmail.com', NULL, 'En attente'),
(47, 'adibbbbbb', 'etduiant en esprit ingenirie', 'Autre', 'Élevé', 'tres tres tres important', 100, '', '2025-12-01 09:48:40', 'adibarbi31@gmail.com', NULL, 'En attente'),
(48, 'syrinaa', '8865432107984531264532', 'Autre', 'Élevé', '876543217965432', 100, 'WhatsApp Image 2025-12-01 at 6.25.43 PM (2).jpeg', '2025-12-01 18:55:37', 'chekkisyrine@gmail.com', NULL, 'En attente'),
(49, 'jarbou333333', '789465312978465312', 'Autre', 'Faible', '798465312978645386452', 50, '', '2025-12-01 19:02:20', 'syrine.chekki@esprit.tn', NULL, 'En attente'),
(50, 'jarbou333333', '789465312978465312', 'Autre', 'Faible', '798465312978645386452', 50, '', '2025-12-01 19:14:34', 'syrine.chekki@esprit.tn', NULL, 'En attente'),
(51, 'tasnim', '8946512965326532.', 'Éducation', 'Faible', '894651279946532', 50, '', '2025-12-01 20:47:21', 'syrine.chekki@esprit.tn', NULL, 'En attente');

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
-- Index pour les tables déchargées
--

--
-- Index pour la table `categorie`
--
ALTER TABLE `categorie`
  ADD PRIMARY KEY (`id1`);

--
-- Index pour la table `idee`
--
ALTER TABLE `idee`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_idee_categorie` (`id_categorie`);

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
  MODIFY `id1` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT pour la table `idee`
--
ALTER TABLE `idee`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `user_details`
--
ALTER TABLE `user_details`
  MODIFY `detail_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `categorie`
--
ALTER TABLE `categorie`
  ADD CONSTRAINT `fk_categorie_idee_unique` FOREIGN KEY (`id1`) REFERENCES `idee` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `user_details`
--
ALTER TABLE `user_details`
  ADD CONSTRAINT `user_details_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
