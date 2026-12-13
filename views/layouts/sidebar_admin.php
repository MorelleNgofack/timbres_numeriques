<?php
// ============================================================
// Barre latérale admin (maquettes 7.8 à 7.10)
// ============================================================
require_once __DIR__ . '/../../models/Timbre.php';
require_once __DIR__ . '/../../models/Soumission.php';

$pageActive = $_GET['page'] ?? 'admin_dashboard';
// Badges du menu : éléments qui attendent une décision
$badges = [
    'admin_validation'  => (new Timbre())->countParStatut('EN_ATTENTE'),
    'admin_soumissions' => (new Soumission())->compterParStatut('EN_ATTENTE'),
];

// Lien => [icône, libellé, pages qui l'activent]
$menuAdmin = [
    'admin_dashboard'       => ['bi-grid-1x2',        'Dashboard',            ['admin_dashboard']],
    'admin_timbres'         => ['bi-postage',         'Gestion des timbres',  ['admin_timbres', 'admin_timbres_ajouter', 'admin_timbres_modifier', 'admin_timbres_lot']],
    'admin_pays'            => ['bi-globe2',          'Gestion des pays',     ['admin_pays', 'admin_pays_ajouter', 'admin_pays_modifier']],
    'admin_utilisateurs'    => ['bi-people',          'Utilisateurs',         ['admin_utilisateurs', 'admin_utilisateur_ajouter', 'admin_utilisateur_modifier']],
    'admin_telechargements' => ['bi-download',        'Téléchargements',      ['admin_telechargements']],
    'admin_statistiques'    => ['bi-bar-chart-line',  'Statistiques',         ['admin_statistiques']],
];
$menuDonnees = [
    'admin_import'      => ['bi-arrow-left-right', 'Import multi-sources',   ['admin_import']],
    'admin_validation'  => ['bi-check2-square',    'Validation des imports', ['admin_validation']],
    'admin_soumissions' => ['bi-inbox',            'Soumissions',            ['admin_soumissions']],
    'admin_sources'     => ['bi-diagram-3',        'Sources',                ['admin_sources']],
    'admin_sauvegardes' => ['bi-database-down',    'Sauvegardes',            ['admin_sauvegardes', 'admin_sauvegarde_parcourir']],
];
// Gestion des comptes administrateurs : super administrateur uniquement
if (est_super_admin()) {
    $menuAdmin['admin_administrateurs'] = ['bi-shield-lock', 'Administrateurs',
        ['admin_administrateurs', 'admin_administrateur_ajouter', 'admin_administrateur_modifier']];
}

$lienMenu = function (string $page, array $item) use ($pageActive, $badges): string {
    [$icone, $libelle, $pages] = $item;
    $actif = in_array($pageActive, $pages, true) ? ' actif' : '';
    $badge = !empty($badges[$page])
        ? '<span class="badge rounded-pill text-bg-warning">' . $badges[$page] . '</span>' : '';
    return '<li><a href="index.php?page=' . $page . '" class="' . trim($actif) . '"'
        . ($actif ? ' aria-current="page"' : '') . '>'
        . '<i class="bi ' . $icone . '"></i><span>' . $libelle . '</span>' . $badge . '</a></li>';
};
?>
<aside class="admin-sidebar">
    <a href="index.php?page=admin_dashboard" class="admin-logo">ADMIN — TIMBRES</a>

    <ul class="admin-nav">
        <?php foreach ($menuAdmin as $route => $item) echo $lienMenu($route, $item); ?>
            <li class="admin-nav-titre">Données</li>
        <?php foreach ($menuDonnees as $route => $item) echo $lienMenu($route, $item); ?>
    </ul>

    <div class="admin-sidebar-bas">
        <small><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['admin_nom'] ?? 'Admin') ?></small>
        <ul class="admin-nav">
            <?= $lienMenu('admin_mon_compte', ['bi-person-gear', 'Mon compte', ['admin_mon_compte']]) ?>
            <li><a href="index.php?page=accueil"><i class="bi bi-house"></i><span>Voir le site</span></a></li>
            <li><a href="index.php?page=deconnexion" class="text-danger"><i class="bi bi-box-arrow-right"></i><span>Déconnexion</span></a></li>
        </ul>
    </div>
</aside>
