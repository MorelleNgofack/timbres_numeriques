<?php
// ============================================================
// Contrat commun à toutes les sources d'import (dossier §9.14)
//
// Chaque source externe (Wikimedia Commons, Wikidata, ...) est
// une classe qui implémente cette interface. Le reste de l'import
// (doublons, téléchargement contrôlé, enregistrement) est commun :
// voir models/ImportTimbres.php.
//
// Un « candidat » est un tableau avec, au minimum, les clés :
//   id             identifiant chez la source (texte, ex : '123456', 'Q42')
//   ref            référence enregistrée : '<code>:<id>' (ex : 'commons:123456')
//   titre, annee, date_parution (AAAA-MM-JJ ou null),
//   precision_date ('JOUR' ou 'ANNEE'), description, auteur, licence,
//   sha1           empreinte de l'image originale si la source la donne, sinon ''
//   image_url      adresse de l'image (aperçu et téléchargement)
//   page_url       page du timbre chez la source
//   pays_source    pays annoncé par la source ('' si inconnu)
//   territoire     ancien territoire cité ('' si aucun)
// ============================================================
interface SourceImport
{
    // Code de la source, identique à sources.code_source et écrit dans timbres.source
    public function code(): string;

    // Nom affiché à l'administrateur
    public function nom(): string;

    // Nombre de résultats par page du catalogue
    public function parPage(): int;

    // Nombre de timbres traités par appel lors de l'import complet
    public function lot(): int;

    // Au-delà de ce rang, la source ne donne plus de résultats
    public function rangMax(): int;

    // Critères insuffisants pour cette source : message à afficher, sinon null
    public function erreurCriteres(array $criteres): ?string;

    // Nouvelle recherche (1re page).
    // $criteres : mot_cle, categorie, code_pays, strict (chaque source prend ce qui la concerne)
    // Retourne ['resultats' => [candidats], 'suite' => int|null, 'requete' => string, 'total' => int]
    // « requete » permet de demander les pages suivantes avec page().
    public function rechercher(array $criteres, int $limite): array;

    // Une page de résultats d'une recherche déjà lancée
    // Retourne ['resultats' => [candidats], 'suite' => int|null, 'requete' => string]
    public function page(string $requete, int $limite, int $rang): array;

    // Contenu de l'image du candidat (octets). Lève une RuntimeException en cas d'échec.
    // C'est la source qui vérifie que l'adresse appartient bien à son site.
    public function telecharger(array $candidat): string;

    // Le candidat annonce un autre pays que celui demandé (ex. : colonies)
    public function estAutrePays(array $candidat, array $criteres, string $codePays): bool;
}