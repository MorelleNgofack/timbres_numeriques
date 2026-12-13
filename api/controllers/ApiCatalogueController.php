<?php
require_once __DIR__ . '/../../models/Timbre.php';
require_once __DIR__ . '/../../models/Pays.php';
require_once __DIR__ . '/../../controllers/PaysController.php';

// ============================================================
// API — Catalogue public (sans connexion) :
// GET /v1/pays, GET /v1/timbres, GET /v1/timbres/{id}
// Mêmes règles que le site : seuls les timbres VALIDE sont visibles.
// ============================================================
class ApiCatalogueController
{
    private const PAR_PAGE_DEFAUT = 12;   // comme le site (ITEMS_PER_PAGE)
    private const PAR_PAGE_MAX    = 50;

    private Timbre $model;

    public function __construct()
    {
        $this->model = new Timbre();
    }

    // --------------------------------------------------------
    // GET /v1/pays : pays ayant au moins un timbre publié
    // (liste du filtre « Pays » de l'application)
    // --------------------------------------------------------
    public function pays(): never
    {
        $urlSite = ApiReponse::urlSite();
        $pays = array_map(fn(array $p) => [
            'id'          => (int) $p['id_pays'],
            'nom'         => $p['nom_pays'],
            'code'        => $p['code_pays'],
            'continent'   => $p['continent'],
            'drapeau_url' => self::urlImage($urlSite, $p['drapeau_url']),
            'nb_timbres'  => (int) $p['nb_timbres'],
        ], (new Pays())->findAvecTimbresPublies());

        ApiReponse::json(['pays' => $pays, 'continents' => PaysController::CONTINENTS]);
    }

    // --------------------------------------------------------
    // GET /v1/timbres : catalogue filtré et paginé
    // Paramètres : q, pays (ex. 3,12), continent (ex. Europe,Asie),
    // de, a (années), classer (asc | desc), page, par_page
    // --------------------------------------------------------
    public function timbres(): never
    {
        [$filtres, $classer, $page, $parPage] = $this->lireParametres();

        $total   = $this->model->countCatalogue($filtres);
        $timbres = $this->model->findCatalogue($filtres, $page, $parPage, $classer);
        $urlSite = ApiReponse::urlSite();

        ApiReponse::json([
            'total'    => $total,
            'page'     => $page,
            'par_page' => $parPage,
            'pages'    => max(1, (int) ceil($total / $parPage)),
            'timbres'  => array_map(fn(array $t) => self::formaterTimbre($t, $urlSite), $timbres),
        ]);
    }

    // --------------------------------------------------------
    // GET /v1/timbres/{id} : détail d'un timbre publié
    // --------------------------------------------------------
    public function timbre(int $id): never
    {
        $t = $this->model->findPublic($id);
        if (!$t) {
            ApiReponse::erreur(404, 'introuvable', 'Ce timbre n\'existe pas ou n\'est pas publié.');
        }
        ApiReponse::json(self::formaterTimbre($t, ApiReponse::urlSite()));
    }

    // ========================================================
    // Outils
    // ========================================================

    // Lit et contrôle les paramètres ; une valeur invalide est refusée (422)
    // avec le nom du paramètre, au lieu d'être ignorée en silence comme sur le site
    private function lireParametres(): array
    {
        $champs = [];
        $texte  = fn(string $cle) => is_string($_GET[$cle] ?? null) ? trim($_GET[$cle]) : '';
        $liste  = fn(string $cle) => array_values(array_filter(array_map('trim', explode(',', $texte($cle))), 'strlen'));

        $q = $texte('q');
        if (mb_strlen($q) > 100) {
            $champs['q'] = '100 caractères au maximum.';
        }

        $pays = $liste('pays');
        foreach ($pays as $id) {
            if (!ctype_digit($id) || (int) $id < 1) {
                $champs['pays'] = 'Liste d\'identifiants de pays séparés par des virgules (ex. 3,12).';
                break;
            }
        }

        $continents = $liste('continent');
        if (array_diff($continents, PaysController::CONTINENTS)) {
            $champs['continent'] = 'Valeurs possibles : ' . implode(', ', PaysController::CONTINENTS) . '.';
        }

        $annees = [];
        foreach (['de', 'a'] as $cle) {
            $v = $texte($cle);
            if ($v === '') {
                $annees[$cle] = null;
            } elseif (ctype_digit($v) && (int) $v >= 1840 && (int) $v <= (int) date('Y')) {
                $annees[$cle] = (int) $v;
            } else {
                $champs[$cle] = 'Année entre 1840 et ' . date('Y') . '.';
            }
        }

        $classer = $texte('classer');
        if (!in_array($classer, ['', 'asc', 'desc'], true)) {
            $champs['classer'] = 'Valeurs possibles : asc ou desc.';
        }

        $entier = function (string $cle, int $defaut, int $max) use ($texte, &$champs): int {
            $v = $texte($cle);
            if ($v === '') {
                return $defaut;
            }
            if (!ctype_digit($v) || (int) $v < 1 || (int) $v > $max) {
                $champs[$cle] = "Nombre entier entre 1 et $max.";
                return $defaut;
            }
            return (int) $v;
        };
        $page    = $entier('page', 1, 100000);
        $parPage = $entier('par_page', self::PAR_PAGE_DEFAUT, self::PAR_PAGE_MAX);

        if ($champs) {
            ApiReponse::erreur(422, 'donnees_invalides', 'Paramètres de recherche invalides.', $champs);
        }

        $filtres = [
            'q'          => $q,
            'pays'       => array_map('intval', $pays),
            'continents' => $continents,
            'de'         => $annees['de'],
            'a'          => $annees['a'],
        ];
        return [$filtres, $classer, $page, $parPage];
    }

    // Un timbre tel que l'application le reçoit (mêmes informations que
    // sur une ligne du catalogue du site)
    // Publique : sert aussi pour la liste des favoris (ApiFavorisController)
    public static function formaterTimbre(array $t, string $urlSite): array
    {
        return [
            'id'             => (int) $t['id_timbre'],
            'titre'          => $t['titre'],
            'image_url'      => self::urlImage($urlSite, $t['image_url']),
            'date_parution'  => $t['date_parution'],                 // AAAA-MM-JJ ou null
            'precision_date' => $t['precision_date'],                // JOUR ou ANNEE
            'date_affichee'  => date_parution_texte($t) ?: null,     // « 1943 » ou « 06/05/1840 »
            'valeur'         => (float) $t['valeur'],
            'devise'         => $t['devise'],
            'description'    => $t['description'],
            'est_disponible' => (bool) $t['est_disponible'],
            'pays'           => [
                'id'          => (int) $t['id_pays'],
                'nom'         => $t['nom_pays'],
                'continent'   => $t['continent'],
                'drapeau_url' => self::urlImage($urlSite, $t['drapeau_url'] ?? null),
            ],
            'source'         => nom_source($t['source']),
            'source_url'     => $t['source_url'],
            'auteur'         => $t['auteur'],
            'licence'        => $t['licence'],
        ];
    }

    // Adresse complète d'une image de assets/ (null si absente du disque)
    // Publique : sert aussi pour la photo de profil (ApiAuthController)
    public static function urlImage(string $urlSite, ?string $chemin): ?string
    {
        if (!$chemin || !is_file(ROOT_PATH . '/assets/' . $chemin)) {
            return null;
        }
        return $urlSite . '/assets/' . str_replace('%2F', '/', rawurlencode($chemin));
    }
}