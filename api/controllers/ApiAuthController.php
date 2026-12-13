<?php
require_once __DIR__ . '/../../models/Utilisateur.php';
require_once __DIR__ . '/../../models/JetonApi.php';
require_once __DIR__ . '/../LimiteTentatives.php';

// ============================================================
// API — Compte de l'utilisateur (dossier 10.3 et 10.4) :
// POST /v1/auth/inscription, POST /v1/auth/connexion,
// POST /v1/auth/deconnexion, GET /v1/moi
// Mêmes règles que les formulaires du site (AuthController).
// ============================================================
class ApiAuthController
{
    private Utilisateur $modelUtilisateur;
    private JetonApi    $modelJeton;

    public function __construct()
    {
        $this->modelUtilisateur = new Utilisateur();
        $this->modelJeton       = new JetonApi();
    }

    // --------------------------------------------------------
    // POST /v1/auth/inscription
    // {"nom", "prenom", "email", "mot_de_passe", "conditions": true, "appareil"}
    // Le compte est créé puis connecté : l'application reçoit
    // directement son jeton (201).
    // --------------------------------------------------------
    public function inscription(): never
    {
        $corps  = ApiRequete::corps();
        $nom    = ApiRequete::texte($corps, 'nom');
        $prenom = ApiRequete::texte($corps, 'prenom');
        $email  = ApiRequete::texte($corps, 'email');
        $mdp    = is_string($corps['mot_de_passe'] ?? null) ? $corps['mot_de_passe'] : '';

        // Toutes les erreurs d'un coup, chacune sous son champ
        $champs = [];
        foreach (['nom' => $nom, 'prenom' => $prenom] as $cle => $valeur) {
            if ($valeur === '') {
                $champs[$cle] = 'Ce champ est obligatoire.';
            } elseif (mb_strlen($valeur) > 100) {
                $champs[$cle] = '100 caractères au maximum.';
            }
        }
        if ($email === '') {
            $champs['email'] = 'Ce champ est obligatoire.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $champs['email'] = 'Adresse e-mail invalide.';
        } elseif ($this->modelUtilisateur->emailExiste($email)) {
            $champs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if (strlen($mdp) < 8) {
            $champs['mot_de_passe'] = 'Le mot de passe doit comporter au moins 8 caractères.';
        }
        if (($corps['conditions'] ?? false) !== true && ($corps['conditions'] ?? '') !== '1') {
            $champs['conditions'] = 'Vous devez accepter les conditions d\'utilisation.';
        }
        if ($champs) {
            ApiReponse::erreur(422, 'donnees_invalides', 'Le formulaire contient des erreurs.', $champs);
        }

        $id = $this->modelUtilisateur->inscrire($nom, $prenom, $email, $mdp);
        $this->repondreAvecJeton((array) $this->modelUtilisateur->findById($id), ApiRequete::texte($corps, 'appareil'), 201);
    }

    // --------------------------------------------------------
    // POST /v1/auth/connexion
    // {"email", "mot_de_passe", "appareil"}
    // --------------------------------------------------------
    public function connexion(): never
    {
        LimiteTentatives::verifier();   // 429 après 5 échecs en 15 minutes

        $corps = ApiRequete::corps();
        $email = ApiRequete::texte($corps, 'email');
        $mdp   = is_string($corps['mot_de_passe'] ?? null) ? $corps['mot_de_passe'] : '';

        $champs = [];
        if ($email === '') {
            $champs['email'] = 'Ce champ est obligatoire.';
        }
        if ($mdp === '') {
            $champs['mot_de_passe'] = 'Ce champ est obligatoire.';
        }
        if ($champs) {
            ApiReponse::erreur(422, 'donnees_invalides', 'Veuillez remplir tous les champs.', $champs);
        }

        $user = $this->modelUtilisateur->authentifier($email, $mdp);
        if (!$user) {
            if ($this->modelUtilisateur->estBloque($email, $mdp)) {
                ApiReponse::erreur(403, 'compte_bloque', 'Votre compte a été bloqué par un administrateur.');
            }
            LimiteTentatives::noterEchec();
            // Même message que le site : on ne dit pas si l'e-mail existe
            ApiReponse::erreur(401, 'identifiants_incorrects', 'Email ou mot de passe incorrect.');
        }

        LimiteTentatives::effacer();
        $this->repondreAvecJeton($user, ApiRequete::texte($corps, 'appareil'), 200);
    }

    // --------------------------------------------------------
    // POST /v1/auth/deconnexion : supprime le jeton utilisé
    // --------------------------------------------------------
    public function deconnexion(): never
    {
        $user = self::exigerConnexion();
        $this->modelJeton->supprimerJeton((int) $user['id_jeton']);
        ApiReponse::json(['message' => 'Vous êtes déconnecté.']);
    }

    // --------------------------------------------------------
    // GET /v1/moi : profil de l'utilisateur connecté
    // --------------------------------------------------------
    public function moi(): never
    {
        ApiReponse::json(self::formaterUtilisateur(self::exigerConnexion()));
    }

    // ========================================================
    // Contrôle du jeton, utilisé par toutes les routes « Oui »
    // de la colonne Connexion (10.4) : favoris, soumissions...
    // Retourne l'utilisateur, ou arrête la demande (401 / 403).
    // ========================================================
    public static function exigerConnexion(): array
    {
        $jeton = ApiRequete::jeton();
        if ($jeton === '') {
            ApiReponse::erreur(401, 'non_connecte', 'Connexion requise.');
        }
        $user = (new JetonApi())->trouverUtilisateur($jeton);
        if (!$user) {
            ApiReponse::erreur(401, 'jeton_invalide', 'Session expirée ou invalide : reconnectez-vous.');
        }
        if (!$user['est_actif']) {
            ApiReponse::erreur(403, 'compte_bloque', 'Votre compte a été bloqué par un administrateur.');
        }
        return $user;
    }

    // ========================================================
    // Outils
    // ========================================================

    // Crée le jeton et l'envoie, une seule fois (dossier 10.5)
    private function repondreAvecJeton(array $user, string $appareil, int $codeHttp): never
    {
        $jeton = $this->modelJeton->creer((int) $user['id_utilisateur'], $appareil);
        ApiReponse::json([
            'jeton'       => $jeton['jeton'],
            'expire_le'   => str_replace(' ', 'T', $jeton['expire_le']),
            'utilisateur' => self::formaterUtilisateur($user),
        ], $codeHttp);
    }

    // Jamais le mot de passe ni les jetons : seulement ce que l'application affiche
    private static function formaterUtilisateur(array $u): array
    {
        return [
            'id'               => (int) $u['id_utilisateur'],
            'prenom'           => $u['prenom'],
            'nom'              => $u['nom'],
            'email'            => $u['email'],
            'photo_url'        => ApiCatalogueController::urlImage(ApiReponse::urlSite(), $u['photo_profil']),
            'date_inscription' => str_replace(' ', 'T', (string) $u['date_inscription']),
        ];
    }
}
