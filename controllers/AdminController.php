<?php
require_once __DIR__ . '/../models/Admin.php';
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/../models/Timbre.php';
require_once __DIR__ . '/../models/Telechargement.php';
require_once __DIR__ . '/../models/Sauvegarde.php';
require_once __DIR__ . '/../config/admin_helpers.php';

// ============================================================
// Contrôleur Admin — Tableau de bord, statistiques,
// utilisateurs et historique des téléchargements
// ============================================================
class AdminController
{
    private Admin       $model;
    private Utilisateur $modelUser;

    public function __construct()
    {
        $this->model     = new Admin();
        $this->modelUser = new Utilisateur();
    }

    // --------------------------------------------------------
    // Tableau de bord admin
    // --------------------------------------------------------
    public function dashboard(): void
    {
        exiger_admin();
        ['succes' => $succes, 'erreur' => $erreur] = flash_lire();

        $modelSauvegarde = new Sauvegarde();
        $modelTimbre     = new Timbre();
        $stats           = $this->model->getStatistiques();
        $nbAttente       = $modelTimbre->countParStatut('EN_ATTENTE');
        $derniersImports = $modelTimbre->getDerniersImports(5);
        $sauvegardes     = array_slice($modelSauvegarde->lister(), 0, 3);
        require __DIR__ . '/../views/admin/dashboard.php';
    }

    // --------------------------------------------------------
    // Statistiques (maquette 7.10)
    // --------------------------------------------------------
    public function statistiques(): void
    {
        exiger_admin();
        $stats = $this->model->getStatistiquesDetaillees();
        require __DIR__ . '/../views/admin/statistiques.php';
    }

    // --------------------------------------------------------
    // Liste des utilisateurs
    // --------------------------------------------------------
    public function utilisateurs(): void
    {
        exiger_admin();
        $utilisateurs = $this->modelUser->findAllAvecStats();
        $mdpTemporaire = $_SESSION['mdp_temporaire'] ?? null;
        unset($_SESSION['mdp_temporaire']);
        ['succes' => $succes, 'erreur' => $erreur] = flash_lire();
        require __DIR__ . '/../views/admin/utilisateurs.php';
    }

    // --------------------------------------------------------
    // Activer / désactiver un compte utilisateur (POST)
    // --------------------------------------------------------
    public function toggleUtilisateur(): void
    {
        exiger_admin();
        csrf_verifier();
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0 && $this->modelUser->toggleActif($id)) {
            rediriger('index.php?page=admin_utilisateurs', 'succes', 'Statut de l\'utilisateur modifié.');
        }
        rediriger('index.php?page=admin_utilisateurs', 'erreur', 'Opération impossible.');
    }

    // --------------------------------------------------------
    // Réinitialise le mot de passe d'un utilisateur (POST)
    // Le site n'envoie pas d'e-mails : l'admin transmet lui-même
    // le mot de passe temporaire affiché une seule fois.
    // --------------------------------------------------------
    public function reinitialiserMotDePasse(): void
    {
        exiger_admin();
        csrf_verifier();
        $id   = (int) ($_POST['id'] ?? 0);
        $user = $this->modelUser->findById($id);
        if (!$user) {
            rediriger('index.php?page=admin_utilisateurs', 'erreur', 'Utilisateur introuvable.');
        }
        $temporaire = mot_de_passe_temporaire();
        $this->modelUser->changerMotDePasse($id, $temporaire);
        $this->modelUser->oublierJetonSouvenir($id);
        // Affiché dans un encadré qui ne se ferme pas tout seul (voir utilisateurs.php)
        $_SESSION['mdp_temporaire'] = ['nom' => $user['prenom'] . ' ' . $user['nom'], 'mdp' => $temporaire];
        rediriger('index.php?page=admin_utilisateurs');
    }

    // --------------------------------------------------------
    // Suppression d'un ou plusieurs utilisateurs (POST)
    // --------------------------------------------------------
    public function supprimerUtilisateur(): void
    {
        exiger_admin();
        csrf_verifier();
        $nb = $this->modelUser->supprimerPlusieurs(ids_postes());
        rediriger('index.php?page=admin_utilisateurs', $nb ? 'succes' : 'erreur',
            $nb ? $nb . ' utilisateur(s) supprimé(s). Leurs téléchargements sont conservés (anonymisés).'
                : 'Aucun utilisateur supprimé.');
    }

    // --------------------------------------------------------
    // Ajout / modification d'un compte utilisateur
    // Mot de passe laissé vide à la création : un mot de passe
    // temporaire est généré et affiché une seule fois.
    // --------------------------------------------------------
    public function utilisateurFormulaire(): void
    {
        exiger_admin();
        $id      = (int) ($_GET['id'] ?? 0);
        $edition = $id ? $this->modelUser->findById($id) : null;
        if ($id && !$edition) {
            rediriger('index.php?page=admin_utilisateurs', 'erreur', 'Utilisateur introuvable.');
        }
        $erreur = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verifier();
            $nom    = trim($_POST['nom']    ?? '');
            $prenom = trim($_POST['prenom'] ?? '');
            $email  = trim($_POST['email']  ?? '');
            $mdp    = $_POST['mot_de_passe'] ?? '';
            $actif  = !empty($_POST['est_actif']);

            $erreur = $this->verifierIdentite($nom, $prenom, $email, 'utilisateur', $id)
                   ?: ($mdp !== '' && strlen($mdp) < 8 ? 'Le mot de passe doit comporter au moins 8 caractères.' : '');

            if ($erreur === '') {
                if ($edition) {
                    $this->modelUser->modifierProfil($id, $nom, $prenom, $email, $edition['photo_profil']);
                    if ((bool) $edition['est_actif'] !== $actif) {
                        $this->modelUser->toggleActif($id);
                    }
                    rediriger('index.php?page=admin_utilisateurs', 'succes', 'Compte de ' . $prenom . ' ' . $nom . ' modifié.');
                }
                $temporaire = $mdp === '' ? mot_de_passe_temporaire() : '';
                $nouvelId = $this->modelUser->inscrire($nom, $prenom, $email, $temporaire ?: $mdp);
                if (!$actif) {
                    $this->modelUser->toggleActif($nouvelId);
                }
                if ($temporaire) {
                    $_SESSION['mdp_temporaire'] = ['nom' => $prenom . ' ' . $nom, 'mdp' => $temporaire];
                }
                rediriger('index.php?page=admin_utilisateurs', 'succes', 'Compte de ' . $prenom . ' ' . $nom . ' créé.');
            }
        }

        $valeurs = $_SERVER['REQUEST_METHOD'] === 'POST'
            ? $_POST + ['est_actif' => '']
            : ($edition ?: ['nom' => '', 'prenom' => '', 'email' => '', 'est_actif' => 1]);
        require __DIR__ . '/../views/admin/utilisateur_form.php';
    }

    // --------------------------------------------------------
    // Comptes administrateurs (super administrateur uniquement)
    // --------------------------------------------------------
    public function administrateurs(): void
    {
        exiger_super_admin();
        $administrateurs = $this->model->lister();
        $mdpTemporaire   = $_SESSION['mdp_temporaire'] ?? null;
        unset($_SESSION['mdp_temporaire']);
        ['succes' => $succes, 'erreur' => $erreur] = flash_lire();
        require __DIR__ . '/../views/admin/administrateurs.php';
    }

    public function administrateurFormulaire(): void
    {
        exiger_super_admin();
        $id      = (int) ($_GET['id'] ?? 0);
        $edition = $id ? $this->model->findById($id) : null;
        if ($id && !$edition) {
            rediriger('index.php?page=admin_administrateurs', 'erreur', 'Administrateur introuvable.');
        }
        $erreur = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verifier();
            $nom    = trim($_POST['nom']    ?? '');
            $prenom = trim($_POST['prenom'] ?? '');
            $email  = trim($_POST['email']  ?? '');
            $mdp    = $_POST['mot_de_passe'] ?? '';
            $niveau = (int) ($_POST['niveau_acces'] ?? 1) === 2 ? 2 : 1;

            $erreur = $this->verifierIdentite($nom, $prenom, $email, 'admin', $id)
                   ?: ($mdp !== '' && strlen($mdp) < 8 ? 'Le mot de passe doit comporter au moins 8 caractères.' : '');
            // Il doit toujours rester au moins un super administrateur
            if ($erreur === '' && $edition && $niveau === 1 && (int) $edition['niveau_acces'] === 2
                && $this->model->compterSupers($id) === 0) {
                $erreur = 'C\'est le dernier super administrateur : nommez-en un autre avant de changer son niveau.';
            }

            if ($erreur === '') {
                if ($edition) {
                    $this->model->modifier($id, $nom, $prenom, $email, $niveau);
                    if ($id === (int) $_SESSION['admin_id']) {
                        $_SESSION['admin_nom'] = $prenom . ' ' . $nom;
                    }
                    rediriger('index.php?page=admin_administrateurs', 'succes', 'Compte de ' . $prenom . ' ' . $nom . ' modifié.');
                }
                $temporaire = $mdp === '' ? mot_de_passe_temporaire() : '';
                $this->model->creer($nom, $prenom, $email, $temporaire ?: $mdp, $niveau);
                if ($temporaire) {
                    $_SESSION['mdp_temporaire'] = ['nom' => $prenom . ' ' . $nom, 'mdp' => $temporaire];
                }
                rediriger('index.php?page=admin_administrateurs', 'succes', 'Administrateur ' . $prenom . ' ' . $nom . ' créé.');
            }
        }

        $valeurs = $_SERVER['REQUEST_METHOD'] === 'POST'
            ? $_POST
            : ($edition ?: ['nom' => '', 'prenom' => '', 'email' => '', 'niveau_acces' => 1]);
        require __DIR__ . '/../views/admin/administrateur_form.php';
    }

    public function administrateurResetMdp(): void
    {
        exiger_super_admin();
        csrf_verifier();
        $id    = (int) ($_POST['id'] ?? 0);
        $admin = $this->model->findById($id);
        if (!$admin || $id === (int) $_SESSION['admin_id']) {
            rediriger('index.php?page=admin_administrateurs', 'erreur',
                $admin ? 'Changez votre propre mot de passe dans « Mon compte ».' : 'Administrateur introuvable.');
        }
        $temporaire = mot_de_passe_temporaire();
        $this->model->changerMotDePasse($id, $temporaire);
        $_SESSION['mdp_temporaire'] = ['nom' => $admin['prenom'] . ' ' . $admin['nom'], 'mdp' => $temporaire];
        rediriger('index.php?page=admin_administrateurs');
    }

    public function administrateurSupprimer(): void
    {
        exiger_super_admin();
        csrf_verifier();
        $id    = (int) ($_POST['id'] ?? 0);
        $admin = $this->model->findById($id);
        if (!$admin) {
            rediriger('index.php?page=admin_administrateurs', 'erreur', 'Administrateur introuvable.');
        }
        if ($id === (int) $_SESSION['admin_id']) {
            rediriger('index.php?page=admin_administrateurs', 'erreur', 'Vous ne pouvez pas supprimer votre propre compte.');
        }
        if ((int) $admin['niveau_acces'] === 2 && $this->model->compterSupers($id) === 0) {
            rediriger('index.php?page=admin_administrateurs', 'erreur', 'Impossible de supprimer le dernier super administrateur.');
        }
        $this->model->deleteById($id);
        rediriger('index.php?page=admin_administrateurs', 'succes',
            'Compte de ' . $admin['prenom'] . ' ' . $admin['nom'] . ' supprimé : il est déconnecté immédiatement.');
    }

    // --------------------------------------------------------
    // Mon compte : identité et mot de passe de l'admin connecté
    // --------------------------------------------------------
    public function monCompte(): void
    {
        exiger_admin();
        $id     = (int) $_SESSION['admin_id'];
        $moi    = $this->model->findById($id);
        $erreur = '';
        $succes = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verifier();
            if (($_POST['formulaire'] ?? '') === 'mot_de_passe') {
                $ancien  = $_POST['ancien']  ?? '';
                $nouveau = $_POST['nouveau'] ?? '';
                if (!$this->model->verifierMotDePasse($id, $ancien)) {
                    $erreur = 'Mot de passe actuel incorrect.';
                } elseif (strlen($nouveau) < 8) {
                    $erreur = 'Le nouveau mot de passe doit comporter au moins 8 caractères.';
                } elseif ($nouveau !== ($_POST['confirmation'] ?? '')) {
                    $erreur = 'Les deux nouveaux mots de passe ne correspondent pas.';
                } else {
                    $this->model->changerMotDePasse($id, $nouveau);
                    rediriger('index.php?page=admin_mon_compte', 'succes', 'Mot de passe modifié.');
                }
            } else {
                $nom    = trim($_POST['nom']    ?? '');
                $prenom = trim($_POST['prenom'] ?? '');
                $email  = trim($_POST['email']  ?? '');
                $erreur = $this->verifierIdentite($nom, $prenom, $email, 'admin', $id);
                if ($erreur === '') {
                    $this->model->modifier($id, $nom, $prenom, $email, (int) $moi['niveau_acces']);
                    $_SESSION['admin_nom'] = $prenom . ' ' . $nom;
                    rediriger('index.php?page=admin_mon_compte', 'succes', 'Informations enregistrées.');
                }
            }
        } else {
            ['succes' => $succes, 'erreur' => $erreur] = flash_lire();
        }
        require __DIR__ . '/../views/admin/mon_compte.php';
    }

    // Contrôles communs nom / prénom / e-mail. L'e-mail doit être
    // unique sur les deux tables : la connexion essaie d'abord les
    // administrateurs, puis les utilisateurs.
    private function verifierIdentite(string $nom, string $prenom, string $email, string $type, int $id): string
    {
        if ($nom === '' || $prenom === '' || $email === '') {
            return 'Nom, prénom et e-mail sont obligatoires.';
        }
        if (mb_strlen($nom) > 100 || mb_strlen($prenom) > 100 || mb_strlen($email) > 150) {
            return 'Nom ou prénom trop long (100 caractères max), e-mail 150 max.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Adresse e-mail invalide.';
        }
        if ($this->model->emailExiste($email, $type === 'admin' ? $id : 0)
            || $this->modelUser->emailExiste($email, $type === 'utilisateur' ? $id : 0)) {
            return 'Cette adresse e-mail est déjà utilisée par un autre compte.';
        }
        return '';
    }

    // --------------------------------------------------------
    // Historique de tous les téléchargements
    // --------------------------------------------------------
    public function telechargements(): void
    {
        exiger_admin();
        $modelDl         = new Telechargement();
        $telechargements = $modelDl->findTousAvecDetails();
        $nbLignesTable   = $modelDl->count();
        ['succes' => $succes, 'erreur' => $erreur] = flash_lire();
        require __DIR__ . '/../views/admin/telechargements.php';
    }

    // --------------------------------------------------------
    // Suppression de lignes de l'historique (POST)
    // --------------------------------------------------------
    public function supprimerTelechargements(): void
    {
        exiger_admin();
        csrf_verifier();
        $nb = (new Telechargement())->supprimerPlusieurs(ids_postes());
        rediriger('index.php?page=admin_telechargements', $nb ? 'succes' : 'erreur',
            $nb ? $nb . ' téléchargement(s) supprimé(s) de l\'historique.' : 'Aucune ligne sélectionnée.');
    }
}
