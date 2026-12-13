<?php
// ============================================================
// Fichier de configuration globale de l'application
// ============================================================

// Fuseau horaire (dates des sauvegardes, imports...)
date_default_timezone_set('Europe/Brussels');

// Environnement (development | production)
define('APP_ENV',  'development');
define('APP_NAME', 'Boutique de Timbres Numériques');
define('APP_URL',  getenv('TIMBRES_URL') ?: 'http://localhost/timbres_numeriques');

// Base de données
// TIMBRES_DB_HOST / TIMBRES_DB_PORT sont fournis par lancer.bat (serveur XAMPP ou serveur privé)
define('DB_HOST', getenv('TIMBRES_DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('TIMBRES_DB_PORT') ?: '3306');
// TIMBRES_DB permet de travailler sur une copie (ex : timbres_numeriques_test)
define('DB_NAME', getenv('TIMBRES_DB') ?: 'timbres_numeriques');
define('DB_USER', 'root');
// TIMBRES_DB_PASS est fourni par lancer.bat quand root a un mot de passe
define('DB_PASS', getenv('TIMBRES_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Chemins absolus
define('ROOT_PATH',    dirname(__DIR__));
define('UPLOAD_PATH',  ROOT_PATH . '/assets/uploads');
define('TIMBRE_PATH',  UPLOAD_PATH . '/timbres');
define('PROFIL_PATH',  UPLOAD_PATH . '/profils');
// Photos des soumissions : dossier interdit au web (.htaccess + routeur.php)
define('SOUMISSION_PATH', UPLOAD_PATH . '/soumissions');

// URL des uploads
define('UPLOAD_URL',  APP_URL . '/assets/uploads');
define('TIMBRE_URL',  UPLOAD_URL . '/timbres');
define('PROFIL_URL',  UPLOAD_URL . '/profils');

// Paramètres d'upload
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 Mo
// Soumissions : nombre maximum de propositions en attente par utilisateur (anti-abus)
define('SOUMISSIONS_MAX_ATTENTE', 5);
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_EXT',   ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Adresse affichée sur la page Contact
define('CONTACT_EMAIL', 'admin@timbres.local');

// Pagination
define('ITEMS_PER_PAGE', 12);
define('ADMIN_PER_PAGE', 15);

// Sauvegardes (dossier protégé par .htaccess, hors des assets publics)
define('BACKUP_PATH', ROOT_PATH . '/database/backups');

// Import Wikimedia Commons
define('COMMONS_API',        'https://commons.wikimedia.org/w/api.php');
// Wikimedia exige un User-Agent identifiable et REFUSE (erreur 403) les adresses
// factices du type @example.com : ajoutez un vrai contact, ex. « ...; contact: prenom.nom@ecole.be) »
define('COMMONS_USER_AGENT', getenv('TIMBRES_USER_AGENT') ?: 'TimbresNumeriquesBot/1.0 (https://github.com/MorelleNgofack/timbres_numeriques)');
define('COMMONS_MAX_IMPORT', 50);       // timbres par page de catalogue (maximum de l'API)
define('COMMONS_LOT',        25);       // timbres traités par appel lors de l'import complet
define('COMMONS_OFFSET_MAX', 10000);    // Commons ne pagine pas au-delà de 10 000 résultats
define('COMMONS_PAUSE_US',   1000000);  // 1 requête par seconde
// Certificats HTTPS : à renseigner si PHP ne trouve pas son fichier cacert.pem
// (erreur « certificate » à l'import). Ex : 'C:/xampp/apache/bin/curl-ca-bundle.crt'
define('CA_BUNDLE', getenv('TIMBRES_CA_BUNDLE') ?: '');

// Session
define('SESSION_LIFETIME', 3600); // 1 heure

// Affichage des erreurs selon l'environnement
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
