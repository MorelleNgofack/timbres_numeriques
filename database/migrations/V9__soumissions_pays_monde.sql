-- ============================================================
-- V9 : une proposition de timbre peut viser n'importe quel pays du monde
-- Avant : la soumission devait citer un pays de la table `pays`
-- (pays déjà présents dans le catalogue). Un utilisateur doit
-- pourtant pouvoir proposer un timbre d'un pays qui n'a encore
-- aucun timbre sur le site.
-- Le pays n'est PAS créé à l'envoi (sinon un pays vide apparaîtrait
-- sur la page publique, même si la soumission était refusée) :
-- son code est gardé dans `code_pays_monde`, et le pays est créé
-- dans la table `pays` seulement quand l'administrateur accepte.
-- Toujours exactement l'un des deux : id_pays OU code_pays_monde.
-- ============================================================
SET NAMES utf8mb4;

ALTER TABLE soumissions_timbres
    MODIFY id_pays INT UNSIGNED DEFAULT NULL
        COMMENT 'Pays du catalogue (NULL : pays pas encore dans le catalogue, voir code_pays_monde)',
    ADD COLUMN code_pays_monde CHAR(3) DEFAULT NULL
        COMMENT 'Code alpha-3 (config/pays_monde.php) d''un pays absent de la table pays : créé à l''acceptation'
        AFTER id_pays,
    ADD CONSTRAINT chk_soumission_pays
        CHECK ((id_pays IS NOT NULL AND code_pays_monde IS NULL) OR (id_pays IS NULL AND code_pays_monde IS NOT NULL));