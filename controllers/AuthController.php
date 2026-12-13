<?php
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/../models/Admin.php';
require_once __DIR__ . '/../models/Telechargement.php';
require_once __DIR__ . '/../models/Favori.php';
require_once __DIR__ . '/../config/admin_helpers.php';

// ============================================================
// Contrôleur d'authentification et espace utilisateur
// Maquettes 7.4 (connexion), 7.5 (inscription), 7.7 (espace)
// ============================================================
class AuthController
{
    // Cookie « Se souvenir de moi »
    private const COOKIE_SOUVENIR = 'timbres_souvenir';
    private const JOURS_SOUVENIR  = 30;

    private Utilisateur $modelUtilisateur;
    private Admin       $modelAdmin;

    public function __construct()
    {
        $this->modelUtilisateur = new Utilisateur();
        $this->modelAdmin       = new Admin();
    }

    // --------------------------------------------------------
    // Reconnecte automatiquement un utilisateur qui avait coché
    // « Se souvenir de moi » (appelé à chaque requête)
    // --------------------------------------------------------
    public static function restaurerSession(): void
    {
        if (!empty($_SESSION['user_id']) || !empty($_SESSION['admin']) || empty($_COOKIE[self::COOKIE_SOUVENIR])) {
            return;
        }
        $auth = new self();
        $user = $auth->modelUtilisateur->findParJetonSouvenir((string) $_COOKIE[self::COOKIE_SOUVENIR]);
        if (!$user) {
            $auth->effacerCookie();
            return;
        }
        $auth->ouvrirSessionUtilisateur($user);
        // Nouveau jeton à chaque utilisation : un cookie volé expire vite
        $auth->poserCookie((int) $user['id_utilisateur']);
    }

    // --------------------------------------------------------
    // Connexion (maquette 7.4)
    // --------------------------------------------------------
    public function connexion(): void
    {
        $erreur = '';
        $succes = $_SESSION['succes'] ?? '';
        unset($_SESSION['succes']);
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email']  ?? '');
            $mdp   = $_POST['mot_de_passe'] ?? '';

            if ($email === '' || $mdp === '') {
                $erreur = 'Veuillez remplir tous les champs.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreur = 'Adresse e-mail invalide.';
            } else {
                // Tente d'abord une connexion admin
                $admin = $this->modelAdmin->authentifier($email, $mdp);
                if ($admin) {
                    session_regenerate_id(true);
                    $this->modelAdmin->noterConnexion((int) $admin['id_admin']);
                    $_SESSION['admin']         = true;
                    $_SESSION['admin_id']      = $admin['id_admin'];
                    $_SESSION['admin_nom']     = $admin['prenom'] . ' ' . $admin['nom'];
                    $_SESSION['admin_niveau']  = $admin['niveau_acces'];
                    header('Location: index.php?page=admin_dashboard');
                    exit;
                }

                // Sinon connexion utilisateur
                $user = $this->modelUtilisateur->authentifier($email, $mdp);
                if ($user) {
                    $this->ouvrirSessionUtilisateur($user);
                    if (!empty($_POST['souvenir'])) {
                        $this->poserCookie((int) $user['id_utilisateur']);
                    }
                    header('Location: index.php?page=profil');
                    exit;
                }

                $erreur = 'Email ou mot de passe incorrect.';
            }
        }

        require __DIR__ . '/../views/front/connexion.php';
    }

    // --------------------------------------------------------
    // Inscription (maquette 7.5)
    // --------------------------------------------------------
    public function inscription(): void
    {
        $erreur = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom    = trim($_POST['nom']    ?? '');
            $prenom = trim($_POST['prenom'] ?? '');
            $email  = trim($_POST['email']  ?? '');
            $mdp    = $_POST['mot_de_passe']         ?? '';
            $mdp2   = $_POST['mot_de_passe_confirm'] ?? '';

            if ($nom === '' || $prenom === '' || $email === '' || $mdp === '') {
                $erreur = 'Tous les champs sont obligatoires.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreur = 'Adresse e-mail invalide.';
            } elseif (strlen($mdp) < 8) {
                $erreur = 'Le mot de passe doit comporter au moins 8 caractères.';
            } elseif ($mdp !== $mdp2) {
                $erreur = 'Les mots de passe ne correspondent pas.';
            } elseif (empty($_POST['conditions'])) {
                $erreur = 'Vous devez accepter les conditions d\'utilisation.';
            } elseif ($this->modelUtilisateur->emailExiste($email)) {
                $erreur = 'Cette adresse e-mail est déjà utilisée.';
            } elseif ($this->modelUtilisateur->inscrire($nom, $prenom, $email, $mdp) > 0) {
                $_SESSION['succes'] = 'Compte créé avec succès ! Vous pouvez maintenant vous connecter.';
                header('Location: index.php?page=connexion');
                exit;
            } else {
                $erreur = 'Une erreur est survenue. Veuillez réessayer.';
            }
        }

        require __DIR__ . '/../views/front/inscription.php';
    }

    // --------------------------------------------------------
    // Mot de passe oublié (lien de la maquette 7.4)
    // Le site n'envoie pas d'e-mails : la réinitialisation est
    // faite par un administrateur (écran Utilisateurs).
    // --------------------------------------------------------
    public function motDePasseOublie(): void
    {
        require __DIR__ . '/../views/front/mot_de_passe_oublie.php';
    }

    // --------------------------------------------------------
    // Déconnexion
    // --------------------------------------------------------
    public function deconnexion(): void
    {
        if (!empty($_SESSION['user_id'])) {
            $this->modelUtilisateur->oublierJetonSouvenir((int) $_SESSION['user_id']);
        }
        $this->effacerCookie();
        session_unset();
        session_destroy();
        header('Location: index.php?page=accueil');
        exit;
    }

    // --------------------------------------------------------
    // Espace utilisateur — Mon profil (maquette 7.7)
    // --------------------------------------------------------
    public function profil(): void
    {
        $utilisateur = $this->exigerUtilisateur();
        $telechargements = array_slice(
            (new Telechargement())->findParUtilisateur((int) $utilisateur['id_utilisateur']), 0, 10
        );
        $ongletEspace = 'profil';
        require __DIR__ . '/../views/front/profil.php';
    }

    // --------------------------------------------------------
// Espace utilisateur — Mon catalogue (table favoris)
    // --------------------------------------------------------
    public function favoris(): void
    {
        $utilisateur = $this->exigerUtilisateur();
        // Classement par date de parution : croissant (asc) ou décroissant (desc)
        $classer = in_array($_GET['classer'] ?? '', ['asc', 'desc'], true) ? $_GET['classer'] : '';
        $favoris = (new Favori())->findParUtilisateur((int) $utilisateur['id_utilisateur'], $classer);
        // Tous les timbres de cette page sont dans « Mon catalogue »
        $idsCatalogue = array_fill_keys(array_map('intval', array_column($favoris, 'id_timbre')), true);
        // Message après « Retirer » : affiché en haut, car la ligne du timbre a disparu
        $succes  = $_SESSION['message_timbre']['texte'] ?? '';
        unset($_SESSION['message_timbre']);
        // Message après une action sur la sélection (sans JavaScript)
        $messageSelection = $_SESSION['message_selection'] ?? '';
        unset($_SESSION['message_selection']);
        $ongletEspace = 'favoris';
        require __DIR__ . '/../views/front/favoris.php';
    }

    // --------------------------------------------------------
    // Espace utilisateur — Paramètres du compte
    // (informations, photo de profil, mot de passe)
    // --------------------------------------------------------
    public function parametres(): void
    {
        $utilisateur = $this->exigerUtilisateur();
        $id     = (int) $utilisateur['id_utilisateur'];
        $erreur = '';
        $succes = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verifier();
            $resultat = ($_POST['formulaire'] ?? '') === 'mot_de_passe'
                ? $this->changerMotDePasse($id)
                : $this->modifierInformations($utilisateur);
            if ($resultat === true) {
                $succes = ($_POST['formulaire'] ?? '') === 'mot_de_passe'
                    ? 'Mot de passe modifié.' : 'Informations mises à jour.';
                $utilisateur = $this->modelUtilisateur->findById($id);
            } else {
                $erreur = $resultat;
            }
        }

        $ongletEspace = 'parametres';
        require __DIR__ . '/../views/front/parametres.php';
    }

    // ========================================================
    // Méthodes internes
    // ========================================================

    // Retourne l'utilisateur connecté ou redirige vers la connexion
    private function exigerUtilisateur(): array
    {
        $user = !empty($_SESSION['user_id']) ? $this->modelUtilisateur->findById((int) $_SESSION['user_id']) : false;
        if (!$user || !$user['est_actif']) {
            $_SESSION = [];
            header('Location: index.php?page=connexion');
            exit;
        }
        return $user;
    }

    private function ouvrirSessionUtilisateur(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id']     = $user['id_utilisateur'];
        $_SESSION['user_nom']    = $user['prenom'] . ' ' . $user['nom'];
        $_SESSION['user_court']  = $user['prenom'] . ' ' . mb_substr($user['nom'], 0, 1) . '.';
        $_SESSION['user_initiales'] = mb_strtoupper(mb_substr($user['prenom'], 0, 1) . mb_substr($user['nom'], 0, 1));
        $_SESSION['user_email']  = $user['email'];
        $_SESSION['user_photo']  = $user['photo_profil'];
    }

    private function poserCookie(int $idUtilisateur): void
    {
        $jeton = $this->modelUtilisateur->creerJetonSouvenir($idUtilisateur, self::JOURS_SOUVENIR);
        setcookie(self::COOKIE_SOUVENIR, $jeton, [
            'expires'  => time() + self::JOURS_SOUVENIR * 86400,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function effacerCookie(): void
    {
        if (isset($_COOKIE[self::COOKIE_SOUVENIR])) {
            setcookie(self::COOKIE_SOUVENIR, '', ['expires' => time() - 3600, 'path' => '/']);
            unset($_COOKIE[self::COOKIE_SOUVENIR]);
        }
    }

    private function modifierInformations(array $utilisateur): bool|string
    {
        $id     = (int) $utilisateur['id_utilisateur'];
        $nom    = trim($_POST['nom']    ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email  = trim($_POST['email']  ?? '');

        if ($nom === '' || $prenom === '' || $email === '') {
            return 'Les champs nom, prénom et e-mail sont obligatoires.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Adresse e-mail invalide.';
        }
        if ($this->modelUtilisateur->emailExiste($email, $id)) {
            return 'Cette adresse e-mail est déjà utilisée.';
        }

        $photo = $utilisateur['photo_profil'];
        if (!empty($_FILES['photo']['name'])) {
            $photo = $this->uploaderPhoto($_FILES['photo']);
            if ($photo === false) {
                return 'Format ou taille de photo invalide (JPEG/PNG, max 5 Mo).';
            }
        }

        if (!$this->modelUtilisateur->modifierProfil($id, $nom, $prenom, $email, $photo)) {
            return 'Erreur lors de la mise à jour.';
        }
        $this->ouvrirSessionUtilisateur($this->modelUtilisateur->findById($id));
        return true;
    }

    private function changerMotDePasse(int $id): bool|string
    {
        $actuel = $_POST['mot_de_passe_actuel'] ?? '';
        $nouveau = $_POST['nouveau_mot_de_passe'] ?? '';
        if (!$this->modelUtilisateur->verifierMotDePasse($id, $actuel)) {
            return 'Le mot de passe actuel est incorrect.';
        }
        if (strlen($nouveau) < 8) {
            return 'Le nouveau mot de passe doit comporter au moins 8 caractères.';
        }
        if ($nouveau !== ($_POST['confirmation'] ?? '')) {
            return 'Les deux nouveaux mots de passe ne correspondent pas.';
        }
        $this->modelUtilisateur->changerMotDePasse($id, $nouveau);
        // Les autres appareils « mémorisés » sont déconnectés
        $this->modelUtilisateur->oublierJetonSouvenir($id);
        $this->effacerCookie();
        return true;
    }

    // --------------------------------------------------------
    // Gère l'upload de la photo de profil
    // --------------------------------------------------------
    private function uploaderPhoto(array $fichier): string|false
    {
        if ($fichier['error'] !== UPLOAD_ERR_OK || $fichier['size'] > MAX_FILE_SIZE) {
            return false;
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime])) {
            return false;
        }

        if (!is_dir(PROFIL_PATH)) {
            mkdir(PROFIL_PATH, 0755, true);
        }
        $nomFichier = uniqid('profil_', true) . '.' . $extensions[$mime];
        if (move_uploaded_file($fichier['tmp_name'], PROFIL_PATH . '/' . $nomFichier)) {
            return 'uploads/profils/' . $nomFichier;
        }
        return false;
    }
}
