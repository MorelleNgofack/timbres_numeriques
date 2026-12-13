<?php
// ============================================================
// Source d'import qui exige une clé d'API (Smithsonian, plus tard Europeana)
//
// La clé n'est JAMAIS écrite dans le code ni dans la base :
// - soit elle est dans une variable d'environnement (variableCle()),
// - soit l'administrateur la tape dans l'écran d'import ; elle est
//   alors gardée dans sa session PHP jusqu'à la déconnexion.
// ============================================================
interface SourceAvecCle
{
    // Nom de la variable d'environnement qui peut contenir la clé
    public function variableCle(): string;

    // Utilise la clé tapée par l'administrateur (remplace celle de la variable)
    public function utiliserCle(string $cle): void;

    // Une clé est-elle disponible (variable d'environnement ou saisie) ?
    public function aUneCle(): bool;

    // La clé a-t-elle une forme acceptable (lettres et chiffres) ?
    public static function cleValide(string $cle): bool;

    // Vérifie la clé auprès de la source (petite requête) : exception si elle est refusée
    public function verifierCle(): void;
}