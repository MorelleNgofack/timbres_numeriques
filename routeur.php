<?php
// ============================================================
// Routeur du serveur PHP intégré (lancé par lancer.bat)
// Le serveur intégré ignore les fichiers .htaccess : sans ce
// routeur, les sauvegardes (database/backups) et le code source
// seraient téléchargeables depuis le navigateur.
// ============================================================
$chemin = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$chemin = '/' . ltrim(str_replace('\\', '/', $chemin), '/');

// API de l'application mobile : /api/index.php et /api/index.php/v1/...
if ($chemin === '/api/index.php' || str_starts_with($chemin, '/api/index.php/')) {
    require __DIR__ . '/api/index.php';
    return true;
}

// Seuls index.php et les fichiers publics (assets) sont servis
$interdits = '#^/(database|config|models|controllers|views|docs|assets/uploads/soumissions)(/|$)|\.(php|sql|ps1|bat|json|md|txt|docx|zip)$|/\.#i';
if ($chemin !== '/index.php' && preg_match($interdits, $chemin)) {
    http_response_code(403);
    exit('Accès interdit.');
}

// Fichier public existant : servi tel quel par le serveur intégré
if ($chemin !== '/' && is_file(__DIR__ . $chemin)) {
    return false;
}

require __DIR__ . '/index.php';
