<?php
// ============================================================
// Point d'entrée unique — Routeur MVC
// Toutes les requêtes passent par ce fichier
// ============================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/timbre_helpers.php';

// Démarrage sécurisé de la session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'httponly' => true,     // Inaccessible via JavaScript
        'samesite' => 'Strict', // Protection CSRF
    ]);
    session_start();
}

// Reconnexion automatique (« Se souvenir de moi », maquette 7.4)
require_once __DIR__ . '/controllers/AuthController.php';
AuthController::restaurerSession();

// Chargement des contrôleurs
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/TimbreController.php';
require_once __DIR__ . '/controllers/PaysController.php';
require_once __DIR__ . '/controllers/TelechargementController.php';
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/controllers/ImportController.php';
require_once __DIR__ . '/controllers/SauvegardeController.php';
require_once __DIR__ . '/controllers/SoumissionController.php';

// Récupération de la page demandée (nettoyée)
$page = preg_replace('/[^a-z0-9_]/', '', strtolower($_GET['page'] ?? 'accueil'));

// ============================================================
// TABLE DE ROUTAGE
// ============================================================
switch ($page) {

    // --- Front public ---
    case 'accueil':
        (new TimbreController())->accueil();
        break;

    case 'timbres':
        (new TimbreController())->liste();
        break;

    case 'timbre':
        (new TimbreController())->detail();
        break;

    case 'telecharger':
        (new TimbreController())->telecharger();
        break;

    case 'telecharger_catalogue':
        (new TimbreController())->telechargerCatalogue();
        break;
    case 'selection':
        (new TimbreController())->selection();
        break;

    case 'pays':
        (new PaysController())->liste();
        break;

    case 'favori':
        (new TimbreController())->favori();
        break;

    case 'a_propos':
        $pageTitle = 'À propos — ' . APP_NAME;
        require __DIR__ . '/views/front/a_propos.php';
        break;

    case 'contact':
        $pageTitle = 'Contact — ' . APP_NAME;
        require __DIR__ . '/views/front/contact.php';
        break;

    // --- Authentification ---
    case 'connexion':
        (new AuthController())->connexion();
        break;

    case 'inscription':
        (new AuthController())->inscription();
        break;

    case 'mot_de_passe_oublie':
        (new AuthController())->motDePasseOublie();
        break;

    case 'deconnexion':
        (new AuthController())->deconnexion();
        break;

    // --- Espace utilisateur ---
    case 'profil':
        (new AuthController())->profil();
        break;

    case 'historique':
        (new TelechargementController())->historique();
        break;

    case 'favoris':
        (new AuthController())->favoris();
        break;

    case 'parametres':
        (new AuthController())->parametres();
        break;

     // Soumissions et application mobile (aperçu : données d'exemple)
    case 'mes_soumissions':
        (new SoumissionController())->mesSoumissions();
        break;

    case 'proposer_timbre':
        (new SoumissionController())->proposer();
        break;

    // Photo d'une soumission (auteur ou administrateur seulement)
    case 'soumission_photo':
        (new SoumissionController())->photo();
        break;
        
    case 'application_mobile':
        (new SoumissionController())->applicationMobile();
        break;

    // --- Administration ---
    case 'admin_dashboard':
        (new AdminController())->dashboard();
        break;

    case 'admin_statistiques':
        (new AdminController())->statistiques();
        break;

    // Pays admin
    case 'admin_pays':
        (new PaysController())->adminListe();
        break;

    case 'admin_pays_ajouter':
        (new PaysController())->adminAjouter();
        break;

    case 'admin_pays_modifier':
        (new PaysController())->adminModifier();
        break;

    case 'admin_pays_supprimer':
        (new PaysController())->adminSupprimer();
        break;

    // Timbres admin
    case 'admin_timbres':
        (new TimbreController())->adminListe();
        break;

    case 'admin_timbres_ajouter':
        (new TimbreController())->adminAjouter();
        break;

    case 'admin_timbres_modifier':
        (new TimbreController())->adminModifier();
        break;

    case 'admin_timbres_supprimer':
        (new TimbreController())->adminSupprimer();
        break;

    case 'admin_timbres_lot':
        (new TimbreController())->adminAjoutLot();
        break;

    // Validation des timbres importés
    case 'admin_validation':
        (new TimbreController())->adminValidation();
        break;

    case 'admin_validation_action':
        (new TimbreController())->adminValidationAction();
        break;

    // Import API externe (Wikimedia Commons)
    case 'admin_import':
        (new ImportController())->index();
        break;

    case 'admin_import_rechercher':
        (new ImportController())->rechercher();
        break;

    case 'admin_import_importer':
        (new ImportController())->importer();
        break;

    case 'admin_import_tout':
        (new ImportController())->importerTout();
        break;

    case 'admin_import_oublier_cle':
        (new ImportController())->oublierCle();
        break;

    case 'admin_import_actualiser':
        (new ImportController())->actualiser();
        break;

    case 'admin_exclusion_retirer':
        (new ImportController())->retirerExclusion();
        break;

    // Sources de données (table sources)
        case 'admin_sources':
        (new ImportController())->sources();
        break;

    case 'admin_source_etat':
        (new ImportController())->changerEtatSource();
        break;
        
    // Soumissions des utilisateurs (aperçu : données d'exemple)
    case 'admin_soumissions':
        (new SoumissionController())->adminListe();
        break;

    // Utilisateurs admin
    case 'admin_utilisateurs':
        (new AdminController())->utilisateurs();
        break;

    case 'admin_toggle_user':
        (new AdminController())->toggleUtilisateur();
        break;

    case 'admin_reset_mdp':
        (new AdminController())->reinitialiserMotDePasse();
        break;

    case 'admin_suppr_user':
        (new AdminController())->supprimerUtilisateur();
        break;

    case 'admin_utilisateur_ajouter':
    case 'admin_utilisateur_modifier':
        (new AdminController())->utilisateurFormulaire();
        break;

    // Comptes administrateurs (super administrateur) et compte personnel
    case 'admin_administrateurs':
        (new AdminController())->administrateurs();
        break;

    case 'admin_administrateur_ajouter':
    case 'admin_administrateur_modifier':
        (new AdminController())->administrateurFormulaire();
        break;

    case 'admin_administrateur_reset_mdp':
        (new AdminController())->administrateurResetMdp();
        break;

    case 'admin_administrateur_supprimer':
        (new AdminController())->administrateurSupprimer();
        break;

    case 'admin_mon_compte':
        (new AdminController())->monCompte();
        break;

    // Téléchargements admin
    case 'admin_telechargements':
        (new AdminController())->telechargements();
        break;

    case 'admin_telechargements_supprimer':
        (new AdminController())->supprimerTelechargements();
        break;

    // Sauvegardes / restauration / vidage des tables
    case 'admin_sauvegardes':
        (new SauvegardeController())->index();
        break;

    case 'admin_sauvegarde_creer':
        (new SauvegardeController())->creer();
        break;

    case 'admin_sauvegarde_telecharger':
        (new SauvegardeController())->telecharger();
        break;

    case 'admin_sauvegarde_restaurer':
        (new SauvegardeController())->restaurer();
        break;

    case 'admin_sauvegarde_supprimer':
        (new SauvegardeController())->supprimer();
        break;

    case 'admin_table_vider':
        (new SauvegardeController())->vider();
        break;

    case 'admin_sauvegarde_importer':
        (new SauvegardeController())->importer();
        break;

    case 'admin_sauvegarde_parcourir':
        (new SauvegardeController())->parcourir();
        break;

    case 'admin_sauvegarde_dossier':
        (new SauvegardeController())->choisirDossier();
        break;
        
    case 'admin_sauvegarde_dossier_windows':
        (new SauvegardeController())->choisirDossierWindows();
        break;

    case 'admin_base_vider':
        (new SauvegardeController())->viderBase();
        break;

    case 'admin_sauvegarde_reglages':
        (new SauvegardeController())->reglages();
        break;

    // Page 404
    default:
        http_response_code(404);
        require __DIR__ . '/views/layouts/header.php';
        echo '<div class="container py-5 text-center">';
        echo '<i class="bi bi-exclamation-circle text-danger" style="font-size:5rem"></i>';
        echo '<h2 class="mt-3">Page introuvable</h2>';
        echo '<p class="text-muted">La page <strong>' . htmlspecialchars($page) . '</strong> n\'existe pas.</p>';
        echo '<a href="index.php" class="btn btn-primary mt-2">Retour à l\'accueil</a>';
        echo '</div>';
        require __DIR__ . '/views/layouts/footer.php';
        break;
}
