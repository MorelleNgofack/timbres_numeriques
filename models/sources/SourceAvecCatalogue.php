<?php
// ============================================================
// Source d'import dont le catalogue complet est lu une fois puis
// gardé en cache (Smithsonian, Wikidata : peu de timbres).
// On connaît ainsi les pays où la source a des timbres : seuls
// ces pays sont proposés dans l'écran d'import, et la recherche
// n'affiche que les timbres du pays choisi.
// Le code commun est dans models/sources/CatalogueEnCache.php.
// ============================================================
interface SourceAvecCatalogue
{
    // Pays où la source a des timbres, d'après le catalogue en cache :
    //   ['pays' => [code alpha-3 => nombre], 'total' => int, 'sans_pays' => int, 'date' => 'AAAA-MM-JJ HH:MM']
    // $lireSource : le catalogue absent ou trop ancien peut être relu à la source.
    // Retourne null si le catalogue n'a encore jamais été lu.
    public function inventairePays(bool $lireSource): ?array;

    // Relit tout le catalogue à la source (bouton « Actualiser ») et renvoie le nouvel inventaire
    public function actualiserCatalogue(): array;
}