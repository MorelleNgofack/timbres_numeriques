# Maquettes à insérer dans le dossier d'analyse (section 7)

Images au même style « fil de fer » que les figures 7.1 à 7.10.
Le fichier `source/maquettes.php` permet de les régénérer.

## 7.8 Panel admin — Gestion des timbres (mise à jour)
**Image :** `7.8b_gestion_timbres_outils.png`

En plus de la recherche et des filtres (pays, disponibilité, statut), chaque ligne peut être
cochée pour une suppression groupée. Une barre d'outils sous le tableau permet de
sauvegarder la table, de l'exporter en `.sql`, de la restaurer ou de la vider. La même barre
est présente sur les écrans pays, utilisateurs, téléchargements et import.

*Figure 7.8 — Maquette de la gestion des timbres (admin)*

## 7.11 Panel admin — Import API externe
**Image :** `7.11_import_api.png`

L'administrateur choisit un pays (tous les pays du monde sont proposés) : le catalogue de ce
pays sur Wikimedia Commons s'affiche, 50 timbres par page, avec le nombre total de timbres.
Il importe une sélection ou tout le catalogue (par lots, avec une barre de progression).
Avant tout import, chaque résultat est contrôlé : référence déjà importée, référence
exclue, image identique (empreinte SHA-1), image en double dans les résultats, titre déjà
présent dans le pays. Les doublons sont écartés automatiquement. Les contrôles sont refaits
au moment de l'import.

*Figure 7.11 — Maquette de l'import depuis une API externe (admin)*

## 7.12 Panel admin — Validation des données
**Image :** `7.12_validation.png`

Les timbres importés restent invisibles sur le site tant qu'ils ne sont pas validés.
Les données obligatoires (titre, image, date de parution, valeur) sont vérifiées. Un timbre
rejeté est supprimé et ne sera plus jamais proposé à l'import.

*Figure 7.12 — Maquette de la validation des timbres importés (admin)*

## 7.13 Panel admin — Sauvegardes
**Image :** `7.13_sauvegardes.png`

Sauvegarde de la base complète ou de tables choisies, téléchargement, restauration et
suppression des fichiers. Vider une table ou restaurer une sauvegarde crée d'abord une
sauvegarde automatique de l'état actuel.

*Figure 7.13 — Maquette de la gestion des sauvegardes (admin)*

## À ajouter dans la section 3.1 (liste des tables)

| Numéro | Nom de la table     | Rôle principal                                                   |
|--------|---------------------|------------------------------------------------------------------|
| 6      | references_exclues  | Mémoriser les timbres importés puis supprimés, pour ne pas les réimporter |
| 7      | favoris             | Timbres mis en favoris par chaque utilisateur (maquettes 7.3 et 7.7) |

Relations à ajouter en 5.1 : utilisateurs → favoris (1 vers N) et timbres → favoris (1 vers N),
avec suppression en cascade (un favori disparaît avec son utilisateur ou son timbre).
