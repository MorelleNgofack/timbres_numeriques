<?php
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/../models/Pays.php';
require_once __DIR__ . '/../models/Soumission.php';
require_once __DIR__ . '/../config/admin_helpers.php';

// ============================================================
// Contrôleur Soumissions — timbres proposés par les utilisateurs
// (dossier §6.3, maquettes 7.20 à 7.22), table soumissions_timbres :
//   utilisateur : proposer un timbre, suivre ses soumissions
//   admin       : accepter (timbre publié) ou refuser (motif)
// ============================================================
class SoumissionController
{
    // Statut => [libellé, classe CSS, icône]
    public const STATUTS = [
        'EN_ATTENTE' => ['En attente', 'statut-attente', 'bi-hourglass-split'],
        'ACCEPTEE'   => ['Acceptée',   'statut-ok',      'bi-check-circle'],
        'REFUSEE'    => ['Refusée',    'statut-bloque',  'bi-x-circle'],
    ];

    public const DEVISES = ['EUR', 'USD', 'GBP', 'JPY', 'CHF', 'CAD', 'BEF', 'FRF', 'MAD', 'BRL'];

    // --------------------------------------------------------
    // Espace utilisateur — Mes soumissions (maquette 7.22)
    // --------------------------------------------------------
    public function mesSoumissions(): void
    {
        $user   = $this->exigerUtilisateur();
        $filtre = (string) ($_GET['statut'] ?? '');
        if (!isset(self::STATUTS[$filtre])) {
            $filtre = '';
        }
        $soumissions = (new Soumission())->findParUtilisateur((int) $user['id_utilisateur'], $filtre);
        ['succes' => $succes] = flash_lire();
        $ongletEspace = 'soumissions';
        require __DIR__ . '/../views/front/mes_soumissions.php';
    }

    // --------------------------------------------------------
    // Espace utilisateur — Proposer un timbre (formulaire)
    // POST : tout est vérifié côté serveur, la photo est rangée
    // hors de portée du web, la soumission est enregistrée EN_ATTENTE.
    // En cas d'erreur, le formulaire est réaffiché avec la saisie.
    // --------------------------------------------------------
    public function proposer(): void
    {
        $user   = $this->exigerUtilisateur();
        $model  = new Soumission();
        $saisie = ['titre' => '', 'id_pays' => '', 'date_parution' => '', 'valeur' => '', 'devise' => 'EUR', 'description' => ''];
        $erreurs = [];
        $nbAttente = $model->compterEnAttente((int) $user['id_utilisateur']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verifier();
            $saisie = [
                'titre'         => trim((string) ($_POST['titre'] ?? '')),
                'id_pays'       => (string) ($_POST['id_pays'] ?? ''),   // « 12 » ou « nouveau:ALB »
                'date_parution' => trim((string) ($_POST['date_parution'] ?? '')),
                'valeur'        => trim((string) ($_POST['valeur'] ?? '')),
                'devise'        => (string) ($_POST['devise'] ?? ''),
                'description'   => trim((string) ($_POST['description'] ?? '')),
            ];
            if ($nbAttente >= SOUMISSIONS_MAX_ATTENTE) {
                $erreurs[] = 'Vous avez déjà ' . $nbAttente . ' propositions en attente : attendez qu\'elles soient traitées.';
            }
            $erreurs = array_merge($erreurs, $this->verifierSaisie($saisie, $date, $pays));
            $photo = $erreurs ? null : $this->enregistrerPhoto($_FILES['photo'] ?? [], (int) $user['id_utilisateur'], $model, $erreurs);

            if (!$erreurs && $photo) {
                try {
                    $model->creer([
                        'id_utilisateur'  => (int) $user['id_utilisateur'],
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
                    @unlink(ROOT_PATH . '/assets/' . $photo['chemin']);
                    throw $e;
                }
                rediriger('index.php?page=mes_soumissions', 'succes',
                    'Merci ! Votre proposition « ' . $saisie['titre'] . ' » est envoyée : un administrateur va l\'examiner.');
            }
        }

        // Tous les pays du monde : ceux du catalogue, puis les autres (créés si la proposition est acceptée)
        $listePays    = (new Pays())->findAllTriesParNom();
        $paysAbsents  = Soumission::paysHorsCatalogue($listePays);
        $devises      = self::DEVISES;
        $maxAttente   = SOUMISSIONS_MAX_ATTENTE;
        $ongletEspace = 'soumissions';
        require __DIR__ . '/../views/front/proposer_timbre.php';
    }

    // --------------------------------------------------------
    // Photo d'une soumission (GET ?id=) : le dossier des photos est
    // interdit au web, elles passent donc par ici après contrôle :
    // seul l'auteur de la soumission ou un administrateur la voit.
    // --------------------------------------------------------
    public function photo(): void
    {
        $s = (new Soumission())->findById((int) ($_GET['id'] ?? 0));
        $auteur = false;
        if ($s && !empty($_SESSION['user_id'])) {
            $user   = (new Utilisateur())->findById((int) $_SESSION['user_id']);
            $auteur = $user && $user['est_actif'] && (int) $s['id_utilisateur'] === (int) $user['id_utilisateur'];
        }
        if (!$auteur) {
            exiger_admin();   // ni l'auteur ni un admin : renvoyé vers la connexion
        }
        // Chemin enregistré par le site (nom aléatoire) : rien d'autre n'est lu
        $chemin = (string) ($s['image_chemin'] ?? '');
        $fichier = ROOT_PATH . '/assets/' . $chemin;
        if (!preg_match('#^uploads/soumissions/soumission_[a-f0-9]+\.(jpg|png)$#', $chemin) || !is_file($fichier)) {
            http_response_code(404);
            exit('Photo introuvable.');
        }
        header('Content-Type: ' . (str_ends_with($chemin, '.png') ? 'image/png' : 'image/jpeg'));
        header('Content-Length: ' . filesize($fichier));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');   // jamais gardée par un cache partagé
        readfile($fichier);
        exit;
    }

    // --------------------------------------------------------
    // Espace utilisateur — Application mobile (QR code, §2.4)
    // --------------------------------------------------------
    public function applicationMobile(): void
    {
        $this->exigerUtilisateur();
        $ongletEspace = 'application';
        require __DIR__ . '/../views/front/application_mobile.php';
    }

    // --------------------------------------------------------
    // Administration — Soumissions (maquette 7.20)
    // GET  : liste filtrée (en attente par défaut) + panneau de
    //        traitement de la soumission choisie (?id=)
    // POST : Accepter (timbre publié) / Refuser (motif obligatoire)
    // --------------------------------------------------------
    public function adminListe(): void
    {
        exiger_admin();
        $model = new Soumission();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verifier();
            $this->traiter($model);
        }

        $filtre = (string) ($_GET['statut'] ?? 'EN_ATTENTE');
        if ($filtre !== 'TOUS' && !isset(self::STATUTS[$filtre])) {
            $filtre = 'EN_ATTENTE';
        }
        $soumissions = $model->findPourAdmin($filtre === 'TOUS' ? '' : $filtre);
        foreach ($soumissions as &$s) {
            $s['doublons'] = $model->doublons($s);
        }
        unset($s);

        // Soumission ouverte dans le panneau de traitement : celle demandée
        // (même si elle n'est pas dans le filtre), sinon la première de la liste
        $idChoisi = (int) ($_GET['id'] ?? 0);
        $choisie  = null;
        foreach ($soumissions as $s) {
            if ((int) $s['id_soumission'] === $idChoisi) {
                $choisie = $s;
            }
        }
        if (!$choisie && $idChoisi > 0) {
            foreach ($model->findPourAdmin() as $s) {
                if ((int) $s['id_soumission'] === $idChoisi) {
                    $choisie = $s + ['doublons' => $model->doublons($s)];
                }
            }
        }
        $choisie ??= $soumissions[0] ?? null;

        $listePays   = (new Pays())->findAllTriesParNom();
        $paysAbsents = Soumission::paysHorsCatalogue($listePays);
        $devises     = self::DEVISES;
        ['succes' => $succes, 'erreur' => $erreur] = flash_lire();
        require __DIR__ . '/../views/admin/soumissions.php';
    }

    // Accepter / Refuser (POST du panneau de traitement)
    private function traiter(Soumission $model): never
    {
        $id      = (int) ($_POST['id'] ?? 0);
        $idAdmin = (int) $_SESSION['admin_id'];
        $retour  = 'index.php?page=admin_soumissions&id=' . $id;
        $s       = $model->findById($id);
        if (!$s) {
            rediriger('index.php?page=admin_soumissions', 'erreur', 'Soumission introuvable.');
        }
        if ($s['statut'] !== 'EN_ATTENTE') {
            rediriger($retour . '&statut=TOUS', 'erreur', 'Cette soumission a déjà été traitée.');
        }

        if (($_POST['action'] ?? '') === 'refuser') {
            // Un refus exige un motif (visible par l'utilisateur dans « Mes soumissions »)
            $motif = trim((string) ($_POST['motif_refus'] ?? ''));
            if ($motif === '' || mb_strlen($motif) > 500) {
                rediriger($retour, 'erreur', 'Le motif est obligatoire pour refuser une soumission (500 caractères maximum).');
            }
            if (!$model->refuser($id, $motif, $idAdmin)) {
                rediriger($retour . '&statut=TOUS', 'erreur', 'Cette soumission a déjà été traitée.');
            }
            rediriger('index.php?page=admin_soumissions', 'succes',
                'Soumission « ' . $s['titre'] . ' » refusée : l\'utilisateur voit le motif.');
        }

        if (($_POST['action'] ?? '') !== 'accepter') {
            rediriger($retour, 'erreur', 'Action inconnue.');
        }
        // L'admin a pu corriger les champs avant d'accepter : mêmes contrôles qu'à l'envoi
        $saisie = [
            'titre'         => trim((string) ($_POST['titre'] ?? '')),
            'id_pays'       => (string) ($_POST['id_pays'] ?? ''),   // « 12 » ou « nouveau:ALB »
            'date_parution' => trim((string) ($_POST['date_parution'] ?? '')),
            'valeur'        => trim((string) ($_POST['valeur'] ?? '')),
            'devise'        => (string) ($_POST['devise'] ?? ''),
            'description'   => (string) ($s['description'] ?? ''),
        ];
        $erreurs = $this->verifierSaisie($saisie, $date, $pays);
        if ($erreurs) {
            rediriger($retour, 'erreur', 'Soumission non acceptée : ' . implode(' ', $erreurs));
        }
        try {
            $idTimbre = $model->accepter($id, [
                'titre'           => $saisie['titre'],
                'id_pays'         => $pays['id_pays'],
                'code_pays_monde' => $pays['code_pays_monde'],
                'date_parution'   => $date['date'],
                'precision_date'  => $date['precision'],
                'valeur'          => round((float) str_replace(',', '.', $saisie['valeur']), 2),
                'devise'          => $saisie['devise'],
            ], $idAdmin);
        } catch (RuntimeException $e) {
            rediriger($retour . '&statut=TOUS', 'erreur', $e->getMessage());
        }
        rediriger('index.php?page=admin_soumissions', 'succes',
            'Soumission « ' . $saisie['titre'] . ' » acceptée : timbre n°' . $idTimbre . ' publié dans le catalogue.');
    }

    // --------------------------------------------------------
    // Outils
    // --------------------------------------------------------

    // Vérifie les champs du formulaire « Proposer un timbre ».
    // $date reçoit ['date' => 'AAAA-MM-JJ', 'precision' => 'ANNEE'|'JOUR'].
    // $pays reçoit ['id_pays' => int|null, 'code_pays_monde' => 'ALB'|null].
    // Retourne les erreurs, rangées par champ (vide si tout est correct).
    // Publique : l'API de l'application mobile fait les mêmes contrôles.
    public function verifierSaisie(array $s, ?array &$date, ?array &$pays): array
    {
        $erreurs = [];
        $date    = null;
        $pays    = $this->paysChoisi($s['id_pays']);
        $longueur = mb_strlen($s['titre']);
        if ($longueur < 2 || $longueur > 200) {
            $erreurs['titre'] = 'Le titre doit contenir entre 2 et 200 caractères.';
        }
        if ($pays === null) {
            $erreurs['id_pays'] = 'Choisissez un pays de la liste.';
        }
        // « 1958 » : année seule ; « 12/06/1985 » : date complète
        if (preg_match('/^(\d{4})$/', $s['date_parution'], $m)) {
            $date = ['date' => $m[1] . '-01-01', 'precision' => 'ANNEE', 'annee' => (int) $m[1]];
        } elseif (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $s['date_parution'], $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            $date = ['date' => $m[3] . '-' . $m[2] . '-' . $m[1], 'precision' => 'JOUR', 'annee' => (int) $m[3]];
        }
        // Premier timbre du monde : 1840 ; pas de date future
        if (!$date || $date['annee'] < 1840 || $date['date'] > date('Y-m-d')) {
            $erreurs['date_parution'] = 'Date de parution invalide : une année (ex. 1958) ou une date JJ/MM/AAAA, entre 1840 et aujourd\'hui.';
            $date = null;
        }
        $valeur = str_replace(',', '.', $s['valeur']);
        if (!is_numeric($valeur) || (float) $valeur < 0 || (float) $valeur > 99999999.99) {
            $erreurs['valeur'] = 'La valeur faciale doit être un nombre positif (ex. 2.50).';
        }
        if (!in_array($s['devise'], self::DEVISES, true)) {
            $erreurs['devise'] = 'Choisissez une devise de la liste.';
        }
        if (mb_strlen($s['description']) > 2000) {
            $erreurs['description'] = 'La description ne doit pas dépasser 2 000 caractères.';
        }
        return $erreurs;
    }

    // Pays choisi dans la liste : « 12 » = pays du catalogue ; « nouveau:ALB » =
    // pays du monde pas encore dans le catalogue (s'il y a été ajouté entre-temps,
    // c'est lui qui est utilisé). Retourne null si le choix n'est pas valable.
    private function paysChoisi(string $choix): ?array
    {
        if (ctype_digit($choix)) {
            $p = (new Pays())->findById((int) $choix);
            return $p ? ['id_pays' => (int) $p['id_pays'], 'code_pays_monde' => null] : null;
        }
        $monde = Soumission::paysMonde();
        if (!preg_match('/^nouveau:([A-Z]{3})$/', $choix, $m) || !isset($monde[$m[1]])) {
            return null;
        }
        $existant = (new Pays())->findParCode($m[1]) ?? (new Pays())->findParCode($monde[$m[1]][0]);
        return $existant ? ['id_pays' => (int) $existant['id_pays'], 'code_pays_monde' => null]
                         : ['id_pays' => null, 'code_pays_monde' => $m[1]];
    }

    // Vérifie la photo envoyée (vrai type JPEG ou PNG, 5 Mo max) et la range
    // dans le dossier des soumissions. Retourne ['chemin', 'empreinte'] ou null
    // (le motif est ajouté à $erreurs['photo']). Publique : sert aussi à l'API.
    public function enregistrerPhoto(array $f, int $idUtilisateur, Soumission $model, array &$erreurs): ?array
    {
        $code = $f['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($code === UPLOAD_ERR_NO_FILE) {
            $erreurs['photo'] = 'Ajoutez la photo du timbre.';
            return null;
        }
        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE || ($code === UPLOAD_ERR_OK && $f['size'] > MAX_FILE_SIZE)) {
            $erreurs['photo'] = 'La photo dépasse 5 Mo.';
            return null;
        }
        if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $erreurs['photo'] = 'La photo n\'a pas pu être reçue : réessayez.';
            return null;
        }
        // Type réel du fichier (pas l'extension ni ce que dit le navigateur)
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset($extensions[$mime]) || !getimagesize($f['tmp_name'])) {
            $erreurs['photo'] = 'La photo doit être une image JPEG ou PNG.';
            return null;
        }
        $empreinte = sha1_file($f['tmp_name']);
        if ($model->photoDejaEnvoyee($idUtilisateur, $empreinte)) {
            $erreurs['photo'] = 'Vous avez déjà proposé cette photo.';
            return null;
        }
        // Nom aléatoire : impossible à deviner, quel que soit le nom d'origine
        $nom = 'soumission_' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($f['tmp_name'], Soumission::dossierPhotos() . '/' . $nom)) {
            $erreurs['photo'] = 'Enregistrement de la photo impossible : réessayez plus tard.';
            return null;
        }
        return ['chemin' => 'uploads/soumissions/' . $nom, 'empreinte' => $empreinte];
    }

    // Même contrôle que AuthController::exigerUtilisateur() (méthode privée là-bas)
    private function exigerUtilisateur(): array
    {
        $user = !empty($_SESSION['user_id']) ? (new Utilisateur())->findById((int) $_SESSION['user_id']) : false;
        if (!$user || !$user['est_actif']) {
            $_SESSION = [];
            header('Location: index.php?page=connexion');
            exit;
        }
        return $user;
    }
}