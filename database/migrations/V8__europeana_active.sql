-- ============================================================
-- V8 : Europeana active (dossier, point 9.14)
-- La source est programmée (models/sources/EuropeanaSource.php),
-- étudiée, et ses conditions d'utilisation ont été lues et acceptées.
-- Comme pour V7, seule la ligne encore dans son état d'origine (texte
-- « avant activation ») est modifiée : une source désactivée plus tard
-- par un administrateur n'est pas réactivée.
-- ============================================================
SET NAMES utf8mb4;

UPDATE sources
SET est_active = 1,
    licence_defaut = 'Domaine public, CC0, CC BY ou CC BY-SA (selon l''objet)',
    conditions_utilisation = 'API Search api.europeana.eu ; clé personnelle gratuite saisie à l''import (gardée dans la session, jamais dans le code ni dans la base) ; métadonnées CC0 ; images sous licence ouverte seulement (domaine public, CC0, CC BY, CC BY-SA), vérifiée fiche par fiche, auteur et licence enregistrés ; 3 collections : Tekniska museet, Philatelic Postal Museum, Postmuseum ; catalogue gardé 7 jours en cache ; requêtes espacées.'
WHERE code_source = 'europeana' AND conditions_utilisation LIKE '%avant activation%';