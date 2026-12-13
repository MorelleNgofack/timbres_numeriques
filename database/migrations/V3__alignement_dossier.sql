-- ============================================================
-- MIGRATION V3 — Alignement sur le dossier d'analyse
-- - administrateurs : derniere_connexion + date_creation (§4.5)
-- - pays.code_pays  : VARCHAR(5) pour accepter FR, BE... (§4.1)
-- - timbres.empreinte_source : contrôle des doublons à l'import
-- Structure uniquement, aucune donnée existante n'est perdue.
-- ============================================================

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
