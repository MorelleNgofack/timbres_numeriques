-- ============================================================
-- BASE DE DONNÉES : Boutique de Timbres Numériques
-- ============================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS timbres_numeriques
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE timbres_numeriques;

-- ------------------------------------------------------------
-- TABLE : pays
-- ------------------------------------------------------------
CREATE TABLE pays (
    id_pays     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom_pays    VARCHAR(100)  NOT NULL,
    code_pays   CHAR(3)       NOT NULL UNIQUE,
    continent   ENUM('Afrique','Amérique','Asie','Europe','Océanie','Antarctique') NOT NULL,
    drapeau_url VARCHAR(255)  DEFAULT NULL,
    date_ajout  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- TABLE : timbres
-- ------------------------------------------------------------
CREATE TABLE timbres (
    id_timbre     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre         VARCHAR(200)   NOT NULL,
    image_url     VARCHAR(255)   DEFAULT NULL,
    date_parution DATE           DEFAULT NULL,
    description   TEXT           DEFAULT NULL,
    valeur        DECIMAL(10,2)  DEFAULT 0.00,
    devise        VARCHAR(10)    DEFAULT 'EUR',
    id_pays       INT UNSIGNED   NOT NULL,
    date_ajout    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    est_disponible TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT fk_timbre_pays FOREIGN KEY (id_pays)
        REFERENCES pays(id_pays) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- TABLE : utilisateurs
-- ------------------------------------------------------------
CREATE TABLE utilisateurs (
    id_utilisateur  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(100) NOT NULL,
    prenom          VARCHAR(100) NOT NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe    VARCHAR(255) NOT NULL,
    date_inscription DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    est_actif       TINYINT(1)  NOT NULL DEFAULT 1,
    photo_profil    VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- TABLE : administrateurs
-- ------------------------------------------------------------
CREATE TABLE administrateurs (
    id_admin     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom          VARCHAR(100) NOT NULL,
    prenom       VARCHAR(100) NOT NULL,
    email        VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    niveau_acces TINYINT(1)  NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- TABLE : telechargements
-- ------------------------------------------------------------
CREATE TABLE telechargements (
    id_download     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_timbre       INT UNSIGNED NOT NULL,
    id_utilisateur  INT UNSIGNED DEFAULT NULL,
    date_download   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    adresse_ip      VARCHAR(45)  DEFAULT NULL,
    format_fichier  VARCHAR(10)  DEFAULT 'jpg',
    CONSTRAINT fk_dl_timbre FOREIGN KEY (id_timbre)
        REFERENCES timbres(id_timbre) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_dl_utilisateur FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateurs(id_utilisateur) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DONNÉES DE TEST
-- ============================================================

-- Pays
INSERT INTO pays (nom_pays, code_pays, continent, drapeau_url) VALUES
('France',       'FRA', 'Europe',   'images/drapeaux/france.png'),
('Allemagne',    'DEU', 'Europe',   'images/drapeaux/allemagne.png'),
('Maroc',        'MAR', 'Afrique',  'images/drapeaux/maroc.png'),
('Japon',        'JPN', 'Asie',     'images/drapeaux/japon.png'),
('États-Unis',   'USA', 'Amérique', 'images/drapeaux/usa.png'),
('Brésil',       'BRA', 'Amérique', 'images/drapeaux/bresil.png'),
('Australie',    'AUS', 'Océanie',  'images/drapeaux/australie.png');

-- Timbres
INSERT INTO timbres (titre, image_url, date_parution, description, valeur, devise, id_pays, est_disponible) VALUES
('Timbre Tour Eiffel 1889',      'uploads/timbres/tour_eiffel.jpg',     '1889-05-06', 'Timbre commémoratif de l\'inauguration de la Tour Eiffel.', 2.50,  'EUR', 1, 1),
('Timbre Marianne 1944',         'uploads/timbres/marianne.jpg',        '1944-01-01', 'Série classique de la Marianne, symbole de la République.', 1.80,  'EUR', 1, 1),
('Timbre Porte de Brandebourg',  'uploads/timbres/brandebourg.jpg',     '1990-10-03', 'Émis pour la réunification de l\'Allemagne.',               3.00,  'EUR', 2, 1),
('Timbre Mosquée Hassan II',     'uploads/timbres/hassan2.jpg',         '1993-08-30', 'La grande mosquée de Casablanca, fierté du Maroc.',         5.00,  'MAD', 3, 1),
('Timbre Mont Fuji',             'uploads/timbres/fuji.jpg',            '1968-04-20', 'Le mont Fuji, symbole du Japon.',                          150.00, 'JPY', 4, 1),
('Timbre Liberté 1847',          'uploads/timbres/liberte.jpg',         '1847-07-04', 'Premier timbre américain représentant la liberté.',         0.50,  'USD', 5, 1),
('Timbre Christ Rédempteur',     'uploads/timbres/christ.jpg',          '2000-01-01', 'La statue du Christ, symbole du Brésil.',                   1.20,  'BRL', 6, 1),
('Timbre Opéra de Sydney',       'uploads/timbres/opera_sydney.jpg',    '1973-10-20', 'Inauguration de l\'Opéra de Sydney.',                      0.80,  'AUD', 7, 1);

-- Administrateur par défaut  (mot de passe : Admin@123)
-- Niveau 2 = super administrateur : seul à gérer les comptes administrateurs
INSERT INTO administrateurs (nom, prenom, email, mot_de_passe, niveau_acces) VALUES
('Admin', 'Super', 'admin@timbres.local',
 '$2y$12$zuc9YK03Ra8sqviYof7JdeEBWNrFLipkQnyU7Aq14SUjrlZi1J5yK', 2);

-- Utilisateur de test  (mot de passe : User@123)
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, est_actif) VALUES
('Dupont', 'Jean', 'jean.dupont@example.com',
 '$2y$12$hnM.76B5D1IG2fDFL7YB/eHg9ImEvM8QrBM/fYj2GX2Ylah/7uu/y', 1);

-- ============================================================
-- MISES À JOUR DE LA PARTIE ADMINISTRATEUR
-- Pour une base existante, exécuter plutôt les fichiers de
-- database/migrations/ (V1 à V6, dans l.ordre).
-- ============================================================

ALTER TABLE timbres
    ADD COLUMN statut          ENUM('EN_ATTENTE','VALIDE','REJETE') NOT NULL DEFAULT 'VALIDE',
    ADD COLUMN source          VARCHAR(30)   DEFAULT NULL COMMENT 'Origine : manuel, commons...',
    ADD COLUMN ref_externe     VARCHAR(100)  DEFAULT NULL COMMENT 'Identifiant unique chez la source',
    ADD COLUMN source_url      VARCHAR(500)  DEFAULT NULL,
    ADD COLUMN licence         VARCHAR(100)  DEFAULT NULL,
    ADD COLUMN auteur          VARCHAR(255)  DEFAULT NULL,
    ADD COLUMN date_import     DATETIME      DEFAULT NULL,
    ADD COLUMN empreinte_image CHAR(40)      DEFAULT NULL COMMENT 'SHA-1 du fichier source',
    ADD UNIQUE KEY uq_timbre_ref_externe (ref_externe),
    ADD KEY idx_timbre_statut (statut),
    ADD KEY idx_timbre_empreinte (empreinte_image);

CREATE TABLE IF NOT EXISTS references_exclues (
    id_exclusion    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_externe     VARCHAR(100) NOT NULL,
    titre           VARCHAR(200) DEFAULT NULL,
    motif           VARCHAR(255) DEFAULT NULL,
    exclu_par       VARCHAR(150) DEFAULT NULL,
    date_exclusion  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_exclusion_ref (ref_externe)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Alignement sur le dossier d'analyse (voir migrations/V3)
ALTER TABLE administrateurs
    ADD COLUMN derniere_connexion DATETIME DEFAULT NULL,
    ADD COLUMN date_creation      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE pays
    MODIFY code_pays VARCHAR(5) NOT NULL;

-- Empreinte SHA-1 de l'image d'origine chez la source (Commons) ;
-- empreinte_image = SHA-1 du fichier réellement stocké dans assets/uploads
ALTER TABLE timbres
    ADD COLUMN empreinte_source CHAR(40) DEFAULT NULL COMMENT 'SHA-1 du fichier original chez la source',
    ADD KEY idx_timbre_empreinte_source (empreinte_source);

-- Espace utilisateur : favoris + « Se souvenir de moi » (voir migrations/V4)
CREATE TABLE IF NOT EXISTS favoris (
    id_favori       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur  INT UNSIGNED NOT NULL,
    id_timbre       INT UNSIGNED NOT NULL,
    date_ajout      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_favori (id_utilisateur, id_timbre),
    CONSTRAINT fk_favori_utilisateur FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateurs(id_utilisateur) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_favori_timbre FOREIGN KEY (id_timbre)
        REFERENCES timbres(id_timbre) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE utilisateurs
    ADD COLUMN jeton_souvenir    CHAR(64) DEFAULT NULL COMMENT 'SHA-256 du jeton « Se souvenir de moi »',
    ADD COLUMN jeton_expiration  DATETIME DEFAULT NULL,
    ADD KEY idx_utilisateur_jeton (jeton_souvenir);

-- ============================================================
-- V6 : soumissions, sources externes, API mobile
-- (copie de database/migrations/V6__soumissions_sources_api.sql)
-- ============================================================

-- ============================================================
-- V6 : soumissions de timbres, sources externes, API mobile
-- (dossier d'analyse, points 8.7 à 8.12)
-- - timbres.precision_date : date exacte ou année seule
-- - sources               : sources de données prises en charge
-- - soumissions_timbres   : timbres proposés par les utilisateurs
-- - jetons_api            : connexion de l'application mobile
-- Compatible MySQL 8.0.16+ et MariaDB 10.4+ (contraintes CHECK).
-- ============================================================
SET NAMES utf8mb4;

-- 1. Précision de la date de parution
ALTER TABLE timbres
    ADD COLUMN precision_date ENUM('JOUR','ANNEE') NOT NULL DEFAULT 'JOUR'
        COMMENT 'ANNEE : seule l''année est connue (date au 1er janvier)' AFTER date_parution;

-- Les imports Commons n'ont jamais eu que l'année (enregistrée au 1er janvier)
UPDATE timbres
SET precision_date = 'ANNEE'
WHERE source = 'commons' AND DATE_FORMAT(date_parution, '%m-%d') = '01-01';

-- 2. Sources de données
CREATE TABLE IF NOT EXISTS sources (
    code_source            VARCHAR(30)  NOT NULL COMMENT 'Valeur utilisée dans timbres.source',
    nom_source             VARCHAR(100) NOT NULL,
    url_site               VARCHAR(255) DEFAULT NULL,
    type_acces             ENUM('API','SAISIE') NOT NULL DEFAULT 'API',
    licence_defaut         VARCHAR(100) DEFAULT NULL,
    conditions_utilisation TEXT         DEFAULT NULL,
    est_active             TINYINT(1)   NOT NULL DEFAULT 1,
    date_ajout             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (code_source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO sources (code_source, nom_source, url_site, type_acces, licence_defaut, conditions_utilisation, est_active) VALUES
('manuel',     'Ajout manuel (administrateur)', NULL, 'SAISIE', NULL, 'Timbre saisi par un administrateur.', 1),
('soumission', 'Proposition d''un utilisateur', NULL, 'SAISIE', NULL, 'Timbre proposé par un utilisateur puis accepté par un administrateur.', 1),
('commons',    'Wikimedia Commons', 'https://commons.wikimedia.org', 'API', 'Selon le fichier (CC BY, CC BY-SA, domaine public)', 'API publique ; User-Agent identifiable obligatoire ; 1 requête par seconde ; auteur et licence à afficher.', 1),
('wikidata',   'Wikidata', 'https://www.wikidata.org', 'API', 'CC0 (données) ; images : licence du fichier Commons', 'API MediaWiki de Wikidata (recherche et wbgetentities, pas le service SPARQL) ; données CC0 ; images : fichiers Commons, auteur et licence affichés ; User-Agent identifiable.', 1),
('smithsonian', 'Smithsonian Open Access (National Postal Museum)', 'https://www.si.edu/openaccess', 'API', 'CC0 (objets Open Access uniquement)', 'API api.si.edu ; clé api.data.gov (variable TIMBRES_SMITHSONIAN_KEY ou saisie à l''import) ; 1 000 requêtes par heure ; images CC0 seulement ; catalogue gardé 7 jours en cache.', 1),
('europeana',  'Europeana', 'https://www.europeana.eu', 'API', 'Domaine public, CC0, CC BY ou CC BY-SA (selon l''objet)', 'API Search api.europeana.eu ; clé personnelle gratuite saisie à l''import (gardée dans la session, jamais dans le code ni dans la base) ; métadonnées CC0 ; images sous licence ouverte seulement (domaine public, CC0, CC BY, CC BY-SA), vérifiée fiche par fiche, auteur et licence enregistrés ; 3 collections : Tekniska museet, Philatelic Postal Museum, Postmuseum ; catalogue gardé 7 jours en cache ; requêtes espacées.', 1);
-- Même interclassement des deux côtés de la clé étrangère
ALTER TABLE timbres
    MODIFY source VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL
        COMMENT 'Code de la source (table sources)';

-- Toute valeur déjà présente doit exister dans sources avant la contrainte
INSERT IGNORE INTO sources (code_source, nom_source, type_acces, est_active)
SELECT DISTINCT t.source, t.source, 'API', 0 FROM timbres t WHERE t.source IS NOT NULL;

ALTER TABLE timbres
    ADD CONSTRAINT fk_timbre_source FOREIGN KEY (source)
        REFERENCES sources(code_source) ON DELETE RESTRICT ON UPDATE CASCADE;

-- 3. Soumissions de timbres par les utilisateurs
CREATE TABLE IF NOT EXISTS soumissions_timbres (
    id_soumission        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_utilisateur       INT UNSIGNED  DEFAULT NULL COMMENT 'NULL si le compte a été supprimé (anonymisation)',
    titre                VARCHAR(200)  NOT NULL,
    id_pays              INT UNSIGNED  DEFAULT NULL COMMENT 'Pays du catalogue (NULL : pays pas encore dans le catalogue, voir code_pays_monde)',
    code_pays_monde      CHAR(3)       DEFAULT NULL COMMENT 'Code alpha-3 (config/pays_monde.php) d''un pays absent de la table pays : créé à l''acceptation',
    date_parution        DATE          NOT NULL,
    precision_date       ENUM('JOUR','ANNEE') NOT NULL DEFAULT 'ANNEE',
    valeur               DECIMAL(10,2) NOT NULL,
    devise               VARCHAR(10)   NOT NULL,
    description          TEXT          DEFAULT NULL,
    image_chemin         VARCHAR(255)  NOT NULL COMMENT 'Chemin dans stockage/soumissions (hors dossier public)',
    empreinte_image      CHAR(40)      NOT NULL COMMENT 'SHA-1 de la photo',
    statut               ENUM('EN_ATTENTE','ACCEPTEE','REFUSEE') NOT NULL DEFAULT 'EN_ATTENTE',
    motif_refus          VARCHAR(500)  DEFAULT NULL,
    date_soumission      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_traitement      DATETIME      DEFAULT NULL,
    id_admin_traitement  INT UNSIGNED  DEFAULT NULL,
    id_timbre_cree       INT UNSIGNED  DEFAULT NULL COMMENT 'Timbre publié si la soumission est acceptée',
    PRIMARY KEY (id_soumission),
    KEY idx_soumission_utilisateur (id_utilisateur, statut),
    KEY idx_soumission_statut (statut),
    KEY idx_soumission_empreinte (empreinte_image),
    CONSTRAINT fk_soumission_utilisateur FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateurs(id_utilisateur) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_soumission_pays FOREIGN KEY (id_pays)
        REFERENCES pays(id_pays) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_soumission_admin FOREIGN KEY (id_admin_traitement)
        REFERENCES administrateurs(id_admin) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_soumission_timbre FOREIGN KEY (id_timbre_cree)
        REFERENCES timbres(id_timbre) ON DELETE SET NULL ON UPDATE CASCADE,
    -- IS NOT NULL indispensable : un CHECK dont le résultat est NULL (inconnu) est considéré comme respecté
    CONSTRAINT chk_soumission_motif CHECK (statut <> 'REFUSEE' OR (motif_refus IS NOT NULL AND CHAR_LENGTH(TRIM(motif_refus)) > 0)),
    CONSTRAINT chk_soumission_valeur CHECK (valeur >= 0),
    -- Toujours exactement l'un des deux : pays du catalogue OU pays du monde à créer (V9)
    CONSTRAINT chk_soumission_pays CHECK ((id_pays IS NOT NULL AND code_pays_monde IS NULL) OR (id_pays IS NULL AND code_pays_monde IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Jetons de connexion de l'application mobile
CREATE TABLE IF NOT EXISTS jetons_api (
    id_jeton             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_utilisateur       INT UNSIGNED NOT NULL,
    jeton_hash           CHAR(64)     NOT NULL COMMENT 'SHA-256 du jeton : le jeton en clair n''est jamais stocké',
    nom_appareil         VARCHAR(100) DEFAULT NULL,
    date_creation        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_expiration      DATETIME     NOT NULL,
    derniere_utilisation DATETIME     DEFAULT NULL,
    PRIMARY KEY (id_jeton),
    UNIQUE KEY uq_jeton_hash (jeton_hash),
    KEY idx_jeton_utilisateur (id_utilisateur),
    CONSTRAINT fk_jeton_utilisateur FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateurs(id_utilisateur) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
