SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =========================================================
-- SUPPRESSION DES TABLES EXISTANTES
-- =========================================================
DROP TABLE IF EXISTS `FILM_ACTEUR`;
DROP TABLE IF EXISTS `FILM_REALISATEUR`;
DROP TABLE IF EXISTS `SEANCE_FILM`;
DROP TABLE IF EXISTS `SEANCE_SALLE`;
DROP TABLE IF EXISTS `SEANCE_ADMIN`;
DROP TABLE IF EXISTS `RESERVATION_COMPTE`;
DROP TABLE IF EXISTS `RESERVATION_OFFRE`;
DROP TABLE IF EXISTS `RESERVATION_SEANCE`;
DROP TABLE IF EXISTS `AVISNOTE_COMPTE`;
DROP TABLE IF EXISTS `AVISNOTE_FILM`;
DROP TABLE IF EXISTS `CINEMA_SALLE`;

DROP TABLE IF EXISTS `ACTEUR`;
DROP TABLE IF EXISTS `REALISATEUR`;
DROP TABLE IF EXISTS `FILM`;
DROP TABLE IF EXISTS `SEANCE`;
DROP TABLE IF EXISTS `ADMIN`;
DROP TABLE IF EXISTS `COMPTE`;
DROP TABLE IF EXISTS `RESERVATION`;
DROP TABLE IF EXISTS `OFFRE`;
DROP TABLE IF EXISTS `AVISNOTE`;
DROP TABLE IF EXISTS `AVISNOTe`;
DROP TABLE IF EXISTS `CINEMA`;
DROP TABLE IF EXISTS `SALLE`;

-- =========================================================
-- CRÉATION DES TABLES PRINCIPALES
-- =========================================================
CREATE TABLE `SALLE` (
  `id_salle` VARCHAR(36) NOT NULL,
  `numero_salle` VARCHAR(255) NOT NULL,
  `nbr_places` INT NOT NULL,
  PRIMARY KEY (`id_salle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `CINEMA` (
  `id_cinema` VARCHAR(36) NOT NULL,
  `nom_cinema` VARCHAR(255) NOT NULL,
  `ville_cinema` VARCHAR(255) NOT NULL,
  `rue_cinema` VARCHAR(255) NOT NULL,
  `nombre_salles` INT NOT NULL,
  `heure_ouverture` VARCHAR(20),
  `heure_fermeture` VARCHAR(20),
  `ouvert_fermé` TINYINT(1) DEFAULT 1,
  `code_postal` VARCHAR(10) NOT NULL,
  `presentation_cinema` TEXT,
  `tel_cinema` VARCHAR(20),
  `accesibilité` VARCHAR(255),
  PRIMARY KEY (`id_cinema`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `COMPTE` (
  `id_compte` VARCHAR(36) NOT NULL,
  `mail_compte` VARCHAR(255) NOT NULL,
  `mdp_compte` VARCHAR(255) NOT NULL,
  `nom_client` VARCHAR(255) NOT NULL,
  `pre_client` VARCHAR(255) NOT NULL,
  `adresse_client` VARCHAR(255),
  `ville_client` VARCHAR(255),
  `cp_client` VARCHAR(10),
  `portable_client` VARCHAR(20),
  `date_naissance_client` DATE,
  `actualités` TINYINT(1) DEFAULT 0,
  PRIMARY KEY (`id_compte`),
  UNIQUE KEY `uq_compte_mail` (`mail_compte`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ADMIN` (
  `id_admin` VARCHAR(36) NOT NULL,
  `nom_admin` VARCHAR(255) NOT NULL,
  `pre_admin` VARCHAR(255) NOT NULL,
  `mail_admin` VARCHAR(255) NOT NULL,
  `portable_admin` VARCHAR(20),
  `identifiant_admin` VARCHAR(100) NOT NULL,
  `mdp_admin` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `uq_admin_identifiant` (`identifiant_admin`),
  CONSTRAINT `fk_admin_compte`
    FOREIGN KEY (`id_admin`) REFERENCES `COMPTE` (`id_compte`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `FILM` (
  `id_film` VARCHAR(36) NOT NULL,
  `titre_film` VARCHAR(255) NOT NULL,
  `affiche_film` VARCHAR(255),
  `date_sortie` DATE,
  `synopsis` TEXT,
  `genre` VARCHAR(255),
  `durée` VARCHAR(20),
  `nationalité` VARCHAR(255),
  `restriction` VARCHAR(100),
  `langue_film` VARCHAR(100),
  PRIMARY KEY (`id_film`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `SEANCE` (
  `id_seance` VARCHAR(36) NOT NULL,
  `date_seance` DATE NOT NULL,
  `heure_seance` VARCHAR(10) NOT NULL,
  `duree_seance` VARCHAR(20),
  `version` VARCHAR(20) NOT NULL DEFAULT 'VF',
  `nbr_places_disponibles` INT NOT NULL,
  PRIMARY KEY (`id_seance`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `RESERVATION` (
  `id_reservation` VARCHAR(36) NOT NULL,
  `reference_reservation` VARCHAR(30) NOT NULL,
  `date_reservation` DATE NOT NULL,
  `nbr_places_reservation` INT NOT NULL,
  `statut` ENUM('Brouillon', 'Confirmée', 'Annulée') NOT NULL DEFAULT 'Confirmée',
  `moyen_paiement` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id_reservation`),
  UNIQUE KEY `uq_reservation_reference` (`reference_reservation`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `OFFRE` (
  `id_offre` VARCHAR(36) NOT NULL,
  `libelle_offre` VARCHAR(255) NOT NULL,
  `tarif` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`id_offre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `AVISNOTE` (
  `id_avis` VARCHAR(36) NOT NULL,
  `note_spectateur` TINYINT NOT NULL CHECK (`note_spectateur` BETWEEN 1 AND 5),
  `avis_spectateur` TEXT NOT NULL,
  `date_avis` DATE NOT NULL,
  `compte_avis` VARCHAR(36) NOT NULL,
  PRIMARY KEY (`id_avis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `REALISATEUR` (
  `id_real` VARCHAR(36) NOT NULL,
  `nom_real` VARCHAR(255) NOT NULL,
  `pre_real` VARCHAR(255) NOT NULL,
  `date_naissance_real` DATE,
  `presentation_real` TEXT,
  `prochaine_sortie_real` VARCHAR(255),
  PRIMARY KEY (`id_real`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ACTEUR` (
  `id_acteur` VARCHAR(36) NOT NULL,
  `nom_acteur` VARCHAR(255) NOT NULL,
  `pre_acteur` VARCHAR(255) NOT NULL,
  `pays_acteur` VARCHAR(100),
  `presentation_acteur` TEXT,
  PRIMARY KEY (`id_acteur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- CRÉATION DES TABLES DE JOINTURE
-- =========================================================
CREATE TABLE `CINEMA_SALLE` (
  `id_cinema` VARCHAR(36) NOT NULL,
  `id_salle` VARCHAR(36) NOT NULL,
  PRIMARY KEY (`id_cinema`, `id_salle`),
  UNIQUE KEY `uq_cinema_salle_salle` (`id_salle`),
  CONSTRAINT `fk_cs_cinema` FOREIGN KEY (`id_cinema`)
    REFERENCES `CINEMA` (`id_cinema`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cs_salle` FOREIGN KEY (`id_salle`)
    REFERENCES `SALLE` (`id_salle`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `SEANCE_SALLE` (
  `id_seance` VARCHAR(36) NOT NULL,
  `id_salle` VARCHAR(36) NOT NULL,
  PRIMARY KEY (`id_seance`),
  CONSTRAINT `fk_ss_seance` FOREIGN KEY (`id_seance`)
    REFERENCES `SEANCE` (`id_seance`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ss_salle` FOREIGN KEY (`id_salle`)
    REFERENCES `SALLE` (`id_salle`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `SEANCE_FILM` (
  `id_seance` VARCHAR(36) NOT NULL,
  `id_film` VARCHAR(36) NOT NULL,
  PRIMARY KEY (`id_seance`),
  CONSTRAINT `fk_sf_seance` FOREIGN KEY (`id_seance`)
    REFERENCES `SEANCE` (`id_seance`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sf_film` FOREIGN KEY (`id_film`)
    REFERENCES `FILM` (`id_film`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `SEANCE_ADMIN` (
  `id_seance` VARCHAR(36) NOT NULL,
  `id_admin` VARCHAR(36) NOT NULL,
  PRIMARY KEY (`id_seance`),
  CONSTRAINT `fk_sa_seance` FOREIGN KEY (`id_seance`)
    REFERENCES `SEANCE` (`id_seance`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sa_admin` FOREIGN KEY (`id_admin`)
    REFERENCES `ADMIN` (`id_admin`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `RESERVATION_COMPTE` (
  `id_reservation` VARCHAR(36) NOT NULL,
  `id_compte` VARCHAR(36) NOT NULL,
  PRIMARY KEY (`id_reservation`),
  CONSTRAINT `fk_rc_reservation` FOREIGN KEY (`id_reservation`)
    REFERENCES `RESERVATION` (`id_reservation`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rc_compte` FOREIGN KEY (`id_compte`)
    REFERENCES `COMPTE` (`id_compte`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `RESERVATION_OFFRE` (
  `id_reservation` VARCHAR(36) NOT NULL,
  `id_offre` VARCHAR(36) NOT NULL,
  PRIMARY KEY (`id_reservation`),
  CONSTRAINT `fk_ro_reservation` FOREIGN KEY (`id_reservation`)
    REFERENCES `RESERVATION` (`id_reservation`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ro_offre` FOREIGN KEY (`id_offre`)
    REFERENCES `OFFRE` (`id_offre`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `RESERVATION_SEANCE` (
  `id_reservation` VARCHAR(36) NOT NULL,
  `id_seance` VARCHAR(36) NOT NULL,
  PRIMARY KEY (`id_reservation`),
  CONSTRAINT `fk_rs_reservation` FOREIGN KEY (`id_reservation`)
    REFERENCES `RESERVATION` (`id_reservation`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rs_seance` FOREIGN KEY (`id_seance`)
    REFERENCES `SEANCE` (`id_seance`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `AVISNOTE_COMPTE` (
  `id_avis` VARCHAR(36) NOT NULL,
  `id_compte` VARCHAR(36) NOT NULL,
  PRIMARY KEY (`id_avis`),
  CONSTRAINT `fk_ac_avis` FOREIGN KEY (`id_avis`)
    REFERENCES `AVISNOTE` (`id_avis`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ac_compte` FOREIGN KEY (`id_compte`)
    REFERENCES `COMPTE` (`id_compte`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `AVISNOTE_FILM` (
  `id_avis` VARCHAR(36) NOT NULL,
  `id_film` VARCHAR(36) NOT NULL,
  PRIMARY KEY (`id_avis`),
  CONSTRAINT `fk_af_avis` FOREIGN KEY (`id_avis`)
    REFERENCES `AVISNOTE` (`id_avis`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_af_film` FOREIGN KEY (`id_film`)
    REFERENCES `FILM` (`id_film`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `FILM_ACTEUR` (
  `id_film` VARCHAR(36) NOT NULL,
  `id_acteur` VARCHAR(36) NOT NULL,
  PRIMARY KEY (`id_film`, `id_acteur`),
  CONSTRAINT `fk_fa_film` FOREIGN KEY (`id_film`)
    REFERENCES `FILM` (`id_film`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_fa_acteur` FOREIGN KEY (`id_acteur`)
    REFERENCES `ACTEUR` (`id_acteur`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `FILM_REALISATEUR` (
  `id_film` VARCHAR(36) NOT NULL,
  `id_real` VARCHAR(36) NOT NULL,
  PRIMARY KEY (`id_film`, `id_real`),
  CONSTRAINT `fk_fr_film` FOREIGN KEY (`id_film`)
    REFERENCES `FILM` (`id_film`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_fr_realisateur` FOREIGN KEY (`id_real`)
    REFERENCES `REALISATEUR` (`id_real`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- JEU DE DONNÉES : CINÉMAS (12 cinémas CineForAll Rhône-Alpes)
-- =========================================================
INSERT INTO `CINEMA` (`id_cinema`, `nom_cinema`, `ville_cinema`, `rue_cinema`, `nombre_salles`, `heure_ouverture`, `heure_fermeture`, `ouvert_fermé`, `code_postal`, `presentation_cinema`, `tel_cinema`, `accesibilité`) VALUES
('cin-0001', 'CineForAll Lyon Part-Dieu', 'Lyon', '12 rue de la République', 8, '09:30', '23:30', 1, '69003', 'Multiplexe phare du réseau CineForAll au cœur de Lyon, équipé IMAX et Dolby Atmos.', '0472112233', 'Accessible PMR'),
('cin-0002', 'CineForAll Grenoble Europole', 'Grenoble', '4 avenue Alsace-Lorraine', 6, '10:00', '23:00', 1, '38000', 'Complexe moderne proche de la gare de Grenoble proposant VOSTFR et VF.', '0476123456', 'Accessible PMR'),
('cin-0003', 'CineForAll Annecy Centre', 'Annecy', '21 quai Jules Philippe', 5, '10:00', '22:30', 1, '74000', 'Cinéma convivial en centre-ville d’Annecy avec programmation grand public et art & essai.', '0450112233', 'Accessible PMR'),
('cin-0004', 'CineForAll Villeurbanne Gratte-Ciel', 'Villeurbanne', '31 avenue Henri Barbusse', 6, '10:00', '23:00', 1, '69100', 'Cinéma de quartier modernisé au pied du métro Gratte-Ciel.', '0478998877', 'Accessible PMR'),
('cin-0005', 'CineForAll Saint-Étienne Châteaucreux', 'Saint-Étienne', '5 esplanade de France', 7, '09:30', '23:30', 1, '42000', 'Grand complexe stéphanois avec 7 salles tout confort et espace détente.', '0477223344', 'Accessible PMR'),
('cin-0006', 'CineForAll Bourg-en-Bresse', 'Bourg-en-Bresse', '14 avenue de la Gare', 4, '10:00', '23:00', 1, '01000', 'Cinéma familial à deux pas de la gare de Bourg-en-Bresse.', '0474102030', 'Accessible PMR'),
('cin-0007', 'CineForAll Oyonnax', 'Oyonnax', '6 place de la Mairie', 3, '14:00', '22:30', 1, '01100', 'Cinéma de proximité proposant les dernières sorties nationales.', '0474778899', 'Accessible PMR'),
('cin-0008', 'CineForAll Annonay', 'Annonay', '9 rue des Tanneurs', 3, '14:00', '22:30', 1, '07100', 'Cinéma chaleureux au centre d’Annonay.', '0475334455', 'Accès PMR partiel'),
('cin-0009', 'CineForAll Aubenas', 'Aubenas', '22 boulevard du Midi', 4, '14:00', '22:30', 1, '07200', 'Complexe ardéchois de 4 salles climatisées.', '0475667788', 'Accessible PMR'),
('cin-0010', 'CineForAll Valence Pôle 2', 'Valence', '3 avenue Victor Hugo', 5, '10:00', '23:00', 1, '26000', 'Cinéma moderne de 5 salles en plein centre de Valence.', '0475445566', 'Accessible PMR'),
('cin-0011', 'CineForAll Vienne Centre', 'Vienne', '17 cours Brillier', 4, '13:30', '23:00', 1, '38200', 'Cinéma historique rénové avec son numérique immersif.', '0474859674', 'Accessible PMR'),
('cin-0012', 'CineForAll Chambéry Curial', 'Chambéry', '8 rue Croix d’Or', 4, '10:00', '22:30', 1, '73000', 'Cinéma savoyard mêlant blockbusters et séances spéciales.', '0479123456', 'Accessible PMR');

-- =========================================================
-- JEU DE DONNÉES : SALLES
-- =========================================================
INSERT INTO `SALLE` (`id_salle`, `numero_salle`, `nbr_places`) VALUES
('sal-0001', 'Salle 1', 280),
('sal-0002', 'Salle 2', 220),
('sal-0003', 'Salle 3', 180),
('sal-0004', 'Salle 4', 150),
('sal-0005', 'Salle 1', 210),
('sal-0006', 'Salle 4', 140),
('sal-0007', 'Salle 1', 190),
('sal-0008', 'Salle 1', 200),
('sal-0009', 'Salle 1', 240),
('sal-0010', 'Salle 1', 160),
('sal-0011', 'Salle 1', 120),
('sal-0012', 'Salle 1', 110),
('sal-0013', 'Salle 1', 130),
('sal-0014', 'Salle 1', 175),
('sal-0015', 'Salle 1', 145),
('sal-0016', 'Salle 1', 155);

-- =========================================================
-- JEU DE DONNÉES : COMPTES & ADMINS
-- =========================================================
INSERT INTO `COMPTE` (`id_compte`, `mail_compte`, `mdp_compte`, `nom_client`, `pre_client`, `adresse_client`, `ville_client`, `cp_client`, `portable_client`, `date_naissance_client`, `actualités`) VALUES
('cpt-0001', 'lea.dupont@email.fr', '$2y$10$hashLeaDupont01', 'Dupont', 'Léa', '12 rue de la République', 'Lyon', '69003', '0600000000', '2004-03-12', 1),
('cpt-0002', 'lucas.martin@mail.fr', '$2y$10$hashLucasMartin02', 'Martin', 'Lucas', '14 Rue Victor Hugo', 'Lyon', '69002', '0611223344', '2001-05-14', 1),
('cpt-0003', 'ines.diallo@mail.fr', '$2y$10$hashInesDiallo03', 'Diallo', 'Inès', '8 Quai Saint-Antoine', 'Lyon', '69002', '0622334455', '2003-09-23', 1),
('cpt-0004', 'karim.benali@mail.fr', '$2y$10$hashKarimBenali04', 'Benali', 'Karim', '25 Avenue Jean Jaurès', 'Lyon', '69007', '0633445566', '1998-02-11', 0),
('cpt-0005', 'chloe.bernard@mail.fr', '$2y$10$hashChloeBernard05', 'Bernard', 'Chloé', '3 Rue de la Charité', 'Lyon', '69002', '0644556677', '1995-11-30', 1),
('cpt-0006', 'antoine.dubois@mail.fr', '$2y$10$hashAntoineDubois06', 'Dubois', 'Antoine', '92 Cours Gambetta', 'Lyon', '69003', '0655667788', '1992-07-04', 0),
('cpt-0007', 'camille.robert@mail.fr', '$2y$10$hashCamilleRobert07', 'Robert', 'Camille', '19 Rue Garibaldi', 'Lyon', '69006', '0666778899', '1999-12-19', 1),
('cpt-0008', 'admin.maxime@cineforall.fr', '$2y$10$hashAdminMaxime08', 'Richard', 'Maxime', '41 Rue de Marseille', 'Lyon', '69007', '0701020304', '1990-03-28', 0),
('cpt-0009', 'admin.hugo@cineforall.fr', '$2y$10$hashAdminHugo09', 'Durand', 'Hugo', '6 Place des Terreaux', 'Lyon', '69001', '0702030405', '1989-08-15', 0),
('cpt-0010', 'admin.emma@cineforall.fr', '$2y$10$hashAdminEmma10', 'Simon', 'Emma', '30 Rue Paul Bert', 'Lyon', '69003', '0703040506', '1987-06-21', 0);

INSERT INTO `ADMIN` (`id_admin`, `nom_admin`, `pre_admin`, `mail_admin`, `portable_admin`, `identifiant_admin`, `mdp_admin`) VALUES
('cpt-0008', 'Richard', 'Maxime', 'admin.maxime@cineforall.fr', '0701020304', 'mrichard', '$2y$10$adminhash08'),
('cpt-0009', 'Durand', 'Hugo', 'admin.hugo@cineforall.fr', '0702030405', 'hdurand', '$2y$10$adminhash09'),
('cpt-0010', 'Simon', 'Emma', 'admin.emma@cineforall.fr', '0703040506', 'esimon', '$2y$10$adminhash10');

-- =========================================================
-- JEU DE DONNÉES : FILMS (Catalogue des maquettes)
-- =========================================================
INSERT INTO `FILM` (`id_film`, `titre_film`, `affiche_film`, `date_sortie`, `synopsis`, `genre`, `durée`, `nationalité`, `restriction`, `langue_film`) VALUES
('flm-0001', 'Dune : Troisième partie', 'dune_3.jpg', '2026-12-18', 'Douze ans après son accession au trône impérial, Paul Atréides fait face aux complots qui menacent Arrakis et son peuple.', 'Science-fiction / Aventure', '2h36', 'Américaine', 'Interdit -12 ans', 'VF / VOSTFR'),
('flm-0002', 'Hunger Games : Lever de soleil sur la moisson', 'hg_lever_soleil.jpg', '2026-11-18', 'Vingt-quatre ans avant Katniss Everdeen, le jeune Haymitch Abernathy est tiré au sort pour participer aux 50e Hunger Games.', 'Action / Science-fiction', '2h38', 'Américaine', 'Interdit -16 ans', 'VF / VOSTFR'),
('flm-0003', 'Avatar : Fire and Ash', 'avatar_fire_ash.jpg', '2026-12-16', 'Jake Sully et Neytiri affrontent une nouvelle tribu Na’vi liée au feu alors que la menace humaine plane toujours sur Pandora.', 'Science-fiction / Aventure', '3h17', 'Américaine', 'Tous publics', 'VF / VOSTFR'),
('flm-0004', 'Kaamelott : Deuxième volet (Partie 2)', 'kaamelott_2_p2.jpg', '2026-11-11', 'Arthur et les chevaliers de la Table Ronde repartent en quête pour sauver le royaume de Logres de nouvelles menaces.', 'Aventure / Drame / Historique', '2h19', 'Française', 'Tous publics', 'Français'),
('flm-0005', 'Godzilla Minus Zero', 'godzilla_minus_zero.jpg', '2026-11-04', 'Alors que le Japon se reconstruit, une nouvelle apparition du titan bouleverse l’équilibre fragile de l’archipel.', 'Action / Science-fiction', '2h15', 'Japonaise', 'Interdit -12 ans', 'VF / VOSTFR'),
('flm-0006', 'Angry Birds - La grande envolée', 'angry_birds_3.jpg', '2026-11-25', 'Red, Chuck et Bombe embarquent dans une aventure rocambolesque à travers de nouvelles îles mystérieuses.', 'Aventure / Comédie / Animation', '1h55', 'Américaine', 'Tous publics', 'VF'),
('flm-0007', 'I Play Rocky', 'i_play_rocky.jpg', '2026-11-18', 'L’histoire vraie et obstinée d’un jeune acteur inconnu déterminé à écrire et incarner Rocky Balboa sur grand écran.', 'Drame / Biopic', '2h08', 'Américaine', 'Tous publics', 'VF / VOSTFR'),
('flm-0008', 'Marsupilami', 'marsupilami_2026.jpg', '2026-12-02', 'Une expédition en Palombie tourne au chaos lorsque des aventuriers croisent la route du célèbre animal à la longue queue.', 'Aventure / Comédie', '1h39', 'Française', 'Tous publics', 'Français'),
('flm-0009', 'Le Diable s’habille en Prada 2', 'diable_prada_2.jpg', '2026-11-04', 'Miranda Priestly doit affronter le déclin de la presse papier et retrouve son ancienne assistante devenue une rivale influente.', 'Comédie / Drame', '1h59', 'Américaine', 'Tous publics', 'VF / VOSTFR'),
('flm-0010', 'Scrooge', 'scrooge.jpg', '2026-11-10', 'À la veille de Noël, le vieil avare Ebenezer Scrooge reçoit la visite de trois esprits qui vont bouleverser sa vision de la vie.', 'Aventure / Drame / Fantastique', '1h56', 'Britannique', 'Tous publics', 'VF / VOSTFR');

-- =========================================================
-- JEU DE DONNÉES : RÉALISATEURS & ACTEURS
-- =========================================================
INSERT INTO `REALISATEUR` (`id_real`, `nom_real`, `pre_real`, `date_naissance_real`, `presentation_real`, `prochaine_sortie_real`) VALUES
('rea-0001', 'Villeneuve', 'Denis', '1967-10-03', 'Réalisateur canadien acclamé pour Dune, Blade Runner 2049 et Premier Contact.', 'James Bond (2028)'),
('rea-0002', 'Lawrence', 'Francis', '1971-03-26', 'Réalisateur américain célèbre pour la saga Hunger Games et Je suis une légende.', 'Constantine 2'),
('rea-0003', 'Cameron', 'James', '1954-08-16', 'Cinéaste canadien pionnier des effets visuels (Avatar, Titanic, Terminator).', 'Avatar 4'),
('rea-0004', 'Astier', 'Alexandre', '1974-06-16', 'Auteur, réalisateur et compositeur lyonnais créateur de l’univers Kaamelott.', 'Kaamelott : Troisième volet'),
('rea-0005', 'Yamazaki', 'Takashi', '1964-06-12', 'Réalisateur japonais oscarisé pour les effets visuels de Godzilla Minus One.', 'Projet SF japonais'),
('rea-0006', 'Rice', 'John', '1970-05-14', 'Réalisateur d’animation américain spécialisé dans la comédie familiale.', 'Projet animation 2028'),
('rea-0007', 'Farrelly', 'Peter', '1956-12-17', 'Réalisateur américain oscarisé pour Green Book.', 'Comédie dramatique'),
('rea-0008', 'Lacheau', 'Philippe', '1980-06-25', 'Réalisateur et acteur français spécialisé dans les comédies d’aventure.', 'Nouvelle comédie française'),
('rea-0009', 'Frankel', 'David', '1959-04-02', 'Réalisateur américain connu pour Le Diable s’habille en Prada et Marley & Moi.', 'Comédie romantique'),
('rea-0010', 'Donnelly', 'Stephen', '1982-09-10', 'Réalisateur britannique spécialisé dans le cinéma fantastique et familial.', 'Conte d’hiver');

INSERT INTO `ACTEUR` (`id_acteur`, `nom_acteur`, `pre_acteur`, `pays_acteur`, `presentation_acteur`) VALUES
('act-0001', 'Chalamet', 'Timothée', 'États-Unis', 'Tête d’affiche mondiale incarnant Paul Atréides dans la saga Dune.'),
('act-0002', 'Coleman', 'Zendaya', 'États-Unis', 'Actrice primée aux Emmy Awards, interprète de Chani dans Dune.'),
('act-0003', 'Pattinson', 'Robert', 'Royaume-Uni', 'Acteur britannique reconnu pour The Batman, Tenet et Mickey 17.'),
('act-0004', 'Pugh', 'Florence', 'Royaume-Uni', 'Actrice nommée aux Oscars, interprète de la princesse Irulan.'),
('act-0005', 'Zada', 'Joseph', 'Australie', 'Jeune acteur choisi pour incarner Haymitch Abernathy.'),
('act-0006', 'Worthington', 'Sam', 'Australie', 'Interprète principal de Jake Sully dans la saga Avatar.'),
('act-0007', 'Astier', 'Alexandre', 'France', 'Interprète emblématique du roi Arthur dans Kaamelott.'),
('act-0008', 'Kamiki', 'Ryunosuke', 'Japon', 'Acteur japonais salué pour son rôle dans Godzilla Minus One.'),
('act-0009', 'Sudeikis', 'Jason', 'États-Unis', 'Comédien américain prêtant sa voix à Red dans Angry Birds.'),
('act-0010', 'Ippolito', 'Anthony', 'États-Unis', 'Acteur américain incarnant le jeune Sylvester Stallone.'),
('act-0011', 'Lacheau', 'Philippe', 'France', 'Acteur populaire de comédies familiales françaises.'),
('act-0012', 'Streep', 'Meryl', 'États-Unis', 'Actrice aux trois Oscars, inoubliable Miranda Priestly.'),
('act-0013', 'Evans', 'Luke', 'Royaume-Uni', 'Acteur et chanteur britannique à l’affiche de Scrooge.');

-- =========================================================
-- JEU DE DONNÉES : OFFRES TARIFAIRES (alignées maquette)
-- =========================================================
INSERT INTO `OFFRE` (`id_offre`, `libelle_offre`, `tarif`) VALUES
('off-0001', 'Plein tarif', '11.50 €'),
('off-0002', 'Tarif étudiant', '8.90 €'),
('off-0003', 'Moins de 14 ans', '6.50 €');

-- =========================================================
-- JEU DE DONNÉES : SÉANCES
-- =========================================================
INSERT INTO `SEANCE` (`id_seance`, `date_seance`, `heure_seance`, `duree_seance`, `version`, `nbr_places_disponibles`) VALUES
('sea-0001', '2026-11-10', '20:30', '2h36', 'VF', 12),
('sea-0002', '2026-11-15', '18:15', '3h17', 'VOSTFR', 45),
('sea-0003', '2026-11-10', '20:30', '2h38', 'VF', 88),
('sea-0004', '2026-11-10', '14:00', '1h56', 'VF', 118),
('sea-0005', '2026-11-10', '19:15', '2h36', 'VOSTFR', 55),
('sea-0006', '2026-11-12', '18:00', '2h19', 'VF', 160),
('sea-0007', '2026-11-13', '21:00', '2h15', 'VOSTFR', 95),
('sea-0008', '2026-11-14', '14:30', '1h55', 'VF', 140),
('sea-0009', '2026-11-14', '20:00', '2h08', 'VF', 110),
('sea-0010', '2026-11-15', '16:30', '1h59', 'VF', 130);

-- =========================================================
-- JEU DE DONNÉES : RÉSERVATIONS (références, statuts, paiements)
-- =========================================================
INSERT INTO `RESERVATION` (`id_reservation`, `reference_reservation`, `date_reservation`, `nbr_places_reservation`, `statut`, `moyen_paiement`) VALUES
('res-0001', 'RES-2026-0142', '2026-11-08', 2, 'Confirmée', 'Carte bancaire'),
('res-0002', 'RES-2026-0157', '2026-11-11', 1, 'Confirmée', 'PayPal'),
('res-0003', 'RES-2026-0160', '2026-11-09', 2, 'Confirmée', 'Apple Pay'),
('res-0004', 'RES-2026-0161', '2026-11-09', 3, 'Confirmée', 'Carte bancaire'),
('res-0005', 'RES-2026-0162', '2026-11-10', 1, 'Annulée', 'PayPal'),
('res-0006', 'RES-2026-0163', '2026-11-11', 2, 'Confirmée', 'Carte bancaire'),
('res-0007', 'RES-2026-0164', '2026-11-12', 4, 'Confirmée', 'Apple Pay'),
('res-0008', 'RES-2026-0165', '2026-11-13', 2, 'Brouillon', 'Carte bancaire'),
('res-0009', 'RES-2026-0166', '2026-11-13', 1, 'Confirmée', 'PayPal'),
('res-0010', 'RES-2026-0167', '2026-11-14', 2, 'Confirmée', 'Carte bancaire');

-- =========================================================
-- JEU DE DONNÉES : AVIS & NOTES (entiers de 1 à 5)
-- =========================================================
INSERT INTO `AVISNOTE` (`id_avis`, `note_spectateur`, `avis_spectateur`, `date_avis`, `compte_avis`) VALUES
('avi-0001', 5, 'Un voyage visuel incroyable, la salle 1 rend le film encore plus immersif. Je recommande à fond !', '2026-11-02', 'cpt-0002'),
('avi-0002', 4, 'Très bon rythme et une bande-son parfaite. Un peu long sur la fin mais on ne s’ennuie pas.', '2026-10-30', 'cpt-0003'),
('avi-0003', 5, 'Le meilleur film de SF de l’année, réservation ultra simple sur CineForAll.', '2026-10-28', 'cpt-0004'),
('avi-0004', 5, 'Une claque visuelle et émotionnelle, le meilleur préquel de la saga Hunger Games !', '2026-11-19', 'cpt-0001'),
('avi-0005', 5, 'James Cameron repousse encore les limites du grand spectacle sur Pandora.', '2026-11-16', 'cpt-0005'),
('avi-0006', 4, 'Toujours aussi drôle et épique, un vrai plaisir de retrouver la bande d’Arthur.', '2026-11-13', 'cpt-0006'),
('avi-0007', 5, 'Une mise en scène grandiose et une tension permanente du début à la fin.', '2026-11-14', 'cpt-0007'),
('avi-0008', 4, 'Super film familial, les enfants ont adoré l’humour et les couleurs.', '2026-11-15', 'cpt-0002'),
('avi-0009', 4, 'Un biopic inspirant porté par une interprétation très convaincante.', '2026-11-15', 'cpt-0003'),
('avi-0010', 4, 'Meryl Streep est impériale, une suite rythmée et pleine de répliques cultes.', '2026-11-16', 'cpt-0004');

-- =========================================================
-- REMPLISSAGE DES TABLES DE JOINTURE
-- =========================================================
INSERT INTO `CINEMA_SALLE` (`id_cinema`, `id_salle`) VALUES
('cin-0001', 'sal-0001'),
('cin-0001', 'sal-0002'),
('cin-0001', 'sal-0003'),
('cin-0001', 'sal-0004'),
('cin-0002', 'sal-0005'),
('cin-0002', 'sal-0006'),
('cin-0003', 'sal-0007'),
('cin-0004', 'sal-0008'),
('cin-0005', 'sal-0009'),
('cin-0006', 'sal-0010'),
('cin-0007', 'sal-0011'),
('cin-0008', 'sal-0012'),
('cin-0009', 'sal-0013'),
('cin-0010', 'sal-0014'),
('cin-0011', 'sal-0015'),
('cin-0012', 'sal-0016');

INSERT INTO `SEANCE_SALLE` (`id_seance`, `id_salle`) VALUES
('sea-0001', 'sal-0001'),
('sea-0002', 'sal-0006'),
('sea-0003', 'sal-0002'),
('sea-0004', 'sal-0003'),
('sea-0005', 'sal-0004'),
('sea-0006', 'sal-0007'),
('sea-0007', 'sal-0008'),
('sea-0008', 'sal-0009'),
('sea-0009', 'sal-0010'),
('sea-0010', 'sal-0005');

INSERT INTO `SEANCE_FILM` (`id_seance`, `id_film`) VALUES
('sea-0001', 'flm-0001'),
('sea-0002', 'flm-0003'),
('sea-0003', 'flm-0002'),
('sea-0004', 'flm-0010'),
('sea-0005', 'flm-0001'),
('sea-0006', 'flm-0004'),
('sea-0007', 'flm-0005'),
('sea-0008', 'flm-0006'),
('sea-0009', 'flm-0007'),
('sea-0010', 'flm-0009');

INSERT INTO `SEANCE_ADMIN` (`id_seance`, `id_admin`) VALUES
('sea-0001', 'cpt-0008'),
('sea-0002', 'cpt-0008'),
('sea-0003', 'cpt-0009'),
('sea-0004', 'cpt-0009'),
('sea-0005', 'cpt-0008'),
('sea-0006', 'cpt-0010'),
('sea-0007', 'cpt-0010'),
('sea-0008', 'cpt-0009'),
('sea-0009', 'cpt-0008'),
('sea-0010', 'cpt-0010');

INSERT INTO `RESERVATION_COMPTE` (`id_reservation`, `id_compte`) VALUES
('res-0001', 'cpt-0001'),
('res-0002', 'cpt-0001'),
('res-0003', 'cpt-0002'),
('res-0004', 'cpt-0003'),
('res-0005', 'cpt-0004'),
('res-0006', 'cpt-0005'),
('res-0007', 'cpt-0006'),
('res-0008', 'cpt-0007'),
('res-0009', 'cpt-0002'),
('res-0010', 'cpt-0003');

INSERT INTO `RESERVATION_OFFRE` (`id_reservation`, `id_offre`) VALUES
('res-0001', 'off-0001'),
('res-0002', 'off-0002'),
('res-0003', 'off-0001');

INSERT INTO `RESERVATION_SEANCE` (`id_reservation`, `id_seance`) VALUES
('res-0001', 'sea-0001'),
('res-0002', 'sea-0002'),
('res-0003', 'sea-0003'),
('res-0004', 'sea-0004'),
('res-0005', 'sea-0005'),
('res-0006', 'sea-0006'),
('res-0007', 'sea-0007'),
('res-0008', 'sea-0008'),
('res-0009', 'sea-0009'),
('res-0010', 'sea-0010');

INSERT INTO `AVISNOTE_COMPTE` (`id_avis`, `id_compte`) VALUES
('avi-0001', 'cpt-0002'),
('avi-0002', 'cpt-0003'),
('avi-0003', 'cpt-0004'),
('avi-0004', 'cpt-0001'),
('avi-0005', 'cpt-0005'),
('avi-0006', 'cpt-0006'),
('avi-0007', 'cpt-0007'),
('avi-0008', 'cpt-0002'),
('avi-0009', 'cpt-0003'),
('avi-0010', 'cpt-0004');

INSERT INTO `AVISNOTE_FILM` (`id_avis`, `id_film`) VALUES
('avi-0001', 'flm-0001'),
('avi-0002', 'flm-0001'),
('avi-0003', 'flm-0001'),
('avi-0004', 'flm-0002'),
('avi-0005', 'flm-0003'),
('avi-0006', 'flm-0004'),
('avi-0007', 'flm-0005'),
('avi-0008', 'flm-0006'),
('avi-0009', 'flm-0007'),
('avi-0010', 'flm-0009');

INSERT INTO `FILM_ACTEUR` (`id_film`, `id_acteur`) VALUES
('flm-0001', 'act-0001'),
('flm-0001', 'act-0002'),
('flm-0001', 'act-0003'),
('flm-0001', 'act-0004'),
('flm-0002', 'act-0005'),
('flm-0003', 'act-0006'),
('flm-0004', 'act-0007'),
('flm-0005', 'act-0008'),
('flm-0006', 'act-0009'),
('flm-0007', 'act-0010'),
('flm-0008', 'act-0011'),
('flm-0009', 'act-0012'),
('flm-0010', 'act-0013');

INSERT INTO `FILM_REALISATEUR` (`id_film`, `id_real`) VALUES
('flm-0001', 'rea-0001'),
('flm-0002', 'rea-0002'),
('flm-0003', 'rea-0003'),
('flm-0004', 'rea-0004'),
('flm-0005', 'rea-0005'),
('flm-0006', 'rea-0006'),
('flm-0007', 'rea-0007'),
('flm-0008', 'rea-0008'),
('flm-0009', 'rea-0009'),
('flm-0010', 'rea-0010');

SET FOREIGN_KEY_CHECKS = 1;