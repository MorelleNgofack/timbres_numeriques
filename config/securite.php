<?php
require_once __DIR__ . '/database.php';

// ============================================================
// Fonctions de sécurité communes : jeton CSRF + accès admin
// ============================================================

// --------------------------------------------------------
// Retourne le jeton CSRF de la session (créé au besoin)
// --------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// --------------------------------------------------------
// Champ caché à placer dans chaque formulaire POST
// --------------------------------------------------------
function csrf_champ(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

// --------------------------------------------------------
// Vérifie la méthode POST et le jeton CSRF, sinon arrêt
// --------------------------------------------------------
function csrf_verifier(): void
{
    $jeton = $_POST['csrf_token'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST'
        || !is_string($jeton)
        || !hash_equals(csrf_token(), $jeton)) {
        http_response_code(403);
        die('Requête refusée (jeton de sécurité invalide). Rechargez la page et recommencez.');
    }
}

// --------------------------------------------------------
// Exige un administrateur connecté ET toujours présent en base
// (un admin supprimé est déconnecté à sa prochaine action)
// --------------------------------------------------------
function exiger_admin(): void
{
    if (empty($_SESSION['admin']) || empty($_SESSION['admin_id'])) {
        header('Location: index.php?page=connexion');
        exit;
    }

    $stmt = Database::getInstance()->getConnexion()
        ->prepare('SELECT niveau_acces FROM administrateurs WHERE id_admin = :id');
    $stmt->execute([':id' => (int) $_SESSION['admin_id']]);
    $niveau = $stmt->fetchColumn();

    if ($niveau === false) {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php?page=connexion');
        exit;
    }
    // Relu à chaque page : un changement de niveau s'applique tout de suite
    $_SESSION['admin_niveau'] = (int) $niveau;
}

// --------------------------------------------------------
// Super administrateur (niveau 2) : seul à gérer les admins
// --------------------------------------------------------
function est_super_admin(): bool
{
    return (int) ($_SESSION['admin_niveau'] ?? 0) === 2;
}

function exiger_super_admin(): void
{
    exiger_admin();
    if (!est_super_admin()) {
        $_SESSION['erreur'] = 'Réservé au super administrateur.';
        header('Location: index.php?page=admin_dashboard');
        exit;
    }
}

// --------------------------------------------------------
// Messages flash (succès / erreur) lus une seule fois
// --------------------------------------------------------
function flash_lire(): array
{
    $messages = [
        'succes' => $_SESSION['succes'] ?? '',
        'erreur' => $_SESSION['erreur'] ?? '',
    ];
    unset($_SESSION['succes'], $_SESSION['erreur']);
    return $messages;
}
