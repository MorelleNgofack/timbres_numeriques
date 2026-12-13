-- ============================================================
-- MIGRATION V1 — Import automatique des timbres
-- Ajoute à la table `timbres` les colonnes de suivi d'import.
-- Structure uniquement : aucune ligne existante n'est modifiée,
-- les timbres déjà présents prennent le statut VALIDE par défaut.
-- Compatible MySQL 8 et MariaDB 10.4+.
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
