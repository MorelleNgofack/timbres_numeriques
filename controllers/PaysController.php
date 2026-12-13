<?php
require_once __DIR__ . '/../models/Pays.php';
require_once __DIR__ . '/../config/admin_helpers.php';

// ============================================================
// Contrôleur Pays — Front (liste) + Admin (CRUD complet)
// ============================================================
class PaysController
{
    // Valeurs de l'ENUM `continent` de la table pays
    public const CONTINENTS = ['Afrique', 'Amérique', 'Asie', 'Europe', 'Océanie', 'Antarctique'];

    private Pays $model;

    public function __construct()
    {
        $this->model = new Pays();
    }

    // --------------------------------------------------------
    // Page publique : liste de tous les pays
    // --------------------------------------------------------
    public function liste(): void
    {
        // Maquette 7.6 : onglets par continent, recherche, pagination
        $motCle    = mb_substr(trim($_GET['q'] ?? ''), 0, 100);
        $continent = in_array($_GET['continent'] ?? '', self::CONTINENTS, true) ? $_GET['continent'] : '';

        $total  = $this->model->countPublic($continent, $motCle);
        $pages  = max(1, (int) ceil($total / ITEMS_PER_PAGE));
        $page   = min(max(1, (int) ($_GET['p'] ?? 1)), $pages);
        $pays   = $this->model->findPagePublic($continent, $motCle, $page, ITEMS_PER_PAGE);

        $continents = $this->model->getContinents();
        require __DIR__ . '/../views/front/pays.php';
    }

    // ========================================================
    // PARTIE ADMIN
    // ========================================================

    // --------------------------------------------------------
    // Admin : liste des pays avec nb de timbres (maquette 7.9)
    // --------------------------------------------------------
    public function adminListe(): void
    {
        exiger_admin();
        $motCle = trim($_GET['q'] ?? '');
        $pays   = $this->model->findAllAvecNbTimbres($motCle);
        $nbLignesTable = $this->model->count();
        ['succes' => $succes, 'erreur' => $erreur] = flash_lire();
        require __DIR__ . '/../views/admin/pays_liste.php';
    }

    // --------------------------------------------------------
    // Admin : formulaire ajout
    // --------------------------------------------------------
    public function adminAjouter(): void
    {
        exiger_admin();
        $erreur = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verifier();
            $result = $this->traiterFormulaire();
            if ($result === true) {
                rediriger('index.php?page=admin_pays', 'succes', 'Pays ajouté avec succès.');
            }
            $erreur = $result;
        }

        $action      = 'ajouter';
        $paysEdition = null;
        require __DIR__ . '/../views/admin/pays_form.php';
    }

    // --------------------------------------------------------
    // Admin : formulaire modification
    // --------------------------------------------------------
    public function adminModifier(): void
    {
        exiger_admin();
        $id = (int) ($_GET['id'] ?? 0);

        $paysEdition = $this->model->findById($id);
        if (!$paysEdition) {
            rediriger('index.php?page=admin_pays', 'erreur', 'Pays introuvable.');
        }

        $erreur = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verifier();
            $result = $this->traiterFormulaire($id);
            if ($result === true) {
                rediriger('index.php?page=admin_pays', 'succes', 'Pays modifié avec succès.');
            }
            $erreur = $result;
        }

        $action = 'modifier';
        require __DIR__ . '/../views/admin/pays_form.php';
    }

    // --------------------------------------------------------
    // Admin : suppression d'un ou plusieurs pays (POST)
    // Les timbres liés sont supprimés en cascade (dossier §5.2)
    // --------------------------------------------------------
    public function adminSupprimer(): void
    {
        exiger_admin();
        csrf_verifier();
        $ids = ids_postes();
        if (!$ids) {
            rediriger('index.php?page=admin_pays', 'erreur', 'Aucun pays sélectionné.');
        }

        $nbTimbres = $this->model->countTimbresLies($ids);
        $nb        = $this->model->supprimerPlusieurs($ids);
        rediriger('index.php?page=admin_pays', 'succes',
            $nb . ' pays supprimé(s)' . ($nbTimbres ? ', ainsi que ' . $nbTimbres . ' timbre(s) lié(s).' : '.'));
    }

    // --------------------------------------------------------
    // Traitement commun du formulaire pays (ajout + modif)
    // Retourne true en cas de succès, ou le message d'erreur
    // --------------------------------------------------------
    private function traiterFormulaire(int $id = 0): bool|string
    {
        $nom       = trim($_POST['nom_pays']   ?? '');
        $code      = strtoupper(trim($_POST['code_pays']  ?? ''));
        $continent = $_POST['continent']       ?? '';
        $drapeau   = null;

        if (empty($nom) || empty($code) || empty($continent)) {
            return 'Tous les champs sont obligatoires.';
        }
        if (!preg_match('/^[A-Z]{2,3}$/', $code)) {
            return 'Le code pays doit être un code ISO de 2 ou 3 lettres (ex : FR ou FRA).';
        }
        if (!in_array($continent, self::CONTINENTS, true)) {
            return 'Continent invalide.';
        }
        if ($this->model->codeExiste($code, $id)) {
            return 'Ce code pays est déjà utilisé.';
        }

        // Upload du drapeau
        if (!empty($_FILES['drapeau']['name'])) {
            $drapeau = $this->uploaderDrapeau($_FILES['drapeau']);
            if ($drapeau === false) {
                return 'Format d\'image invalide (JPEG/PNG/GIF/WebP, max 5 Mo).';
            }
        }

        if ($id === 0) {
            $this->model->creer($nom, $code, $continent, $drapeau);
        } else {
            // Conserver l'ancien drapeau si aucun nouveau fichier
            if ($drapeau === null) {
                $ancienPays = $this->model->findById($id);
                $drapeau    = $ancienPays['drapeau_url'] ?? null;
            }
            $this->model->modifier($id, $nom, $code, $continent, $drapeau);
        }

        return true;
    }

    // --------------------------------------------------------
    // Upload d'image de drapeau
    // --------------------------------------------------------
    private function uploaderDrapeau(array $fichier): string|false
    {
        if ($fichier['error'] !== UPLOAD_ERR_OK || $fichier['size'] > MAX_FILE_SIZE) {
            return false;
        }

        $infoMime = finfo_open(FILEINFO_MIME_TYPE);
        $mime     = finfo_file($infoMime, $fichier['tmp_name']);
        finfo_close($infoMime);

        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime])) {
            return false;
        }

        $nomFichier = 'drapeau_' . uniqid('', true) . '.' . $extensions[$mime];
        $dest       = TIMBRE_PATH . '/' . $nomFichier;

        if (move_uploaded_file($fichier['tmp_name'], $dest)) {
            return 'uploads/timbres/' . $nomFichier;
        }
        return false;
    }
}
