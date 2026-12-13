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
('wikidata',   'Wikidata', 'https://www.wikidata.org', 'API', 'CC0 (données) ; images : licence du fichier Commons', 'Service SPARQL public ; à valider avant activation.', 0),
('smithsonian', 'Smithsonian Open Access (National Postal Museum)', 'https://www.si.edu/openaccess', 'API', 'CC0 (objets Open Access uniquement)', 'API api.si.edu ; clé api.data.gov obligatoire ; quotas et conditions à valider avant activation.', 0),
('europeana',  'Europeana', 'https://www.europeana.eu', 'API', 'Selon l''objet (seules les licences ouvertes sont importées)', 'API Search ; clé gratuite obligatoire ; licence vérifiée objet par objet ; à valider avant activation.', 0);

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
    id_pays              INT UNSIGNED  NOT NULL,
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
    CONSTRAINT chk_soumission_valeur CHECK (valeur >= 0)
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
