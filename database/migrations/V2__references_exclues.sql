-- ============================================================
-- MIGRATION V2 — Références exclues
-- Mémorise les timbres importés puis supprimés par un
-- administrateur, pour qu'ils ne soient jamais réimportés.
-- Lien logique avec timbres.ref_externe (pas de clé étrangère).
-- ============================================================

CREATE TABLE IF NOT EXISTS references_exclues (
    id_exclusion    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_externe     VARCHAR(100) NOT NULL,
    titre           VARCHAR(200) DEFAULT NULL,
    motif           VARCHAR(255) DEFAULT NULL,
    exclu_par       VARCHAR(150) DEFAULT NULL,
    date_exclusion  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_exclusion_ref (ref_externe)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
