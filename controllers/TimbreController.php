<?php
require_once __DIR__ . '/../models/Timbre.php';
require_once __DIR__ . '/../models/Pays.php';
require_once __DIR__ . '/../models/Telechargement.php';
require_once __DIR__ . '/../models/Favori.php';
require_once __DIR__ . '/../models/ArchiveZip.php';
require_once __DIR__ . '/PaysController.php';
require_once __DIR__ . '/../config/admin_helpers.php';

// ============================================================
// Contrôleur Timbre — Affichage public + CRUD admin + téléchargement
// ============================================================
class TimbreController
{
    private Timbre          $model;
    private Pays            $modelPays;
    private Telechargement  $modelDl;

    public function __construct()
    {
        $this->model     = new Timbre();
        $this->modelPays = new Pays();
        $this->modelDl   = new Telechargement();
    }

    // --------------------------------------------------------
    // Page d'accueil (maquette 7.1) : timbres à la une +
    // pays les plus consultés
    // --------------------------------------------------------
    public function accueil(): void
    {
        $aLaUne      = $this->model->getALaUne(4);
        $derniers    = $this->model->getDerniersAjouts(4, array_column($aLaUne, 'id_timbre'));
        $paysPopulaires = $this->modelPays->getPlusConsultes(5);
        $idsCatalogue = $this->idsCatalogue();
        require __DIR__ . '/../views/front/accueil.php';
    }

    // Timbres déjà dans « Mon catalogue » de l'utilisateur connecté
    // (bouton « Ajouter » ou « Retirer » sur chaque ligne)
    private function idsCatalogue(): array
    {
        return empty($_SESSION['user_id']) ? [] : (new Favori())->idsParUtilisateur((int) $_SESSION['user_id']);
    }

    // --------------------------------------------------------
    // Catalogue (maquette 7.2) : filtres pays / continent /
    // période + recherche, résultats paginés
    // --------------------------------------------------------
    public function liste(): void
    {
        $filtres = $this->filtresCatalogue();

        $total   = $this->model->countCatalogue($filtres);
        $nbTelechargeables = $this->model->countCatalogue($filtres + ['disponibles' => true]);
        $pages   = max(1, (int) ceil($total / ITEMS_PER_PAGE));
        $page    = min(max(1, (int) ($_GET['p'] ?? 1)), $pages);
        // Classement par date de parution : croissant (asc) ou décroissant (desc)
        $classer = in_array($_GET['classer'] ?? '', ['asc', 'desc'], true) ? $_GET['classer'] : '';
        $timbres = $this->model->findCatalogue($filtres, $page, ITEMS_PER_PAGE, $classer);
        $idsCatalogue = $this->idsCatalogue();
        // Message après une action sur la sélection (ajout au catalogue…)
        $messageSelection = $_SESSION['message_selection'] ?? '';
        unset($_SESSION['message_selection']);
        $listePays  = $this->modelPays->findAllTriesParNom();
        $continents = $this->modelPays->getContinents();
        require __DIR__ . '/../views/front/timbres.php';
    }

    // Filtres du catalogue lus dans l'URL (page et téléchargement complet)
    private function filtresCatalogue(): array
    {
        $anneeMax = (int) date('Y');
        $annee = function (string $cle) use ($anneeMax): ?int {
            $v = (int) ($_GET[$cle] ?? 0);
            return ($v >= 1840 && $v <= $anneeMax) ? $v : null;
        };
        return [
            'q'          => mb_substr(trim($_GET['q'] ?? ''), 0, 100),
            'pays'       => array_map('intval', (array) ($_GET['pays'] ?? [])),
            'continents' => array_values(array_intersect((array) ($_GET['continent'] ?? []), PaysController::CONTINENTS)),
            'de'         => $annee('de'),
            'a'          => $annee('a'),
        ];
    }

    // --------------------------------------------------------
    // Téléchargement complet du catalogue (filtré) en un .zip
    // (bouton « Télécharger les résultats »)
    // --------------------------------------------------------
    public function telechargerCatalogue(): void
    {
        $filtres = $this->filtresCatalogue();
        $timbres = $this->model->findCatalogueTelechargeables($filtres);
        if (!$timbres) {
            header('Location: index.php?page=timbres');
            exit;
        }
        // Nom du fichier : pays choisi s'il n'y en a qu'un, sinon « complet » ou « resultats »
        $paysUniques = array_unique(array_column($timbres, 'nom_pays'));
        $suffixe = !array_filter($filtres) ? 'complet'
                 : (count($paysUniques) === 1 ? reset($paysUniques) : 'resultats');
        $this->envoyerZip($timbres, $suffixe);
    }

    // --------------------------------------------------------
    // Timbres cochés (catalogue ou Mon catalogue), en POST :
    // « Télécharger la sélection » (.zip), « Ajouter la sélection à mon catalogue »
    // ou « Retirer la sélection de mon catalogue »
    // --------------------------------------------------------
    public function selection(): void
    {
        csrf_verifier();
        // Identifiants cochés : des nombres uniquement, 100 au plus
        $ids    = array_slice(array_values(array_unique(array_filter(
                      array_map('intval', (array) ($_POST['ids'] ?? []))))), 0, 100);
        $action = (string) ($_POST['action'] ?? '');
        $retour = $this->pageRetour() ?: 'page=timbres';

        if (!$ids) {
            $texte = 'Aucun timbre sélectionné.';
        } elseif ($action === 'ajouter' || $action === 'retirer') {
            if (empty($_SESSION['user_id'])) {
                header('Location: index.php?page=connexion');
                exit;
            }
            $favori = new Favori();
            if ($action === 'ajouter') {
                $n = $favori->ajouterPlusieurs((int) $_SESSION['user_id'], $ids);
                $texte = $n === 0
                    ? 'Ces timbres étaient déjà dans votre catalogue.'
                    : $n . ($n > 1 ? ' timbres ajoutés' : ' timbre ajouté') . ' à votre catalogue.';
            } else {
                $n = $favori->retirerPlusieurs((int) $_SESSION['user_id'], $ids);
                $texte = $n . ($n > 1 ? ' timbres retirés' : ' timbre retiré') . ' de votre catalogue.';
            }
        } else {
            $timbres = $this->model->findCatalogueTelechargeables(['ids' => $ids]);
            if ($timbres) {
                $this->envoyerZip($timbres, 'selection');   // s'arrête ici (envoi du fichier)
            }
            $texte = 'Aucun des timbres sélectionnés n\'est téléchargeable.';
        }

        $this->repondreJson(['texte' => $texte]);
        $_SESSION['message_selection'] = $texte;
        header('Location: index.php?' . $retour);
        exit;
    }

    // --------------------------------------------------------
    // Demande envoyée par JavaScript (fetch, en-tête X-Requested-With) :
    // on répond en JSON et la page n'est pas rechargée (elle ne bouge pas).
    // Sans JavaScript, la fonction ne fait rien : redirection habituelle.
    // --------------------------------------------------------
    private function repondreJson(array $donnees): void
    {
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($donnees);
            exit;
        }
    }

    // --------------------------------------------------------
    // Page d'origine envoyée par un formulaire (« page=timbres&p=2… »).
    // Seuls des caractères d'adresse simples sont acceptés : on reste sur le site.
    // --------------------------------------------------------
    private function pageRetour(): string
    {
        $retour = (string) ($_POST['retour'] ?? '');
        return preg_match('/^[A-Za-z0-9_.%=&+\-\[\]]+$/', $retour) ? $retour : '';
    }

    // --------------------------------------------------------
    // Envoie des timbres dans un .zip : un dossier par pays
    // + catalogue.csv (fiche de chaque timbre).
    // Chaque timbre compte comme un téléchargement (statistiques).
    // --------------------------------------------------------
    private function envoyerZip(array $timbres, string $suffixe): never
    {
        set_time_limit(300);

        $propre = fn(string $s): string => trim(preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/u', ' ', $s)) ?: 'sans titre';
        $csv = fopen('php://temp', 'w+');
        fwrite($csv, "\xEF\xBB\xBF"); // BOM : accents corrects dans Excel
        fputcsv($csv, ['Fichier', 'Titre', 'Pays', 'Continent', 'Date de parution', 'Valeur', 'Devise', 'Description'], ';', '"', '');

        $zipTemp = tempnam(sys_get_temp_dir(), 'cat');
        $zip     = ArchiveZip::creer($zipTemp);
        $userId  = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
        foreach ($timbres as $t) {
            $chemin = ROOT_PATH . '/assets/' . $t['image_url'];
            if (!is_file($chemin)) {
                continue;
            }
            $ext = strtolower(pathinfo($chemin, PATHINFO_EXTENSION));
            $nom = $propre($t['nom_pays']) . '/' . mb_substr($propre($t['titre']), 0, 80) . ' (n°' . $t['id_timbre'] . ').' . $ext;
            $zip->ajouterFichier($nom, $chemin);
            fputcsv($csv, [$nom, $t['titre'], $t['nom_pays'], $t['continent'],
                        date_parution_texte($t),number_format((float) $t['valeur'], 2, ',', ''), $t['devise'], (string) $t['description']], ';', '"', '');
            $this->modelDl->enregistrer((int) $t['id_timbre'], $userId, $ext);
        }
        rewind($csv);
        $zip->ajouterContenu('catalogue.csv', stream_get_contents($csv));
        fclose($csv);
        $zip->fermer();

        $suffixe = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '_',
                iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $suffixe) ?: 'selection'), '_'));
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="catalogue_timbres_' . $suffixe . '_' . date('Y-m-d') . '.zip"');
        header('Content-Length: ' . filesize($zipTemp));
        header('Cache-Control: no-store');
        readfile($zipTemp);
        unlink($zipTemp);
        exit;
    }
    // --------------------------------------------------------
    // Détail d'un timbre (maquette 7.3)
    // --------------------------------------------------------
    public function detail(): void
    {
        $id     = (int) ($_GET['id'] ?? 0);
        $timbre = $this->model->findPublic($id);

        // Un timbre importé non validé n'est visible que par un admin
        if (!$timbre && !empty($_SESSION['admin'])) {
            $timbre = $this->model->findByIdAvecPays($id);
        }
        if (!$timbre) {
            header('Location: index.php?page=timbres');
            exit;
        }

        $similaires = $this->model->findSimilaires($timbre, 5);
        $estFavori  = !empty($_SESSION['user_id'])
            && (new Favori())->estFavori((int) $_SESSION['user_id'], $id);
        $succes = $_SESSION['succes'] ?? '';
        unset($_SESSION['succes']);
        require __DIR__ . '/../views/front/timbre_detail.php';
    }

    // --------------------------------------------------------
    // Ajouter / retirer des favoris (POST, utilisateur connecté)
    // --------------------------------------------------------
    public function favori(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: index.php?page=connexion');
            exit;
        }
        csrf_verifier();
        $id = (int) ($_POST['id'] ?? 0);
        $texte  = '';
        $ajoute = false;
        if ($this->model->findPublic($id)) {
            $ajoute = (new Favori())->basculer((int) $_SESSION['user_id'], $id);
            $texte  = $ajoute ? 'Timbre ajouté à votre catalogue.' : 'Timbre retiré de votre catalogue.';
        }

        // Appel depuis JavaScript : seul le bouton change, la page ne bouge pas
        $this->repondreJson(['ok' => $texte !== '', 'dansCatalogue' => $ajoute, 'texte' => $texte]);

        // Retour sur la page d'origine (même page, mêmes filtres)
        $retour = $this->pageRetour();
        if ($retour !== '') {
            if ($texte !== '') {
                $_SESSION['message_timbre'] = ['id' => $id, 'texte' => $texte];
            }
            header('Location: index.php?' . $retour);
        } else {
            // Depuis la fiche du timbre (aucune page de retour)
            if ($texte !== '') {
                $_SESSION['succes'] = $texte;
            }
            header('Location: index.php?page=timbre&id=' . $id);
        }
        exit;
    }

    // --------------------------------------------------------
    // Téléchargement d'un timbre (enregistre + envoie le fichier)
    // --------------------------------------------------------
    public function telecharger(): void
    {
        $id     = (int) ($_GET['id'] ?? 0);
        $timbre = $this->model->findPublic($id);

        if (!$timbre || !$timbre['est_disponible']) {
            header('Location: index.php?page=timbres');
            exit;
        }

        $cheminFichier = ROOT_PATH . '/assets/' . $timbre['image_url'];

        if (!is_file($cheminFichier)) {
            http_response_code(404);
            die('Fichier introuvable.');
        }

        // Récupère l'extension réelle du fichier
        $ext    = strtolower(pathinfo($cheminFichier, PATHINFO_EXTENSION));
        $userId = $_SESSION['user_id'] ?? null;

        // Enregistrement du téléchargement
        $this->modelDl->enregistrer($id, $userId ? (int) $userId : null, $ext);

        // Envoi du fichier au navigateur
        $nomFichier = 'timbre_' . $id . '_' . preg_replace('/[^a-z0-9]/i', '_', $timbre['titre']) . '.' . $ext;

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
        header('Content-Length: ' . filesize($cheminFichier));
        header('Cache-Control: no-cache, must-revalidate');
        readfile($cheminFichier);
        exit;
    }

    // ========================================================
    // PARTIE ADMIN
    // ========================================================

    // --------------------------------------------------------
    // Admin : liste filtrée et paginée (maquette 7.8)
    // --------------------------------------------------------
    public function adminListe(): void
    {
        exiger_admin();
        $filtres = [
            'q'      => trim($_GET['q'] ?? ''),
            'pays'   => (int) ($_GET['pays'] ?? 0),
            'dispo'  => $_GET['dispo'] ?? '',
            'statut' => $_GET['statut'] ?? '',
        ];
        $total   = $this->model->countAdmin($filtres);
        $pages   = max(1, (int) ceil($total / ADMIN_PER_PAGE));
        $page    = min(max(1, (int) ($_GET['p'] ?? 1)), $pages);
        // Classement choisi avec la flèche d'une colonne (liste fermée)
        $tri     = in_array($_GET['tri'] ?? '', Timbre::TRIS_ADMIN, true) ? $_GET['tri'] : '';
        $ordre   = ($_GET['ordre'] ?? '') === 'desc' ? 'desc' : 'asc';
        $timbres = $this->model->findPageAdmin($page, ADMIN_PER_PAGE, $filtres, $tri, $ordre);
        $listePays  = $this->modelPays->findAllTriesParNom();
        $nbAttente  = $this->model->countParStatut('EN_ATTENTE');
        $nbLignesTable = $this->model->count();
        ['succes' => $succes, 'erreur' => $erreur] = flash_lire();
        require __DIR__ . '/../views/admin/timbres_liste.php';
    }

    // --------------------------------------------------------
    // Admin : formulaire ajout timbre
    // --------------------------------------------------------
    public function adminAjouter(): void
    {
        exiger_admin();
        $listePays = $this->modelPays->findAllTriesParNom();
        $erreur    = '';
        $action    = 'ajouter';
        $timbreEdition = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verifier();
            $result = $this->traiterFormulaire();
            if ($result === true) {
                rediriger('index.php?page=admin_timbres', 'succes', 'Timbre ajouté avec succès.');
            }
            $erreur = $result;
        }

        require __DIR__ . '/../views/admin/timbres_form.php';
    }

    // --------------------------------------------------------
    // Admin : formulaire modification timbre
    // --------------------------------------------------------
    public function adminModifier(): void
    {
        exiger_admin();
        $id = (int) ($_GET['id'] ?? 0);

        $timbreEdition = $this->model->findById($id);
        if (!$timbreEdition) {
            rediriger('index.php?page=admin_timbres', 'erreur', 'Timbre introuvable.');
        }

        $listePays = $this->modelPays->findAllTriesParNom();
        $erreur    = '';
        $action    = 'modifier';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verifier();
            $result = $this->traiterFormulaire($id);
            if ($result === true) {
                $retour = $timbreEdition['statut'] === 'EN_ATTENTE' ? 'admin_validation' : 'admin_timbres';
                $msg = $_SESSION['msg_form'] ?? 'Timbre modifié avec succès.';
                unset($_SESSION['msg_form']);
                rediriger('index.php?page=' . $retour, 'succes', $msg);
            }
            $erreur = $result;
            // Réafficher la saisie plutôt que les valeurs en base
            $timbreEdition = array_merge($timbreEdition, array_intersect_key($_POST, $timbreEdition));
        }

        require __DIR__ . '/../views/admin/timbres_form.php';
    }

    // --------------------------------------------------------
    // Admin : ajout de timbres en lot (plusieurs images ou .zip)
    // Chaque image devient un timbre ; titre tiré du nom du
    // fichier ; images déjà présentes (même SHA-1) refusées.
    // --------------------------------------------------------
    private const LOT_MAX_IMAGES = 300;

    public function adminAjoutLot(): void
    {
        exiger_admin();
        $listePays = $this->modelPays->findAllTriesParNom();
        $erreur    = '';
        $rapport   = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Envoi plus gros que post_max_size : PHP vide $_POST et $_FILES
            if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                $erreur = 'Envoi trop volumineux : envoyez les images en plusieurs fois.';
            } else {
                csrf_verifier();
                $commun = $this->lireChampsLot($erreur);
                if ($erreur === '') {
                    $rapport = $this->traiterLot($commun, !empty($_POST['publier']));
                    if (!$rapport) {
                        $erreur = 'Aucune image reçue : choisissez des images (JPEG, PNG, GIF, WebP) ou un fichier .zip.';
                    }
                }
            }
        }

        $valeurs = $_POST + ['id_pays' => '', 'date_parution' => '', 'valeur' => '0', 'devise' => 'EUR', 'description' => ''];
        require __DIR__ . '/../views/admin/timbres_lot.php';
    }

    // Champs communs à tous les timbres du lot (null si invalides)
    private function lireChampsLot(string &$erreur): ?array
    {
        $idPays   = (int) ($_POST['id_pays'] ?? 0);
        $parution = trim($_POST['date_parution'] ?? '');
        $valeur   = str_replace(',', '.', trim($_POST['valeur'] ?? '0'));
        $devise   = strtoupper(trim($_POST['devise'] ?? 'EUR'));

        if ($idPays <= 0 || !$this->modelPays->findById($idPays)) {
            $erreur = 'Veuillez sélectionner le pays des timbres.';
        } elseif ($parution !== '' && !DateTime::createFromFormat('!Y-m-d', $parution)) {
            $erreur = 'Date de parution invalide.';
        } elseif (!is_numeric($valeur) || (float) $valeur < 0) {
            $erreur = 'La valeur doit être un nombre positif.';
        } elseif (!preg_match('/^[A-Z]{3}$/', $devise)) {
            $erreur = 'Devise invalide (code ISO à 3 lettres, ex : EUR).';
        }
        if ($erreur !== '') {
            return null;
        }
        return [
            'id_pays'       => $idPays,
            'date_parution' => $parution,
            'valeur'        => (float) $valeur,
            'devise'        => $devise,
            'description'   => trim($_POST['description'] ?? ''),
        ];
    }

    // Retourne une ligne de rapport par fichier reçu
    private function traiterLot(array $commun, bool $publier): array
    {
        $rapport = [];
        $vus     = [];   // empreintes déjà traitées dans ce lot
        $f       = $_FILES['fichiers'] ?? null;
        $nb      = is_array($f['name'] ?? null) ? count($f['name']) : 0;

        for ($i = 0; $i < $nb; $i++) {
            $nom = basename((string) $f['name'][$i]);
            if ($nom === '') {
                continue;
            }
            if ($f['error'][$i] !== UPLOAD_ERR_OK) {
                $rapport[] = ['fichier' => $nom, 'ok' => false, 'message' => 'fichier non reçu (trop volumineux ?)'];
                continue;
            }
            $tmp = $f['tmp_name'][$i];
            if (file_get_contents($tmp, false, null, 0, 4) === "PK\x03\x04") {
                $this->traiterZipLot($tmp, $nom, $commun, $publier, $vus, $rapport);
                continue;
            }
            $rapport[] = $this->ajouterImageLot($tmp, $nom, true, $commun, $publier, $vus);
        }
        return $rapport;
    }

    private function traiterZipLot(string $zip, string $nomZip, array $commun, bool $publier, array &$vus, array &$rapport): void
    {
        try {
            $entrees = ArchiveZip::lister($zip);
        } catch (Throwable $e) {
            $rapport[] = ['fichier' => $nomZip, 'ok' => false, 'message' => $e->getMessage()];
            return;
        }
        foreach ($entrees as $chemin => $entree) {
            $nom = basename($chemin);
            // Fichiers cachés / dossiers système des archives (macOS, Windows)
            if ($nom === '' || $nom[0] === '.' || str_contains($chemin, '__MACOSX/')
                || !in_array(strtolower(pathinfo($nom, PATHINFO_EXTENSION)), ALLOWED_EXT, true)) {
                continue;
            }
            if (count($rapport) >= self::LOT_MAX_IMAGES) {
                $rapport[] = ['fichier' => $nomZip, 'ok' => false,
                              'message' => 'limite de ' . self::LOT_MAX_IMAGES . ' images atteinte, la suite est ignorée'];
                return;
            }
            $tmp = tempnam(sys_get_temp_dir(), 'lot');
            try {
                file_put_contents($tmp, ArchiveZip::lire($zip, $entree, MAX_FILE_SIZE));
                $rapport[] = $this->ajouterImageLot($tmp, $nom, false, $commun, $publier, $vus);
            } catch (Throwable $e) {
                $rapport[] = ['fichier' => $nom, 'ok' => false, 'message' => 'image trop volumineuse (5 Mo max) ou illisible'];
            } finally {
                if (is_file($tmp)) {
                    unlink($tmp);
                }
            }
        }
    }

    private function ajouterImageLot(string $tmp, string $nom, bool $envoye, array $commun, bool $publier, array &$vus): array
    {
        $ligne = ['fichier' => $nom, 'ok' => false];
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (filesize($tmp) > MAX_FILE_SIZE || !isset($extensions[$mime])) {
            return $ligne + ['message' => 'format refusé (JPEG/PNG/GIF/WebP, 5 Mo max)'];
        }

        $empreinte = sha1_file($tmp);
        if (isset($vus[$empreinte])) {
            return $ligne + ['message' => 'même image que « ' . $vus[$empreinte] . ' » dans ce lot'];
        }
        if ($existant = $this->model->findParEmpreinte($empreinte)) {
            return $ligne + ['message' => 'doublon : image déjà utilisée par « ' . $existant['titre'] . ' » (n°' . $existant['id_timbre'] . ')'];
        }

        $nomFichier = 'timbre_' . uniqid('', true) . '.' . $extensions[$mime];
        $dest = TIMBRE_PATH . '/' . $nomFichier;
        if (!($envoye ? move_uploaded_file($tmp, $dest) : copy($tmp, $dest))) {
            return $ligne + ['message' => 'enregistrement de l\'image impossible'];
        }
        $vus[$empreinte] = $nom;

        $res = $this->model->creerEnLot($commun + [
            'titre'           => self::titreDepuisFichier($nom),
            'image_url'       => 'uploads/timbres/' . $nomFichier,
            'empreinte_image' => $empreinte,
        ], $publier);

        return [
            'fichier' => $nom, 'ok' => true, 'id' => $res['id'], 'titre' => self::titreDepuisFichier($nom),
            'message' => $res['publie'] ? 'publié' : 'en attente' . ($res['problemes'] ? ' — ' . implode(', ', $res['problemes']) : ''),
            'publie'  => $res['publie'],
        ];
    }

    // « marianne_de_bequet-1971.jpg » devient « Marianne de bequet 1971 »
    private static function titreDepuisFichier(string $nom): string
    {
        $titre = trim(preg_replace('/[\s_\-]+/u', ' ', pathinfo($nom, PATHINFO_FILENAME)));
        $titre = mb_strtoupper(mb_substr($titre, 0, 1)) . mb_substr($titre, 1);
        return $titre !== '' ? mb_substr($titre, 0, 200) : 'Timbre sans titre';
    }

    // --------------------------------------------------------
    // Admin : suppression d'un ou plusieurs timbres (POST)
    // --------------------------------------------------------
    public function adminSupprimer(): void
    {
        exiger_admin();
        csrf_verifier();
        $ids     = ids_postes();
        $exclure = !empty($_POST['exclure']);
        $retour  = ($_POST['retour'] ?? '') === 'admin_validation' ? 'admin_validation' : 'admin_timbres';

        if (!$ids) {
            rediriger('index.php?page=' . $retour, 'erreur', 'Aucun timbre sélectionné.');
        }
        $nb = $this->model->supprimerPlusieurs(
            $ids, $exclure, 'supprimé par un administrateur', $_SESSION['admin_nom'] ?? 'admin'
        );
        $msg = $nb . ' timbre(s) supprimé(s).' . ($exclure ? ' Les timbres importés ne seront plus réimportés.' : '');
        rediriger('index.php?page=' . $retour, 'succes', $msg);
    }

    // --------------------------------------------------------
    // Admin : timbres importés en attente de validation
    // --------------------------------------------------------
    public function adminValidation(): void
    {
        exiger_admin();
        $timbres = $this->model->findEnAttente();
        foreach ($timbres as &$t) {
            $t['problemes'] = $this->model->controlerDonnees($t);
        }
        unset($t);
        ['succes' => $succes, 'erreur' => $erreur] = flash_lire();
        require __DIR__ . '/../views/admin/validation.php';
    }

    // --------------------------------------------------------
    // Admin : valider ou rejeter une sélection (POST)
    // Rejeter = supprimer + exclure des futurs imports
    // --------------------------------------------------------
    public function adminValidationAction(): void
    {
        exiger_admin();
        csrf_verifier();
        $ids = ids_postes();
        if (!$ids) {
            rediriger('index.php?page=admin_validation', 'erreur', 'Aucun timbre sélectionné.');
        }

        if (($_POST['action'] ?? '') === 'rejeter') {
            $nb = $this->model->supprimerPlusieurs(
                $ids, true, 'rejeté à la validation', $_SESSION['admin_nom'] ?? 'admin'
            );
            rediriger('index.php?page=admin_validation', 'succes',
                $nb . ' timbre(s) rejeté(s) : ils ne seront plus proposés à l\'import.');
        }

        $valides = 0;
        $refus   = [];
        foreach ($ids as $id) {
            $t = $this->model->findById($id);
            if (!$t || $t['statut'] !== 'EN_ATTENTE') {
                continue;
            }
            $problemes = $this->model->controlerDonnees($t);
            if ($problemes) {
                $refus[] = '« ' . $t['titre'] . ' » : ' . implode(', ', $problemes);
                continue;
            }
            $this->model->valider($id);
            $valides++;
        }

        if ($refus) {
            $_SESSION['erreur'] = 'Non validé(s) — à compléter : ' . implode(' ; ', $refus);
        }
        rediriger('index.php?page=admin_validation', 'succes', $valides . ' timbre(s) validé(s) et publié(s).');
    }

    // --------------------------------------------------------
    // Traitement commun du formulaire timbre
    // --------------------------------------------------------
    private function traiterFormulaire(int $id = 0): bool|string
    {
        $titre     = trim($_POST['titre']         ?? '');
        $parution  = trim($_POST['date_parution'] ?? '');
        // Précision de la date : jour exact, ou année seule (ex : timbre importé sans date)
        $precision = ($_POST['precision_date'] ?? 'JOUR') === 'ANNEE' ? 'ANNEE' : 'JOUR';
        $annee     = trim($_POST['annee_parution'] ?? '');
        $desc      = trim($_POST['description']   ?? '');
        $valeur    = str_replace(',', '.', trim($_POST['valeur'] ?? '0'));
        $devise    = strtoupper(trim($_POST['devise'] ?? 'EUR'));
        $idPays    = (int) ($_POST['id_pays']      ?? 0);
        $dispo     = isset($_POST['est_disponible']) ? 1 : 0;

        // Validation des données (dossier §6.2)
        if ($titre === '') {
            return 'Le titre est obligatoire.';
        }
        if ($idPays <= 0 || !$this->modelPays->findById($idPays)) {
            return 'Veuillez sélectionner un pays.';
        }
                if ($precision === 'ANNEE') {
            // Année seule : enregistrée au 1er janvier, affichée « 1943 »
            if ($annee !== '' && (!preg_match('/^\d{4}$/', $annee) || (int) $annee < 1840 || (int) $annee > (int) date('Y'))) {
                return 'Année de parution invalide (4 chiffres, de 1840 à ' . date('Y') . ').';
            }
            $parution = $annee !== '' ? $annee . '-01-01' : '';
        } elseif ($parution !== '' && !DateTime::createFromFormat('!Y-m-d', $parution)) {
            return 'Date de parution invalide.';
        }
        if (!is_numeric($valeur) || (float) $valeur < 0) {
            return 'La valeur doit être un nombre positif.';
        }
        if (!preg_match('/^[A-Z]{3}$/', $devise)) {
            return 'Devise invalide (code ISO à 3 lettres, ex : EUR).';
        }

        // Contrôle anti-doublon : même titre dans le même pays
        if ($existant = $this->model->findParTitre($titre, $idPays, $id)) {
            return 'Doublon : le timbre « ' . $existant['titre'] . ' » (n°' . $existant['id_timbre']
                . ') existe déjà pour ce pays.';
        }

        $image = null;
        if (!empty($_FILES['image']['name'])) {
            $image = $this->uploaderImage($_FILES['image']);
            if (is_string($image)) {
                return $image;
            }
            // Contrôle anti-doublon : même fichier image
            if ($existant = $this->model->findParEmpreinte($image['empreinte'], $id)) {
                @unlink(ROOT_PATH . '/assets/' . $image['chemin']);
                return 'Doublon : cette image est déjà utilisée par « ' . $existant['titre']
                    . ' » (n°' . $existant['id_timbre'] . ').';
            }
        } elseif ($id === 0) {
            return 'L\'image du timbre est obligatoire.';
        }

        $data = [
            'titre'          => $titre,
            'date_parution'  => $parution ?: null,
            'precision_date' => $precision,
            'description'    => $desc,
            'valeur'         => (float) $valeur,
            'devise'         => $devise,
            'id_pays'        => $idPays,
            'est_disponible' => $dispo,
        ];
        if ($image !== null) {
            $data['image_url']       = $image['chemin'];
            $data['empreinte_image'] = $image['empreinte'];
        }

        if ($id === 0) {
            $this->model->creer($data);
            return true;
        }

        $this->model->modifier($id, $data);

        // « Enregistrer et valider » pour un timbre importé
        unset($_SESSION['msg_form']);
        if (!empty($_POST['valider'])) {
            $problemes = $this->model->controlerDonnees($this->model->findById($id));
            if ($problemes) {
                return 'Modifications enregistrées, mais validation impossible : ' . implode(', ', $problemes) . '.';
            }
            $this->model->valider($id);
            $_SESSION['msg_form'] = 'Timbre enregistré et validé : il est maintenant visible sur le site.';
        }
        return true;
    }

    // --------------------------------------------------------
    // Upload d'image de timbre
    // Retourne ['chemin', 'empreinte'] ou un message d'erreur
    // --------------------------------------------------------
    private function uploaderImage(array $fichier): array|string
    {
        $erreur = 'Format d\'image invalide (JPEG/PNG/GIF/WebP, max 5 Mo).';
        if ($fichier['error'] !== UPLOAD_ERR_OK || $fichier['size'] > MAX_FILE_SIZE) {
            return $erreur;
        }

        $infoMime = finfo_open(FILEINFO_MIME_TYPE);
        $mime     = finfo_file($infoMime, $fichier['tmp_name']);
        finfo_close($infoMime);

        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime])) {
            return $erreur;
        }

        $empreinte  = sha1_file($fichier['tmp_name']);
        $nomFichier = 'timbre_' . uniqid('', true) . '.' . $extensions[$mime];
        $dest       = TIMBRE_PATH . '/' . $nomFichier;

        if (move_uploaded_file($fichier['tmp_name'], $dest)) {
            return ['chemin' => 'uploads/timbres/' . $nomFichier, 'empreinte' => $empreinte];
        }
        return 'Enregistrement de l\'image impossible.';
    }
}
