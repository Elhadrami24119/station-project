-- phpMyAdmin SQL Dump
-- version 5.2.1deb3
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost:3306
-- Généré le : jeu. 05 mars 2026 à 01:35
-- Version du serveur : 8.0.45-0ubuntu0.24.04.1
-- Version de PHP : 8.3.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `mastation`
--

-- --------------------------------------------------------

--
-- Structure de la table `alerte_cuve`
--

CREATE TABLE `alerte_cuve` (
  `id_alerte` int NOT NULL,
  `id_cuve` int NOT NULL,
  `type_alerte` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `niveau_carburant` decimal(10,2) DEFAULT NULL,
  `date_alerte` datetime DEFAULT CURRENT_TIMESTAMP,
  `statut` varchar(20) DEFAULT 'active',
  `resolue_par` int DEFAULT NULL,
  `date_resolution` datetime DEFAULT NULL,
  `niveau_severite` varchar(20) GENERATED ALWAYS AS (`type_alerte`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `alerte_cuve`
--

INSERT INTO `alerte_cuve` (`id_alerte`, `id_cuve`, `type_alerte`, `message`, `niveau_carburant`, `date_alerte`, `statut`, `resolue_par`, `date_resolution`) VALUES
(1, 6, 'critique', 'Niveau critique atteint ! Ravitaillement urgent requis - Stock à 3000L', 3000.00, '2026-01-22 10:00:00', 'active', NULL, NULL),
(2, 2, 'alerte', 'Niveau faible détecté - Stock à 8000L, ravitaillement conseillé', 8000.00, '2026-01-22 08:30:00', 'active', NULL, NULL),
(3, 5, 'alerte', 'Attention : niveau sous le seuil d\'alerte - 6000L restants', 6000.00, '2026-01-21 16:00:00', 'active', NULL, NULL),
(4, 4, 'critique', 'Niveau critique ! Commande urgente nécessaire', 5000.00, '2026-01-20 14:00:00', 'resolue', NULL, NULL),
(5, 1, 'alerte', 'Stock faible - Prévoir ravitaillement prochainement', 9000.00, '2026-01-19 11:00:00', 'resolue', NULL, NULL),
(6, 1, 'alerte', 'Niveau faible détecté, surveiller le stock', 12000.00, '2026-02-26 02:42:27', 'active', NULL, NULL),
(7, 2, 'critique', 'Stock critique, ravitaillement urgent', 2000.00, '2026-02-25 02:42:27', 'active', NULL, NULL),
(8, 3, 'alerte', 'Niveau sous le seuil d\'alerte', 5000.00, '2026-02-24 02:42:27', 'active', NULL, NULL),
(9, 4, 'alerte', 'Surveiller le stock de la cuve', 15000.00, '2026-02-23 02:42:27', 'active', NULL, NULL),
(10, 5, 'critique', 'Ravitaillement immédiat requis', 1800.00, '2026-02-22 02:42:27', 'active', NULL, NULL),
(11, 6, 'alerte', 'Stock faible détecté', 7000.00, '2026-02-21 02:42:27', 'active', NULL, NULL),
(12, 1, 'alerte', 'Niveau en dessous du seuil critique', 9500.00, '2026-02-20 02:42:27', 'active', NULL, NULL),
(13, 2, 'critique', 'Niveau critique Gasoil — commande urgente dans 48h', 3200.00, '2026-03-02 00:00:00', 'active', NULL, NULL),
(14, 5, 'alerte', 'GPL sous seuil alerte — prévoir ravitaillement', 4100.00, '2026-03-04 00:00:00', 'active', NULL, NULL),
(15, 3, 'alerte', 'Stock Super98 faible — ravitaillement conseillé', 5500.00, '2026-03-06 00:00:00', 'active', NULL, NULL),
(16, 6, 'critique', 'Cuve Test niveau très bas — action immédiate', 2600.00, '2026-03-08 00:00:00', 'active', NULL, NULL),
(17, 1, 'alerte', 'Super1 : prévoir ravitaillement sous 5 jours', 9200.00, '2026-03-11 00:00:00', 'active', NULL, NULL),
(18, 4, 'alerte', 'Gasoil2 sous seuil — commander bientôt', 7800.00, '2026-03-16 00:00:00', 'active', NULL, NULL),
(19, 2, 'critique', 'Deuxième alerte critique Gasoil ce mois', 3000.00, '2026-03-22 00:00:00', 'active', NULL, NULL),
(20, 5, 'alerte', 'GPL faible à nouveau — vérifier consommation', 3800.00, '2026-03-27 00:00:00', 'active', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `avis`
--

CREATE TABLE `avis` (
  `id_avis` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `id_station` int DEFAULT NULL,
  `commentaire` text,
  `note` int DEFAULT NULL,
  `date_avis` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `avis`
--

INSERT INTO `avis` (`id_avis`, `id_user`, `id_station`, `commentaire`, `note`, `date_avis`) VALUES
(1, 1, 1, 'Excellent service, personnel très accueillant. Station propre et bien entretenue.', 5, '2024-11-15 10:30:00'),
(2, 1, 3, 'Bonne station, prix compétitifs. J\'y vais régulièrement.', 4, '2024-11-20 14:20:00'),
(3, 1, 5, 'Service rapide, mais la station pourrait être plus propre.', 3, '2024-11-25 09:15:00'),
(4, 2, 1, 'Très satisfaite ! Personnel professionnel et rapide.', 5, '2024-11-16 11:45:00'),
(5, 2, 2, 'Bonne expérience, je recommande cette station.', 4, '2024-11-22 16:30:00'),
(6, 2, 4, 'Service correct mais un peu d\'attente aux heures de pointe.', 3, '2024-11-26 18:00:00'),
(7, 3, 3, 'Station moderne et bien équipée. Très bon accueil.', 5, '2024-11-17 08:30:00'),
(8, 3, 5, 'Rien à redire, service impeccable.', 5, '2024-11-23 12:15:00'),
(9, 3, 6, 'Bon service mais prix un peu élevés.', 4, '2024-11-27 10:45:00'),
(10, 4, 2, 'Excellente station, je la recommande vivement !', 5, '2024-11-18 15:20:00'),
(11, 4, 4, 'Toujours un plaisir de venir ici. Personnel souriant.', 5, '2024-11-24 13:30:00'),
(12, 4, 7, 'Bonne station dans l\'ensemble.', 4, '2024-11-28 17:00:00'),
(13, 1, 8, 'Service rapide et efficace.', 4, '2024-11-19 09:00:00'),
(14, 2, 9, 'Très bonne station, prix corrects.', 5, '2024-11-21 11:00:00'),
(16, 4, 1, 'Ma station préférée à Nouakchott !', 5, '2024-11-26 16:00:00'),
(17, 1, 6, 'Bon rapport qualité-prix.', 4, '2024-11-27 10:00:00'),
(18, 2, 7, 'Service impeccable, je recommande.', 5, '2024-11-28 12:00:00'),
(20, 20, 10, 'Très bien merci pour votre service', 5, '2025-12-29 20:23:19'),
(21, 20, 7, 'Votre service est impeccable, merci beaucoup', 5, '2025-12-29 20:56:45'),
(22, 20, 3, 'Vous trouverez très bonne', 5, '2025-12-29 21:01:11'),
(23, 1, 1, 'Service correct, merci !', 4, '2026-02-26 02:42:39'),
(24, 2, 2, 'Très bon accueil.', 5, '2026-02-25 02:42:39'),
(25, 3, 3, 'Station propre et rapide.', 5, '2026-02-24 02:42:39'),
(26, 4, 4, 'Prix compétitifs.', 4, '2026-02-23 02:42:39'),
(33, 9, 1, 'Service impeccable ce matin, pompiste efficace et souriant !', 5, '2026-03-01 09:00:00'),
(28, 2, 1, 'Personnel sympathique.', 5, '2026-02-21 02:42:39'),
(29, 3, 2, 'Très satisfait de la station.', 5, '2026-02-20 02:42:39'),
(30, 8, 1, 'Le beste jefnipe', 5, '2026-02-27 15:52:03'),
(34, 7, 3, 'Bonne expérience, un peu d\'attente mais tout s\'est bien passé.', 4, '2026-03-02 11:00:00'),
(35, 6, 5, 'Station propre, prix corrects pour le quartier.', 4, '2026-03-04 10:00:00'),
(36, 8, 1, 'Excellent ! Personnel professionnel, je reviendrai.', 5, '2026-03-05 14:00:00'),
(37, 9, 6, 'Service correct mais files d\'attente longues à midi.', 3, '2026-03-07 12:00:00'),
(38, 2, 1, 'Ma station préférée — toujours nickel.', 5, '2026-03-09 10:00:00'),
(39, 7, 3, 'Très satisfait, tarif GPL compétitif.', 5, '2026-03-11 09:00:00'),
(40, 6, 5, 'Bien mais les sanitaires méritent un nettoyage.', 3, '2026-03-13 11:00:00'),
(41, 8, 1, 'Personnel aimable, réponse rapide aux questions.', 5, '2026-03-15 10:00:00'),
(42, 9, 3, 'Prix un peu hauts mais qualité au rendez-vous.', 4, '2026-03-17 14:00:00'),
(43, 7, 6, 'Rien à redire, tout fonctionnait parfaitement.', 5, '2026-03-19 09:00:00'),
(44, 6, 1, 'Temps d\'attente raisonnable, service sympa.', 4, '2026-03-21 11:00:00'),
(45, 9, 5, 'Station bien équipée, je recommande.', 4, '2026-03-23 10:00:00'),
(46, 8, 3, 'Très bon accueil, espace propre et moderne.', 5, '2026-03-25 14:00:00'),
(47, 2, 1, 'Excellent service du début à la fin du mois !', 5, '2026-03-28 10:00:00'),
(48, 7, 6, 'Bonne station, proche de mon travail et rapide.', 4, '2026-03-30 11:00:00');

-- --------------------------------------------------------

--
-- Structure de la table `carburant`
--

CREATE TABLE `carburant` (
  `id_carburant` int NOT NULL,
  `nom_carburant` varchar(100) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `carburant`
--

INSERT INTO `carburant` (`id_carburant`, `nom_carburant`) VALUES
(1, 'Essence Super'),
(2, 'Essence Sans Plomb'),
(3, 'Gasoil'),
(4, 'GPL'),
(6, 'Super Sans Plomb 95'),
(7, 'Gasoil'),
(9, 'GPL');

-- --------------------------------------------------------

--
-- Structure de la table `cuve`
--

CREATE TABLE `cuve` (
  `id_cuve` int NOT NULL,
  `id_station` int NOT NULL,
  `id_carburant` int NOT NULL,
  `nom_cuve` varchar(100) NOT NULL,
  `capacite_max` decimal(10,2) NOT NULL,
  `niveau_actuel` decimal(10,2) DEFAULT '0.00',
  `seuil_critique` decimal(10,2) DEFAULT '1000.00',
  `seuil_alerte` decimal(10,2) DEFAULT '2000.00',
  `statut` varchar(20) DEFAULT 'active',
  `niveau_critique` decimal(10,2) GENERATED ALWAYS AS (`seuil_critique`) STORED,
  `niveau_alerte` decimal(10,2) GENERATED ALWAYS AS (`seuil_alerte`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `cuve`
--

INSERT INTO `cuve` (`id_cuve`, `id_station`, `id_carburant`, `nom_cuve`, `capacite_max`, `niveau_actuel`, `seuil_critique`, `seuil_alerte`, `statut`) VALUES
(1, 1, 1, 'Cuve Super 1', 50000.00, 35000.00, 5000.00, 10000.00, 'active'),
(2, 1, 2, 'Cuve Gasoil 1', 80000.00, 8000.00, 8000.00, 15000.00, 'active'),
(3, 1, 3, 'Cuve Super 98', 30000.00, 28000.00, 3000.00, 6000.00, 'active'),
(4, 1, 2, 'Cuve Gasoil 2', 60000.00, 55000.00, 6000.00, 12000.00, 'active'),
(5, 1, 4, 'Cuve GPL', 20000.00, 6000.00, 2000.00, 4000.00, 'active');

-- --------------------------------------------------------

--
-- Structure de la table `employe`
--

CREATE TABLE `employe` (
  `id_employe` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `id_station` int DEFAULT NULL,
  `poste` varchar(100) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `employe`
--

INSERT INTO `employe` (`id_employe`, `id_user`, `id_station`, `poste`) VALUES
(3, 7, 2, 'Pompiste'),
(7, 33, 1, 'caissier');

-- --------------------------------------------------------

--
-- Structure de la table `employe_station`
--

CREATE TABLE `employe_station` (
  `id_employe` int NOT NULL,
  `id_station` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `prenom` varchar(100) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `poste` varchar(100) NOT NULL,
  `salaire` decimal(10,2) DEFAULT NULL,
  `date_embauche` date NOT NULL,
  `numero_badge` varchar(50) DEFAULT NULL,
  `statut` varchar(20) DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `employe_station`
--

INSERT INTO `employe_station` (`id_employe`, `id_station`, `id_user`, `prenom`, `nom`, `telephone`, `poste`, `salaire`, `date_embauche`, `numero_badge`, `statut`) VALUES
(1, 1, 7, 'Hamoud', 'Hadrami', '+222 XX XX XX XX', 'Pompiste', 25000.00, '2023-06-15', 'B001', 'actif'),
(2, 1, 8, 'Ali', 'Mohamed', '+222 YY YY YY YY', 'Caissier', 28000.00, '2023-08-01', 'B002', 'actif'),
(3, 1, NULL, 'Fatima', 'Kane', '+222 ZZ ZZ ZZ ZZ', 'Agent Sécurité', 22000.00, '2024-01-10', 'B003', 'actif'),
(4, 1, NULL, 'Mohamed', 'Ould Ahmed', '+222 45 67 89 01', 'Pompiste', 24000.00, '2024-03-01', 'B004', 'actif'),
(5, 1, NULL, 'Aicha', 'Mint Salem', '+222 45 67 89 02', 'Agent Nettoyage', 20000.00, '2024-06-15', 'B005', 'actif');

-- --------------------------------------------------------

--
-- Structure de la table `entreprise`
--

CREATE TABLE `entreprise` (
  `id_entreprise` int NOT NULL,
  `nom_entreprise` varchar(150) NOT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `entreprise`
--

INSERT INTO `entreprise` (`id_entreprise`, `nom_entreprise`, `adresse`, `telephone`, `created_at`) VALUES
(1, 'Total Energies', 'Avenue Kennedy, Nouakchott', '+222 45 25 35 45', '2025-12-18 19:53:57'),
(2, 'derg', 'Rue de l\'Ambassade, Nouakchott', '+222 45 29 18 72', '2025-12-18 19:53:57'),
(3, 'Petrostar', 'Carrefour Capitale, Nouakchott', '+222 46 33 21 00', '2025-12-18 19:53:57'),
(4, 'Shell Mauritanie', 'Route de Rosso, Nouakchott', '+222 45 24 67 89', '2025-12-18 19:53:57');

-- --------------------------------------------------------

--
-- Structure de la table `gerant_station`
--

CREATE TABLE `gerant_station` (
  `id_gerant_station` int NOT NULL,
  `id_user` int NOT NULL,
  `id_station` int NOT NULL,
  `statut` varchar(20) DEFAULT 'actif',
  `date_affectation` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `gerant_station`
--

INSERT INTO `gerant_station` (`id_gerant_station`, `id_user`, `id_station`, `statut`, `date_affectation`) VALUES
(1, 22, 1, 'actif', '2026-01-03 22:51:31');

-- --------------------------------------------------------

--
-- Structure de la table `groupe_manuve`
--

CREATE TABLE `groupe_manuve` (
  `id_groupe` int NOT NULL,
  `nom_groupe` varchar(150) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `groupe_manuve`
--

INSERT INTO `groupe_manuve` (`id_groupe`, `nom_groupe`) VALUES
(1, 'Équipe Matin A'),
(2, 'Équipe Matin B'),
(3, 'Équipe Après-midi B'),
(4, 'Équipe Après-midi B'),
(5, 'Équipe Nuit');

-- --------------------------------------------------------

--
-- Structure de la table `instruction`
--

CREATE TABLE `instruction` (
  `id_instruction` int NOT NULL,
  `titre` varchar(255) NOT NULL,
  `contenu` text NOT NULL,
  `poste` varchar(50) DEFAULT 'tous',
  `fichier_pdf` varchar(255) DEFAULT NULL,
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `instruction`
--

INSERT INTO `instruction` (`id_instruction`, `titre`, `contenu`, `poste`, `fichier_pdf`, `date_creation`) VALUES
(1, 'Procédure d\'ouverture de la station', '1. Arriver 15 minutes avant l\'ouverture\r\n2. Vérifier l\'état général de la station\r\n3. Allumer tous les équipements\r\n4. Vérifier les niveaux des cuves\r\n5. Ouvrir la caisse et vérifier le fond de caisse\r\n6. Mettre en route les pompes\r\n7. Afficher les prix du jour\r\n8. Déverrouiller les accès clients', 'tous', NULL, '2026-01-22 15:37:21'),
(2, 'Procédure de fermeture de la station', '1. Arrêter l\'accès aux pompes\r\n2. Faire le comptage de caisse\r\n3. Remplir le journal de vente\r\n4. Éteindre les équipements\r\n5. Vérifier la fermeture de toutes les portes\r\n6. Activer l\'alarme\r\n7. Faire le tour de sécurité extérieur', 'tous', NULL, '2026-01-22 15:37:21'),
(3, 'Règles de sécurité incendie', 'IMPORTANT - À lire attentivement :\r\n\r\n1. Interdiction formelle de fumer dans la station\r\n2. Couper le moteur avant de faire le plein\r\n3. Ne jamais utiliser de téléphone portable près des pompes\r\n4. Connaître l\'emplacement des extincteurs\r\n5. En cas d\'incendie :\r\n   - Couper l\'alimentation électrique\r\n   - Utiliser l\'extincteur approprié\r\n   - Appeler les pompiers (18)\r\n   - Évacuer la zone\r\n\r\nExtincteurs disponibles :\r\n- 2x extincteurs CO2 (local technique)\r\n- 3x extincteurs poudre (près des pompes)\r\n- 1x extincteur eau (bureau)', 'tous', NULL, '2026-01-22 15:37:21'),
(4, 'Service à la pompe - Procédure standard', '1. Accueillir le client avec le sourire\r\n2. Demander le type de carburant et la quantité\r\n3. Vérifier que le véhicule est bien arrêté\r\n4. Insérer le pistolet dans le réservoir\r\n5. Remplir jusqu\'au montant ou volume demandé\r\n6. Replacer le pistolet sur la pompe\r\n7. Encaisser le paiement\r\n8. Remettre le ticket au client\r\n9. Remercier et souhaiter bonne route', 'pompiste', NULL, '2026-01-22 15:37:21'),
(5, 'Maintenance quotidienne des pompes', 'Chaque matin avant ouverture :\r\n\r\n1. Vérifier visuellement l\'état des pompes\r\n2. Tester chaque pistolet (débit correct)\r\n3. Nettoyer les afficheurs de prix\r\n4. Vérifier les totalisateurs\r\n5. Nettoyer les zones de déversement\r\n6. Signaler toute anomalie au gérant\r\n\r\nEn cas de fuite ou dysfonctionnement :\r\n- Mettre la pompe hors service immédiatement\r\n- Placer un panneau \"Hors service\"\r\n- Alerter le gérant\r\n- Noter l\'incident dans le registre', 'pompiste', NULL, '2026-01-22 15:37:21'),
(6, 'Procédure d\'encaissement', '1. Accueillir le client\r\n2. Saisir les articles ou le montant du carburant\r\n3. Annoncer le total\r\n4. Demander le mode de paiement\r\n5. Pour paiement carte :\r\n   - Insérer/présenter la carte\r\n   - Faire signer si nécessaire\r\n   - Remettre le ticket\r\n6. Pour paiement espèces :\r\n   - Annoncer le montant remis\r\n   - Calculer la monnaie\r\n   - Rendre la monnaie\r\n7. Remettre le ticket de caisse\r\n8. Remercier le client', 'caissier', NULL, '2026-01-22 15:37:22'),
(7, 'Gestion des moyens de paiement', 'ESPÈCES :\r\n- Vérifier les billets (faux billets)\r\n- Ne jamais laisser la caisse ouverte\r\n- Faire le fond de caisse en début de service\r\n\r\nCARTE BANCAIRE :\r\n- Vérifier la signature si montant > 50€\r\n- En cas de refus, proposer autre moyen de paiement\r\n- Conserver les tickets pour comptabilité\r\n\r\nCARTE CARBURANT :\r\n- Vérifier la validité de la carte\r\n- Noter le n° de plaque du véhicule\r\n- Faire signer le ticket\r\n- Classer par société\r\n\r\nCHÈQUE :\r\n- Vérifier identité (CNI obligatoire)\r\n- Noter n° CNI au dos du chèque\r\n- Vérifier date et signature\r\n- Appeler en cas de doute', 'caissier', NULL, '2026-01-22 15:37:22'),
(8, 'Contrôle journalier - Check-list gérant', 'MATIN (8h00) :\r\n☐ Vérifier l\'ouverture de la station\r\n☐ Contrôler le fond de caisse\r\n☐ Vérifier planning des employés\r\n☐ Consulter les alertes des cuves\r\n☐ Tour de la station (propreté, sécurité)\r\n\r\nMILIEU DE JOURNÉE (14h00) :\r\n☐ Vérifier le bon déroulement\r\n☐ Contrôler stock boutique\r\n☐ Répondre aux interventions\r\n\r\nSOIR (19h00) :\r\n☐ Superviser la fermeture\r\n☐ Vérifier les ventes du jour\r\n☐ Contrôler la caisse\r\n☐ Préparer planning du lendemain\r\n☐ Sauvegarder les données', 'gerant', NULL, '2026-01-22 15:37:22'),
(9, 'Gestion des livraisons de carburant', 'AVANT LA LIVRAISON :\r\n1. Vérifier les niveaux actuels des cuves\r\n2. Calculer les besoins\r\n3. Confirmer la commande au fournisseur\r\n4. Prévenir l\'équipe du jour de livraison\r\n\r\nPENDANT LA LIVRAISON :\r\n1. Vérifier l\'identité du livreur\r\n2. Contrôler le bon de livraison\r\n3. Vérifier les quantités livrées\r\n4. Surveiller le remplissage\r\n5. Vérifier absence de fuite\r\n6. Signer le bon après contrôle\r\n\r\nAPRÈS LA LIVRAISON :\r\n1. Enregistrer dans le système\r\n2. Mettre à jour les stocks\r\n3. Archiver le bon de livraison\r\n4. Vérifier les niveaux des cuves', 'gerant', NULL, '2026-01-22 15:37:22');

-- --------------------------------------------------------

--
-- Structure de la table `intervention`
--

CREATE TABLE `intervention` (
  `id_intervention` int NOT NULL,
  `id_station` int NOT NULL,
  `type_intervention` varchar(50) NOT NULL,
  `equipement` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `priorite` varchar(20) DEFAULT 'normale',
  `statut` varchar(20) DEFAULT 'en_attente',
  `date_declaration` datetime DEFAULT CURRENT_TIMESTAMP,
  `date_prevue` datetime DEFAULT NULL,
  `declare_par` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `intervention`
--

INSERT INTO `intervention` (`id_intervention`, `id_station`, `type_intervention`, `equipement`, `description`, `priorite`, `statut`, `date_declaration`, `date_prevue`, `declare_par`) VALUES
(1, 1, 'panne', 'Pompe A1', 'La pompe A1 ne démarre plus. Le voyant rouge est allumé. Impossible de distribuer du carburant. Les clients se plaignent.', 'urgente', 'en_attente', '2026-01-22 09:15:00', '2026-01-22 10:00:00', 33),
(2, 1, 'maintenance', 'Terminal de paiement', 'Le terminal de paiement met beaucoup de temps à répondre. Parfois il se bloque. Nécessite un redémarrage fréquent.', 'haute', 'validee', '2026-01-22 08:30:00', '2026-01-23 14:00:00', 33),
(3, 1, 'reparation', 'Éclairage Zone B', 'Deux néons sont grillés dans la zone B. Manque de luminosité le soir. Danger pour la sécurité.', 'normale', 'en_cours', '2026-01-21 18:00:00', '2026-01-24 10:00:00', 33),
(4, 1, 'controle', 'Extincteurs', 'Date de contrôle annuel des extincteurs approche. Vérifier les dates de péremption. Préparer la liste pour le prestataire.', 'normale', 'validee', '2026-01-20 10:00:00', '2026-01-26 09:00:00', 33),
(5, 1, 'nettoyage', 'Zone de service', 'Grosse tache d\'huile au sol zone pompes. Risque de glissade. Nettoyage en profondeur nécessaire.', 'haute', 'terminee', '2026-01-21 11:00:00', '2026-01-21 14:00:00', 33),
(6, 1, 'panne', 'Imprimante tickets', 'L\'imprimante de tickets ne fonctionne plus. Bourrage papier récurrent. Nécessite réparation ou remplacement.', 'haute', 'en_attente', '2026-01-22 10:45:00', '2026-01-22 15:00:00', 33),
(7, 1, 'maintenance', 'Système de vidéosurveillance', 'Deux caméras ne fonctionnent plus. Écran noir sur les moniteurs 3 et 5. Vérifier les branchements.', 'normale', 'validee', '2026-01-21 16:00:00', '2026-01-25 10:00:00', 33),
(8, 1, 'autre', 'Climatisation bureau', 'La climatisation du bureau ne refroidit plus. Température trop élevée. Inconfortable pour travailler.', 'normale', 'en_attente', '2026-01-22 11:30:00', '2026-01-23 09:00:00', 33),
(9, 1, 'maintenance', 'Cuve Gasoil 1', 'Maintenance préventive trimestrielle de la cuve. Vérification des niveaux. Contrôle de l\'étanchéité. Nettoyage des filtres.', 'haute', 'validee', '2026-01-20 14:00:00', '2026-01-27 08:00:00', 32),
(10, 1, 'controle', 'Système anti-incendie', 'Contrôle réglementaire annuel du système anti-incendie. Test des alarmes. Vérification des sprinklers. Rapport obligatoire.', 'urgente', 'validee', '2026-01-19 09:00:00', '2026-01-30 10:00:00', 32),
(11, 1, 'reparation', 'Portail automatique', 'Le portail automatique se ferme trop rapidement. Risque d\'accident. Ajuster la vitesse de fermeture.', 'haute', 'en_cours', '2026-01-21 13:00:00', '2026-01-23 14:00:00', 32),
(12, 1, 'maintenance', 'Groupe électrogène', 'Test mensuel du groupe électrogène. Vérifier le niveau d\'huile et de carburant. Tester le démarrage automatique.', 'normale', 'terminee', '2026-01-15 10:00:00', '2026-01-15 11:00:00', 32),
(13, 1, 'maintenance', 'Pompe A1', 'Maintenance préventive de la pompe A1', 'normale', 'en_attente', '2026-02-26 02:42:52', '2026-02-28 02:42:52', 7),
(14, 1, 'reparation', 'Éclairage Zone B', 'Changement néon grillé', 'haute', 'en_cours', '2026-02-25 02:42:52', '2026-03-01 02:42:52', 7),
(15, 1, 'nettoyage', 'Zone pompes', 'Nettoyage complet zone pompes', 'normale', 'en_attente', '2026-02-24 02:42:52', '2026-02-25 02:42:52', 7),
(16, 1, 'panne', 'Imprimante tickets', 'Imprimante hors service', 'haute', 'en_attente', '2026-02-23 02:42:52', '2026-02-28 02:42:52', 7),
(17, 1, 'controle', 'Extincteurs', 'Vérification annuelle extincteurs', 'normale', 'validee', '2026-02-22 02:42:52', '2026-02-28 02:42:52', 7),
(18, 1, 'maintenance', 'Cuve GPL', 'Maintenance trimestrielle de la cuve', 'normale', 'validee', '2026-02-21 02:42:52', '2026-03-01 02:42:52', 7),
(19, 1, 'autre', 'Climatisation bureau', 'Problème de climatisation', 'normale', 'en_attente', '2026-02-20 02:42:52', '2026-02-28 02:42:52', 7),
(20, 1, 'maintenance', 'Pompes zone A', 'Maintenance préventive mensuelle des pompes zone A. Vérification débit, joints et capteurs.', 'normale', 'prevu', '2026-02-28 00:00:00', '2026-03-02 00:00:00', 33),
(21, 1, 'panne', 'Compresseur air', 'Compresseur zone B ne démarre plus. Clients impossibles de gonfler pneus. Intervention urgente.', 'urgente', 'en_attente', '2026-02-28 00:00:00', '2026-03-01 00:00:00', 33),
(22, 3, 'maintenance', 'Terminal paiement 2', 'Terminal lent et buggué. Redémarrage fréquent nécessaire. Remplacement conseillé.', 'haute', 'validee', '2026-03-01 00:00:00', '2026-03-03 00:00:00', 33),
(23, 1, 'nettoyage', 'Zone pompes', 'Traces d\'huile importantes au sol. Risque glissade clients. Nettoyage industriel requis.', 'haute', 'en_cours', '2026-03-02 00:00:00', '2026-03-02 00:00:00', 33),
(24, 1, 'controle', 'Extincteurs zone C', 'Contrôle annuel extincteurs zone C. Vérifier dates péremption et pression.', 'normale', 'prevu', '2026-03-03 00:00:00', '2026-03-07 00:00:00', 33),
(25, 5, 'reparation', 'Éclairage parking', 'Trois spots parking grillés. Mauvaise visibilité la nuit. Danger sécurité.', 'haute', 'prevu', '2026-03-04 00:00:00', '2026-03-06 00:00:00', 33),
(26, 1, 'maintenance', 'Cuves 1 et 2', 'Inspection annuelle cuves. Vérification étanchéité, jauges et raccords.', 'normale', 'prevu', '2026-03-05 00:00:00', '2026-03-10 00:00:00', 33),
(27, 3, 'panne', 'Pompe B2', 'Pompe B2 débit insuffisant. Clients mécontents. Vérification pompe et filtre.', 'urgente', 'en_attente', '2026-03-07 00:00:00', '2026-03-08 00:00:00', 33),
(28, 1, 'controle', 'Système anti-incendie', 'Vérification semestrielle système anti-incendie. Sprinklers, détecteurs, alarmes.', 'normale', 'prevu', '2026-03-10 00:00:00', '2026-03-14 00:00:00', 33),
(29, 1, 'maintenance', 'Generateur secours', 'Test mensuel générateur secours. Vérification autonomie et démarrage automatique.', 'normale', 'prevu', '2026-03-14 00:00:00', '2026-03-15 00:00:00', 33),
(30, 5, 'nettoyage', 'Sanitaires clients', 'Nettoyage approfondi sanitaires. État dégradé signalé par plusieurs clients.', 'haute', 'prevu', '2026-03-16 00:00:00', '2026-03-17 00:00:00', 33),
(31, 1, 'reparation', 'Pompe C1 — fuite', 'Fuite détectée pompe C1. Risque contamination sol. Intervention immédiate après livraison.', 'urgente', 'prevu', '2026-03-20 00:00:00', '2026-03-21 00:00:00', 33);

-- --------------------------------------------------------

--
-- Structure de la table `mouvement_carburant`
--

CREATE TABLE `mouvement_carburant` (
  `id_mouvement` int NOT NULL,
  `id_cuve` int NOT NULL,
  `type_mouvement` varchar(20) NOT NULL,
  `quantite` decimal(10,2) NOT NULL,
  `date_mouvement` datetime DEFAULT CURRENT_TIMESTAMP,
  `motif` varchar(255) DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `effectue_par` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `mouvement_carburant`
--

INSERT INTO `mouvement_carburant` (`id_mouvement`, `id_cuve`, `type_mouvement`, `quantite`, `date_mouvement`, `motif`, `reference`, `effectue_par`) VALUES
(1, 1, 'entree', 15000.00, '2026-01-20 08:00:00', 'Livraison Total Energies', 'LIV-2026-001', 32),
(2, 2, 'sortie', 5000.00, '2026-01-22 10:00:00', 'Ventes journée du 22/01', 'VENTE-220126', NULL),
(3, 3, 'entree', 8000.00, '2026-01-21 14:00:00', 'Livraison urgente', 'LIV-2026-002', 32),
(4, 5, 'sortie', 3000.00, '2026-01-21 18:00:00', 'Ventes GPL', 'VENTE-210126', NULL),
(5, 6, 'sortie', 7000.00, '2026-01-22 09:00:00', 'Ventes Super Test', 'VENTE-220126-2', NULL),
(6, 1, 'sortie', 12000.00, '2026-01-21 20:00:00', 'Ventes journée', 'VENTE-210126-2', NULL),
(7, 1, 'entree', 5000.00, '2026-02-26 02:43:06', 'Livraison quotidienne', 'LIV-2026-003', 32),
(8, 2, 'sortie', 4000.00, '2026-02-25 02:43:06', 'Vente carburant', 'VENTE-220226', NULL),
(9, 3, 'entree', 3000.00, '2026-02-24 02:43:06', 'Livraison urgente', 'LIV-2026-004', 32),
(10, 4, 'sortie', 3500.00, '2026-02-23 02:43:06', 'Vente carburant', 'VENTE-230126', NULL),
(11, 5, 'entree', 2000.00, '2026-02-22 02:43:06', 'Ravitaillement cuve', 'LIV-2026-005', 32),
(12, 6, 'sortie', 2500.00, '2026-02-21 02:43:06', 'Vente carburant', 'VENTE-240126', NULL),
(13, 1, 'entree', 1000.00, '2026-02-20 02:43:06', 'Livraison spéciale', 'LIV-2026-006', 32),
(14, 1, 'entree', 20000.00, '2026-03-01 06:00:00', 'Livraison hebdomadaire', 'LIV-001', 32),
(15, 2, 'entree', 25000.00, '2026-03-01 07:00:00', 'Livraison hebdomadaire', 'LIV-002', 32),
(16, 3, 'entree', 10000.00, '2026-03-02 06:00:00', 'Réapprovisionnement urgent', 'LIV-003', 32),
(17, 1, 'sortie', 8000.00, '2026-03-02 20:00:00', 'Consommation journalière J2', 'CONS-J2-1', NULL),
(18, 2, 'sortie', 12000.00, '2026-03-02 20:00:00', 'Consommation journalière J2', 'CONS-J2-2', NULL),
(19, 4, 'entree', 18000.00, '2026-03-03 06:00:00', 'Livraison Gasoil', 'LIV-004', 32),
(20, 5, 'entree', 8000.00, '2026-03-04 06:00:00', 'Réapprovisionnement GPL', 'LIV-005', 32),
(21, 3, 'sortie', 6000.00, '2026-03-04 20:00:00', 'Consommation J4', 'CONS-J4', NULL),
(22, 6, 'entree', 12000.00, '2026-03-05 06:00:00', 'Livraison Cuve Test', 'LIV-006', 32),
(23, 1, 'sortie', 10000.00, '2026-03-05 20:00:00', 'Consommation J5', 'CONS-J5', NULL),
(24, 2, 'entree', 30000.00, '2026-03-07 06:00:00', 'Grand ravitaillement S1', 'LIV-007', 32),
(25, 4, 'sortie', 9000.00, '2026-03-07 20:00:00', 'Consommation Gasoil S1', 'CONS-S1-G', NULL),
(26, 5, 'sortie', 3000.00, '2026-03-08 20:00:00', 'Consommation GPL S1', 'CONS-S1-GPL', NULL),
(27, 1, 'entree', 15000.00, '2026-03-10 06:00:00', 'Livraison mi-mois', 'LIV-008', 32),
(28, 3, 'entree', 12000.00, '2026-03-10 07:00:00', 'Réapprovisionnement mi-mois', 'LIV-009', 32),
(29, 2, 'sortie', 15000.00, '2026-03-10 20:00:00', 'Consommation S2', 'CONS-S2-G', NULL),
(30, 1, 'sortie', 12000.00, '2026-03-12 20:00:00', 'Consommation S2-fin', 'CONS-S2-S', NULL),
(31, 4, 'entree', 20000.00, '2026-03-14 06:00:00', 'Livraison bi-mensuelle', 'LIV-010', 32),
(32, 6, 'sortie', 5000.00, '2026-03-14 20:00:00', 'Consommation Cuve Test', 'CONS-CT', NULL),
(33, 1, 'entree', 25000.00, '2026-03-15 06:00:00', 'Grand ravitaillement S3', 'LIV-011', 32),
(34, 2, 'entree', 30000.00, '2026-03-15 07:00:00', 'Grand ravitaillement Gasoil', 'LIV-012', 32),
(35, 5, 'entree', 10000.00, '2026-03-16 06:00:00', 'Réappro GPL S3', 'LIV-013', 32),
(36, 3, 'sortie', 8000.00, '2026-03-17 20:00:00', 'Consommation S3', 'CONS-S3', NULL),
(37, 4, 'sortie', 11000.00, '2026-03-18 20:00:00', 'Consommation Gasoil S3', 'CONS-S3-G', NULL),
(38, 1, 'sortie', 14000.00, '2026-03-19 20:00:00', 'Consommation S4 début', 'CONS-S4-S', NULL),
(39, 2, 'entree', 20000.00, '2026-03-21 06:00:00', 'Livraison S4', 'LIV-014', 32),
(40, 6, 'entree', 15000.00, '2026-03-22 06:00:00', 'Réappro Cuve Test S4', 'LIV-015', 32),
(41, 3, 'entree', 18000.00, '2026-03-23 06:00:00', 'Livraison fin S4', 'LIV-016', 32),
(42, 1, 'sortie', 16000.00, '2026-03-24 20:00:00', 'Consommation S4 fin', 'CONS-S4-fin', NULL),
(43, 4, 'entree', 22000.00, '2026-03-26 06:00:00', 'Grand ravitaillement fin mois', 'LIV-017', 32),
(44, 1, 'entree', 20000.00, '2026-03-28 06:00:00', 'Ravitaillement fin de mois', 'LIV-018', 32),
(45, 2, 'entree', 25000.00, '2026-03-29 06:00:00', 'Dernière livraison mois', 'LIV-019', 32),
(46, 5, 'entree', 8000.00, '2026-03-30 06:00:00', 'Réappro GPL fin mois', 'LIV-020', 32);

-- --------------------------------------------------------

--
-- Structure de la table `notification`
--

CREATE TABLE `notification` (
  `id_notification` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `type` varchar(20) DEFAULT NULL,
  `titre` varchar(255) DEFAULT NULL,
  `message` text,
  `date_creation` datetime DEFAULT NULL,
  `lu` tinyint(1) DEFAULT '0',
  `lien` varchar(255) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `notification`
--

INSERT INTO `notification` (`id_notification`, `id_user`, `type`, `titre`, `message`, `date_creation`, `lu`, `lien`) VALUES
(1, 2, 'info', 'Nouvelle vente enregistrée', 'Vente de 42L d\'Essence Super — Total Ksar', '2026-02-28 07:00:00', 0, '?page=ventes'),
(2, 2, 'alerte', 'Niveau cuve critique', 'Cuve Gasoil 1 (cuve #2) approche niveau critique — 3200L restants', '2026-02-28 08:00:00', 0, '?page=tanks'),
(3, 2, 'info', 'Livraison programmée J+1', 'Livraison 20 000L Essence Super prévue demain 6h', '2026-02-28 09:00:00', 0, '?page=tanks'),
(4, 2, 'alerte', 'Intervention urgente', 'Compresseur zone B en panne — intervention J+1', '2026-02-28 10:00:00', 0, '?page=interventions'),
(5, 32, 'info', 'Planning mis à jour', 'Votre planning de la semaine est disponible', '2026-02-28 08:00:00', 0, '?page=planning'),
(6, 33, 'info', 'Nouvelle vente', 'Vente enregistrée par votre équipe ce matin', '2026-02-28 09:00:00', 0, '?page=ventes'),
(7, 2, 'info', 'Rapport hebdomadaire', 'CA semaine en hausse de 8% vs semaine précédente', '2026-03-07 08:00:00', 0, '?page=statistiques'),
(8, 2, 'alerte', 'Seuil alerte GPL dépassé', 'Cuve GPL niveau 4100L — commander sous 4 jours', '2026-03-04 08:00:00', 0, '?page=tanks'),
(9, 2, 'info', 'Nouvel avis client', 'Note 5/5 reçue — Total Ksar', '2026-03-01 14:00:00', 0, '?page=avis'),
(10, 2, 'info', 'Mi-mois : bilan intermédiaire', 'Ventes mi-mois conformes aux prévisions. CA +5%.', '2026-03-15 08:00:00', 0, '?page=statistiques'),
(11, 2, 'alerte', 'Intervention requise Pompe B2', 'Pompe B2 station Oilibya : débit insuffisant', '2026-03-07 08:00:00', 0, '?page=interventions'),
(12, 2, 'info', 'Livraison grand ravitaillement', 'Grand ravitaillement J+15 confirmé — 50 000L', '2026-03-14 08:00:00', 0, '?page=tanks'),
(13, 2, 'info', 'Fin de mois approche', 'Clôture mensuelle dans 5 jours — préparer les rapports', '2026-03-25 08:00:00', 0, '?page=statistiques'),
(14, 2, 'alerte', 'Deuxième alerte Gasoil', 'Gasoil niveau critique pour la 2ème fois ce mois', '2026-03-22 08:00:00', 0, '?page=tanks'),
(15, 2, 'info', 'Bilan mensuel disponible', 'Rapport mensuel complet disponible. CA total excellent.', '2026-03-30 08:00:00', 0, '?page=statistiques');

-- --------------------------------------------------------

--
-- Structure de la table `paiement`
--

CREATE TABLE `paiement` (
  `id_paiement` int NOT NULL,
  `id_vente` int DEFAULT NULL,
  `mode_paiement` enum('espece','carte','virement') DEFAULT NULL,
  `montant` decimal(10,2) DEFAULT NULL,
  `date_paiement` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `paiement`
--

INSERT INTO `paiement` (`id_paiement`, `id_vente`, `mode_paiement`, `montant`, `date_paiement`) VALUES
(1, 1, 'carte', 16862.50, '2024-11-28 08:15:00'),
(2, 2, 'espece', 26000.00, '2024-11-28 09:30:00'),
(3, 3, 'carte', 19400.00, '2024-11-28 10:45:00'),
(4, 4, 'virement', 21646.00, '2024-11-28 11:20:00'),
(5, 5, 'espece', 9625.00, '2024-11-28 12:00:00'),
(16, 32, 'carte', 20370.00, '2026-02-28 07:02:00'),
(7, 7, 'espece', 18682.50, '2024-11-28 14:30:00'),
(8, 8, 'carte', 19950.00, '2024-11-28 15:45:00'),
(9, 9, 'carte', 24960.00, '2024-11-21 09:00:00'),
(10, 10, 'espece', 16625.00, '2024-11-21 10:30:00'),
(11, 11, 'virement', 19845.00, '2024-11-21 14:00:00'),
(12, 12, 'espece', 11550.00, '2024-11-22 08:30:00'),
(13, 13, 'carte', 27040.00, '2024-11-22 11:15:00'),
(14, 14, 'carte', 18050.00, '2024-11-22 15:45:00'),
(15, 5, 'virement', 9625.00, '2026-02-27 15:33:28'),
(17, 33, 'carte', 16862.50, '2026-02-28 08:02:00'),
(18, 34, 'virement', 31500.00, '2026-02-28 08:32:00'),
(19, 35, 'espece', 24250.00, '2026-02-28 09:02:00'),
(20, 36, 'espece', 13440.00, '2026-02-28 09:32:00'),
(21, 37, 'carte', 7800.00, '2026-02-28 10:02:00'),
(22, 38, 'carte', 21825.00, '2026-02-28 10:32:00'),
(23, 39, 'virement', 28875.00, '2026-02-28 11:02:00'),
(24, 40, 'espece', 14400.00, '2026-02-28 12:02:00'),
(25, 41, 'espece', 18430.00, '2026-02-28 13:02:00'),
(26, 42, 'carte', 36750.00, '2026-02-28 14:02:00'),
(27, 43, 'carte', 11875.00, '2026-02-28 15:02:00'),
(28, 44, 'virement', 25220.00, '2026-02-28 16:02:00'),
(29, 45, 'espece', 5850.00, '2026-02-28 17:02:00'),
(30, 46, 'espece', 19200.00, '2026-02-28 18:02:00'),
(31, 47, 'carte', 25200.00, '2026-02-28 19:02:00'),
(32, 48, 'carte', 16005.00, '2026-02-28 20:02:00'),
(33, 49, 'virement', 23280.00, '2026-03-01 07:02:00'),
(34, 50, 'espece', 34125.00, '2026-03-01 08:02:00'),
(35, 51, 'espece', 15200.00, '2026-03-01 09:02:00'),
(36, 52, 'carte', 26675.00, '2026-03-01 10:02:00'),
(37, 53, 'carte', 7020.00, '2026-03-01 11:02:00'),
(38, 54, 'virement', 20160.00, '2026-03-01 12:02:00'),
(39, 55, 'espece', 30450.00, '2026-03-01 13:02:00'),
(40, 56, 'espece', 17460.00, '2026-03-01 14:02:00'),
(41, 57, 'carte', 20900.00, '2026-03-01 15:02:00'),
(42, 58, 'carte', 39375.00, '2026-03-01 16:02:00'),
(43, 59, 'virement', 19400.00, '2026-03-01 17:02:00'),
(44, 60, 'espece', 8580.00, '2026-03-01 18:02:00'),
(45, 61, 'espece', 23750.00, '2026-03-01 19:02:00'),
(46, 62, 'carte', 23625.00, '2026-03-01 20:02:00'),
(47, 63, 'carte', 42000.00, '2026-03-02 07:02:00'),
(48, 64, 'virement', 21825.00, '2026-03-02 08:02:00'),
(49, 65, 'espece', 18050.00, '2026-03-02 09:02:00'),
(50, 66, 'espece', 9750.00, '2026-03-02 10:02:00'),
(51, 67, 'carte', 29100.00, '2026-03-02 11:02:00'),
(52, 68, 'carte', 28875.00, '2026-03-02 12:02:00'),
(53, 69, 'virement', 23750.00, '2026-03-02 13:02:00'),
(54, 70, 'espece', 16975.00, '2026-03-02 14:02:00'),
(55, 71, 'espece', 11700.00, '2026-03-02 15:02:00'),
(56, 72, 'carte', 23040.00, '2026-03-02 16:02:00'),
(57, 73, 'carte', 32550.00, '2026-03-02 17:02:00'),
(58, 74, 'virement', 20370.00, '2026-03-02 18:02:00'),
(59, 75, 'espece', 13300.00, '2026-03-02 19:02:00'),
(60, 76, 'espece', 6240.00, '2026-03-02 20:02:00'),
(61, 77, 'carte', 24250.00, '2026-03-03 07:02:00'),
(62, 78, 'carte', 37800.00, '2026-03-03 08:02:00'),
(63, 79, 'virement', 16625.00, '2026-03-03 09:02:00'),
(64, 80, 'espece', 21340.00, '2026-03-03 10:02:00'),
(65, 81, 'espece', 7800.00, '2026-03-03 11:02:00'),
(66, 82, 'carte', 26125.00, '2026-03-03 12:02:00'),
(67, 83, 'carte', 35700.00, '2026-03-03 13:02:00'),
(68, 84, 'virement', 18430.00, '2026-03-03 14:02:00'),
(69, 85, 'espece', 20160.00, '2026-03-03 15:02:00'),
(70, 86, 'espece', 10920.00, '2026-03-03 16:02:00'),
(71, 87, 'carte', 29100.00, '2026-03-03 17:02:00'),
(72, 88, 'carte', 26250.00, '2026-03-03 18:02:00'),
(73, 89, 'virement', 17100.00, '2026-03-03 19:02:00'),
(74, 90, 'espece', 26675.00, '2026-03-03 20:02:00'),
(75, 91, 'espece', 19000.00, '2026-03-04 07:02:00'),
(76, 92, 'carte', 26675.00, '2026-03-04 08:02:00'),
(77, 93, 'carte', 40950.00, '2026-03-04 09:02:00'),
(78, 94, 'virement', 5850.00, '2026-03-04 10:02:00'),
(79, 95, 'espece', 20370.00, '2026-03-04 11:02:00'),
(80, 96, 'espece', 18050.00, '2026-03-04 12:02:00'),
(81, 97, 'carte', 31500.00, '2026-03-04 13:02:00'),
(82, 98, 'carte', 23280.00, '2026-03-04 14:02:00'),
(83, 99, 'virement', 24700.00, '2026-03-04 15:02:00'),
(84, 100, 'espece', 12480.00, '2026-03-04 16:02:00'),
(85, 101, 'espece', 16975.00, '2026-03-04 17:02:00'),
(86, 102, 'carte', 34125.00, '2026-03-04 18:02:00'),
(87, 103, 'carte', 14250.00, '2026-03-04 19:02:00'),
(88, 104, 'virement', 21340.00, '2026-03-04 20:02:00'),
(89, 105, 'espece', 44625.00, '2026-03-05 07:02:00'),
(90, 106, 'espece', 24250.00, '2026-03-05 08:02:00'),
(91, 107, 'carte', 21375.00, '2026-03-05 09:02:00'),
(92, 108, 'carte', 8580.00, '2026-03-05 10:02:00'),
(93, 109, 'virement', 28130.00, '2026-03-05 11:02:00'),
(94, 110, 'espece', 36750.00, '2026-03-05 12:02:00'),
(95, 111, 'espece', 17100.00, '2026-03-05 13:02:00'),
(96, 112, 'carte', 21340.00, '2026-03-05 14:02:00'),
(97, 113, 'carte', 7020.00, '2026-03-05 15:02:00'),
(98, 114, 'virement', 26125.00, '2026-03-05 16:02:00'),
(99, 115, 'espece', 31500.00, '2026-03-05 17:02:00'),
(100, 116, 'espece', 19400.00, '2026-03-05 18:02:00'),
(101, 117, 'carte', 22800.00, '2026-03-05 19:02:00'),
(102, 118, 'carte', 9750.00, '2026-03-05 20:02:00'),
(103, 119, 'virement', 30070.00, '2026-03-05 21:02:00'),
(104, 120, 'espece', 22310.00, '2026-03-06 07:02:00'),
(105, 121, 'espece', 37800.00, '2026-03-06 08:02:00'),
(106, 122, 'carte', 18050.00, '2026-03-06 09:02:00'),
(107, 123, 'carte', 9360.00, '2026-03-06 10:02:00'),
(108, 124, 'virement', 26675.00, '2026-03-06 11:02:00'),
(109, 125, 'espece', 35700.00, '2026-03-06 12:02:00'),
(110, 126, 'espece', 19950.00, '2026-03-06 13:02:00'),
(111, 127, 'carte', 24250.00, '2026-03-06 14:02:00'),
(112, 128, 'carte', 7800.00, '2026-03-06 15:02:00'),
(113, 129, 'virement', 26125.00, '2026-03-06 16:02:00'),
(114, 130, 'espece', 42000.00, '2026-03-06 17:02:00'),
(115, 131, 'espece', 18430.00, '2026-03-06 18:02:00'),
(116, 132, 'carte', 15200.00, '2026-03-06 19:02:00'),
(117, 133, 'carte', 27300.00, '2026-03-06 20:02:00'),
(118, 134, 'virement', 42000.00, '2026-03-07 07:02:00'),
(119, 135, 'espece', 21825.00, '2026-03-07 08:02:00'),
(120, 136, 'espece', 16625.00, '2026-03-07 09:02:00'),
(121, 137, 'carte', 7800.00, '2026-03-07 10:02:00'),
(122, 138, 'carte', 29100.00, '2026-03-07 11:02:00'),
(123, 139, 'virement', 28875.00, '2026-03-07 12:02:00'),
(124, 140, 'espece', 22800.00, '2026-03-07 13:02:00'),
(125, 141, 'espece', 18430.00, '2026-03-07 14:02:00'),
(126, 142, 'carte', 10140.00, '2026-03-07 15:02:00'),
(127, 143, 'carte', 20900.00, '2026-03-07 16:02:00'),
(128, 144, 'virement', 34125.00, '2026-03-07 17:02:00'),
(129, 145, 'espece', 25220.00, '2026-03-07 18:02:00'),
(130, 146, 'espece', 14250.00, '2026-03-07 19:02:00'),
(131, 147, 'carte', 36750.00, '2026-03-07 20:02:00'),
(132, 148, 'carte', 24700.00, '2026-03-08 07:02:00'),
(133, 149, 'virement', 39375.00, '2026-03-08 08:02:00'),
(134, 150, 'espece', 19400.00, '2026-03-08 09:02:00'),
(135, 151, 'espece', 10920.00, '2026-03-08 10:02:00'),
(136, 152, 'carte', 20900.00, '2026-03-08 11:02:00'),
(137, 153, 'carte', 25220.00, '2026-03-08 12:02:00'),
(138, 154, 'virement', 32550.00, '2026-03-08 13:02:00'),
(139, 155, 'espece', 14250.00, '2026-03-08 14:02:00'),
(140, 156, 'espece', 28130.00, '2026-03-08 15:02:00'),
(141, 157, 'carte', 7020.00, '2026-03-08 16:02:00'),
(142, 158, 'carte', 46200.00, '2026-03-08 17:02:00'),
(143, 159, 'virement', 20370.00, '2026-03-08 18:02:00'),
(144, 160, 'espece', 28500.00, '2026-03-08 19:02:00'),
(145, 161, 'espece', 26250.00, '2026-03-08 20:02:00'),
(146, 162, 'carte', 23280.00, '2026-03-09 07:02:00'),
(147, 163, 'carte', 36750.00, '2026-03-09 08:02:00'),
(148, 164, 'virement', 19000.00, '2026-03-09 09:02:00'),
(149, 165, 'espece', 26675.00, '2026-03-09 10:02:00'),
(150, 166, 'espece', 7020.00, '2026-03-09 11:02:00'),
(151, 167, 'carte', 21375.00, '2026-03-09 12:02:00'),
(152, 168, 'carte', 34125.00, '2026-03-09 13:02:00'),
(153, 169, 'virement', 20370.00, '2026-03-09 14:02:00'),
(154, 170, 'espece', 27550.00, '2026-03-09 15:02:00'),
(155, 171, 'espece', 11700.00, '2026-03-09 16:02:00'),
(156, 172, 'carte', 17460.00, '2026-03-09 17:02:00'),
(157, 173, 'carte', 40950.00, '2026-03-09 18:02:00'),
(158, 174, 'virement', 16625.00, '2026-03-09 19:02:00'),
(159, 175, 'espece', 23280.00, '2026-03-09 20:02:00'),
(160, 176, 'espece', 46200.00, '2026-03-10 07:02:00'),
(161, 177, 'carte', 24250.00, '2026-03-10 08:02:00'),
(162, 178, 'carte', 18050.00, '2026-03-10 09:02:00'),
(163, 179, 'virement', 9750.00, '2026-03-10 10:02:00'),
(164, 180, 'espece', 30070.00, '2026-03-10 11:02:00'),
(165, 181, 'espece', 37800.00, '2026-03-10 12:02:00'),
(166, 182, 'carte', 22800.00, '2026-03-10 13:02:00'),
(167, 183, 'carte', 16975.00, '2026-03-10 14:02:00'),
(168, 184, 'virement', 8580.00, '2026-03-10 15:02:00'),
(169, 185, 'espece', 24700.00, '2026-03-10 16:02:00'),
(170, 186, 'espece', 34125.00, '2026-03-10 17:02:00'),
(171, 187, 'carte', 21340.00, '2026-03-10 18:02:00'),
(172, 188, 'carte', 19000.00, '2026-03-10 19:02:00'),
(173, 189, 'virement', 28875.00, '2026-03-10 20:02:00'),
(174, 190, 'espece', 28130.00, '2026-03-10 21:02:00'),
(175, 191, 'espece', 20900.00, '2026-03-11 07:02:00'),
(176, 192, 'carte', 39900.00, '2026-03-11 08:02:00'),
(177, 193, 'carte', 25220.00, '2026-03-11 09:02:00'),
(178, 194, 'virement', 7800.00, '2026-03-11 10:02:00'),
(179, 195, 'espece', 31500.00, '2026-03-11 11:02:00'),
(180, 196, 'espece', 23750.00, '2026-03-11 12:02:00'),
(181, 197, 'carte', 19400.00, '2026-03-11 13:02:00'),
(182, 198, 'carte', 28875.00, '2026-03-11 14:02:00'),
(183, 199, 'virement', 16625.00, '2026-03-11 15:02:00'),
(184, 200, 'espece', 23280.00, '2026-03-11 16:02:00'),
(185, 201, 'espece', 10920.00, '2026-03-11 17:02:00'),
(186, 202, 'carte', 29450.00, '2026-03-11 18:02:00'),
(187, 203, 'carte', 37800.00, '2026-03-11 19:02:00'),
(188, 204, 'virement', 17460.00, '2026-03-11 20:02:00'),
(189, 205, 'espece', 28130.00, '2026-03-12 07:02:00'),
(190, 206, 'espece', 42000.00, '2026-03-12 08:02:00'),
(191, 207, 'carte', 19950.00, '2026-03-12 09:02:00'),
(192, 208, 'carte', 8580.00, '2026-03-12 10:02:00'),
(193, 209, 'virement', 23280.00, '2026-03-12 11:02:00'),
(194, 210, 'espece', 26125.00, '2026-03-12 12:02:00'),
(195, 211, 'espece', 34125.00, '2026-03-12 13:02:00'),
(196, 212, 'carte', 17460.00, '2026-03-12 14:02:00'),
(197, 213, 'carte', 22800.00, '2026-03-12 15:02:00'),
(198, 214, 'virement', 47250.00, '2026-03-12 16:02:00'),
(199, 215, 'espece', 21340.00, '2026-03-12 17:02:00'),
(200, 216, 'espece', 6240.00, '2026-03-12 18:02:00'),
(201, 217, 'carte', 18050.00, '2026-03-12 19:02:00'),
(202, 218, 'carte', 29100.00, '2026-03-12 20:02:00'),
(203, 219, 'virement', 43050.00, '2026-03-13 07:02:00'),
(204, 220, 'espece', 21825.00, '2026-03-13 08:02:00'),
(205, 221, 'espece', 18050.00, '2026-03-13 09:02:00'),
(206, 222, 'carte', 11700.00, '2026-03-13 10:02:00'),
(207, 223, 'carte', 26675.00, '2026-03-13 11:02:00'),
(208, 224, 'virement', 36750.00, '2026-03-13 12:02:00'),
(209, 225, 'espece', 21850.00, '2026-03-13 13:02:00'),
(210, 226, 'espece', 19400.00, '2026-03-13 14:02:00'),
(211, 227, 'carte', 9360.00, '2026-03-13 15:02:00'),
(212, 228, 'carte', 24700.00, '2026-03-13 16:02:00'),
(213, 229, 'virement', 35700.00, '2026-03-13 17:02:00'),
(214, 230, 'espece', 24250.00, '2026-03-13 18:02:00'),
(215, 231, 'espece', 16150.00, '2026-03-13 19:02:00'),
(216, 232, 'carte', 30450.00, '2026-03-13 20:02:00'),
(217, 233, 'carte', 24700.00, '2026-03-14 07:02:00'),
(218, 234, 'virement', 40950.00, '2026-03-14 08:02:00'),
(219, 235, 'espece', 21340.00, '2026-03-14 09:02:00'),
(220, 236, 'espece', 7020.00, '2026-03-14 10:02:00'),
(221, 237, 'carte', 22800.00, '2026-03-14 11:02:00'),
(222, 238, 'carte', 28130.00, '2026-03-14 12:02:00'),
(223, 239, 'virement', 32550.00, '2026-03-14 13:02:00'),
(224, 240, 'espece', 15200.00, '2026-03-14 14:02:00'),
(225, 241, 'espece', 32010.00, '2026-03-14 15:02:00'),
(226, 242, 'carte', 10920.00, '2026-03-14 16:02:00'),
(227, 243, 'carte', 44625.00, '2026-03-14 17:02:00'),
(228, 244, 'virement', 20900.00, '2026-03-14 18:02:00'),
(229, 245, 'espece', 19400.00, '2026-03-14 19:02:00'),
(230, 246, 'espece', 31500.00, '2026-03-14 20:02:00'),
(231, 247, 'carte', 24750.00, '2026-03-15 07:02:00'),
(232, 248, 'carte', 39750.00, '2026-03-15 08:02:00'),
(233, 249, 'virement', 19400.00, '2026-03-15 09:02:00'),
(234, 250, 'espece', 27225.00, '2026-03-15 10:02:00'),
(235, 251, 'espece', 7800.00, '2026-03-15 11:02:00'),
(236, 252, 'carte', 21825.00, '2026-03-15 12:02:00'),
(237, 253, 'carte', 36040.00, '2026-03-15 13:02:00'),
(238, 254, 'virement', 18810.00, '2026-03-15 14:02:00'),
(239, 255, 'espece', 30070.00, '2026-03-15 15:02:00'),
(240, 256, 'espece', 8580.00, '2026-03-15 16:02:00'),
(241, 257, 'carte', 23760.00, '2026-03-15 17:02:00'),
(242, 258, 'carte', 42400.00, '2026-03-15 18:02:00'),
(243, 259, 'virement', 16975.00, '2026-03-15 19:02:00'),
(244, 260, 'espece', 25740.00, '2026-03-15 20:02:00'),
(245, 261, 'espece', 7020.00, '2026-03-15 21:02:00'),
(246, 262, 'carte', 45050.00, '2026-03-16 07:02:00'),
(247, 263, 'carte', 23760.00, '2026-03-16 08:02:00'),
(248, 264, 'virement', 20370.00, '2026-03-16 09:02:00'),
(249, 265, 'espece', 9750.00, '2026-03-16 10:02:00'),
(250, 266, 'espece', 29700.00, '2026-03-16 11:02:00'),
(251, 267, 'carte', 38160.00, '2026-03-16 12:02:00'),
(252, 268, 'carte', 24250.00, '2026-03-16 13:02:00'),
(253, 269, 'virement', 17325.00, '2026-03-16 14:02:00'),
(254, 270, 'espece', 11700.00, '2026-03-16 15:02:00'),
(255, 271, 'espece', 26675.00, '2026-03-16 16:02:00'),
(256, 272, 'carte', 34450.00, '2026-03-16 17:02:00'),
(257, 273, 'carte', 21780.00, '2026-03-16 18:02:00'),
(258, 274, 'virement', 18430.00, '2026-03-16 19:02:00'),
(259, 275, 'espece', 30740.00, '2026-03-16 20:02:00'),
(260, 276, 'espece', 21340.00, '2026-03-17 07:02:00'),
(261, 277, 'carte', 42400.00, '2026-03-17 08:02:00'),
(262, 278, 'carte', 25740.00, '2026-03-17 09:02:00'),
(263, 279, 'virement', 8580.00, '2026-03-17 10:02:00'),
(264, 280, 'espece', 34450.00, '2026-03-17 11:02:00'),
(265, 281, 'espece', 23280.00, '2026-03-17 12:02:00'),
(266, 282, 'carte', 19800.00, '2026-03-17 13:02:00'),
(267, 283, 'carte', 30740.00, '2026-03-17 14:02:00'),
(268, 284, 'virement', 17460.00, '2026-03-17 15:02:00'),
(269, 285, 'espece', 27225.00, '2026-03-17 16:02:00'),
(270, 286, 'espece', 10920.00, '2026-03-17 17:02:00'),
(271, 287, 'carte', 47700.00, '2026-03-17 18:02:00'),
(272, 288, 'carte', 20790.00, '2026-03-17 19:02:00'),
(273, 289, 'virement', 29100.00, '2026-03-17 20:02:00'),
(274, 290, 'espece', 27225.00, '2026-03-18 07:02:00'),
(275, 291, 'espece', 41340.00, '2026-03-18 08:02:00'),
(276, 292, 'carte', 18430.00, '2026-03-18 09:02:00'),
(277, 293, 'carte', 10920.00, '2026-03-18 10:02:00'),
(278, 294, 'virement', 23760.00, '2026-03-18 11:02:00'),
(279, 295, 'espece', 26675.00, '2026-03-18 12:02:00'),
(280, 296, 'espece', 37100.00, '2026-03-18 13:02:00'),
(281, 297, 'carte', 20790.00, '2026-03-18 14:02:00'),
(282, 298, 'carte', 7800.00, '2026-03-18 15:02:00'),
(283, 299, 'virement', 30070.00, '2026-03-18 16:02:00'),
(284, 300, 'espece', 43460.00, '2026-03-18 17:02:00'),
(285, 301, 'espece', 24750.00, '2026-03-18 18:02:00'),
(286, 302, 'carte', 21340.00, '2026-03-18 19:02:00'),
(287, 303, 'carte', 31800.00, '2026-03-18 20:02:00'),
(288, 304, 'virement', 47700.00, '2026-03-19 07:02:00'),
(289, 305, 'espece', 24750.00, '2026-03-19 08:02:00'),
(290, 306, 'espece', 19400.00, '2026-03-19 09:02:00'),
(291, 307, 'carte', 7800.00, '2026-03-19 10:02:00'),
(292, 308, 'carte', 28710.00, '2026-03-19 11:02:00'),
(293, 309, 'virement', 38160.00, '2026-03-19 12:02:00'),
(294, 310, 'espece', 21825.00, '2026-03-19 13:02:00'),
(295, 311, 'espece', 17325.00, '2026-03-19 14:02:00'),
(296, 312, 'carte', 12480.00, '2026-03-19 15:02:00'),
(297, 313, 'carte', 25220.00, '2026-03-19 16:02:00'),
(298, 314, 'virement', 34450.00, '2026-03-19 17:02:00'),
(299, 315, 'espece', 23760.00, '2026-03-19 18:02:00'),
(300, 316, 'espece', 18430.00, '2026-03-19 19:02:00'),
(301, 317, 'carte', 41340.00, '2026-03-19 20:02:00'),
(302, 318, 'carte', 26675.00, '2026-03-20 07:02:00'),
(303, 319, 'virement', 43460.00, '2026-03-20 08:02:00'),
(304, 320, 'espece', 21780.00, '2026-03-20 09:02:00'),
(305, 321, 'espece', 11700.00, '2026-03-20 10:02:00'),
(306, 322, 'carte', 23280.00, '2026-03-20 11:02:00'),
(307, 323, 'carte', 29700.00, '2026-03-20 12:02:00'),
(308, 324, 'virement', 34450.00, '2026-03-20 13:02:00'),
(309, 325, 'espece', 15520.00, '2026-03-20 14:02:00'),
(310, 326, 'espece', 27225.00, '2026-03-20 15:02:00'),
(311, 327, 'carte', 50350.00, '2026-03-20 16:02:00'),
(312, 328, 'carte', 20370.00, '2026-03-20 17:02:00'),
(313, 329, 'virement', 18810.00, '2026-03-20 18:02:00'),
(314, 330, 'espece', 9750.00, '2026-03-20 19:02:00'),
(315, 331, 'espece', 36040.00, '2026-03-20 20:02:00'),
(316, 332, 'carte', 24250.00, '2026-03-20 21:02:00'),
(317, 333, 'carte', 22770.00, '2026-03-21 07:02:00'),
(318, 334, 'virement', 39750.00, '2026-03-21 08:02:00'),
(319, 335, 'espece', 18430.00, '2026-03-21 09:02:00'),
(320, 336, 'espece', 25740.00, '2026-03-21 10:02:00'),
(321, 337, 'carte', 8580.00, '2026-03-21 11:02:00'),
(322, 338, 'carte', 24250.00, '2026-03-21 12:02:00'),
(323, 339, 'virement', 36040.00, '2026-03-21 13:02:00'),
(324, 340, 'espece', 19800.00, '2026-03-21 14:02:00'),
(325, 341, 'espece', 26675.00, '2026-03-21 15:02:00'),
(326, 342, 'carte', 7020.00, '2026-03-21 16:02:00'),
(327, 343, 'carte', 30690.00, '2026-03-21 17:02:00'),
(328, 344, 'virement', 42400.00, '2026-03-21 18:02:00'),
(329, 345, 'espece', 20370.00, '2026-03-21 19:02:00'),
(330, 346, 'espece', 17820.00, '2026-03-21 20:02:00'),
(331, 347, 'carte', 46640.00, '2026-03-22 07:02:00'),
(332, 348, 'carte', 27225.00, '2026-03-22 08:02:00'),
(333, 349, 'virement', 20370.00, '2026-03-22 09:02:00'),
(334, 350, 'espece', 9750.00, '2026-03-22 10:02:00'),
(335, 351, 'espece', 28710.00, '2026-03-22 11:02:00'),
(336, 352, 'carte', 38160.00, '2026-03-22 12:02:00'),
(337, 353, 'carte', 23280.00, '2026-03-22 13:02:00'),
(338, 354, 'virement', 17820.00, '2026-03-22 14:02:00'),
(339, 355, 'espece', 11700.00, '2026-03-22 15:02:00'),
(340, 356, 'espece', 29100.00, '2026-03-22 16:02:00'),
(341, 357, 'carte', 37100.00, '2026-03-22 17:02:00'),
(342, 358, 'carte', 21780.00, '2026-03-22 18:02:00'),
(343, 359, 'virement', 25220.00, '2026-03-22 19:02:00'),
(344, 360, 'espece', 30740.00, '2026-03-22 20:02:00'),
(345, 361, 'espece', 24250.00, '2026-03-23 07:02:00'),
(346, 362, 'carte', 42400.00, '2026-03-23 08:02:00'),
(347, 363, 'carte', 21780.00, '2026-03-23 09:02:00'),
(348, 364, 'virement', 7020.00, '2026-03-23 10:02:00'),
(349, 365, 'espece', 26675.00, '2026-03-23 11:02:00'),
(350, 366, 'espece', 23760.00, '2026-03-23 12:02:00'),
(351, 367, 'carte', 34450.00, '2026-03-23 13:02:00'),
(352, 368, 'carte', 16975.00, '2026-03-23 14:02:00'),
(353, 369, 'virement', 29700.00, '2026-03-23 15:02:00'),
(354, 370, 'espece', 10140.00, '2026-03-23 16:02:00'),
(355, 371, 'espece', 23280.00, '2026-03-23 17:02:00'),
(356, 372, 'carte', 48760.00, '2026-03-23 18:02:00'),
(357, 373, 'carte', 18810.00, '2026-03-23 19:02:00'),
(358, 374, 'virement', 21340.00, '2026-03-23 20:02:00'),
(359, 375, 'espece', 29700.00, '2026-03-24 07:02:00'),
(360, 376, 'espece', 45050.00, '2026-03-24 08:02:00'),
(361, 377, 'carte', 21825.00, '2026-03-24 09:02:00'),
(362, 378, 'carte', 10920.00, '2026-03-24 10:02:00'),
(363, 379, 'virement', 24750.00, '2026-03-24 11:02:00'),
(364, 380, 'espece', 28130.00, '2026-03-24 12:02:00'),
(365, 381, 'espece', 37100.00, '2026-03-24 13:02:00'),
(366, 382, 'carte', 18810.00, '2026-03-24 14:02:00'),
(367, 383, 'carte', 8580.00, '2026-03-24 15:02:00'),
(368, 384, 'virement', 41340.00, '2026-03-24 16:02:00'),
(369, 385, 'espece', 26675.00, '2026-03-24 17:02:00'),
(370, 386, 'espece', 22770.00, '2026-03-24 18:02:00'),
(371, 387, 'carte', 31800.00, '2026-03-24 19:02:00'),
(372, 388, 'carte', 19400.00, '2026-03-24 20:02:00'),
(373, 389, 'virement', 48760.00, '2026-03-25 07:02:00'),
(374, 390, 'espece', 25740.00, '2026-03-25 08:02:00'),
(375, 391, 'espece', 20370.00, '2026-03-25 09:02:00'),
(376, 392, 'carte', 7800.00, '2026-03-25 10:02:00'),
(377, 393, 'carte', 29700.00, '2026-03-25 11:02:00'),
(378, 394, 'virement', 39750.00, '2026-03-25 12:02:00'),
(379, 395, 'espece', 24250.00, '2026-03-25 13:02:00'),
(380, 396, 'espece', 19800.00, '2026-03-25 14:02:00'),
(381, 397, 'carte', 13650.00, '2026-03-25 15:02:00'),
(382, 398, 'carte', 28130.00, '2026-03-25 16:02:00'),
(383, 399, 'virement', 42400.00, '2026-03-25 17:02:00'),
(384, 400, 'espece', 21780.00, '2026-03-25 18:02:00'),
(385, 401, 'espece', 17460.00, '2026-03-25 19:02:00'),
(386, 402, 'carte', 34450.00, '2026-03-25 20:02:00'),
(387, 403, 'carte', 25740.00, '2026-03-25 21:02:00'),
(388, 404, 'virement', 26675.00, '2026-03-26 07:02:00'),
(389, 405, 'espece', 42400.00, '2026-03-26 08:02:00'),
(390, 406, 'espece', 22770.00, '2026-03-26 09:02:00'),
(391, 407, 'carte', 8580.00, '2026-03-26 10:02:00'),
(392, 408, 'carte', 23280.00, '2026-03-26 11:02:00'),
(393, 409, 'virement', 28710.00, '2026-03-26 12:02:00'),
(394, 410, 'espece', 36040.00, '2026-03-26 13:02:00'),
(395, 411, 'espece', 15520.00, '2026-03-26 14:02:00'),
(396, 412, 'carte', 24750.00, '2026-03-26 15:02:00'),
(397, 413, 'carte', 46640.00, '2026-03-26 16:02:00'),
(398, 414, 'virement', 10920.00, '2026-03-26 17:02:00'),
(399, 415, 'espece', 26675.00, '2026-03-26 18:02:00'),
(400, 416, 'espece', 20790.00, '2026-03-26 19:02:00'),
(401, 417, 'carte', 38160.00, '2026-03-26 20:02:00'),
(402, 418, 'carte', 24750.00, '2026-03-27 07:02:00'),
(403, 419, 'virement', 41340.00, '2026-03-27 08:02:00'),
(404, 420, 'espece', 19400.00, '2026-03-27 09:02:00'),
(405, 421, 'espece', 27225.00, '2026-03-27 10:02:00'),
(406, 422, 'carte', 9750.00, '2026-03-27 11:02:00'),
(407, 423, 'carte', 21825.00, '2026-03-27 12:02:00'),
(408, 424, 'virement', 37100.00, '2026-03-27 13:02:00'),
(409, 425, 'espece', 18810.00, '2026-03-27 14:02:00'),
(410, 426, 'espece', 29100.00, '2026-03-27 15:02:00'),
(411, 427, 'carte', 7800.00, '2026-03-27 16:02:00'),
(412, 428, 'carte', 21780.00, '2026-03-27 17:02:00'),
(413, 429, 'virement', 45050.00, '2026-03-27 18:02:00'),
(414, 430, 'espece', 23280.00, '2026-03-27 19:02:00'),
(415, 431, 'espece', 30690.00, '2026-03-27 20:02:00'),
(416, 432, 'carte', 50350.00, '2026-03-28 07:02:00'),
(417, 433, 'carte', 27225.00, '2026-03-28 08:02:00'),
(418, 434, 'virement', 23280.00, '2026-03-28 09:02:00'),
(419, 435, 'espece', 11700.00, '2026-03-28 10:02:00'),
(420, 436, 'espece', 30690.00, '2026-03-28 11:02:00'),
(421, 437, 'carte', 43460.00, '2026-03-28 12:02:00'),
(422, 438, 'carte', 25220.00, '2026-03-28 13:02:00'),
(423, 439, 'virement', 19800.00, '2026-03-28 14:02:00'),
(424, 440, 'espece', 9360.00, '2026-03-28 15:02:00'),
(425, 441, 'espece', 31525.00, '2026-03-28 16:02:00'),
(426, 442, 'carte', 39750.00, '2026-03-28 17:02:00'),
(427, 443, 'carte', 23760.00, '2026-03-28 18:02:00'),
(428, 444, 'virement', 18430.00, '2026-03-28 19:02:00'),
(429, 445, 'espece', 47700.00, '2026-03-28 20:02:00'),
(430, 446, 'espece', 24750.00, '2026-03-28 21:02:00'),
(431, 447, 'carte', 26675.00, '2026-03-29 07:02:00'),
(432, 448, 'carte', 45050.00, '2026-03-29 08:02:00'),
(433, 449, 'virement', 23760.00, '2026-03-29 09:02:00'),
(434, 450, 'espece', 7800.00, '2026-03-29 10:02:00'),
(435, 451, 'espece', 28130.00, '2026-03-29 11:02:00'),
(436, 452, 'carte', 27225.00, '2026-03-29 12:02:00'),
(437, 453, 'carte', 38160.00, '2026-03-29 13:02:00'),
(438, 454, 'virement', 18430.00, '2026-03-29 14:02:00'),
(439, 455, 'espece', 32175.00, '2026-03-29 15:02:00'),
(440, 456, 'espece', 10920.00, '2026-03-29 16:02:00'),
(441, 457, 'carte', 50350.00, '2026-03-29 17:02:00'),
(442, 458, 'carte', 24250.00, '2026-03-29 18:02:00'),
(443, 459, 'virement', 21780.00, '2026-03-29 19:02:00'),
(444, 460, 'espece', 36040.00, '2026-03-29 20:02:00'),
(445, 461, 'espece', 28710.00, '2026-03-30 07:02:00'),
(446, 462, 'carte', 47700.00, '2026-03-30 08:02:00'),
(447, 463, 'carte', 21825.00, '2026-03-30 09:02:00'),
(448, 464, 'virement', 10920.00, '2026-03-30 10:02:00'),
(449, 465, 'espece', 25740.00, '2026-03-30 11:02:00'),
(450, 466, 'espece', 29100.00, '2026-03-30 12:02:00'),
(451, 467, 'carte', 39750.00, '2026-03-30 13:02:00'),
(452, 468, 'carte', 20790.00, '2026-03-30 14:02:00'),
(453, 469, 'virement', 8580.00, '2026-03-30 15:02:00'),
(454, 470, 'espece', 43460.00, '2026-03-30 16:02:00'),
(455, 471, 'espece', 26675.00, '2026-03-30 17:02:00'),
(456, 472, 'carte', 23760.00, '2026-03-30 18:02:00'),
(457, 473, 'carte', 51940.00, '2026-03-30 19:02:00'),
(458, 474, 'virement', 19400.00, '2026-03-30 20:02:00'),
(459, 475, 'espece', 32175.00, '2026-03-30 21:02:00');

-- --------------------------------------------------------

--
-- Structure de la table `planing_manuve`
--

CREATE TABLE `planing_manuve` (
  `id_planing` int NOT NULL,
  `id_groupe` int DEFAULT NULL,
  `date_manuve` datetime DEFAULT NULL,
  `commentaire` text
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `planing_manuve`
--

INSERT INTO `planing_manuve` (`id_planing`, `id_groupe`, `date_manuve`, `commentaire`) VALUES
(1, 1, '2024-12-01 06:00:00', 'Livraison prévue de gasoil - Station Total Ksar'),
(2, 2, '2024-12-01 06:00:00', 'Maintenance des cuves - Station Oilibya Centre'),
(3, 3, '2024-12-01 14:00:00', 'Livraison essence sans plomb - Station Petrostar'),
(4, 4, '2024-12-01 14:00:00', 'Contrôle qualité - Station Shell Nord'),
(5, 5, '2024-12-01 22:00:00', 'Nettoyage et maintenance - Station Elf Médian'),
(16, 3, '2026-02-27 15:48:00', 'Sidi Zepe you r7ibu bkm'),
(7, 2, '2024-12-02 06:00:00', 'Inspection des pompes - Station Oilibya Arafat'),
(12, 5, '2026-01-20 20:30:00', 'équipe après midi'),
(13, 4, '2026-01-20 20:30:00', 'équipe après midi '),
(14, 4, '2026-01-20 20:30:00', 'équipe après midi '),
(17, 1, '2026-03-01 08:00:00', 'Nettoyage général zone pompes et parking'),
(18, 2, '2026-03-02 09:00:00', 'Inspection sécurité — vérification extincteurs'),
(19, 3, '2026-03-03 07:00:00', 'Formation sécurité incendie équipe après-midi'),
(20, 4, '2026-03-04 16:00:00', 'Manœuvre évacuation d\'urgence nuit'),
(21, 5, '2026-03-05 00:00:00', 'Exercice nuit — simulation fuite carburant'),
(22, 1, '2026-03-07 08:00:00', 'Inspection technique pompes et compteurs'),
(23, 2, '2026-03-09 09:00:00', 'Audit qualité service client'),
(24, 3, '2026-03-11 08:00:00', 'Formation manipulation GPL sécurisée'),
(25, 4, '2026-03-13 16:00:00', 'Contrôle jauges cuves et niveaux'),
(26, 1, '2026-03-14 08:00:00', 'Réunion bi-mensuelle équipes matin'),
(27, 5, '2026-03-15 00:00:00', 'Exercice nuit — simulation panne électrique'),
(28, 2, '2026-03-17 09:00:00', 'Inspection hygiène et propreté stations'),
(29, 3, '2026-03-19 08:00:00', 'Formation premiers secours équipe PM'),
(30, 4, '2026-03-21 16:00:00', 'Manœuvre nuit — test alarmes'),
(31, 1, '2026-03-23 08:00:00', 'Maintenance préventive équipements'),
(32, 2, '2026-03-25 09:00:00', 'Bilan 3/4 mois et ajustements'),
(33, 5, '2026-03-27 00:00:00', 'Exercice nuit fin de mois'),
(34, 1, '2026-03-28 08:00:00', 'Préparation clôture mensuelle'),
(35, 3, '2026-03-29 08:00:00', 'Bilan mensuel équipe après-midi'),
(36, 4, '2026-03-30 09:00:00', 'Clôture mois — archivage et rapport final');

-- --------------------------------------------------------

--
-- Structure de la table `planning`
--

CREATE TABLE `planning` (
  `id_planning` int NOT NULL,
  `id_employe` int NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `heure_debut` time NOT NULL,
  `heure_fin` time NOT NULL,
  `poste_assigne` varchar(100) DEFAULT NULL,
  `notes` text,
  `statut` varchar(20) DEFAULT 'prevu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `planning`
--

INSERT INTO `planning` (`id_planning`, `id_employe`, `date_debut`, `date_fin`, `heure_debut`, `heure_fin`, `poste_assigne`, `notes`, `statut`) VALUES
(1, 7, '2026-01-20', '2026-01-20', '08:00:00', '16:00:00', 'Caisse principale', 'Service du matin', 'realise'),
(2, 7, '2026-01-21', '2026-01-21', '08:00:00', '16:00:00', 'Caisse principale', 'Service du matin', 'realise'),
(3, 7, '2026-01-22', '2026-01-22', '08:00:00', '16:00:00', 'Caisse principale', 'Service du matin', 'en_cours'),
(4, 7, '2026-01-23', '2026-01-23', '08:00:00', '16:00:00', 'Caisse principale', 'Service du matin', 'prevu'),
(5, 7, '2026-01-24', '2026-01-24', '08:00:00', '16:00:00', 'Caisse principale', 'Service du matin', 'prevu'),
(6, 7, '2026-01-25', '2026-01-25', '00:00:00', '00:00:00', 'Repos', 'Jour de repos', 'repos'),
(7, 7, '2026-01-26', '2026-01-26', '14:00:00', '22:00:00', 'Caisse principale', 'Service après-midi', 'prevu'),
(8, 7, '2026-02-28', '2026-02-28', '08:00:00', '16:00:00', 'Caisse principale', 'Shift matin J0', 'en_cours'),
(9, 3, '2026-02-28', '2026-02-28', '08:00:00', '20:00:00', 'Pompes zone A', 'Double shift J0', 'en_cours'),
(10, 7, '2026-03-01', '2026-03-01', '08:00:00', '16:00:00', 'Caisse principale', 'Shift matin J1', 'prevu'),
(11, 3, '2026-03-01', '2026-03-01', '16:00:00', '00:00:00', 'Pompes zone B', 'Shift soir J1', 'prevu'),
(12, 7, '2026-03-02', '2026-03-02', '08:00:00', '16:00:00', 'Caisse principale', 'Shift matin J2', 'prevu'),
(13, 3, '2026-03-02', '2026-03-02', '08:00:00', '16:00:00', 'Pompes zone A', 'Shift matin J2', 'prevu'),
(14, 7, '2026-03-03', '2026-03-03', '08:00:00', '16:00:00', 'Supervision', 'Contrôle qualité', 'prevu'),
(15, 3, '2026-03-03', '2026-03-03', '16:00:00', '00:00:00', 'Pompes zone B', 'Shift soir', 'prevu'),
(16, 7, '2026-03-05', '2026-03-05', '08:00:00', '16:00:00', 'Caisse principale', 'Shift matin J5', 'prevu'),
(17, 3, '2026-03-05', '2026-03-05', '08:00:00', '20:00:00', 'Pompes zone A', 'Long shift J5', 'prevu'),
(18, 7, '2026-03-07', '2026-03-07', '08:00:00', '16:00:00', 'Caisse principale', 'Shift sem 2', 'prevu'),
(19, 3, '2026-03-07', '2026-03-07', '16:00:00', '00:00:00', 'Pompes zone B', 'Shift soir sem 2', 'prevu'),
(20, 7, '2026-03-10', '2026-03-10', '08:00:00', '16:00:00', 'Supervision', 'Audit mi-mois', 'prevu'),
(21, 3, '2026-03-10', '2026-03-10', '08:00:00', '16:00:00', 'Pompes zone A', 'Shift mi-mois', 'prevu'),
(22, 7, '2026-03-14', '2026-03-14', '08:00:00', '16:00:00', 'Caisse principale', 'Shift sem 3', 'prevu'),
(23, 3, '2026-03-14', '2026-03-14', '16:00:00', '00:00:00', 'Pompes zone B', 'Shift soir sem 3', 'prevu'),
(24, 7, '2026-03-20', '2026-03-20', '08:00:00', '16:00:00', 'Caisse principale', 'Shift sem 4', 'prevu'),
(25, 3, '2026-03-20', '2026-03-20', '08:00:00', '20:00:00', 'Pompes zone A', 'Long shift sem 4', 'prevu'),
(26, 7, '2026-03-25', '2026-03-25', '08:00:00', '16:00:00', 'Supervision', 'Bilan 3/4 mois', 'prevu'),
(27, 3, '2026-03-25', '2026-03-25', '16:00:00', '00:00:00', 'Pompes zone B', 'Shift soir', 'prevu'),
(28, 7, '2026-03-30', '2026-03-30', '08:00:00', '16:00:00', 'Caisse principale', 'Clôture mensuelle', 'prevu'),
(29, 3, '2026-03-30', '2026-03-30', '08:00:00', '16:00:00', 'Pompes zone A', 'Clôture mensuelle', 'prevu');

-- --------------------------------------------------------

--
-- Structure de la table `pompe`
--

CREATE TABLE `pompe` (
  `id_pompe` int NOT NULL,
  `id_station` int NOT NULL,
  `id_cuve` int NOT NULL,
  `numero_pompe` varchar(50) NOT NULL,
  `statut` varchar(20) DEFAULT 'active',
  `date_installation` date DEFAULT NULL,
  `derniere_maintenance` date DEFAULT NULL,
  `prochaine_maintenance` date DEFAULT NULL,
  `volume_total_distribue` decimal(12,2) DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `pompe`
--

INSERT INTO `pompe` (`id_pompe`, `id_station`, `id_cuve`, `numero_pompe`, `statut`, `date_installation`, `derniere_maintenance`, `prochaine_maintenance`, `volume_total_distribue`) VALUES
(1, 1, 1, 'Pompe A1', 'active', '2023-01-15', '2024-10-15', '2025-02-15', 0.00),
(2, 1, 1, 'Pompe A2', 'active', '2023-01-15', '2024-10-15', '2025-02-15', 0.00),
(3, 1, 2, 'Pompe B1', 'active', '2023-01-20', '2024-11-01', '2025-03-01', 0.00),
(4, 1, 2, 'Pompe B2', 'maintenance', '2023-01-20', '2024-08-15', '2024-12-15', 0.00),
(5, 1, 3, 'Pompe C1', 'active', '2023-02-01', '2024-11-10', '2025-03-10', 0.00),
(6, 1, 3, 'Pompe C2', 'active', '2023-02-01', '2024-11-10', '2025-03-10', 0.00);

-- --------------------------------------------------------

--
-- Structure de la table `presence`
--

CREATE TABLE `presence` (
  `id_presence` int NOT NULL,
  `id_employe` int NOT NULL,
  `date_presence` date NOT NULL,
  `heure_arrivee` time DEFAULT NULL,
  `heure_depart` time DEFAULT NULL,
  `statut` varchar(20) DEFAULT 'present'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `presence`
--

INSERT INTO `presence` (`id_presence`, `id_employe`, `date_presence`, `heure_arrivee`, `heure_depart`, `statut`) VALUES
(1, 7, '2026-01-20', '07:55:00', '16:10:00', 'present'),
(2, 7, '2026-01-21', '08:02:00', '16:05:00', 'present'),
(3, 7, '2026-01-22', '07:58:00', NULL, 'present'),
(4, 7, '2026-01-17', '08:15:00', '16:20:00', 'retard'),
(5, 7, '2026-01-16', '07:50:00', '16:00:00', 'present'),
(6, 7, '2026-01-15', '08:00:00', '16:00:00', 'present'),
(7, 7, '2026-02-28', '07:58:00', NULL, 'present'),
(8, 3, '2026-02-28', '08:05:00', NULL, 'present'),
(9, 7, '2026-03-01', '07:55:00', '16:08:00', 'present'),
(10, 3, '2026-03-01', '15:58:00', '00:05:00', 'present'),
(11, 7, '2026-03-02', '08:10:00', '16:15:00', 'retard'),
(12, 3, '2026-03-02', '07:52:00', '16:00:00', 'present'),
(13, 7, '2026-03-03', '07:50:00', '16:05:00', 'present'),
(14, 3, '2026-03-03', '16:02:00', '00:10:00', 'present'),
(15, 7, '2026-03-04', '07:55:00', '16:00:00', 'present'),
(16, 3, '2026-03-04', '08:00:00', '16:00:00', 'present'),
(17, 7, '2026-03-05', '08:20:00', '16:25:00', 'retard'),
(18, 3, '2026-03-05', '07:48:00', '20:05:00', 'present'),
(19, 7, '2026-03-07', '07:55:00', '16:10:00', 'present'),
(20, 3, '2026-03-07', '15:55:00', '00:02:00', 'present'),
(21, 7, '2026-03-10', '07:58:00', '16:05:00', 'present'),
(22, 3, '2026-03-10', '08:00:00', '16:00:00', 'present'),
(23, 7, '2026-03-14', '08:15:00', '16:20:00', 'retard'),
(24, 3, '2026-03-14', '16:00:00', '00:05:00', 'present'),
(25, 7, '2026-03-20', '07:50:00', '16:00:00', 'present'),
(26, 3, '2026-03-20', '07:55:00', '20:00:00', 'present'),
(27, 7, '2026-03-25', '08:00:00', '16:00:00', 'present'),
(28, 3, '2026-03-25', '16:05:00', '00:10:00', 'present'),
(29, 7, '2026-03-30', '07:55:00', '16:05:00', 'present'),
(30, 3, '2026-03-30', '08:00:00', '16:00:00', 'present');

-- --------------------------------------------------------

--
-- Structure de la table `prix`
--

CREATE TABLE `prix` (
  `id_prix` int NOT NULL,
  `id_station` int DEFAULT NULL,
  `id_carburant` int DEFAULT NULL,
  `prix` decimal(10,2) DEFAULT NULL,
  `date_prix` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `prix`
--

INSERT INTO `prix` (`id_prix`, `id_station`, `id_carburant`, `prix`, `date_prix`) VALUES
(5, 2, 1, 490.00, '2025-12-18 19:53:57'),
(6, 2, 2, 480.00, '2025-12-18 19:53:57'),
(7, 2, 3, 525.00, '2025-12-18 19:53:57'),
(8, 3, 1, 482.00, '2025-12-18 19:53:57'),
(9, 3, 2, 472.00, '2025-12-18 19:53:57'),
(10, 3, 3, 518.00, '2025-12-18 19:53:57'),
(11, 3, 4, 380.00, '2025-12-18 19:53:57'),
(12, 3, 5, 495.00, '2025-12-18 19:53:57'),
(13, 4, 1, 488.00, '2025-12-18 19:53:57'),
(14, 4, 2, 478.00, '2025-12-18 19:53:57'),
(15, 4, 3, 522.00, '2025-12-18 19:53:57'),
(16, 5, 1, 480.00, '2025-12-18 19:53:57'),
(17, 5, 2, 470.00, '2025-12-18 19:53:57'),
(18, 5, 3, 515.00, '2025-12-18 19:53:57'),
(19, 5, 4, 375.00, '2025-12-18 19:53:57'),
(20, 6, 1, 492.00, '2025-12-18 19:53:57'),
(21, 6, 2, 482.00, '2025-12-18 19:53:57'),
(22, 6, 3, 528.00, '2025-12-18 19:53:57'),
(23, 7, 1, 487.00, '2025-12-18 19:53:57'),
(24, 7, 2, 477.00, '2025-12-18 19:53:57'),
(25, 3, 3, 523.00, '2025-12-18 19:53:57'),
(38, 1, 1, 485.00, '2026-02-27 21:55:00'),
(27, 8, 1, 486.00, '2025-12-18 19:53:57'),
(28, 8, 2, 476.00, '2025-12-18 19:53:57'),
(29, 8, 3, 521.00, '2025-12-18 19:53:57'),
(30, 9, 1, 483.00, '2025-12-18 19:53:57'),
(31, 9, 2, 473.00, '2025-12-18 19:53:57'),
(32, 9, 3, 519.00, '2025-12-18 19:53:57'),
(33, 9, 5, 498.00, '2025-12-18 19:53:57'),
(34, 10, 1, 489.00, '2025-12-18 19:53:57'),
(35, 10, 2, 479.00, '2025-12-18 19:53:57'),
(36, 10, 3, 524.00, '2025-12-18 19:53:57'),
(37, 10, 4, 383.00, '2025-12-18 19:53:57'),
(39, 1, 2, 475.00, '2026-02-27 21:55:00'),
(40, 1, 3, 520.00, '2026-02-27 21:55:00'),
(41, 1, 4, 390.00, '2026-02-27 21:55:00'),
(42, 2, 1, 490.00, '2026-02-27 21:55:00'),
(43, 2, 2, 480.00, '2026-02-27 21:55:00'),
(44, 2, 3, 525.00, '2026-02-27 21:55:00'),
(45, 2, 4, 395.00, '2026-02-27 21:55:00'),
(46, 3, 1, 488.00, '2026-02-27 21:55:00'),
(47, 3, 2, 478.00, '2026-02-27 21:55:00'),
(48, 3, 3, 522.00, '2026-02-27 21:55:00'),
(49, 4, 1, 487.00, '2026-02-27 21:55:00'),
(50, 4, 2, 477.00, '2026-02-27 21:55:00'),
(51, 4, 3, 521.00, '2026-02-27 21:55:00'),
(52, 4, 4, 392.00, '2026-02-27 21:55:00'),
(53, 5, 1, 486.00, '2026-02-27 21:55:00'),
(54, 5, 2, 476.00, '2026-02-27 21:55:00'),
(55, 5, 3, 523.00, '2026-02-27 21:55:00'),
(56, 1, 1, 495.00, '2026-03-14 21:55:00'),
(57, 1, 2, 485.00, '2026-03-14 21:55:00'),
(58, 1, 3, 530.00, '2026-03-14 21:55:00'),
(59, 2, 1, 498.00, '2026-03-14 21:55:00'),
(60, 2, 3, 535.00, '2026-03-14 21:55:00'),
(61, 1, 1, 485.00, '2026-02-27 21:58:58'),
(62, 1, 2, 475.00, '2026-02-27 21:58:58'),
(63, 1, 3, 520.00, '2026-02-27 21:58:58'),
(64, 1, 4, 390.00, '2026-02-27 21:58:58'),
(65, 2, 1, 490.00, '2026-02-27 21:58:58'),
(66, 2, 2, 480.00, '2026-02-27 21:58:58'),
(67, 2, 3, 525.00, '2026-02-27 21:58:58'),
(68, 2, 4, 395.00, '2026-02-27 21:58:58'),
(69, 3, 1, 488.00, '2026-02-27 21:58:58'),
(70, 3, 2, 478.00, '2026-02-27 21:58:58'),
(71, 3, 3, 522.00, '2026-02-27 21:58:58'),
(72, 4, 1, 487.00, '2026-02-27 21:58:58'),
(73, 4, 2, 477.00, '2026-02-27 21:58:58'),
(74, 4, 3, 521.00, '2026-02-27 21:58:58'),
(75, 4, 4, 392.00, '2026-02-27 21:58:58'),
(76, 5, 1, 486.00, '2026-02-27 21:58:58'),
(77, 5, 2, 476.00, '2026-02-27 21:58:58'),
(78, 5, 3, 523.00, '2026-02-27 21:58:58'),
(79, 1, 1, 495.00, '2026-03-14 21:58:58'),
(80, 1, 2, 485.00, '2026-03-14 21:58:58'),
(81, 1, 3, 530.00, '2026-03-14 21:58:58'),
(82, 2, 1, 498.00, '2026-03-14 21:58:58'),
(83, 2, 3, 535.00, '2026-03-14 21:58:58'),
(84, 1, 1, 485.00, '2026-02-28 00:00:00'),
(85, 1, 2, 475.00, '2026-02-28 00:00:00'),
(86, 1, 3, 520.00, '2026-02-28 00:00:00'),
(87, 1, 4, 390.00, '2026-02-28 00:00:00'),
(88, 3, 1, 488.00, '2026-02-28 00:00:00'),
(89, 3, 2, 478.00, '2026-02-28 00:00:00'),
(90, 3, 3, 523.00, '2026-02-28 00:00:00'),
(91, 5, 1, 487.00, '2026-02-28 00:00:00'),
(92, 5, 2, 477.00, '2026-02-28 00:00:00'),
(93, 5, 3, 521.00, '2026-02-28 00:00:00'),
(94, 5, 4, 392.00, '2026-02-28 00:00:00'),
(95, 6, 1, 486.00, '2026-02-28 00:00:00'),
(96, 6, 2, 476.00, '2026-02-28 00:00:00'),
(97, 6, 3, 522.00, '2026-02-28 00:00:00'),
(98, 1, 1, 495.00, '2026-03-15 00:00:00'),
(99, 1, 2, 485.00, '2026-03-15 00:00:00'),
(100, 1, 3, 530.00, '2026-03-15 00:00:00'),
(101, 1, 4, 398.00, '2026-03-15 00:00:00'),
(102, 3, 1, 498.00, '2026-03-15 00:00:00'),
(103, 3, 3, 535.00, '2026-03-15 00:00:00'),
(104, 5, 1, 497.00, '2026-03-15 00:00:00'),
(105, 5, 3, 532.00, '2026-03-15 00:00:00'),
(106, 1, 2, 482.00, '2026-03-25 00:00:00'),
(107, 3, 2, 480.00, '2026-03-25 00:00:00'),
(108, 5, 4, 390.00, '2026-03-25 00:00:00');

-- --------------------------------------------------------

--
-- Structure de la table `station`
--

CREATE TABLE `station` (
  `id_station` int NOT NULL,
  `nom_station` varchar(150) NOT NULL,
  `localisation` varchar(255) DEFAULT NULL,
  `id_entreprise` int DEFAULT NULL,
  `id_gerant` int DEFAULT NULL,
  `statut` enum('active','inactive') DEFAULT 'active'
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `station`
--

INSERT INTO `station` (`id_station`, `nom_station`, `localisation`, `id_entreprise`, `id_gerant`, `statut`) VALUES
(1, 'Total Ksar', '18.0850, -15.9750', 1, 32, 'active'),
(3, 'Oilibya Centre', '18.0735, -15.9582', 2, 24, 'inactive'),
(5, 'Petrostar Capitale', '18.0800, -15.9600', 3, 25, 'active'),
(6, 'Shell Nord', '18.1200, -15.9700', 4, NULL, 'active');

-- --------------------------------------------------------

--
-- Structure de la table `tache`
--

CREATE TABLE `tache` (
  `id_tache` int NOT NULL,
  `id_employe` int NOT NULL,
  `titre` varchar(255) NOT NULL,
  `description` text,
  `priorite` varchar(20) DEFAULT 'normale',
  `statut` varchar(20) DEFAULT 'en_attente',
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  `date_echeance` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `tache`
--

INSERT INTO `tache` (`id_tache`, `id_employe`, `titre`, `description`, `priorite`, `statut`, `date_creation`, `date_echeance`) VALUES
(1, 7, 'Vérification du fond de caisse', 'Contrôler le montant du fond de caisse en début de service. Vérifier la présence de toute la monnaie nécessaire. Compléter si besoin avec le coffre.', 'urgente', 'termine', '2026-01-22 08:00:00', '2026-01-22'),
(2, 7, 'Comptage de caisse intermédiaire', 'Faire un point sur l\'état de la caisse à mi-journée. Vérifier les écarts éventuels. Préparer un relevé pour le gérant.', 'haute', 'en_cours', '2026-01-22 08:00:00', '2026-01-22'),
(3, 7, 'Mise à jour des prix carburant', 'Mettre à jour l\'affichage des nouveaux prix sur le terminal de caisse. Vérifier que tous les prix sont corrects. Imprimer une copie pour affichage.', 'normale', 'termine', '2026-01-21 14:00:00', '2026-01-21'),
(4, 7, 'Formation nouveau logiciel', 'Suivre la formation sur le nouveau logiciel de caisse. Prendre des notes. Poser des questions si nécessaire.', 'haute', 'a_faire', '2026-01-20 10:00:00', '2026-01-25'),
(5, 7, 'Inventaire boutique', 'Faire l\'inventaire complet de la boutique. Compter tous les articles. Mettre à jour le fichier Excel.', 'normale', 'a_faire', '2026-01-22 08:00:00', '2026-01-24'),
(6, 7, 'Nettoyage espace caisse', 'Nettoyer et désinfecter l\'espace de travail. Organiser les documents. Jeter les papiers inutiles.', 'basse', 'termine', '2026-01-21 09:00:00', '2026-01-21'),
(7, 7, 'Vérification tickets de caisse', 'Vérifier que l\'imprimante de tickets fonctionne bien. Remplacer le rouleau si nécessaire. Tester l\'impression.', 'haute', 'en_cours', '2026-01-22 07:30:00', '2026-01-22'),
(8, 7, 'Clôture de caisse journalière', 'Faire la clôture complète de la caisse. Compter toutes les espèces. Vérifier les transactions cartes. Préparer le dépôt bancaire.', 'urgente', 'en_cours', '2026-01-22 08:00:00', '2026-01-22');

-- --------------------------------------------------------

--
-- Structure de la table `tank`
--

CREATE TABLE `tank` (
  `id_tank` int NOT NULL,
  `capacite` decimal(10,2) DEFAULT NULL,
  `id_station` int DEFAULT NULL,
  `id_carburant` int DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `tank`
--

INSERT INTO `tank` (`id_tank`, `capacite`, `id_station`, `id_carburant`) VALUES
(1, 50000.00, 1, 1),
(2, 50000.00, 1, 2),
(3, 80000.00, 1, 3),
(4, 30000.00, 1, 4),
(5, 45000.00, 2, 1),
(6, 45000.00, 2, 2),
(7, 75000.00, 2, 3),
(8, 55000.00, 3, 1),
(9, 55000.00, 3, 2),
(10, 85000.00, 3, 3),
(11, 35000.00, 3, 4),
(12, 40000.00, 3, 5),
(13, 48000.00, 4, 1),
(14, 48000.00, 4, 2),
(15, 78000.00, 4, 3),
(16, 52000.00, 5, 1),
(17, 52000.00, 5, 2),
(18, 82000.00, 5, 3),
(19, 32000.00, 5, 4);

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id_user` int NOT NULL,
  `nom` varchar(100) DEFAULT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','gerant','employe','client','enterprise') NOT NULL DEFAULT 'client'
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id_user`, `nom`, `prenom`, `email`, `password`, `role`) VALUES
(7, 'hdr', 'hamoud', 'hadramihamoud391@gmail.com', '$2y$10$gdoicCfLuwNuPB4.kGHdlelIF.bMcwXtQ7S6DBRIdEZMfak6blSdW', 'client'),
(2, 'Vall', 'Cheikh Elhadrami', 'hadramihamoud34@gmail.com', '$2y$10$3ZFBsP.dQhHOG7ZSnx0Sh.NWpJidLjGDhvtibne2TvuOFotYv1iJO', 'admin'),
(6, 'Ba', 'Ali', 'ba@email.com', '$2y$10$O2T9kvQEM53MXYsqmiaccuaEpyjfA0XbO8/u4PAERiSVXeMsgysYS', 'client'),
(8, 'hdr', 'Ali', 'hadramihamoud@gmail.com', '$2y$10$uikPQ91MHf1h1ZDjvyTJIetDIrRO4HaJvStvJxrvfxfChJPfsA2JO', 'client'),
(9, 'Dupont', 'Jean', 'client@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client'),
(10, 'Martin', 'Sophie', 'sophie@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client'),
(32, 'Test', 'Gerant', 'gerant@gerant.com', '$2y$10$LW9TWR/BlbrCbf1cfmPw.uPbxjp0VUJ6tZdSDunUV0FgYVLZymrvO', 'gerant'),
(13, 'Diallo', 'Amadou', 'amadou@station.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employe'),
(14, 'Kane', 'Fatima', 'fatima@station.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employe'),
(15, 'Sow', 'Mohamed', 'mohamed@station.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employe'),
(33, 'Test', 'Emploi', 'emploi@emoloi.com', '$2y$10$z1BB.ZgJzLv3asKSezCQEuUhKRpFYBIirQ1aADWSQaZP4CoJaU9dm', 'employe'),
(20, 'ca', 'Babe', 'ca28@gmail.com', '$2y$10$bOsWAEmWS6.xso.P//mrleuexuWMBE1G6W9YFeo0a.U.apUom8FVK', 'client'),
(21, 'Admin', 'Admin', 'admin@gmail.com', '$2y$10$SNtPiK3AVZqn6Lielf83VOXVck1B4XnTIJfIC5L4vF56OqGoVSe8a', 'admin'),
(24, 'gerant1', 'gerant1', 'gerant1@gmail.com', '$2y$10$wJihYS.BJgJTq3mn3ems7.fsP3A6WmlGHNMU.LEFQ/Oz/qpglkxM.', 'gerant'),
(25, 'gerant2', 'gerant2', 'gerant2@gmail.com', '$2y$10$C2Dys3szpQMbSZbJWAswsOcPgX9LwzHmB/CJX2aIHXh1XTNFce1zq', 'gerant'),
(26, 'baba', 'Ali', 'alibaba@gmail.com', '$2y$10$3S7/mXe7A2EzDc0ri2evnO2oLmV0Tyk3SSahzX6/rxIhhHHU497WO', 'client'),
(31, 'Test', 'Utilisateur', 'test@test.com', '$2y$10$Wy1u4ijq2UAw8vKAduMwp.a7kcdfbRn0dOeTtIB9OgYW1p6b.f/lK', 'client'),
(30, 'hdr', 'dgrg', '24119@supnum.mr', '$2y$10$ZIcK5F5kz4h5iDu7qKwkmuptRIxhcJ6jSSPObDHdBoiJv3bfZT3KK', 'employe'),
(34, 'sidi', 'Ab', '24065@supnum.mr', '$2y$10$BkPPcZY6R5E2S4JhcX9QQe..WBAyePq55ki/biI2jj/QNpAkWX0Cu', 'admin'),
(35, 'Admin', 'System', 'admin2@gmail.com', '$2y$10$HASH_DU_MOT_DE_PASSE', 'admin'),
(38, 'Zepe', 'BTT', 'enterprise@email.com', '$2y$10$mzFrUx3VHJUW.4QpPqX/keJGoSruYIQV2YhPn1TozM0vdFCezA8j2', 'enterprise');

-- --------------------------------------------------------

--
-- Structure de la table `vente`
--

CREATE TABLE `vente` (
  `id_vente` int NOT NULL,
  `id_employe` int DEFAULT NULL,
  `id_carburant` int DEFAULT NULL,
  `quantite` decimal(10,2) DEFAULT NULL,
  `montant` decimal(10,2) DEFAULT NULL,
  `date_vente` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `vente`
--

INSERT INTO `vente` (`id_vente`, `id_employe`, `id_carburant`, `quantite`, `montant`, `date_vente`) VALUES
(1, 1, 2, 35.50, 16862.50, '2024-11-28 08:15:00'),
(2, 1, 3, 50.00, 26000.00, '2024-11-28 09:30:00'),
(3, 2, 1, 40.00, 19400.00, '2024-11-28 10:45:00'),
(4, 3, 2, 45.20, 21646.00, '2024-11-28 11:20:00'),
(5, 1, 4, 25.00, 9625.00, '2024-11-28 12:00:00'),
(6, 2, 3, 55.00, 28600.00, '2024-11-28 13:15:00'),
(7, 3, 1, 38.75, 18682.50, '2024-11-28 14:30:00'),
(8, 1, 2, 42.00, 19950.00, '2024-11-28 15:45:00'),
(9, 1, 3, 48.00, 24960.00, '2024-11-21 09:00:00'),
(10, 2, 2, 35.00, 16625.00, '2024-11-21 10:30:00'),
(11, 3, 1, 40.50, 19845.00, '2024-11-21 14:00:00'),
(12, 1, 4, 30.00, 11550.00, '2024-11-22 08:30:00'),
(13, 2, 3, 52.00, 27040.00, '2024-11-22 11:15:00'),
(14, 3, 2, 38.00, 18050.00, '2024-11-22 15:45:00'),
(15, 1, 2, 40.00, 19000.00, '2024-10-15 10:00:00'),
(16, 2, 3, 50.00, 25750.00, '2024-10-15 14:30:00'),
(17, 3, 1, 35.50, 17202.50, '2024-10-16 09:15:00'),
(18, 1, 4, 28.00, 10640.00, '2024-10-16 13:00:00'),
(19, 7, 1, 45.00, 21825.00, '2026-01-22 08:30:00'),
(20, 7, 2, 38.50, 18335.00, '2026-01-22 09:15:00'),
(21, 7, 3, 52.00, 27040.00, '2026-01-22 10:00:00'),
(22, 7, 1, 30.00, 14550.00, '2026-01-22 11:30:00'),
(23, 7, 2, 42.00, 20020.00, '2026-01-22 12:45:00'),
(24, 7, 3, 55.00, 28600.00, '2026-01-21 08:30:00'),
(25, 7, 1, 48.00, 23280.00, '2026-01-21 10:15:00'),
(26, 7, 2, 35.00, 16660.00, '2026-01-21 13:00:00'),
(31, 3, 7, 50.00, 25000.00, '2026-02-27 15:24:28'),
(28, 7, 1, 40.00, 19400.00, '2026-01-20 09:00:00'),
(29, 7, 3, 50.00, 26000.00, '2026-01-20 11:30:00'),
(30, 7, 2, 44.00, 20970.00, '2026-01-20 14:00:00'),
(32, 7, 1, 42.00, 20370.00, '2026-02-28 07:00:00'),
(33, 7, 2, 35.50, 16862.50, '2026-02-28 08:00:00'),
(34, 3, 3, 60.00, 31500.00, '2026-02-28 08:30:00'),
(35, 7, 1, 50.00, 24250.00, '2026-02-28 09:00:00'),
(36, 3, 2, 28.00, 13440.00, '2026-02-28 09:30:00'),
(37, 7, 4, 20.00, 7800.00, '2026-02-28 10:00:00'),
(38, 3, 1, 45.00, 21825.00, '2026-02-28 10:30:00'),
(39, 7, 3, 55.00, 28875.00, '2026-02-28 11:00:00'),
(40, 3, 2, 30.00, 14400.00, '2026-02-28 12:00:00'),
(41, 7, 1, 38.00, 18430.00, '2026-02-28 13:00:00'),
(42, 3, 3, 70.00, 36750.00, '2026-02-28 14:00:00'),
(43, 7, 2, 25.00, 11875.00, '2026-02-28 15:00:00'),
(44, 3, 1, 52.00, 25220.00, '2026-02-28 16:00:00'),
(45, 7, 4, 15.00, 5850.00, '2026-02-28 17:00:00'),
(46, 3, 2, 40.00, 19200.00, '2026-02-28 18:00:00'),
(47, 7, 3, 48.00, 25200.00, '2026-02-28 19:00:00'),
(48, 3, 1, 33.00, 16005.00, '2026-02-28 20:00:00'),
(49, 7, 1, 48.00, 23280.00, '2026-03-01 07:00:00'),
(50, 3, 3, 65.00, 34125.00, '2026-03-01 08:00:00'),
(51, 7, 2, 32.00, 15200.00, '2026-03-01 09:00:00'),
(52, 3, 1, 55.00, 26675.00, '2026-03-01 10:00:00'),
(53, 7, 4, 18.00, 7020.00, '2026-03-01 11:00:00'),
(54, 3, 2, 42.00, 20160.00, '2026-03-01 12:00:00'),
(55, 7, 3, 58.00, 30450.00, '2026-03-01 13:00:00'),
(56, 3, 1, 36.00, 17460.00, '2026-03-01 14:00:00'),
(57, 7, 2, 44.00, 20900.00, '2026-03-01 15:00:00'),
(58, 3, 3, 75.00, 39375.00, '2026-03-01 16:00:00'),
(59, 7, 1, 40.00, 19400.00, '2026-03-01 17:00:00'),
(60, 3, 4, 22.00, 8580.00, '2026-03-01 18:00:00'),
(61, 7, 2, 50.00, 23750.00, '2026-03-01 19:00:00'),
(62, 3, 3, 45.00, 23625.00, '2026-03-01 20:00:00'),
(63, 7, 3, 80.00, 42000.00, '2026-03-02 07:00:00'),
(64, 3, 1, 45.00, 21825.00, '2026-03-02 08:00:00'),
(65, 7, 2, 38.00, 18050.00, '2026-03-02 09:00:00'),
(66, 3, 4, 25.00, 9750.00, '2026-03-02 10:00:00'),
(67, 7, 1, 60.00, 29100.00, '2026-03-02 11:00:00'),
(68, 3, 3, 55.00, 28875.00, '2026-03-02 12:00:00'),
(69, 7, 2, 50.00, 23750.00, '2026-03-02 13:00:00'),
(70, 3, 1, 35.00, 16975.00, '2026-03-02 14:00:00'),
(71, 7, 4, 30.00, 11700.00, '2026-03-02 15:00:00'),
(72, 3, 2, 48.00, 23040.00, '2026-03-02 16:00:00'),
(73, 7, 3, 62.00, 32550.00, '2026-03-02 17:00:00'),
(74, 3, 1, 42.00, 20370.00, '2026-03-02 18:00:00'),
(75, 7, 2, 28.00, 13300.00, '2026-03-02 19:00:00'),
(76, 3, 4, 16.00, 6240.00, '2026-03-02 20:00:00'),
(77, 3, 1, 50.00, 24250.00, '2026-03-03 07:00:00'),
(78, 7, 3, 72.00, 37800.00, '2026-03-03 08:00:00'),
(79, 3, 2, 35.00, 16625.00, '2026-03-03 09:00:00'),
(80, 7, 1, 44.00, 21340.00, '2026-03-03 10:00:00'),
(81, 3, 4, 20.00, 7800.00, '2026-03-03 11:00:00'),
(82, 7, 2, 55.00, 26125.00, '2026-03-03 12:00:00'),
(83, 3, 3, 68.00, 35700.00, '2026-03-03 13:00:00'),
(84, 7, 1, 38.00, 18430.00, '2026-03-03 14:00:00'),
(85, 3, 2, 42.00, 20160.00, '2026-03-03 15:00:00'),
(86, 7, 4, 28.00, 10920.00, '2026-03-03 16:00:00'),
(87, 3, 1, 60.00, 29100.00, '2026-03-03 17:00:00'),
(88, 7, 3, 50.00, 26250.00, '2026-03-03 18:00:00'),
(89, 3, 2, 36.00, 17100.00, '2026-03-03 19:00:00'),
(90, 7, 1, 55.00, 26675.00, '2026-03-03 20:00:00'),
(91, 7, 2, 40.00, 19000.00, '2026-03-04 07:00:00'),
(92, 3, 1, 55.00, 26675.00, '2026-03-04 08:00:00'),
(93, 7, 3, 78.00, 40950.00, '2026-03-04 09:00:00'),
(94, 3, 4, 15.00, 5850.00, '2026-03-04 10:00:00'),
(95, 7, 1, 42.00, 20370.00, '2026-03-04 11:00:00'),
(96, 3, 2, 38.00, 18050.00, '2026-03-04 12:00:00'),
(97, 7, 3, 60.00, 31500.00, '2026-03-04 13:00:00'),
(98, 3, 1, 48.00, 23280.00, '2026-03-04 14:00:00'),
(99, 7, 2, 52.00, 24700.00, '2026-03-04 15:00:00'),
(100, 3, 4, 32.00, 12480.00, '2026-03-04 16:00:00'),
(101, 7, 1, 35.00, 16975.00, '2026-03-04 17:00:00'),
(102, 3, 3, 65.00, 34125.00, '2026-03-04 18:00:00'),
(103, 7, 2, 30.00, 14250.00, '2026-03-04 19:00:00'),
(104, 3, 1, 44.00, 21340.00, '2026-03-04 20:00:00'),
(105, 3, 3, 85.00, 44625.00, '2026-03-05 07:00:00'),
(106, 7, 1, 50.00, 24250.00, '2026-03-05 08:00:00'),
(107, 3, 2, 45.00, 21375.00, '2026-03-05 09:00:00'),
(108, 7, 4, 22.00, 8580.00, '2026-03-05 10:00:00'),
(109, 3, 1, 58.00, 28130.00, '2026-03-05 11:00:00'),
(110, 7, 3, 70.00, 36750.00, '2026-03-05 12:00:00'),
(111, 3, 2, 36.00, 17100.00, '2026-03-05 13:00:00'),
(112, 7, 1, 44.00, 21340.00, '2026-03-05 14:00:00'),
(113, 3, 4, 18.00, 7020.00, '2026-03-05 15:00:00'),
(114, 7, 2, 55.00, 26125.00, '2026-03-05 16:00:00'),
(115, 3, 3, 60.00, 31500.00, '2026-03-05 17:00:00'),
(116, 7, 1, 40.00, 19400.00, '2026-03-05 18:00:00'),
(117, 3, 2, 48.00, 22800.00, '2026-03-05 19:00:00'),
(118, 7, 4, 25.00, 9750.00, '2026-03-05 20:00:00'),
(119, 3, 1, 62.00, 30070.00, '2026-03-05 21:00:00'),
(120, 7, 1, 46.00, 22310.00, '2026-03-06 07:00:00'),
(121, 3, 3, 72.00, 37800.00, '2026-03-06 08:00:00'),
(122, 7, 2, 38.00, 18050.00, '2026-03-06 09:00:00'),
(123, 3, 4, 24.00, 9360.00, '2026-03-06 10:00:00'),
(124, 7, 1, 55.00, 26675.00, '2026-03-06 11:00:00'),
(125, 3, 3, 68.00, 35700.00, '2026-03-06 12:00:00'),
(126, 7, 2, 42.00, 19950.00, '2026-03-06 13:00:00'),
(127, 3, 1, 50.00, 24250.00, '2026-03-06 14:00:00'),
(128, 7, 4, 20.00, 7800.00, '2026-03-06 15:00:00'),
(129, 3, 2, 55.00, 26125.00, '2026-03-06 16:00:00'),
(130, 7, 3, 80.00, 42000.00, '2026-03-06 17:00:00'),
(131, 3, 1, 38.00, 18430.00, '2026-03-06 18:00:00'),
(132, 7, 2, 32.00, 15200.00, '2026-03-06 19:00:00'),
(133, 3, 3, 52.00, 27300.00, '2026-03-06 20:00:00'),
(134, 7, 3, 80.00, 42000.00, '2026-03-07 07:00:00'),
(135, 3, 1, 45.00, 21825.00, '2026-03-07 08:00:00'),
(136, 7, 2, 35.00, 16625.00, '2026-03-07 09:00:00'),
(137, 3, 4, 20.00, 7800.00, '2026-03-07 10:00:00'),
(138, 7, 1, 60.00, 29100.00, '2026-03-07 11:00:00'),
(139, 3, 3, 55.00, 28875.00, '2026-03-07 12:00:00'),
(140, 7, 2, 48.00, 22800.00, '2026-03-07 13:00:00'),
(141, 3, 1, 38.00, 18430.00, '2026-03-07 14:00:00'),
(142, 7, 4, 26.00, 10140.00, '2026-03-07 15:00:00'),
(143, 3, 2, 44.00, 20900.00, '2026-03-07 16:00:00'),
(144, 7, 3, 65.00, 34125.00, '2026-03-07 17:00:00'),
(145, 3, 1, 52.00, 25220.00, '2026-03-07 18:00:00'),
(146, 7, 2, 30.00, 14250.00, '2026-03-07 19:00:00'),
(147, 3, 3, 70.00, 36750.00, '2026-03-07 20:00:00'),
(148, 3, 2, 52.00, 24700.00, '2026-03-08 07:00:00'),
(149, 7, 3, 75.00, 39375.00, '2026-03-08 08:00:00'),
(150, 3, 1, 40.00, 19400.00, '2026-03-08 09:00:00'),
(151, 7, 4, 28.00, 10920.00, '2026-03-08 10:00:00'),
(152, 3, 2, 44.00, 20900.00, '2026-03-08 11:00:00'),
(153, 7, 1, 52.00, 25220.00, '2026-03-08 12:00:00'),
(154, 3, 3, 62.00, 32550.00, '2026-03-08 13:00:00'),
(155, 7, 2, 30.00, 14250.00, '2026-03-08 14:00:00'),
(156, 3, 1, 58.00, 28130.00, '2026-03-08 15:00:00'),
(157, 7, 4, 18.00, 7020.00, '2026-03-08 16:00:00'),
(158, 3, 3, 88.00, 46200.00, '2026-03-08 17:00:00'),
(159, 7, 1, 42.00, 20370.00, '2026-03-08 18:00:00'),
(160, 3, 2, 60.00, 28500.00, '2026-03-08 19:00:00'),
(161, 7, 3, 50.00, 26250.00, '2026-03-08 20:00:00'),
(162, 7, 1, 48.00, 23280.00, '2026-03-09 07:00:00'),
(163, 3, 3, 70.00, 36750.00, '2026-03-09 08:00:00'),
(164, 7, 2, 40.00, 19000.00, '2026-03-09 09:00:00'),
(165, 3, 1, 55.00, 26675.00, '2026-03-09 10:00:00'),
(166, 7, 4, 18.00, 7020.00, '2026-03-09 11:00:00'),
(167, 3, 2, 45.00, 21375.00, '2026-03-09 12:00:00'),
(168, 7, 3, 65.00, 34125.00, '2026-03-09 13:00:00'),
(169, 3, 1, 42.00, 20370.00, '2026-03-09 14:00:00'),
(170, 7, 2, 58.00, 27550.00, '2026-03-09 15:00:00'),
(171, 3, 4, 30.00, 11700.00, '2026-03-09 16:00:00'),
(172, 7, 1, 36.00, 17460.00, '2026-03-09 17:00:00'),
(173, 3, 3, 78.00, 40950.00, '2026-03-09 18:00:00'),
(174, 7, 2, 35.00, 16625.00, '2026-03-09 19:00:00'),
(175, 3, 1, 48.00, 23280.00, '2026-03-09 20:00:00'),
(176, 3, 3, 88.00, 46200.00, '2026-03-10 07:00:00'),
(177, 7, 1, 50.00, 24250.00, '2026-03-10 08:00:00'),
(178, 3, 2, 38.00, 18050.00, '2026-03-10 09:00:00'),
(179, 7, 4, 25.00, 9750.00, '2026-03-10 10:00:00'),
(180, 3, 1, 62.00, 30070.00, '2026-03-10 11:00:00'),
(181, 7, 3, 72.00, 37800.00, '2026-03-10 12:00:00'),
(182, 3, 2, 48.00, 22800.00, '2026-03-10 13:00:00'),
(183, 7, 1, 35.00, 16975.00, '2026-03-10 14:00:00'),
(184, 3, 4, 22.00, 8580.00, '2026-03-10 15:00:00'),
(185, 7, 2, 52.00, 24700.00, '2026-03-10 16:00:00'),
(186, 3, 3, 65.00, 34125.00, '2026-03-10 17:00:00'),
(187, 7, 1, 44.00, 21340.00, '2026-03-10 18:00:00'),
(188, 3, 2, 40.00, 19000.00, '2026-03-10 19:00:00'),
(189, 7, 3, 55.00, 28875.00, '2026-03-10 20:00:00'),
(190, 3, 1, 58.00, 28130.00, '2026-03-10 21:00:00'),
(191, 7, 2, 44.00, 20900.00, '2026-03-11 07:00:00'),
(192, 3, 3, 76.00, 39900.00, '2026-03-11 08:00:00'),
(193, 7, 1, 52.00, 25220.00, '2026-03-11 09:00:00'),
(194, 3, 4, 20.00, 7800.00, '2026-03-11 10:00:00'),
(195, 7, 3, 60.00, 31500.00, '2026-03-11 11:00:00'),
(196, 3, 2, 50.00, 23750.00, '2026-03-11 12:00:00'),
(197, 7, 1, 40.00, 19400.00, '2026-03-11 13:00:00'),
(198, 3, 3, 55.00, 28875.00, '2026-03-11 14:00:00'),
(199, 7, 2, 35.00, 16625.00, '2026-03-11 15:00:00'),
(200, 3, 1, 48.00, 23280.00, '2026-03-11 16:00:00'),
(201, 7, 4, 28.00, 10920.00, '2026-03-11 17:00:00'),
(202, 3, 2, 62.00, 29450.00, '2026-03-11 18:00:00'),
(203, 7, 3, 72.00, 37800.00, '2026-03-11 19:00:00'),
(204, 3, 1, 36.00, 17460.00, '2026-03-11 20:00:00'),
(205, 3, 1, 58.00, 28130.00, '2026-03-12 07:00:00'),
(206, 7, 3, 80.00, 42000.00, '2026-03-12 08:00:00'),
(207, 3, 2, 42.00, 19950.00, '2026-03-12 09:00:00'),
(208, 7, 4, 22.00, 8580.00, '2026-03-12 10:00:00'),
(209, 3, 1, 48.00, 23280.00, '2026-03-12 11:00:00'),
(210, 7, 2, 55.00, 26125.00, '2026-03-12 12:00:00'),
(211, 3, 3, 65.00, 34125.00, '2026-03-12 13:00:00'),
(212, 7, 1, 36.00, 17460.00, '2026-03-12 14:00:00'),
(213, 3, 2, 48.00, 22800.00, '2026-03-12 15:00:00'),
(214, 7, 3, 90.00, 47250.00, '2026-03-12 16:00:00'),
(215, 3, 1, 44.00, 21340.00, '2026-03-12 17:00:00'),
(216, 7, 4, 16.00, 6240.00, '2026-03-12 18:00:00'),
(217, 3, 2, 38.00, 18050.00, '2026-03-12 19:00:00'),
(218, 7, 1, 60.00, 29100.00, '2026-03-12 20:00:00'),
(219, 7, 3, 82.00, 43050.00, '2026-03-13 07:00:00'),
(220, 3, 1, 45.00, 21825.00, '2026-03-13 08:00:00'),
(221, 7, 2, 38.00, 18050.00, '2026-03-13 09:00:00'),
(222, 3, 4, 30.00, 11700.00, '2026-03-13 10:00:00'),
(223, 7, 1, 55.00, 26675.00, '2026-03-13 11:00:00'),
(224, 3, 3, 70.00, 36750.00, '2026-03-13 12:00:00'),
(225, 7, 2, 46.00, 21850.00, '2026-03-13 13:00:00'),
(226, 3, 1, 40.00, 19400.00, '2026-03-13 14:00:00'),
(227, 7, 4, 24.00, 9360.00, '2026-03-13 15:00:00'),
(228, 3, 2, 52.00, 24700.00, '2026-03-13 16:00:00'),
(229, 7, 3, 68.00, 35700.00, '2026-03-13 17:00:00'),
(230, 3, 1, 50.00, 24250.00, '2026-03-13 18:00:00'),
(231, 7, 2, 34.00, 16150.00, '2026-03-13 19:00:00'),
(232, 3, 3, 58.00, 30450.00, '2026-03-13 20:00:00'),
(233, 3, 2, 52.00, 24700.00, '2026-03-14 07:00:00'),
(234, 7, 3, 78.00, 40950.00, '2026-03-14 08:00:00'),
(235, 3, 1, 44.00, 21340.00, '2026-03-14 09:00:00'),
(236, 7, 4, 18.00, 7020.00, '2026-03-14 10:00:00'),
(237, 3, 2, 48.00, 22800.00, '2026-03-14 11:00:00'),
(238, 7, 1, 58.00, 28130.00, '2026-03-14 12:00:00'),
(239, 3, 3, 62.00, 32550.00, '2026-03-14 13:00:00'),
(240, 7, 2, 32.00, 15200.00, '2026-03-14 14:00:00'),
(241, 3, 1, 66.00, 32010.00, '2026-03-14 15:00:00'),
(242, 7, 4, 28.00, 10920.00, '2026-03-14 16:00:00'),
(243, 3, 3, 85.00, 44625.00, '2026-03-14 17:00:00'),
(244, 7, 2, 44.00, 20900.00, '2026-03-14 18:00:00'),
(245, 3, 1, 40.00, 19400.00, '2026-03-14 19:00:00'),
(246, 7, 3, 60.00, 31500.00, '2026-03-14 20:00:00'),
(247, 7, 1, 50.00, 24750.00, '2026-03-15 07:00:00'),
(248, 3, 3, 75.00, 39750.00, '2026-03-15 08:00:00'),
(249, 7, 2, 40.00, 19400.00, '2026-03-15 09:00:00'),
(250, 3, 1, 55.00, 27225.00, '2026-03-15 10:00:00'),
(251, 7, 4, 20.00, 7800.00, '2026-03-15 11:00:00'),
(252, 3, 2, 45.00, 21825.00, '2026-03-15 12:00:00'),
(253, 7, 3, 68.00, 36040.00, '2026-03-15 13:00:00'),
(254, 3, 1, 38.00, 18810.00, '2026-03-15 14:00:00'),
(255, 7, 2, 62.00, 30070.00, '2026-03-15 15:00:00'),
(256, 3, 4, 22.00, 8580.00, '2026-03-15 16:00:00'),
(257, 7, 1, 48.00, 23760.00, '2026-03-15 17:00:00'),
(258, 3, 3, 80.00, 42400.00, '2026-03-15 18:00:00'),
(259, 7, 2, 35.00, 16975.00, '2026-03-15 19:00:00'),
(260, 3, 1, 52.00, 25740.00, '2026-03-15 20:00:00'),
(261, 7, 4, 18.00, 7020.00, '2026-03-15 21:00:00'),
(262, 3, 3, 85.00, 45050.00, '2026-03-16 07:00:00'),
(263, 7, 1, 48.00, 23760.00, '2026-03-16 08:00:00'),
(264, 3, 2, 42.00, 20370.00, '2026-03-16 09:00:00'),
(265, 7, 4, 25.00, 9750.00, '2026-03-16 10:00:00'),
(266, 3, 1, 60.00, 29700.00, '2026-03-16 11:00:00'),
(267, 7, 3, 72.00, 38160.00, '2026-03-16 12:00:00'),
(268, 3, 2, 50.00, 24250.00, '2026-03-16 13:00:00'),
(269, 7, 1, 35.00, 17325.00, '2026-03-16 14:00:00'),
(270, 3, 4, 30.00, 11700.00, '2026-03-16 15:00:00'),
(271, 7, 2, 55.00, 26675.00, '2026-03-16 16:00:00'),
(272, 3, 3, 65.00, 34450.00, '2026-03-16 17:00:00'),
(273, 7, 1, 44.00, 21780.00, '2026-03-16 18:00:00'),
(274, 3, 2, 38.00, 18430.00, '2026-03-16 19:00:00'),
(275, 7, 3, 58.00, 30740.00, '2026-03-16 20:00:00'),
(276, 7, 2, 44.00, 21340.00, '2026-03-17 07:00:00'),
(277, 3, 3, 80.00, 42400.00, '2026-03-17 08:00:00'),
(278, 7, 1, 52.00, 25740.00, '2026-03-17 09:00:00'),
(279, 3, 4, 22.00, 8580.00, '2026-03-17 10:00:00'),
(280, 7, 3, 65.00, 34450.00, '2026-03-17 11:00:00'),
(281, 3, 2, 48.00, 23280.00, '2026-03-17 12:00:00'),
(282, 7, 1, 40.00, 19800.00, '2026-03-17 13:00:00'),
(283, 3, 3, 58.00, 30740.00, '2026-03-17 14:00:00'),
(284, 7, 2, 36.00, 17460.00, '2026-03-17 15:00:00'),
(285, 3, 1, 55.00, 27225.00, '2026-03-17 16:00:00'),
(286, 7, 4, 28.00, 10920.00, '2026-03-17 17:00:00'),
(287, 3, 3, 90.00, 47700.00, '2026-03-17 18:00:00'),
(288, 7, 1, 42.00, 20790.00, '2026-03-17 19:00:00'),
(289, 3, 2, 60.00, 29100.00, '2026-03-17 20:00:00'),
(290, 3, 1, 55.00, 27225.00, '2026-03-18 07:00:00'),
(291, 7, 3, 78.00, 41340.00, '2026-03-18 08:00:00'),
(292, 3, 2, 38.00, 18430.00, '2026-03-18 09:00:00'),
(293, 7, 4, 28.00, 10920.00, '2026-03-18 10:00:00'),
(294, 3, 1, 48.00, 23760.00, '2026-03-18 11:00:00'),
(295, 7, 2, 55.00, 26675.00, '2026-03-18 12:00:00'),
(296, 3, 3, 70.00, 37100.00, '2026-03-18 13:00:00'),
(297, 7, 1, 42.00, 20790.00, '2026-03-18 14:00:00'),
(298, 3, 4, 20.00, 7800.00, '2026-03-18 15:00:00'),
(299, 7, 2, 62.00, 30070.00, '2026-03-18 16:00:00'),
(300, 3, 3, 82.00, 43460.00, '2026-03-18 17:00:00'),
(301, 7, 1, 50.00, 24750.00, '2026-03-18 18:00:00'),
(302, 3, 2, 44.00, 21340.00, '2026-03-18 19:00:00'),
(303, 7, 3, 60.00, 31800.00, '2026-03-18 20:00:00'),
(304, 7, 3, 90.00, 47700.00, '2026-03-19 07:00:00'),
(305, 3, 1, 50.00, 24750.00, '2026-03-19 08:00:00'),
(306, 7, 2, 40.00, 19400.00, '2026-03-19 09:00:00'),
(307, 3, 4, 20.00, 7800.00, '2026-03-19 10:00:00'),
(308, 7, 1, 58.00, 28710.00, '2026-03-19 11:00:00'),
(309, 3, 3, 72.00, 38160.00, '2026-03-19 12:00:00'),
(310, 7, 2, 45.00, 21825.00, '2026-03-19 13:00:00'),
(311, 3, 1, 35.00, 17325.00, '2026-03-19 14:00:00'),
(312, 7, 4, 32.00, 12480.00, '2026-03-19 15:00:00'),
(313, 3, 2, 52.00, 25220.00, '2026-03-19 16:00:00'),
(314, 7, 3, 65.00, 34450.00, '2026-03-19 17:00:00'),
(315, 3, 1, 48.00, 23760.00, '2026-03-19 18:00:00'),
(316, 7, 2, 38.00, 18430.00, '2026-03-19 19:00:00'),
(317, 3, 3, 78.00, 41340.00, '2026-03-19 20:00:00'),
(318, 3, 2, 55.00, 26675.00, '2026-03-20 07:00:00'),
(319, 7, 3, 82.00, 43460.00, '2026-03-20 08:00:00'),
(320, 3, 1, 44.00, 21780.00, '2026-03-20 09:00:00'),
(321, 7, 4, 30.00, 11700.00, '2026-03-20 10:00:00'),
(322, 3, 2, 48.00, 23280.00, '2026-03-20 11:00:00'),
(323, 7, 1, 60.00, 29700.00, '2026-03-20 12:00:00'),
(324, 3, 3, 65.00, 34450.00, '2026-03-20 13:00:00'),
(325, 7, 2, 32.00, 15520.00, '2026-03-20 14:00:00'),
(326, 3, 1, 55.00, 27225.00, '2026-03-20 15:00:00'),
(327, 7, 3, 95.00, 50350.00, '2026-03-20 16:00:00'),
(328, 3, 2, 42.00, 20370.00, '2026-03-20 17:00:00'),
(329, 7, 1, 38.00, 18810.00, '2026-03-20 18:00:00'),
(330, 3, 4, 25.00, 9750.00, '2026-03-20 19:00:00'),
(331, 7, 3, 68.00, 36040.00, '2026-03-20 20:00:00'),
(332, 3, 2, 50.00, 24250.00, '2026-03-20 21:00:00'),
(333, 7, 1, 46.00, 22770.00, '2026-03-21 07:00:00'),
(334, 3, 3, 75.00, 39750.00, '2026-03-21 08:00:00'),
(335, 7, 2, 38.00, 18430.00, '2026-03-21 09:00:00'),
(336, 3, 1, 52.00, 25740.00, '2026-03-21 10:00:00'),
(337, 7, 4, 22.00, 8580.00, '2026-03-21 11:00:00'),
(338, 3, 2, 50.00, 24250.00, '2026-03-21 12:00:00'),
(339, 7, 3, 68.00, 36040.00, '2026-03-21 13:00:00'),
(340, 3, 1, 40.00, 19800.00, '2026-03-21 14:00:00'),
(341, 7, 2, 55.00, 26675.00, '2026-03-21 15:00:00'),
(342, 3, 4, 18.00, 7020.00, '2026-03-21 16:00:00'),
(343, 7, 1, 62.00, 30690.00, '2026-03-21 17:00:00'),
(344, 3, 3, 80.00, 42400.00, '2026-03-21 18:00:00'),
(345, 7, 2, 42.00, 20370.00, '2026-03-21 19:00:00'),
(346, 3, 1, 36.00, 17820.00, '2026-03-21 20:00:00'),
(347, 3, 3, 88.00, 46640.00, '2026-03-22 07:00:00'),
(348, 7, 1, 55.00, 27225.00, '2026-03-22 08:00:00'),
(349, 3, 2, 42.00, 20370.00, '2026-03-22 09:00:00'),
(350, 7, 4, 25.00, 9750.00, '2026-03-22 10:00:00'),
(351, 3, 1, 58.00, 28710.00, '2026-03-22 11:00:00'),
(352, 7, 3, 72.00, 38160.00, '2026-03-22 12:00:00'),
(353, 3, 2, 48.00, 23280.00, '2026-03-22 13:00:00'),
(354, 7, 1, 36.00, 17820.00, '2026-03-22 14:00:00'),
(355, 3, 4, 30.00, 11700.00, '2026-03-22 15:00:00'),
(356, 7, 2, 60.00, 29100.00, '2026-03-22 16:00:00'),
(357, 3, 3, 70.00, 37100.00, '2026-03-22 17:00:00'),
(358, 7, 1, 44.00, 21780.00, '2026-03-22 18:00:00'),
(359, 3, 2, 52.00, 25220.00, '2026-03-22 19:00:00'),
(360, 7, 3, 58.00, 30740.00, '2026-03-22 20:00:00'),
(361, 7, 2, 50.00, 24250.00, '2026-03-23 07:00:00'),
(362, 3, 3, 80.00, 42400.00, '2026-03-23 08:00:00'),
(363, 7, 1, 44.00, 21780.00, '2026-03-23 09:00:00'),
(364, 3, 4, 18.00, 7020.00, '2026-03-23 10:00:00'),
(365, 7, 2, 55.00, 26675.00, '2026-03-23 11:00:00'),
(366, 3, 1, 48.00, 23760.00, '2026-03-23 12:00:00'),
(367, 7, 3, 65.00, 34450.00, '2026-03-23 13:00:00'),
(368, 3, 2, 35.00, 16975.00, '2026-03-23 14:00:00'),
(369, 7, 1, 60.00, 29700.00, '2026-03-23 15:00:00'),
(370, 3, 4, 26.00, 10140.00, '2026-03-23 16:00:00'),
(371, 7, 2, 48.00, 23280.00, '2026-03-23 17:00:00'),
(372, 3, 3, 92.00, 48760.00, '2026-03-23 18:00:00'),
(373, 7, 1, 38.00, 18810.00, '2026-03-23 19:00:00'),
(374, 3, 2, 44.00, 21340.00, '2026-03-23 20:00:00'),
(375, 3, 1, 60.00, 29700.00, '2026-03-24 07:00:00'),
(376, 7, 3, 85.00, 45050.00, '2026-03-24 08:00:00'),
(377, 3, 2, 45.00, 21825.00, '2026-03-24 09:00:00'),
(378, 7, 4, 28.00, 10920.00, '2026-03-24 10:00:00'),
(379, 3, 1, 50.00, 24750.00, '2026-03-24 11:00:00'),
(380, 7, 2, 58.00, 28130.00, '2026-03-24 12:00:00'),
(381, 3, 3, 70.00, 37100.00, '2026-03-24 13:00:00'),
(382, 7, 1, 38.00, 18810.00, '2026-03-24 14:00:00'),
(383, 3, 4, 22.00, 8580.00, '2026-03-24 15:00:00'),
(384, 7, 3, 78.00, 41340.00, '2026-03-24 16:00:00'),
(385, 3, 2, 55.00, 26675.00, '2026-03-24 17:00:00'),
(386, 7, 1, 46.00, 22770.00, '2026-03-24 18:00:00'),
(387, 3, 3, 60.00, 31800.00, '2026-03-24 19:00:00'),
(388, 7, 2, 40.00, 19400.00, '2026-03-24 20:00:00'),
(389, 7, 3, 92.00, 48760.00, '2026-03-25 07:00:00'),
(390, 3, 1, 52.00, 25740.00, '2026-03-25 08:00:00'),
(391, 7, 2, 42.00, 20370.00, '2026-03-25 09:00:00'),
(392, 3, 4, 20.00, 7800.00, '2026-03-25 10:00:00'),
(393, 7, 1, 60.00, 29700.00, '2026-03-25 11:00:00'),
(394, 3, 3, 75.00, 39750.00, '2026-03-25 12:00:00'),
(395, 7, 2, 50.00, 24250.00, '2026-03-25 13:00:00'),
(396, 3, 1, 40.00, 19800.00, '2026-03-25 14:00:00'),
(397, 7, 4, 35.00, 13650.00, '2026-03-25 15:00:00'),
(398, 3, 2, 58.00, 28130.00, '2026-03-25 16:00:00'),
(399, 7, 3, 80.00, 42400.00, '2026-03-25 17:00:00'),
(400, 3, 1, 44.00, 21780.00, '2026-03-25 18:00:00'),
(401, 7, 2, 36.00, 17460.00, '2026-03-25 19:00:00'),
(402, 3, 3, 65.00, 34450.00, '2026-03-25 20:00:00'),
(403, 7, 1, 52.00, 25740.00, '2026-03-25 21:00:00'),
(404, 3, 2, 55.00, 26675.00, '2026-03-26 07:00:00'),
(405, 7, 3, 80.00, 42400.00, '2026-03-26 08:00:00'),
(406, 3, 1, 46.00, 22770.00, '2026-03-26 09:00:00'),
(407, 7, 4, 22.00, 8580.00, '2026-03-26 10:00:00'),
(408, 3, 2, 48.00, 23280.00, '2026-03-26 11:00:00'),
(409, 7, 1, 58.00, 28710.00, '2026-03-26 12:00:00'),
(410, 3, 3, 68.00, 36040.00, '2026-03-26 13:00:00'),
(411, 7, 2, 32.00, 15520.00, '2026-03-26 14:00:00'),
(412, 3, 1, 50.00, 24750.00, '2026-03-26 15:00:00'),
(413, 7, 3, 88.00, 46640.00, '2026-03-26 16:00:00'),
(414, 3, 4, 28.00, 10920.00, '2026-03-26 17:00:00'),
(415, 7, 2, 55.00, 26675.00, '2026-03-26 18:00:00'),
(416, 3, 1, 42.00, 20790.00, '2026-03-26 19:00:00'),
(417, 7, 3, 72.00, 38160.00, '2026-03-26 20:00:00'),
(418, 7, 1, 50.00, 24750.00, '2026-03-27 07:00:00'),
(419, 3, 3, 78.00, 41340.00, '2026-03-27 08:00:00'),
(420, 7, 2, 40.00, 19400.00, '2026-03-27 09:00:00'),
(421, 3, 1, 55.00, 27225.00, '2026-03-27 10:00:00'),
(422, 7, 4, 25.00, 9750.00, '2026-03-27 11:00:00'),
(423, 3, 2, 45.00, 21825.00, '2026-03-27 12:00:00'),
(424, 7, 3, 70.00, 37100.00, '2026-03-27 13:00:00'),
(425, 3, 1, 38.00, 18810.00, '2026-03-27 14:00:00'),
(426, 7, 2, 60.00, 29100.00, '2026-03-27 15:00:00'),
(427, 3, 4, 20.00, 7800.00, '2026-03-27 16:00:00'),
(428, 7, 1, 44.00, 21780.00, '2026-03-27 17:00:00'),
(429, 3, 3, 85.00, 45050.00, '2026-03-27 18:00:00'),
(430, 7, 2, 48.00, 23280.00, '2026-03-27 19:00:00'),
(431, 3, 1, 62.00, 30690.00, '2026-03-27 20:00:00'),
(432, 3, 3, 95.00, 50350.00, '2026-03-28 07:00:00'),
(433, 7, 1, 55.00, 27225.00, '2026-03-28 08:00:00'),
(434, 3, 2, 48.00, 23280.00, '2026-03-28 09:00:00'),
(435, 7, 4, 30.00, 11700.00, '2026-03-28 10:00:00'),
(436, 3, 1, 62.00, 30690.00, '2026-03-28 11:00:00'),
(437, 7, 3, 82.00, 43460.00, '2026-03-28 12:00:00'),
(438, 3, 2, 52.00, 25220.00, '2026-03-28 13:00:00'),
(439, 7, 1, 40.00, 19800.00, '2026-03-28 14:00:00'),
(440, 3, 4, 24.00, 9360.00, '2026-03-28 15:00:00'),
(441, 7, 2, 65.00, 31525.00, '2026-03-28 16:00:00'),
(442, 3, 3, 75.00, 39750.00, '2026-03-28 17:00:00'),
(443, 7, 1, 48.00, 23760.00, '2026-03-28 18:00:00'),
(444, 3, 2, 38.00, 18430.00, '2026-03-28 19:00:00'),
(445, 7, 3, 90.00, 47700.00, '2026-03-28 20:00:00'),
(446, 3, 1, 50.00, 24750.00, '2026-03-28 21:00:00'),
(447, 7, 2, 55.00, 26675.00, '2026-03-29 07:00:00'),
(448, 3, 3, 85.00, 45050.00, '2026-03-29 08:00:00'),
(449, 7, 1, 48.00, 23760.00, '2026-03-29 09:00:00'),
(450, 3, 4, 20.00, 7800.00, '2026-03-29 10:00:00'),
(451, 7, 2, 58.00, 28130.00, '2026-03-29 11:00:00'),
(452, 3, 1, 55.00, 27225.00, '2026-03-29 12:00:00'),
(453, 7, 3, 72.00, 38160.00, '2026-03-29 13:00:00'),
(454, 3, 2, 38.00, 18430.00, '2026-03-29 14:00:00'),
(455, 7, 1, 65.00, 32175.00, '2026-03-29 15:00:00'),
(456, 3, 4, 28.00, 10920.00, '2026-03-29 16:00:00'),
(457, 7, 3, 95.00, 50350.00, '2026-03-29 17:00:00'),
(458, 3, 2, 50.00, 24250.00, '2026-03-29 18:00:00'),
(459, 7, 1, 44.00, 21780.00, '2026-03-29 19:00:00'),
(460, 3, 3, 68.00, 36040.00, '2026-03-29 20:00:00'),
(461, 3, 1, 58.00, 28710.00, '2026-03-30 07:00:00'),
(462, 7, 3, 90.00, 47700.00, '2026-03-30 08:00:00'),
(463, 3, 2, 45.00, 21825.00, '2026-03-30 09:00:00'),
(464, 7, 4, 28.00, 10920.00, '2026-03-30 10:00:00'),
(465, 3, 1, 52.00, 25740.00, '2026-03-30 11:00:00'),
(466, 7, 2, 60.00, 29100.00, '2026-03-30 12:00:00'),
(467, 3, 3, 75.00, 39750.00, '2026-03-30 13:00:00'),
(468, 7, 1, 42.00, 20790.00, '2026-03-30 14:00:00'),
(469, 3, 4, 22.00, 8580.00, '2026-03-30 15:00:00'),
(470, 7, 3, 82.00, 43460.00, '2026-03-30 16:00:00'),
(471, 3, 2, 55.00, 26675.00, '2026-03-30 17:00:00'),
(472, 7, 1, 48.00, 23760.00, '2026-03-30 18:00:00'),
(473, 3, 3, 98.00, 51940.00, '2026-03-30 19:00:00'),
(474, 7, 2, 40.00, 19400.00, '2026-03-30 20:00:00'),
(475, 3, 1, 65.00, 32175.00, '2026-03-30 21:00:00');

-- --------------------------------------------------------

--
-- Structure de la table `vente_pompe`
--

CREATE TABLE `vente_pompe` (
  `id_vente` int NOT NULL,
  `id_pompe` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `quantite` decimal(10,2) NOT NULL,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `montant_total` decimal(10,2) NOT NULL,
  `date_vente` datetime DEFAULT CURRENT_TIMESTAMP,
  `mode_paiement` varchar(20) DEFAULT 'especes'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `vente_pompe`
--

INSERT INTO `vente_pompe` (`id_vente`, `id_pompe`, `id_user`, `quantite`, `prix_unitaire`, `montant_total`, `date_vente`, `mode_paiement`) VALUES
(1, 1, 7, 45.50, 485.00, 22067.50, '2026-01-02 22:51:31', 'carte'),
(2, 2, 7, 38.20, 485.00, 18527.00, '2026-01-02 22:51:31', 'especes'),
(3, 3, 8, 52.00, 475.00, 24700.00, '2026-01-01 22:51:31', 'carte'),
(4, 5, 7, 60.30, 520.00, 31356.00, '2025-12-31 22:51:31', 'carte'),
(5, 6, 8, 55.00, 520.00, 28600.00, '2025-12-30 22:51:31', 'especes');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `alerte_cuve`
--
ALTER TABLE `alerte_cuve`
  ADD PRIMARY KEY (`id_alerte`);

--
-- Index pour la table `avis`
--
ALTER TABLE `avis`
  ADD PRIMARY KEY (`id_avis`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_station` (`id_station`);

--
-- Index pour la table `carburant`
--
ALTER TABLE `carburant`
  ADD PRIMARY KEY (`id_carburant`);

--
-- Index pour la table `cuve`
--
ALTER TABLE `cuve`
  ADD PRIMARY KEY (`id_cuve`);

--
-- Index pour la table `employe`
--
ALTER TABLE `employe`
  ADD PRIMARY KEY (`id_employe`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_station` (`id_station`);

--
-- Index pour la table `employe_station`
--
ALTER TABLE `employe_station`
  ADD PRIMARY KEY (`id_employe`);

--
-- Index pour la table `entreprise`
--
ALTER TABLE `entreprise`
  ADD PRIMARY KEY (`id_entreprise`);

--
-- Index pour la table `gerant_station`
--
ALTER TABLE `gerant_station`
  ADD PRIMARY KEY (`id_gerant_station`);

--
-- Index pour la table `groupe_manuve`
--
ALTER TABLE `groupe_manuve`
  ADD PRIMARY KEY (`id_groupe`);

--
-- Index pour la table `instruction`
--
ALTER TABLE `instruction`
  ADD PRIMARY KEY (`id_instruction`),
  ADD KEY `idx_poste` (`poste`),
  ADD KEY `idx_date` (`date_creation`);

--
-- Index pour la table `intervention`
--
ALTER TABLE `intervention`
  ADD PRIMARY KEY (`id_intervention`);

--
-- Index pour la table `mouvement_carburant`
--
ALTER TABLE `mouvement_carburant`
  ADD PRIMARY KEY (`id_mouvement`);

--
-- Index pour la table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`id_notification`);

--
-- Index pour la table `paiement`
--
ALTER TABLE `paiement`
  ADD PRIMARY KEY (`id_paiement`),
  ADD KEY `id_vente` (`id_vente`);

--
-- Index pour la table `planing_manuve`
--
ALTER TABLE `planing_manuve`
  ADD PRIMARY KEY (`id_planing`),
  ADD KEY `id_groupe` (`id_groupe`);

--
-- Index pour la table `planning`
--
ALTER TABLE `planning`
  ADD PRIMARY KEY (`id_planning`);

--
-- Index pour la table `pompe`
--
ALTER TABLE `pompe`
  ADD PRIMARY KEY (`id_pompe`);

--
-- Index pour la table `presence`
--
ALTER TABLE `presence`
  ADD PRIMARY KEY (`id_presence`);

--
-- Index pour la table `prix`
--
ALTER TABLE `prix`
  ADD PRIMARY KEY (`id_prix`),
  ADD KEY `id_station` (`id_station`),
  ADD KEY `id_carburant` (`id_carburant`);

--
-- Index pour la table `station`
--
ALTER TABLE `station`
  ADD PRIMARY KEY (`id_station`),
  ADD KEY `id_entreprise` (`id_entreprise`),
  ADD KEY `fk_station_gerant` (`id_gerant`);

--
-- Index pour la table `tache`
--
ALTER TABLE `tache`
  ADD PRIMARY KEY (`id_tache`);

--
-- Index pour la table `tank`
--
ALTER TABLE `tank`
  ADD PRIMARY KEY (`id_tank`),
  ADD KEY `id_station` (`id_station`),
  ADD KEY `id_carburant` (`id_carburant`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `vente`
--
ALTER TABLE `vente`
  ADD PRIMARY KEY (`id_vente`),
  ADD KEY `id_employe` (`id_employe`),
  ADD KEY `id_carburant` (`id_carburant`);

--
-- Index pour la table `vente_pompe`
--
ALTER TABLE `vente_pompe`
  ADD PRIMARY KEY (`id_vente`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `alerte_cuve`
--
ALTER TABLE `alerte_cuve`
  MODIFY `id_alerte` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT pour la table `avis`
--
ALTER TABLE `avis`
  MODIFY `id_avis` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT pour la table `carburant`
--
ALTER TABLE `carburant`
  MODIFY `id_carburant` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `cuve`
--
ALTER TABLE `cuve`
  MODIFY `id_cuve` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `employe`
--
ALTER TABLE `employe`
  MODIFY `id_employe` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `employe_station`
--
ALTER TABLE `employe_station`
  MODIFY `id_employe` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `entreprise`
--
ALTER TABLE `entreprise`
  MODIFY `id_entreprise` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT pour la table `gerant_station`
--
ALTER TABLE `gerant_station`
  MODIFY `id_gerant_station` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `groupe_manuve`
--
ALTER TABLE `groupe_manuve`
  MODIFY `id_groupe` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `instruction`
--
ALTER TABLE `instruction`
  MODIFY `id_instruction` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT pour la table `intervention`
--
ALTER TABLE `intervention`
  MODIFY `id_intervention` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT pour la table `mouvement_carburant`
--
ALTER TABLE `mouvement_carburant`
  MODIFY `id_mouvement` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT pour la table `notification`
--
ALTER TABLE `notification`
  MODIFY `id_notification` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT pour la table `paiement`
--
ALTER TABLE `paiement`
  MODIFY `id_paiement` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=460;

--
-- AUTO_INCREMENT pour la table `planing_manuve`
--
ALTER TABLE `planing_manuve`
  MODIFY `id_planing` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT pour la table `planning`
--
ALTER TABLE `planning`
  MODIFY `id_planning` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT pour la table `pompe`
--
ALTER TABLE `pompe`
  MODIFY `id_pompe` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `presence`
--
ALTER TABLE `presence`
  MODIFY `id_presence` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT pour la table `prix`
--
ALTER TABLE `prix`
  MODIFY `id_prix` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=109;

--
-- AUTO_INCREMENT pour la table `station`
--
ALTER TABLE `station`
  MODIFY `id_station` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `tache`
--
ALTER TABLE `tache`
  MODIFY `id_tache` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `tank`
--
ALTER TABLE `tank`
  MODIFY `id_tank` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT pour la table `vente`
--
ALTER TABLE `vente`
  MODIFY `id_vente` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=476;

--
-- AUTO_INCREMENT pour la table `vente_pompe`
--
ALTER TABLE `vente_pompe`
  MODIFY `id_vente` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
