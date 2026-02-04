-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mer. 04 fév. 2026 à 15:00
-- Version du serveur : 11.8.3-MariaDB-log
-- Version de PHP : 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `u738064605_adores_cloud`
--

-- --------------------------------------------------------

--
-- Structure de la table `albums`
--

CREATE TABLE `albums` (
  `id` int(11) NOT NULL,
  `titre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `code_annonce` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `image` longblob NOT NULL,
  `type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'image/png',
  `statut` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `annonces`
--

CREATE TABLE `annonces` (
  `code` varchar(100) NOT NULL,
  `titre` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `date` date DEFAULT NULL,
  `heure` time DEFAULT NULL,
  `categorie` varchar(100) DEFAULT NULL,
  `prix` varchar(100) DEFAULT NULL,
  `quantite` varchar(100) DEFAULT NULL,
  `montant` varchar(100) DEFAULT NULL,
  `vues` varchar(100) DEFAULT NULL,
  `telephone` varchar(100) DEFAULT NULL,
  `utilisateur_id` varchar(100) DEFAULT NULL,
  `envoi_json` text DEFAULT NULL,
  `reception_json` text DEFAULT NULL,
  `signal_json` text DEFAULT NULL,
  `photo` longblob DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `articles`
--

CREATE TABLE `articles` (
  `article_id` varchar(100) NOT NULL,
  `titre` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `prix` decimal(10,0) DEFAULT NULL,
  `devise` varchar(100) DEFAULT NULL,
  `statut` enum('Public','Privé') DEFAULT NULL,
  `youtube_url` varchar(255) DEFAULT NULL COMMENT 'URL ou ID de la vidéo YouTube',
  `photo` longblob DEFAULT NULL,
  `type_photo` varchar(100) DEFAULT NULL,
  `utilisateur_id` varchar(100) DEFAULT NULL,
  `etat` varchar(100) DEFAULT 'Actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Tableau pour stocker les articles de vente avec images et vidéos YouTube';

-- --------------------------------------------------------

--
-- Structure de la table `audits`
--

CREATE TABLE `audits` (
  `id_audit` int(11) NOT NULL,
  `utilisateur_id` varchar(100) NOT NULL,
  `action` varchar(255) NOT NULL,
  `module` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `date_action` datetime NOT NULL,
  `etat_audit` varchar(100) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `base_acces`
--

CREATE TABLE `base_acces` (
  `code` varchar(100) NOT NULL,
  `hote` varchar(100) NOT NULL,
  `nom_base` varchar(100) NOT NULL,
  `utilisateur` varchar(100) NOT NULL,
  `mot_passe` varchar(100) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `base_donnees`
--

CREATE TABLE `base_donnees` (
  `code` varchar(100) NOT NULL,
  `nom_table` varchar(100) NOT NULL,
  `donnee_json` longtext NOT NULL,
  `nom_base` varchar(100) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `base_rapports`
--

CREATE TABLE `base_rapports` (
  `id` int(11) NOT NULL,
  `code_base` varchar(100) NOT NULL,
  `hote_base` varchar(100) NOT NULL,
  `nom_base` varchar(100) NOT NULL,
  `utilisateur_base` varchar(100) NOT NULL,
  `mot_passe_base` varchar(100) NOT NULL,
  `taille_base` decimal(12,2) DEFAULT 0.00,
  `moteur_base` varchar(100) DEFAULT 'Inconnu',
  `nombre_tables` int(11) DEFAULT 0,
  `nom_table` varchar(200) NOT NULL,
  `nombre_colonnes` int(11) DEFAULT 0,
  `nom_cleprimaire` varchar(100) DEFAULT 'Aucune',
  `nombre_indexes` int(11) DEFAULT 0,
  `nombre_enregistrements` bigint(20) DEFAULT 0,
  `taille_table` decimal(12,2) DEFAULT 0.00,
  `anomalies` text DEFAULT NULL,
  `nombre_incidents` int(11) DEFAULT 0,
  `message_erreur` text DEFAULT NULL,
  `temps_execution` decimal(10,2) DEFAULT 0.00,
  `horodatage_execution` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `statut` varchar(50) DEFAULT 'NORMAL'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `base_users`
--

CREATE TABLE `base_users` (
  `code` varchar(100) NOT NULL,
  `utilisateur_id` varchar(100) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `caisses`
--

CREATE TABLE `caisses` (
  `numero_caisse` varchar(250) NOT NULL,
  `date_caisse` date DEFAULT NULL,
  `heure_caisse` time DEFAULT NULL,
  `montant_caisse` varchar(250) DEFAULT NULL,
  `frais_caisse` varchar(250) DEFAULT NULL,
  `montant_total` varchar(250) DEFAULT NULL,
  `type_caisse` enum('Achat','Vente') DEFAULT NULL,
  `motif_caisse` varchar(300) DEFAULT NULL,
  `mode_reglement` enum('Espèce','Virement bancaire','Carte bancaire','Wave','Orange money','MTN money','Moov money') DEFAULT NULL,
  `numero_reglement` varchar(250) DEFAULT NULL,
  `reference_reglement` varchar(200) DEFAULT NULL,
  `utilisateur_id` varchar(100) DEFAULT NULL,
  `etat_caisse` enum('Succes','Echec','En attente') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `cartes`
--

CREATE TABLE `cartes` (
  `numero_carte` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nom_prenom` varchar(250) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `date_naissance` date NOT NULL,
  `lieu_naissance` varchar(100) NOT NULL,
  `sexe` varchar(100) NOT NULL,
  `profession` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `telephone` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `email` varchar(100) NOT NULL,
  `distributeur` varchar(250) NOT NULL,
  `code_societe` varchar(250) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `utilisateur_id` varchar(250) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `etat_carte` varchar(250) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `commandes`
--

CREATE TABLE `commandes` (
  `numero_commande` varchar(100) NOT NULL,
  `article_id` varchar(100) DEFAULT NULL,
  `date_commande` date DEFAULT NULL,
  `heure_commande` time DEFAULT NULL,
  `prix_vente` varchar(100) DEFAULT NULL,
  `prix_commande` varchar(100) DEFAULT NULL,
  `quantite_commande` varchar(100) DEFAULT NULL,
  `montant_commande` varchar(100) DEFAULT NULL,
  `note_commande` varchar(100) DEFAULT NULL,
  `adresse_livraison` varchar(100) DEFAULT NULL,
  `date_livraison` date DEFAULT NULL,
  `delai_validation` date NOT NULL,
  `boutique_id` varchar(100) DEFAULT NULL,
  `utilisateur_id` varchar(100) DEFAULT NULL,
  `commentaires_client` varchar(300) DEFAULT NULL,
  `commentaires_vendeur` varchar(300) DEFAULT NULL,
  `commentaires_entreprise` varchar(300) DEFAULT NULL,
  `etat_commande` varchar(100) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `contacts`
--

CREATE TABLE `contacts` (
  `code_contact` varchar(50) NOT NULL,
  `nom_prenom_contact` varchar(255) NOT NULL,
  `telephone_contact` varchar(100) NOT NULL,
  `proprietaire` varchar(300) DEFAULT NULL,
  `etat_contact` varchar(100) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `ecritures_comptables`
--

CREATE TABLE `ecritures_comptables` (
  `id_ecriture` int(11) NOT NULL,
  `numero_ecriture` varchar(100) NOT NULL,
  `numero_facture` varchar(100) DEFAULT NULL,
  `date_ecriture` date NOT NULL,
  `libelle_ecriture` varchar(255) NOT NULL,
  `debit` decimal(15,2) DEFAULT 0.00,
  `credit` decimal(15,2) DEFAULT 0.00,
  `compte_general` varchar(100) NOT NULL,
  `compte_tiers` varchar(100) DEFAULT NULL,
  `commentaires` varchar(1000) DEFAULT NULL,
  `statut_ecriture` varchar(20) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `geolocalisation`
--

CREATE TABLE `geolocalisation` (
  `id_geoip` varchar(100) NOT NULL,
  `utilisateur_id` varchar(100) NOT NULL,
  `longitude` varchar(100) NOT NULL,
  `latitude` varchar(100) NOT NULL,
  `ip` varchar(200) NOT NULL,
  `pays` varchar(200) NOT NULL,
  `ville` varchar(200) NOT NULL,
  `adresse` varchar(300) DEFAULT NULL,
  `couleur` varchar(100) NOT NULL,
  `date` date NOT NULL,
  `heure` time NOT NULL,
  `observation` varchar(1000) NOT NULL,
  `etat_geoip` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `informations`
--

CREATE TABLE `informations` (
  `id` int(11) NOT NULL,
  `question` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reponse` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `video` varchar(200) DEFAULT NULL,
  `etat` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `licences`
--

CREATE TABLE `licences` (
  `code_licence` varchar(100) NOT NULL,
  `formule` varchar(100) DEFAULT NULL,
  `prix_licence` varchar(100) DEFAULT NULL,
  `date_preavis` date DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `duree` varchar(100) DEFAULT NULL,
  `utilisateur_id` varchar(100) DEFAULT NULL,
  `etat_licence` varchar(100) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `plan_comptable`
--

CREATE TABLE `plan_comptable` (
  `id` int(11) NOT NULL,
  `classe` varchar(100) NOT NULL,
  `code` varchar(10) NOT NULL,
  `libelle` varchar(255) NOT NULL,
  `statut` varchar(100) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `registres`
--

CREATE TABLE `registres` (
  `code` varchar(50) NOT NULL,
  `matricule` varchar(150) NOT NULL,
  `titre` varchar(150) NOT NULL,
  `diplome` varchar(100) NOT NULL,
  `categorie` enum('Stage','Formation') NOT NULL,
  `niveau` enum('Débutant','Intermédiaire','Expert') NOT NULL,
  `annee` varchar(50) DEFAULT NULL,
  `qrcode` varchar(300) NOT NULL,
  `observation` varchar(350) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `signature` varchar(100) NOT NULL,
  `organisme` varchar(150) DEFAULT NULL,
  `utilisateur_id` varchar(150) NOT NULL,
  `etat` enum('Actif','Inactif','En cours') DEFAULT 'Actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `societes`
--

CREATE TABLE `societes` (
  `code_societe` varchar(100) NOT NULL,
  `nom_societe` varchar(100) DEFAULT NULL,
  `sigle_societe` varchar(100) DEFAULT NULL,
  `type_societe` enum('Ecole','Entreprise','Association','ONG','Autres') DEFAULT NULL,
  `telephone_societe` varchar(100) DEFAULT NULL,
  `email_societe` varchar(100) DEFAULT NULL,
  `pays_societe` varchar(100) DEFAULT NULL,
  `ville_societe` varchar(100) DEFAULT NULL,
  `adresse_societe` varchar(100) DEFAULT NULL,
  `coordonnee_gps` varchar(100) DEFAULT NULL,
  `logo_societe` longblob DEFAULT NULL,
  `type_logo` varchar(100) DEFAULT NULL,
  `utilisateur_id` varchar(100) NOT NULL,
  `etat_societe` enum('Actif','Inactif') DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `transactions`
--

CREATE TABLE `transactions` (
  `numero_transaction` varchar(250) NOT NULL,
  `date_transaction` date DEFAULT NULL,
  `heure_transaction` time DEFAULT NULL,
  `montant_transaction` varchar(250) DEFAULT NULL,
  `frais_transaction` varchar(250) DEFAULT NULL,
  `montant_total` varchar(250) DEFAULT NULL,
  `type_transaction` enum('Rechargement','Paiement','Dépôt','Retrait') DEFAULT NULL,
  `motif_transaction` varchar(300) DEFAULT NULL,
  `mode_reglement` enum('Espèce','Virement bancaire','Carte bancaire','Wave','Orange money','MTN money','Moov money') DEFAULT NULL,
  `numero_reglement` varchar(250) DEFAULT NULL,
  `reference_reglement` varchar(200) DEFAULT NULL,
  `utilisateur_id` varchar(100) DEFAULT NULL,
  `commande_id` varchar(100) DEFAULT NULL,
  `etat_transaction` enum('Succes','Echec','En attente') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `user_tokens`
--

CREATE TABLE `user_tokens` (
  `id` int(11) NOT NULL,
  `utilisateur_id` varchar(100) NOT NULL,
  `push_token` varchar(200) NOT NULL,
  `device` text NOT NULL,
  `date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `utilisateur_id` varchar(100) NOT NULL,
  `matricule` varchar(200) DEFAULT NULL,
  `nom_prenom` varchar(200) DEFAULT NULL,
  `login` varchar(200) DEFAULT NULL,
  `mdp` varchar(200) DEFAULT NULL,
  `telephone` varchar(250) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `solde` varchar(250) DEFAULT NULL,
  `role` varchar(200) DEFAULT NULL,
  `date_saisie` date DEFAULT NULL,
  `photo` longblob DEFAULT NULL,
  `type` varchar(200) DEFAULT NULL,
  `etat` varchar(250) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `versets`
--

CREATE TABLE `versets` (
  `id` int(11) NOT NULL,
  `reference` varchar(100) NOT NULL,
  `texte` varchar(500) NOT NULL,
  `etat` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `visiteurs`
--

CREATE TABLE `visiteurs` (
  `id` int(11) NOT NULL,
  `date_connexion` date DEFAULT NULL,
  `heure_connexion` time DEFAULT NULL,
  `date_deconnexion` date DEFAULT NULL,
  `heure_deconnexion` time DEFAULT NULL,
  `duree_date` varchar(250) DEFAULT NULL,
  `duree_heure` varchar(250) DEFAULT NULL,
  `reference` varchar(250) DEFAULT NULL,
  `etat_connexion` varchar(250) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `albums`
--
ALTER TABLE `albums`
  ADD PRIMARY KEY (`id`),
  ADD KEY `code_annonce` (`code_annonce`);

--
-- Index pour la table `annonces`
--
ALTER TABLE `annonces`
  ADD PRIMARY KEY (`code`);

--
-- Index pour la table `articles`
--
ALTER TABLE `articles`
  ADD PRIMARY KEY (`article_id`),
  ADD KEY `utilisateur_id` (`utilisateur_id`);

--
-- Index pour la table `audits`
--
ALTER TABLE `audits`
  ADD PRIMARY KEY (`id_audit`),
  ADD KEY `id_utilisateur` (`utilisateur_id`);

--
-- Index pour la table `base_acces`
--
ALTER TABLE `base_acces`
  ADD PRIMARY KEY (`code`);

--
-- Index pour la table `base_donnees`
--
ALTER TABLE `base_donnees`
  ADD PRIMARY KEY (`code`);

--
-- Index pour la table `base_rapports`
--
ALTER TABLE `base_rapports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_table_per_base` (`code_base`,`nom_table`),
  ADD KEY `idx_code` (`code_base`),
  ADD KEY `idx_date` (`horodatage_execution`),
  ADD KEY `idx_statut` (`statut`);

--
-- Index pour la table `base_users`
--
ALTER TABLE `base_users`
  ADD PRIMARY KEY (`code`,`utilisateur_id`);

--
-- Index pour la table `caisses`
--
ALTER TABLE `caisses`
  ADD PRIMARY KEY (`numero_caisse`);

--
-- Index pour la table `cartes`
--
ALTER TABLE `cartes`
  ADD PRIMARY KEY (`numero_carte`);

--
-- Index pour la table `commandes`
--
ALTER TABLE `commandes`
  ADD PRIMARY KEY (`numero_commande`);

--
-- Index pour la table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`code_contact`);

--
-- Index pour la table `ecritures_comptables`
--
ALTER TABLE `ecritures_comptables`
  ADD PRIMARY KEY (`id_ecriture`);

--
-- Index pour la table `geolocalisation`
--
ALTER TABLE `geolocalisation`
  ADD PRIMARY KEY (`id_geoip`);

--
-- Index pour la table `informations`
--
ALTER TABLE `informations`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `licences`
--
ALTER TABLE `licences`
  ADD PRIMARY KEY (`code_licence`);

--
-- Index pour la table `plan_comptable`
--
ALTER TABLE `plan_comptable`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_code` (`code`);

--
-- Index pour la table `registres`
--
ALTER TABLE `registres`
  ADD PRIMARY KEY (`code`);

--
-- Index pour la table `societes`
--
ALTER TABLE `societes`
  ADD PRIMARY KEY (`code_societe`);

--
-- Index pour la table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`numero_transaction`);

--
-- Index pour la table `user_tokens`
--
ALTER TABLE `user_tokens`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`utilisateur_id`),
  ADD UNIQUE KEY `matricule` (`matricule`),
  ADD UNIQUE KEY `login` (`login`);

--
-- Index pour la table `versets`
--
ALTER TABLE `versets`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `visiteurs`
--
ALTER TABLE `visiteurs`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `albums`
--
ALTER TABLE `albums`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `audits`
--
ALTER TABLE `audits`
  MODIFY `id_audit` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `base_rapports`
--
ALTER TABLE `base_rapports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `ecritures_comptables`
--
ALTER TABLE `ecritures_comptables`
  MODIFY `id_ecriture` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `informations`
--
ALTER TABLE `informations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `plan_comptable`
--
ALTER TABLE `plan_comptable`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `user_tokens`
--
ALTER TABLE `user_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `versets`
--
ALTER TABLE `versets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `visiteurs`
--
ALTER TABLE `visiteurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `articles`
--
ALTER TABLE `articles`
  ADD CONSTRAINT `articles_ibfk_1` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`utilisateur_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
