--
-- Structure de la table `base_acces`
--

DROP TABLE IF EXISTS `base_acces`;
CREATE TABLE IF NOT EXISTS `base_acces` (
  `code` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `hote` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nom_base` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `utilisateur` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `mot_passe` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`code`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `base_donnees`
--

DROP TABLE IF EXISTS `base_donnees`;
CREATE TABLE IF NOT EXISTS `base_donnees` (
  `code` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nom_table` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `donnee_json` text COLLATE utf8mb4_general_ci NOT NULL,
  `nom_base` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`code`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;