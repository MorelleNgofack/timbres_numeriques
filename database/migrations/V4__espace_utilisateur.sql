-- ============================================================
-- MIGRATION V4 — Espace utilisateur (maquettes 7.3, 7.4, 7.7)
-- - favoris : bouton « Ajouter aux favoris » + page « Mes favoris »
-- - utilisateurs : jeton « Se souvenir de moi » (stocké hashé)
-- Structure uniquement, aucune donnée existante n'est modifiée.
-- ============================================================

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
