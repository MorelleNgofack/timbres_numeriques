<?php
require_once __DIR__ . '/securite.php';

// ============================================================
// Fonctions utilitaires du panel d'administration
// ============================================================

// --------------------------------------------------------
// Construit une URL admin en conservant les filtres courants
// ex : admin_url('admin_timbres', ['p' => 2])
// --------------------------------------------------------
function admin_url(string $page, array $params = [], bool $garderFiltres = false): string
{
    $base = $garderFiltres ? $_GET : [];
    unset($base['page']);
    $query = array_filter(
        array_merge($base, $params),
        fn($v) => $v !== '' && $v !== null
    );
    return 'index.php?' . http_build_query(['page' => $page] + $query);
}

// --------------------------------------------------------
// Nom du mois en français (1 à 12)
// --------------------------------------------------------
function mois_fr(int $mois, bool $court = false): string
{
    $noms   = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet',
               'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $courts = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.',
               'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    return ($court ? $courts : $noms)[($mois - 1) % 12];
}

// --------------------------------------------------------
// Taille de fichier lisible (Ko / Mo)
// --------------------------------------------------------
function taille_lisible(int $octets): string
{
    if ($octets >= 1048576) {
        return number_format($octets / 1048576, 1, ',', ' ') . ' Mo';
    }
    return number_format(max(1, $octets / 1024), 0, ',', ' ') . ' Ko';
}

// --------------------------------------------------------
// Récupère la liste d'identifiants cochés (ids[] en POST)
// --------------------------------------------------------
function ids_postes(): array
{
    $ids = $_POST['ids'] ?? [];
    if (!is_array($ids)) {
        $ids = [$ids];
    }
    if (!empty($_POST['id'])) {
        $ids[] = $_POST['id'];
    }
    return array_values(array_unique(array_filter(array_map('intval', $ids), fn($i) => $i > 0)));
}

// --------------------------------------------------------
// Mot de passe temporaire : 10 caractères sans ambiguïté
// (pas de 0/O, 1/l), affiché une seule fois à l'admin
// --------------------------------------------------------
function mot_de_passe_temporaire(): string
{
    $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $mdp = '';
    for ($i = 0; $i < 10; $i++) {
        $mdp .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $mdp;
}

// --------------------------------------------------------
// Redirection avec message flash
// --------------------------------------------------------
function rediriger(string $url, string $type = '', string $message = ''): never
{
    if ($type !== '') {
        $_SESSION[$type] = $message;
    }
    header('Location: ' . $url);
    exit;
}

// --------------------------------------------------------
// En-tête de colonne avec une flèche qui déroule les choix
// de classement (liste admin). Garde les filtres de l'URL.
// $choix : 'asc' => texte, 'desc' => texte
// --------------------------------------------------------
function entete_tri(string $page, string $colonne, string $libelle, array $choix): string
{
    $actif = ($_GET['tri'] ?? '') === $colonne;
    $ordre = ($_GET['ordre'] ?? '') === 'desc' ? 'desc' : 'asc';
    $icone = $actif ? ($ordre === 'desc' ? 'bi-arrow-down' : 'bi-arrow-up') : 'bi-chevron-down';

    $html = '<div class="dropdown entete-tri">'
          . '<button type="button" class="btn-entete-tri' . ($actif ? ' actif' : '') . '" data-bs-toggle="dropdown"'
          . ' data-bs-popper-config=\'{"strategy":"fixed"}\' aria-expanded="false">'
          . htmlspecialchars($libelle) . ' <i class="bi ' . $icone . '" aria-hidden="true"></i></button>'
          . '<ul class="dropdown-menu">';
    foreach ($choix as $sens => $texte) {
        $url = admin_url($page, ['tri' => $colonne, 'ordre' => $sens, 'p' => null], true);
        $html .= '<li><a class="dropdown-item' . ($actif && $ordre === $sens ? ' active' : '') . '" href="'
               . htmlspecialchars($url) . '">' . htmlspecialchars($texte) . '</a></li>';
    }
    if ($actif) {
        $url = admin_url($page, ['tri' => null, 'ordre' => null, 'p' => null], true);
        $html .= '<li><hr class="dropdown-divider"></li><li><a class="dropdown-item small text-muted" href="'
               . htmlspecialchars($url) . '">Retirer le classement</a></li>';
    }
    return $html . '</ul></div>';
}

// --------------------------------------------------------
// Même flèche, pour les tableaux sans pagination : le classement
// se fait dans le navigateur (admin.js), sans recharger la page.
// $type : texte, nombre ou date (jj/mm/aaaa, aaaa)
// --------------------------------------------------------
function entete_tri_js(string $libelle, string $type, array $choix): string
{
    $html = '<div class="dropdown entete-tri" data-tri-type="' . $type . '">'
          . '<button type="button" class="btn-entete-tri" data-bs-toggle="dropdown"'
          . ' data-bs-popper-config=\'{"strategy":"fixed"}\' aria-expanded="false">'
          . htmlspecialchars($libelle) . ' <i class="bi bi-chevron-down" aria-hidden="true"></i></button>'
          . '<ul class="dropdown-menu">';
    foreach ($choix as $sens => $texte) {
        $html .= '<li><button type="button" class="dropdown-item" data-tri-sens="' . $sens . '">'
               . htmlspecialchars($texte) . '</button></li>';
    }
    return $html . '<li class="d-none" data-tri-retirer><hr class="dropdown-divider"></li>'
         . '<li class="d-none" data-tri-retirer><button type="button" class="dropdown-item small text-muted" data-tri-sens="">'
         . 'Retirer le classement</button></li></ul></div>';
}
