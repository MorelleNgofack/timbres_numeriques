<?php
// ============================================================
// API REST de l'application mobile (dossier, chapitre 10)
// Adresse : http://<serveur>/api/index.php/v1/...
// Réponses en JSON ; utilise les mêmes modèles que le site.
// Pas de session : l'application s'identifie par jeton (dossier 10.3).
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/timbre_helpers.php';
require_once __DIR__ . '/ApiReponse.php';
require_once __DIR__ . '/ApiRequete.php';
require_once __DIR__ . '/controllers/ApiCatalogueController.php';
require_once __DIR__ . '/controllers/ApiAuthController.php';
require_once __DIR__ . '/controllers/ApiFavorisController.php';
require_once __DIR__ . '/controllers/ApiSoumissionsController.php';

// Une erreur PHP affichée casserait le JSON : elle est seulement
// écrite dans le journal, et l'application reçoit une erreur 500 propre
ini_set('display_errors', '0');
set_exception_handler(function (Throwable $e): void {
    error_log('API : ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')');
    ApiReponse::erreur(500, 'erreur_serveur', 'Erreur interne du serveur. Réessayez plus tard.');
});
set_error_handler(function (int $niveau, string $message, string $fichier, int $ligne): bool {
    if (!(error_reporting() & $niveau)) {
        return false;   // erreur masquée volontairement (opérateur @)
    }
    throw new ErrorException($message, 0, $niveau, $fichier, $ligne);
});

// Route demandée : la partie de l'adresse après « /api/index.php »
// (lue dans REQUEST_URI : fonctionne avec Apache et avec lancer.bat)
$chemin  = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$pos     = strpos($chemin, '/api/index.php');
$route   = $pos === false ? '/' : (substr($chemin, $pos + strlen('/api/index.php')) ?: '/');
$route   = '/' . trim($route, '/');
$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ============================================================
// TABLE DES ROUTES : [méthode, motif de la route, action]
// {id} : nombre entier, transmis à l'action
// ============================================================
$routes = [
    ['GET', '/v1/pays',          fn()        => (new ApiCatalogueController())->pays()],
    ['GET', '/v1/timbres',       fn()        => (new ApiCatalogueController())->timbres()],
    ['GET', '/v1/timbres/{id}',  fn(int $id) => (new ApiCatalogueController())->timbre($id)],

    ['POST', '/v1/auth/inscription', fn()    => (new ApiAuthController())->inscription()],
    ['POST', '/v1/auth/connexion',   fn()    => (new ApiAuthController())->connexion()],
    ['POST', '/v1/auth/deconnexion', fn()    => (new ApiAuthController())->deconnexion()],
    ['GET',  '/v1/moi',              fn()    => (new ApiAuthController())->moi()],

    ['GET',    '/v1/favoris',      fn()        => (new ApiFavorisController())->lister()],
    ['PUT',    '/v1/favoris/{id}', fn(int $id) => (new ApiFavorisController())->ajouter($id)],
    ['DELETE', '/v1/favoris/{id}', fn(int $id) => (new ApiFavorisController())->retirer($id)],

    ['GET',  '/v1/soumissions/formulaire', fn()        => (new ApiSoumissionsController())->formulaire()],
    ['GET',  '/v1/soumissions',            fn()        => (new ApiSoumissionsController())->lister()],
    ['POST', '/v1/soumissions',            fn()        => (new ApiSoumissionsController())->proposer()],
    ['GET',  '/v1/soumissions/{id}',       fn(int $id) => (new ApiSoumissionsController())->detail($id)],
    ['GET',  '/v1/soumissions/{id}/photo', fn(int $id) => (new ApiSoumissionsController())->photo($id)],
];

$methodesPermises = [];
foreach ($routes as [$m, $motif, $action]) {
    $regex = '#^' . str_replace('\{id\}', '([1-9][0-9]{0,9})', preg_quote($motif, '#')) . '$#';
    if (!preg_match($regex, $route, $res)) {
        continue;
    }
    if ($m !== $methode) {
        $methodesPermises[] = $m;
        continue;
    }
    $action(...array_map('intval', array_slice($res, 1)));
    exit;
}

if ($methodesPermises) {
    header('Allow: ' . implode(', ', array_unique($methodesPermises)));
    ApiReponse::erreur(405, 'methode_non_permise', "Méthode $methode non permise pour cette adresse.");
}
ApiReponse::erreur(404, 'route_inconnue', "Adresse inconnue : $route");