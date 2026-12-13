<?php
// ============================================================
// Maquette 7.6 — Explorer par pays
// Onglets par continent + recherche + cartes pays paginées
// ============================================================
$pageTitle = 'Explorer par pays — ' . APP_NAME;
require __DIR__ . '/../layouts/header.php';

$urlOnglet = fn(string $c) => htmlspecialchars('index.php?' . http_build_query(array_filter(
    ['page' => 'pays', 'continent' => $c, 'q' => $motCle], fn($v) => $v !== ''
)));
?>

<div class="conteneur">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-4 mb-3">
        <h1 class="h4 fw-bold mb-0">Explorer par pays</h1>
        <form method="get" action="index.php" class="recherche-pilule" style="min-width:260px" role="search">
            <input type="hidden" name="page" value="pays">
            <?php if ($continent !== ''): ?><input type="hidden" name="continent" value="<?= htmlspecialchars($continent) ?>"><?php endif; ?>
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" name="q" class="form-control" placeholder="Rechercher un pays…"
                   value="<?= htmlspecialchars($motCle) ?>" aria-label="Rechercher un pays">
        </form>
    </div>

    <nav class="onglets-continents mb-4" aria-label="Continents">
        <a href="<?= $urlOnglet('') ?>" class="<?= $continent === '' ? 'actif' : '' ?>">Tous</a>
        <?php foreach ($continents as $c): ?>
            <a href="<?= $urlOnglet($c) ?>" class="<?= $continent === $c ? 'actif' : '' ?>"><?= htmlspecialchars($c) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$pays): ?>
        <div class="border rounded p-5 text-center text-muted">Aucun pays trouvé.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($pays as $p): $aDrapeau = $p['drapeau_url'] && is_file(ROOT_PATH . '/assets/' . $p['drapeau_url']); ?>
                <div class="col-sm-6 col-lg-3">
                    <a href="index.php?page=timbres&amp;pays%5B%5D=<?= $p['id_pays'] ?>" class="carte-pays">
                        <?php if ($aDrapeau): ?>
                            <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($p['drapeau_url']) ?>" class="drapeau" alt="">
                        <?php else: ?>
                            <span class="drapeau" aria-hidden="true"><?= htmlspecialchars($p['code_pays']) ?></span>
                        <?php endif; ?>
                        <span>
                            <span class="nom d-block"><?= htmlspecialchars($p['nom_pays']) ?></span>
                            <span class="nb"><?= (int) $p['nb_timbres'] ?> timbre<?= $p['nb_timbres'] > 1 ? 's' : '' ?></span>
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        <?php $routePagination = 'pays'; require __DIR__ . '/partials/pagination.php'; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
