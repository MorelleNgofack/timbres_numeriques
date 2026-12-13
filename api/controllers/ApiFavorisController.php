<?php
require_once __DIR__ . '/../../models/Favori.php';
require_once __DIR__ . '/../../models/Timbre.php';

// ============================================================
// API — « Mon catalogue » de l'utilisateur connecté (table
// favoris, dossier 8.6 et 10.4) :
// GET /v1/favoris, PUT /v1/favoris/{id}, DELETE /v1/favoris/{id}
// Toutes les routes demandent le jeton (ApiAuthController).
// ============================================================
class ApiFavorisController
{
    private Favori $model;

    public function __construct()
    {
        $this->model = new Favori();
    }

    // --------------------------------------------------------
    // GET /v1/favoris?classer=asc|desc
    // Sans « classer » : les derniers ajoutés d'abord (comme le site).
    // Seuls les timbres encore publiés sont renvoyés.
    // --------------------------------------------------------
    public function lister(): never
    {
        $user    = ApiAuthController::exigerConnexion();
        $classer = is_string($_GET['classer'] ?? null) ? $_GET['classer'] : '';
        if (!in_array($classer, ['', 'asc', 'desc'], true)) {
            ApiReponse::erreur(422, 'donnees_invalides', 'Paramètres invalides.',
                ['classer' => 'Valeurs possibles : asc ou desc.']);
        }

        $urlSite = ApiReponse::urlSite();
        $favoris = array_map(function (array $t) use ($urlSite) {
            $timbre = ApiCatalogueController::formaterTimbre($t, $urlSite);
            $timbre['ajoute_le'] = str_replace(' ', 'T', $t['date_favori']);
            return $timbre;
        }, $this->model->findParUtilisateur((int) $user['id_utilisateur'], $classer));

        ApiReponse::json(['total' => count($favoris), 'timbres' => $favoris]);
    }

    // --------------------------------------------------------
    // PUT /v1/favoris/{id} : ajoute le timbre à « Mon catalogue ».
    // PUT veut dire « mettre dans cet état » : le refaire ne
    // crée pas de doublon. 201 si ajouté, 200 s'il y était déjà.
    // --------------------------------------------------------
    public function ajouter(int $idTimbre): never
    {
        $user = ApiAuthController::exigerConnexion();
        if (!(new Timbre())->findPublic($idTimbre)) {
            ApiReponse::erreur(404, 'introuvable', 'Ce timbre n\'existe pas ou n\'est pas publié.');
        }
        $ajoute = $this->model->ajouterPlusieurs((int) $user['id_utilisateur'], [$idTimbre]) > 0;
        ApiReponse::json(['id_timbre' => $idTimbre, 'favori' => true], $ajoute ? 201 : 200);
    }

    // --------------------------------------------------------
    // DELETE /v1/favoris/{id} : retire le timbre. Retirer un
    // timbre qui n'y était pas n'est pas une erreur : le
    // résultat voulu (ne plus l'avoir) est atteint.
    // --------------------------------------------------------
    public function retirer(int $idTimbre): never
    {
        $user = ApiAuthController::exigerConnexion();
        $this->model->retirerPlusieurs((int) $user['id_utilisateur'], [$idTimbre]);
        ApiReponse::json(['id_timbre' => $idTimbre, 'favori' => false]);
    }
}
