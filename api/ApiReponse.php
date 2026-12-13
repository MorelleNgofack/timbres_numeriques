<?php
// ============================================================
// Réponses de l'API (dossier 10.2) : toujours du JSON,
// et les erreurs ont toujours la même forme :
// {"erreur": {"code": "...", "message": "...", "champs": {...}}}
// ============================================================
class ApiReponse
{
    // Envoie des données en JSON puis arrête le script
    public static function json(array $donnees, int $codeHttp = 200): never
    {
        http_response_code($codeHttp);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        exit;
    }

    // Envoie une erreur ; $champs : champ => message, pour l'afficher sous le bon champ
    public static function erreur(int $codeHttp, string $code, string $message, array $champs = []): never
    {
        $erreur = ['code' => $code, 'message' => $message];
        if ($champs) {
            $erreur['champs'] = $champs;
        }
        self::json(['erreur' => $erreur], $codeHttp);
    }

    // Adresse du site telle que le téléphone la voit (ex. http://192.168.1.20:8000),
    // pour construire l'adresse des images. APP_URL vaut « localhost », que le
    // téléphone ne peut pas joindre.
    public static function urlSite(): string
    {
        $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $pos    = strpos($chemin, '/api/index.php');
        $base   = $pos === false ? '' : substr($chemin, 0, $pos);
        $https  = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $base;
    }
}