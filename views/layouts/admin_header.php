<?php
// ============================================================
// En-tête du panel d'administration (maquettes 7.8 à 7.10)
// Variables attendues :
//   $pageTitle      titre de l'onglet
//   $titreAdmin     titre affiché dans la barre du haut
//   $actionsTopbar  (optionnel) HTML des boutons à droite
//   $succes/$erreur (optionnels) messages flash
// ============================================================
require_once __DIR__ . '/../../config/admin_helpers.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= htmlspecialchars($pageTitle ?? 'Administration') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css?v=<?= filemtime(ROOT_PATH . '/assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="admin">
<div class="admin-shell">

    <?php require __DIR__ . '/sidebar_admin.php'; ?>

    <main class="admin-main">
        <header class="admin-topbar">
            <h1><?= htmlspecialchars($titreAdmin ?? 'Administration') ?></h1>
            <?php if (!empty($actionsTopbar)): ?>
                <div class="d-flex flex-wrap gap-2"><?= $actionsTopbar ?></div>
            <?php endif; ?>
        </header>

        <div class="admin-content">
            <?php if (!empty($succes)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($succes) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            <?php endif; ?>
            <?php if (!empty($erreur)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert" data-garder="1">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($erreur) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            <?php endif; ?>
