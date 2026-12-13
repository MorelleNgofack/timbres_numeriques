<?php
// ============================================================
// Maquette 7.7 — Espace utilisateur : Mon catalogue
// (timbres ajoutés depuis le catalogue ; table `favoris`)
// Un timbre par ligne, avec sélection : télécharger ou retirer
// ============================================================
$pageTitle = 'Mon catalogue — ' . APP_NAME;
require __DIR__ . '/../layouts/header.php';
?>

<div class="espace">
    <?php require __DIR__ . '/partials/espace_menu.php'; ?>

    <section class="espace-contenu">
        <h1>Mon catalogue</h1>
        <?php if ($succes): ?>
            <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
                <?= htmlspecialchars($succes) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        <?php endif; ?>

        <?php if (!$favoris): ?>
            <p class="text-muted">Votre catalogue est vide. Dans le catalogue, cliquez sur
                « <i class="bi bi-bookmark-plus"></i> Ajouter à mon catalogue » sous un timbre.</p>
            <a href="index.php?page=timbres" class="btn btn-contour btn-sm">Parcourir le catalogue</a>
        <?php else: ?>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <p class="text-muted small mb-0" id="compteCatalogue"><?= count($favoris) ?> timbre<?= count($favoris) > 1 ? 's' : '' ?> dans votre catalogue.</p>
                <!-- Classer : la page se recharge dès qu'on choisit -->
                <form method="get" action="index.php" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="page" value="favoris">
                    <label for="classer" class="small text-muted text-nowrap">Classer par date de parution</label>
                    <select name="classer" id="classer" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        <option value="">Ajoutés récemment</option>
                        <option value="asc" <?= $classer === 'asc' ? 'selected' : '' ?>>Croissant</option>
                        <option value="desc" <?= $classer === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                    </select>
                </form>
            </div>
            <?php $actionCatalogue = 'retirer'; require __DIR__ . '/partials/barre_selection.php'; ?>

            <div class="liste-timbres" data-mon-catalogue>
                <?php $avecSelection = true; ?>
                <?php foreach ($favoris as $t): ?>
                    <?php require __DIR__ . '/partials/ligne_timbre.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>