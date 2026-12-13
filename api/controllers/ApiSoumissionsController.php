<?php
require_once __DIR__ . '/../../models/Soumission.php';
require_once __DIR__ . '/../../models/Pays.php';
require_once __DIR__ . '/../../controllers/SoumissionController.php';

// ============================================================
// API — Timbres proposés par l'utilisateur connecté (table
// soumissions_timbres, dossier 6.3 et 10.4) :
//   GET  /v1/soumissions/formulaire   listes du formulaire
//   GET  /v1/soumissions              mes soumissions (?statut=)
//   POST /v1/soumissions              proposer un timbre (photo)
//   GET  /v1/soumissions/{id}         une de mes soumissions
//   GET  /v1/soumissions/{id}/photo   sa photo
// Les contrôles sont ceux du formulaire du site
// (SoumissionController::verifierSaisie et enregistrerPhoto).
// ============================================================
class ApiSoumissionsController
{
    private Soumission $model;

    public function __construct()
    {
        $this->model = new Soumission();
    }

    // --------------------------------------------------------
    // GET /v1/soumissions/formulaire : de quoi remplir les
    // listes du formulaire de l'application. « choix » est la
    // valeur à renvoyer dans id_pays : « 12 » pour un pays du
    // catalogue, « nouveau:ALB » pour un autre pays du monde.
    // --------------------------------------------------------
    public function formulaire(): never
    {
        $user      = ApiAuthController::exigerConnexion();
        $listePays = (new Pays())->findAllTriesParNom();

        $pays = array_map(fn(array $p) => ['choix' => (string) $p['id_pays'], 'nom' => $p['nom_pays']], $listePays);
        $autres = [];
        foreach (Soumission::paysHorsCatalogue($listePays) as $code => $nom) {
            $autres[] = ['choix' => 'nouveau:' . $code, 'nom' => $nom];
        }

        ApiReponse::json([
            'pays_catalogue' => $pays,
            'autres_pays'    => $autres,
            'devises'        => SoumissionController::DEVISES,
            'statuts'        => array_map(fn(array $s) => $s[0], SoumissionController::STATUTS),
            'en_attente'     => $this->model->compterEnAttente((int) $user['id_utilisateur']),
            'max_en_attente' => SOUMISSIONS_MAX_ATTENTE,
        ]);
    }

    // --------------------------------------------------------
    // GET /v1/soumissions?statut=EN_ATTENTE|ACCEPTEE|REFUSEE
    // Les plus récentes d'abord.
    // --------------------------------------------------------
    public function lister(): never
    {
        $user   = ApiAuthController::exigerConnexion();
        $statut = is_string($_GET['statut'] ?? null) ? $_GET['statut'] : '';
        if ($statut !== '' && !isset(SoumissionController::STATUTS[$statut])) {
            ApiReponse::erreur(422, 'donnees_invalides', 'Paramètres invalides.',
                ['statut' => 'Valeurs possibles : ' . implode(', ', array_keys(SoumissionController::STATUTS)) . '.']);
        }
        $urlSite = ApiReponse::urlSite();
        $liste = array_map(fn(array $s) => self::formater($s, $urlSite),
            $this->model->findParUtilisateur((int) $user['id_utilisateur'], $statut));
        ApiReponse::json(['total' => count($liste), 'soumissions' => $liste]);
    }

    // --------------------------------------------------------
    // GET /v1/soumissions/{id} : détail, statut et motif de refus
    // --------------------------------------------------------
    public function detail(int $id): never
    {
        $user = ApiAuthController::exigerConnexion();
        ApiReponse::json(self::formater($this->trouver((int) $user['id_utilisateur'], $id), ApiReponse::urlSite()));
    }

    // --------------------------------------------------------
    // POST /v1/soumissions (multipart/form-data, comme un
    // formulaire) : photo + titre, id_pays, date_parution
    // (« 1958 » ou « 12/06/1985 »), valeur, devise, description
    // --------------------------------------------------------
    public function proposer(): never
    {
        $user = ApiAuthController::exigerConnexion();
        $idUtilisateur = (int) $user['id_utilisateur'];

        $nbAttente = $this->model->compterEnAttente($idUtilisateur);
        if ($nbAttente >= SOUMISSIONS_MAX_ATTENTE) {
            ApiReponse::erreur(422, 'trop_de_soumissions',
                'Vous avez déjà ' . $nbAttente . ' propositions en attente : attendez qu\'elles soient traitées.');
        }

        $saisie = [];
        foreach (['titre', 'id_pays', 'date_parution', 'valeur', 'devise', 'description'] as $champ) {
            $saisie[$champ] = is_string($_POST[$champ] ?? null) ? trim($_POST[$champ]) : '';
        }
        if ($saisie['devise'] === '') {
            $saisie['devise'] = 'EUR';   // valeur par défaut du formulaire du site
        }

        // Mêmes contrôles que le site ; la photo n'est enregistrée
        // que si le reste est correct (comme sur le site)
        $controle = new SoumissionController();
        $erreurs  = $controle->verifierSaisie($saisie, $date, $pays);
        $photo    = $erreurs ? null : $controle->enregistrerPhoto($_FILES['photo'] ?? [], $idUtilisateur, $this->model, $erreurs);
        if ($erreurs || !$photo) {
            ApiReponse::erreur(422, 'donnees_invalides', 'La soumission est incomplète ou contient des erreurs.', $erreurs);
        }

        try {
            $id = $this->model->creer([
                'id_utilisateur'  => $idUtilisateur,
                'titre'           => $saisie['titre'],
                'id_pays'         => $pays['id_pays'],
                'code_pays_monde' => $pays['code_pays_monde'],
                'date_parution'   => $date['date'],
                'precision_date'  => $date['precision'],
                'valeur'          => round((float) str_replace(',', '.', $saisie['valeur']), 2),
                'devise'          => $saisie['devise'],
                'description'     => $saisie['description'],
                'image_chemin'    => $photo['chemin'],
                'empreinte_image' => $photo['empreinte'],
            ]);
        } catch (PDOException $e) {
            @unlink(ROOT_PATH . '/assets/' . $photo['chemin']);   // pas de photo orpheline
            throw $e;
        }

        ApiReponse::json(self::formater($this->trouver($idUtilisateur, $id), ApiReponse::urlSite()), 201);
    }

    // --------------------------------------------------------
    // GET /v1/soumissions/{id}/photo : la photo elle-même.
    // Le dossier des photos est fermé au web : elles passent par
    // ici, et seul l'auteur de la soumission peut la voir.
    // --------------------------------------------------------
    public function photo(int $id): never
    {
        $user = ApiAuthController::exigerConnexion();
        $this->trouver((int) $user['id_utilisateur'], $id);   // 404 si ce n'est pas la sienne

        $s       = $this->model->findById($id);
        $chemin  = (string) ($s['image_chemin'] ?? '');
        $fichier = ROOT_PATH . '/assets/' . $chemin;
        if (!preg_match('#^uploads/soumissions/soumission_[a-f0-9]+\.(jpg|png)$#', $chemin) || !is_file($fichier)) {
            ApiReponse::erreur(404, 'introuvable', 'Photo introuvable.');
        }
        header('Content-Type: ' . (str_ends_with($chemin, '.png') ? 'image/png' : 'image/jpeg'));
        header('Content-Length: ' . filesize($fichier));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        readfile($fichier);
        exit;
    }

    // ========================================================
    // Outils
    // ========================================================

    // Une soumission de l'utilisateur, sinon 404 : la soumission
    // d'un autre utilisateur est traitée comme inexistante
    private function trouver(int $idUtilisateur, int $id): array
    {
        foreach ($this->model->findParUtilisateur($idUtilisateur) as $s) {
            if ((int) $s['id_soumission'] === $id) {
                return $s;
            }
        }
        ApiReponse::erreur(404, 'introuvable', 'Cette soumission n\'existe pas.');
    }

    // Une soumission telle que l'application la reçoit
    private static function formater(array $s, string $urlSite): array
    {
        $id = (int) $s['id_soumission'];
        return [
            'id'              => $id,
            'titre'           => $s['titre'],
            'pays'            => $s['nom_pays'],
            'date_parution'   => $s['date_parution'],
            'precision_date'  => $s['precision_date'],
            'date_affichee'   => date_parution_texte($s) ?: null,
            'valeur'          => (float) $s['valeur'],
            'devise'          => $s['devise'],
            'description'     => $s['description'],
            'statut'          => $s['statut'],
            'statut_libelle'  => SoumissionController::STATUTS[$s['statut']][0] ?? $s['statut'],
            'motif_refus'     => $s['motif_refus'],
            'date_soumission' => str_replace(' ', 'T', (string) $s['date_soumission']),
            'date_traitement' => $s['date_traitement'] ? str_replace(' ', 'T', $s['date_traitement']) : null,
            'id_timbre_cree'  => $s['id_timbre_cree'] !== null ? (int) $s['id_timbre_cree'] : null,
            'photo_url'       => $urlSite . '/api/index.php/v1/soumissions/' . $id . '/photo',
        ];
    }
}
