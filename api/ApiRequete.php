<?php
// ============================================================
// Lecture de la demande envoyée par l'application :
// corps JSON et jeton de connexion (en-tête Authorization)
// ============================================================
class ApiRequete
{
    // Corps de la demande : du JSON (application mobile) ou un
    // formulaire classique. Retourne toujours un tableau.
    public static function corps(): array
    {
        if ($_POST) {
            return $_POST;
        }
        $brut = file_get_contents('php://input', false, null, 0, 1024 * 1024);
        if ($brut === '' || $brut === false) {
            return [];
        }
        $donnees = json_decode($brut, true);
        if (!is_array($donnees)) {
            ApiReponse::erreur(400, 'json_invalide', 'Le corps de la demande n\'est pas un JSON valide.');
        }
        return $donnees;
    }

    // Valeur texte d'un champ du corps ('' si absent ou pas du texte)
    public static function texte(array $corps, string $cle): string
    {
        return is_string($corps[$cle] ?? null) ? trim($corps[$cle]) : '';
    }

    // Jeton envoyé dans « Authorization: Bearer <jeton> » ('' si absent).
    // Selon la configuration d'Apache, l'en-tête arrive sous des noms
    // différents : on regarde aux trois endroits possibles.
    public static function jeton(): string
    {
        $entete = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($entete === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $nom => $valeur) {
                if (strcasecmp($nom, 'Authorization') === 0) {
                    $entete = $valeur;
                }
            }
        }
        return preg_match('/^Bearer\s+(\S+)$/i', trim($entete), $m) ? $m[1] : '';
    }
}
