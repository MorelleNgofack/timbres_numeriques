<?php
// ============================================================
// En-tête du site public (maquettes 7.1 à 7.7)
// Variables optionnelles :
//   $pageTitle     titre de l'onglet
//   $enteteSimple  true = logo seul (connexion / inscription)
// ============================================================
require_once __DIR__ . '/../../config/securite.php';

$pageCourante = $_GET['page'] ?? 'accueil';
$liensSite = [
    'accueil'   => ['Accueil',   'index.php?page=accueil',   ['accueil']],
    'timbres'   => ['Timbres',   'index.php?page=timbres',   ['timbres', 'timbre']],
    'pays'      => ['Pays',      'index.php?page=pays',      ['pays']],
    'recherche' => ['Recherche', 'index.php?page=timbres&recherche=1#recherche', []],
];
if (($_GET['recherche'] ?? '') === '1') {
    $liensSite['timbres'][2] = [];
    $liensSite['recherche'][2] = ['timbres'];
}
$initiales = $_SESSION['user_initiales'] ?? mb_strtoupper(mb_substr($_SESSION['user_nom'] ?? '?', 0, 1));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= htmlspecialchars($pageTitle ?? APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css?v=<?= filemtime(ROOT_PATH . '/assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="site">

<header class="site-entete">
    <div class="conteneur">
        <a class="logo" href="index.php?page=accueil" aria-label="<?= APP_NAME ?> — accueil">
            <span class="pastille-logo"><i class="bi bi-postage"></i></span>
            <span>Boutique de Timbres</span>
        </a>

        <?php if (empty($enteteSimple)): ?>
            <nav aria-label="Navigation principale" class="nav-site-zone">
                <ul class="nav-site">
                    <?php foreach ($liensSite as [$libelle, $url, $pagesLien]): ?>
                        <li><a href="<?= $url ?>" class="<?= in_array($pageCourante, $pagesLien, true) ? 'actif' : '' ?>"
                               <?= in_array($pageCourante, $pagesLien, true) ? 'aria-current="page"' : '' ?>><?= $libelle ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="actions-entete">
                <?php if (!empty($_SESSION['admin'])): ?>
                    <a class="btn btn-sm btn-sombre" href="index.php?page=admin_dashboard">
                        <i class="bi bi-shield-lock me-1"></i>Administration</a>
                    <a class="btn btn-sm btn-contour" href="index.php?page=deconnexion">Déconnexion</a>

                <?php elseif (!empty($_SESSION['user_id'])): ?>
                    <div class="dropdown">
                        <a href="#" class="menu-utilisateur dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <span><?= htmlspecialchars($_SESSION['user_court'] ?? $_SESSION['user_nom']) ?></span>
                            <?php if (!empty($_SESSION['user_photo'])): ?>
                                <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($_SESSION['user_photo']) ?>" class="avatar" alt="">
                            <?php else: ?>
                                <span class="avatar" aria-hidden="true"><?= htmlspecialchars($initiales) ?></span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="index.php?page=profil"><i class="bi bi-person me-2"></i>Mon profil</a></li>
                            <li><a class="dropdown-item" href="index.php?page=historique"><i class="bi bi-download me-2"></i>Mes téléchargements</a></li>
                            <li><a class="dropdown-item" href="index.php?page=favoris"><i class="bi bi-bookmark me-2"></i>Mon catalogue</a></li>
                            <li><a class="dropdown-item" href="index.php?page=mes_soumissions"><i class="bi bi-send me-2"></i>Mes soumissions</a></li>
                            <li><a class="dropdown-item" href="index.php?page=application_mobile"><i class="bi bi-phone me-2"></i>Application mobile</a></li>
                            <li><a class="dropdown-item" href="index.php?page=parametres"><i class="bi bi-gear me-2"></i>Paramètres du compte</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="index.php?page=deconnexion"><i class="bi bi-power me-2"></i>Déconnexion</a></li>
                        </ul>
                    </div>

                <?php else: ?>
                    <a class="btn btn-sm btn-contour" href="index.php?page=connexion">Connexion</a>
                    <a class="btn btn-sm btn-sombre" href="index.php?page=inscription">Inscription</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</header>

<main>
