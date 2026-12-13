<?php
// ============================================================
// Limite des essais de connexion (dossier 10.2 : code 429)
// Après 5 échecs en 15 minutes depuis une même adresse IP, la
// connexion est refusée jusqu'à la fin des 15 minutes : on ne
// peut pas essayer des milliers de mots de passe à la suite.
// Les échecs sont notés dans de petits fichiers (database/cache,
// fermé à l'accès web) : pas besoin d'une table pour ça.
// ============================================================
class LimiteTentatives
{
    private const MAX_ECHECS = 5;
    private const DUREE      = 15 * 60;   // secondes

    // Arrête la demande (429) si l'adresse a trop d'échecs récents
    public static function verifier(): void
    {
        $echecs = self::lire();
        if (count($echecs) >= self::MAX_ECHECS) {
            $attente = max(1, min($echecs) + self::DUREE - time());
            header('Retry-After: ' . $attente);
            ApiReponse::erreur(429, 'trop_de_tentatives',
                'Trop d\'essais de connexion. Réessayez dans ' . ceil($attente / 60) . ' minute(s).');
        }
    }

    public static function noterEchec(): void
    {
        $echecs   = self::lire();
        $echecs[] = time();
        @file_put_contents(self::fichier(), json_encode($echecs), LOCK_EX);
    }

    // Connexion réussie : le compteur repart de zéro
    public static function effacer(): void
    {
        @unlink(self::fichier());
    }

    // Échecs des 15 dernières minutes (dates en secondes)
    private static function lire(): array
    {
        $echecs = json_decode((string) @file_get_contents(self::fichier()), true);
        return array_values(array_filter(is_array($echecs) ? $echecs : [],
            fn($t) => is_int($t) && $t > time() - self::DUREE));
    }

    // Un fichier par adresse IP ; le nom est une empreinte de l'IP
    private static function fichier(): string
    {
        $dossier = ROOT_PATH . '/database/cache/api_tentatives';
        if (!is_dir($dossier)) {
            mkdir($dossier, 0750, true);
        }
        return $dossier . '/' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '') . '.json';
    }
}
