-- ============================================================
-- V7 : sources programmées actives par défaut (dossier, point 9.14)
-- La migration V6 créait Wikidata et Smithsonian inactives, « à valider
-- avant activation ». Elles sont maintenant programmées, étudiées et
-- validées : elles deviennent actives, avec leurs vraies conditions.
-- Seules les lignes encore dans leur état d'origine (texte « avant
-- activation ») sont modifiées : une source désactivée plus tard par
-- un administrateur n'est pas réactivée.
-- Europeana reste inactive : elle n'est pas encore programmée.
-- ============================================================
SET NAMES utf8mb4;

UPDATE sources
SET est_active = 1,
    conditions_utilisation = 'API MediaWiki de Wikidata (recherche et wbgetentities, pas le service SPARQL) ; données CC0 ; images : fichiers Commons, auteur et licence affichés ; User-Agent identifiable.'
WHERE code_source = 'wikidata' AND conditions_utilisation LIKE '%avant activation%';

UPDATE sources
SET est_active = 1,
    conditions_utilisation = 'API api.si.edu ; clé api.data.gov (variable TIMBRES_SMITHSONIAN_KEY ou saisie à l''import) ; 1 000 requêtes par heure ; images CC0 seulement ; catalogue gardé 7 jours en cache.'
WHERE code_source = 'smithsonian' AND conditions_utilisation LIKE '%avant activation%';