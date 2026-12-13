<?php
// ============================================================
// Maquette 7.1 — Page d'accueil
// ============================================================
$pageTitle = APP_NAME;
require __DIR__ . '/../layouts/header.php';
?>

<section class="hero">
    <div class="conteneur">
        <h1>Découvrez le monde à travers les timbres</h1>
        <p>Des milliers de timbres classés par pays, prêts à consulter et télécharger</p>
        <a href="index.php?page=timbres" class="btn btn-sombre btn-pilule">Explorer la collection</a>
    </div>
</section>

<div class="conteneur">
    <h2 class="titre-section">Timbres à la une</h2>
    <?php if (!$aLaUne): ?>
        <p class="text-muted">Aucun timbre pour l'instant.</p>
    <?php else: ?>
        <div class="liste-timbres">
            <?php foreach ($aLaUne as $t): ?>
                <?php require __DIR__ . '/partials/ligne_timbre.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($derniers): ?>
        <h2 class="titre-section">Derniers timbres ajoutés</h2>
        <div class="liste-timbres">
            <?php foreach ($derniers as $t): ?>
                <?php require __DIR__ . '/partials/ligne_timbre.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2 class="titre-section">Explorer par pays</h2>
    <div class="row g-3">
        <?php foreach ($paysPopulaires as $p): ?>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="index.php?page=timbres&amp;pays%5B%5D=<?= $p['id_pays'] ?>" class="tuile-pays">
                    <?= htmlspecialchars($p['nom_pays']) ?>
                </a>
            </div>
        <?php endforeach; ?>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="index.php?page=pays" class="tuile-pays tous">Voir tous <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
