<?php
require_once __DIR__ . '/../models/Sauvegarde.php';
require_once __DIR__ . '/../models/Parametres.php';
require_once __DIR__ . '/../config/admin_helpers.php';

// ============================================================
// Contrôleur Sauvegardes — backup / restauration / vidage
// Accessible depuis l'écran « Sauvegardes » et depuis la barre
// d'outils de chaque écran de gestion (timbres, pays...).
// ============================================================
class SauvegardeController
{
    private Sauvegarde $model;

    public function __construct()
    {
        $this->model = new Sauvegarde();
    }

    // --------------------------------------------------------
    // Liste des sauvegardes + état des tables + réglages
    // --------------------------------------------------------
    public function index(): void
    {
        exiger_admin();
        $completes    = $this->model->sauvegardesCompletes();
        $lignes       = $this->model->compterLignes();
        $dossier      = Sauvegarde::dossier();
        $indisponible = Sauvegarde::dossierIndisponible();
        ['succes' => $succes, 'erreur' => $erreur] = flash_lire();
        require __DIR__ . '/../views/admin/sauvegardes.php';
    }

    // --------------------------------------------------------
    // Crée une sauvegarde (POST). tables[] vide = base complète.
    // images=1 : archive .zip avec les images du site.
    // telecharger=1 : le fichier est aussi envoyé au navigateur.
    // --------------------------------------------------------
    public function creer(): void
    {
        exiger_admin();
        csrf_verifier();
        $tables = array_values(array_filter((array) ($_POST['tables'] ?? []), [Sauvegarde::class, 'tableValide']));
        $retour = $this->urlRetour();

        try {
            $nom = $this->model->creer($tables, $_SESSION['admin_nom'] ?? 'admin', '', !empty($_POST['images']));
        } catch (Throwable $e) {
            rediriger($retour, 'erreur', 'Sauvegarde impossible : ' . $e->getMessage());
        }

        if (!empty($_POST['telecharger'])) {
            $this->envoyer($nom);
        }
        rediriger($retour, 'succes', 'Sauvegarde créée : ' . $nom . ' (dossier ' . Sauvegarde::dossier() . ').');
    }

    // --------------------------------------------------------
    // Télécharge un fichier de sauvegarde
    // --------------------------------------------------------
    public function telecharger(): void
    {
        exiger_admin();
        $this->envoyer($_GET['fichier'] ?? '');
    }

    // --------------------------------------------------------
    // Restaure une sauvegarde de la liste (POST)
    // --------------------------------------------------------
    public function restaurer(): void
    {
        exiger_admin();
        csrf_verifier();
        $this->restaurerEtRevenir($_POST['fichier'] ?? '');
    }

    // --------------------------------------------------------
    // Restaure un fichier envoyé depuis le navigateur (POST) :
    // il est d'abord rangé dans le dossier de sauvegarde.
    // --------------------------------------------------------
    public function importer(): void
    {
        exiger_admin();
        if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            rediriger('index.php?page=admin_sauvegardes', 'erreur', 'Fichier trop volumineux pour être envoyé.');
        }
        csrf_verifier();
        try {
            $nom = $this->model->importer($_FILES['fichier'] ?? []);
        } catch (Throwable $e) {
            rediriger('index.php?page=admin_sauvegardes', 'erreur', $e->getMessage());
        }
        // Fichier refusé à la restauration : il ne reste pas dans la liste
        $this->restaurerEtRevenir($nom, true);
    }

    // --------------------------------------------------------
    // Supprime un fichier de sauvegarde (POST)
    // --------------------------------------------------------
    public function supprimer(): void
    {
        exiger_admin();
        csrf_verifier();
        $ok = $this->model->supprimer($_POST['fichier'] ?? '');
        rediriger('index.php?page=admin_sauvegardes', $ok ? 'succes' : 'erreur',
            $ok ? 'Sauvegarde supprimée.' : 'Fichier introuvable.');
    }

    // --------------------------------------------------------
    // Vide une table (POST) — sauvegarde automatique avant.
    // L'admin doit retaper le nom de la table pour confirmer.
    // --------------------------------------------------------
    public function vider(): void
    {
        exiger_admin();
        csrf_verifier();
        $table  = $_POST['table'] ?? '';
        $retour = $this->urlRetour();

        if (!Sauvegarde::tableValide($table) || ($_POST['confirmation'] ?? '') !== $table) {
            rediriger($retour, 'erreur', 'Confirmation incorrecte : la table n\'a pas été vidée.');
        }

        try {
            $res = $this->model->vider($table, $_SESSION['admin_nom'] ?? 'admin', !empty($_POST['exclure']));
        } catch (Throwable $e) {
            rediriger($retour, 'erreur', $e->getMessage());
        }
        rediriger($retour, 'succes', 'Table « ' . $table . ' » vidée (' . $res['supprimees']
            . ' ligne(s)). Sauvegarde préalable : ' . $res['sauvegarde'] . '.');
    }

    // --------------------------------------------------------
    // Vide toute la base (POST), sauf administrateurs et sources
    // --------------------------------------------------------
    public function viderBase(): void
    {
        exiger_admin();
        csrf_verifier();
        try {
            $res = $this->model->viderBase($_SESSION['admin_nom'] ?? 'admin');
        } catch (Throwable $e) {
            rediriger('index.php?page=admin_sauvegardes', 'erreur', $e->getMessage());
        }
        rediriger('index.php?page=admin_sauvegardes', 'succes', 'Base de données vidée (' . $res['supprimees']
            . ' ligne(s) supprimée(s)). Les administrateurs et les sources sont conservés. Sauvegarde faite juste avant : '
            . $res['sauvegarde'] . '.');
    }

    // --------------------------------------------------------
    // Bouton « Répertoire de sauvegarde » (POST) : fenêtre
    // Windows de choix de dossier. Si elle ne peut pas s'ouvrir,
    // on passe au navigateur de dossiers du site.
    // --------------------------------------------------------
    public function choisirDossierWindows(): void
    {
        exiger_admin();
        csrf_verifier();
        $chemin = Sauvegarde::choisirDossierWindows(Sauvegarde::dossier());
        if ($chemin === null) {
            rediriger('index.php?page=admin_sauvegarde_parcourir&chemin=' . urlencode(Sauvegarde::dossier()), 'erreur',
                'La fenêtre de Windows ne peut pas s\'ouvrir ici : choisissez le dossier dans la liste ci-dessous.');
        }
        if ($chemin === '') {
            rediriger('index.php?page=admin_sauvegardes', 'succes', 'Aucun dossier choisi : le dossier de sauvegarde ne change pas.');
        }
        try {
            $this->model->changerDossier($chemin, false);
        } catch (Throwable $e) {
            rediriger('index.php?page=admin_sauvegardes', 'erreur', $e->getMessage());
        }
        rediriger('index.php?page=admin_sauvegardes', 'succes', 'Dossier de sauvegarde : ' . Sauvegarde::dossier() . '.');
    }

    // --------------------------------------------------------
    // Navigateur de dossiers pour choisir le dossier de sauvegarde
    // --------------------------------------------------------
    public function parcourir(): void
    {
        exiger_admin();
        $vue     = Sauvegarde::parcourir((string) ($_GET['chemin'] ?? ''));
        $dossier = Sauvegarde::dossier();
        ['succes' => $succes, 'erreur' => $erreur] = flash_lire();
        if (($_GET['chemin'] ?? '') !== '' && $vue['courant'] === '') {
            $erreur = 'Ce dossier n\'existe pas ou n\'est pas accessible.';
        }
        require __DIR__ . '/../views/admin/sauvegarde_dossier.php';
    }

    // --------------------------------------------------------
    // Choisit le dossier courant, ou y crée un sous-dossier (POST)
    // --------------------------------------------------------
    public function choisirDossier(): void
    {
        exiger_admin();
        csrf_verifier();
        $chemin = (string) ($_POST['chemin'] ?? '');
        $retourParcourir = 'index.php?page=admin_sauvegarde_parcourir&chemin=' . urlencode($chemin);

        if (($_POST['action'] ?? '') === 'creer') {
            $nom = trim((string) ($_POST['nom'] ?? ''));
            if ($nom === '' || !preg_match('/^[^\\\\\/:*?"<>|]{1,100}$/u', $nom) || in_array($nom, ['.', '..'], true)) {
                rediriger($retourParcourir, 'erreur', 'Nom de dossier invalide (caractères interdits : \ / : * ? " < > |).');
            }
            $nouveau = rtrim($chemin, '\\/') . DIRECTORY_SEPARATOR . $nom;
            if (!is_dir($chemin) || (!is_dir($nouveau) && !@mkdir($nouveau, 0750))) {
                rediriger($retourParcourir, 'erreur', 'Impossible de créer le dossier « ' . $nom . ' » ici.');
            }
            rediriger('index.php?page=admin_sauvegarde_parcourir&chemin=' . urlencode($nouveau), 'succes',
                'Dossier « ' . $nom . ' » créé.');
        }

        try {
            $deplaces = $this->model->changerDossier($chemin, !empty($_POST['deplacer']));
        } catch (Throwable $e) {
            rediriger($retourParcourir, 'erreur', $e->getMessage());
        }
        rediriger('index.php?page=admin_sauvegardes', 'succes', 'Les sauvegardes sont maintenant rangées dans '
            . Sauvegarde::dossier() . ($deplaces ? ' (' . $deplaces . ' sauvegarde(s) déplacée(s)).' : '.'));
    }

    // --------------------------------------------------------
    // Réglages de la sauvegarde automatique (POST)
    // --------------------------------------------------------
    public function reglages(): void
    {
        exiger_admin();
        csrf_verifier();
        try {
            Parametres::ecrire([
                'auto_sauvegarde' => !empty($_POST['auto_sauvegarde']),
                'auto_conserver'  => min(60, max(1, (int) ($_POST['auto_conserver'] ?? 7))),
            ]);
        } catch (Throwable $e) {
            rediriger('index.php?page=admin_sauvegardes', 'erreur', $e->getMessage());
        }
        rediriger('index.php?page=admin_sauvegardes', 'succes', 'Réglages de la sauvegarde automatique enregistrés.');
    }

    // ========================================================

    private function restaurerEtRevenir(string $nom, bool $supprimerSiEchec = false): never
    {
        try {
            $securite = $this->model->restaurer($nom, $_SESSION['admin_nom'] ?? 'admin');
        } catch (Throwable $e) {
            if ($supprimerSiEchec) {
                $this->model->supprimer($nom);
            }
            rediriger('index.php?page=admin_sauvegardes', 'erreur', $e->getMessage());
        }
        rediriger('index.php?page=admin_sauvegardes', 'succes',
            'Restauration de ' . $nom . ' terminée. L\'état précédent a été conservé dans ' . $securite . '.');
    }

    private function envoyer(string $nom): never
    {
        $chemin = $this->model->chemin($nom);
        if ($chemin === false) {
            rediriger('index.php?page=admin_sauvegardes', 'erreur', 'Fichier introuvable.');
        }
        $estZip = str_ends_with($chemin, '.zip');
        header('Content-Type: ' . ($estZip ? 'application/zip' : 'application/sql; charset=utf-8'));
        header('Content-Disposition: attachment; filename="' . basename($chemin) . '"');
        header('Content-Length: ' . filesize($chemin));
        header('Cache-Control: no-store');
        readfile($chemin);
        exit;
    }

    // Retour vers l'écran d'origine (liste blanche de pages admin)
    private function urlRetour(): string
    {
        $pages = ['admin_sauvegardes', 'admin_timbres', 'admin_pays', 'admin_utilisateurs',
                  'admin_telechargements', 'admin_import', 'admin_dashboard'];
        $page  = in_array($_POST['retour'] ?? '', $pages, true) ? $_POST['retour'] : 'admin_sauvegardes';
        return 'index.php?page=' . $page;
    }
}
