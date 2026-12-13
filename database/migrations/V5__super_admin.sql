-- ============================================================
-- V5 : niveaux d'accès des administrateurs (dossier §4.5)
-- 1 = administrateur, 2 = super administrateur.
-- Seul un super administrateur gère les comptes administrateurs :
-- s'il n'y en a aucun, le plus ancien administrateur le devient.
-- ============================================================
SET NAMES utf8mb4;

UPDATE administrateurs
SET niveau_acces = 2
WHERE id_admin = (SELECT id FROM (SELECT MIN(id_admin) AS id FROM administrateurs) AS premier)
  AND (SELECT nb FROM (SELECT COUNT(*) AS nb FROM administrateurs WHERE niveau_acces = 2) AS supers) = 0;
