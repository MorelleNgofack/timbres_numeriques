<?php
// ============================================================
// Maquette 7.2 — Catalogue des timbres
// Filtres à gauche (pays, continent, période), grille à droite
// ============================================================
$pageTitle = 'Catalogue des timbres — ' . APP_NAME;
require __DIR__ . '/../layouts/header.php';

$filtresActifs = $filtres['q'] !== '' || $filtres['pays'] || $filtres['continents'] || $filtres['de'] || $filtres['a'];

// Téléchargement complet : mêmes filtres que la page affichée
$paramsDl = $_GET;
unset($paramsDl['page'], $paramsDl['p']);
$urlTelechargerTout = 'index.php?' . http_build_query(['page' => 'telecharger_catalogue'] + $paramsDl);
?>

<div class="conteneur">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mt-4 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-0">Catalogue des timbres</h1>
            <div class="text-muted small"><?= number_format($total, 0, ',', ' ') ?> résultat<?= $total > 1 ? 's' : '' ?></div>
        </div>
        <!-- Classer : la liste fait partie du formulaire des filtres (attribut form) -->
        <div class="d-flex align-items-center gap-2 ms-lg-auto">
            <label for="classer" class="small text-muted text-nowrap">Classer par date de parution</label>
            <select name="classer" id="classer" form="formFiltres" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                <option value="">Derniers ajoutés</option>
                <option value="asc" <?= $classer === 'asc' ? 'selected' : '' ?>>Croissant</option>
                <option value="desc" <?= $classer === 'desc' ? 'selected' : '' ?>>Décroissant</option>
            </select>
        </div>
        <?php if ($nbTelechargeables > 0): ?>
            <a href="<?= htmlspecialchars($urlTelechargerTout) ?>" class="btn btn-sombre btn-sm"
               title="Toutes les images <?= $filtresActifs ? 'des résultats filtrés' : 'du catalogue' ?> dans un fichier .zip, rangées par pays, avec leur fiche (catalogue.csv)">
                <i class="bi bi-file-earmark-zip me-1"></i><?= $filtresActifs ? 'Télécharger les résultats' : 'Télécharger tout le catalogue' ?>
                (<?= number_format($nbTelechargeables, 0, ',', ' ') ?> timbre<?= $nbTelechargeables > 1 ? 's' : '' ?>)
            </a>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <!-- Filtres -->
        <aside class="col-lg-3">
            <form method="get" action="index.php" class="panneau-filtres" id="formFiltres">
                <input type="hidden" name="page" value="timbres">
                <h2>Filtres</h2>

                <div class="groupe">
                    <label for="recherche" class="libelle-groupe">Mot-clé</label>
                    <div class="recherche-pilule">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" id="recherche" name="q" class="form-control form-control-sm"
                               placeholder="Titre, description…" value="<?= htmlspecialchars($filtres['q']) ?>"
                               <?= ($_GET['recherche'] ?? '') === '1' ? 'autofocus' : '' ?>>
                    </div>
                </div>

                <fieldset class="groupe">
                    <legend class="libelle-groupe">Pays</legend>
                    <div class="liste-defilante">
                        <?php foreach ($listePays as $p): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="pays[]" value="<?= $p['id_pays'] ?>"
                                       id="pays<?= $p['id_pays'] ?>" <?= in_array((int) $p['id_pays'], $filtres['pays'], true) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="pays<?= $p['id_pays'] ?>"><?= htmlspecialchars($p['nom_pays']) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <fieldset class="groupe">
                    <legend class="libelle-groupe">Continent</legend>
                    <?php foreach ($continents as $c): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="continent[]" value="<?= htmlspecialchars($c) ?>"
                                   id="cont<?= md5($c) ?>" <?= in_array($c, $filtres['continents'], true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="cont<?= md5($c) ?>"><?= htmlspecialchars($c) ?></label>
                        </div>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset class="groupe">
                    <legend class="libelle-groupe">Période</legend>
                    <div class="d-flex align-items-center gap-2">
                        <input type="number" name="de" class="form-control form-control-sm" placeholder="1840" min="1840"
                               max="<?= date('Y') ?>" value="<?= $filtres['de'] ?? '' ?>" aria-label="Année de début">
                        <span class="text-muted">–</span>
                        <input type="number" name="a" class="form-control form-control-sm" placeholder="<?= date('Y') ?>" min="1840"
                               max="<?= date('Y') ?>" value="<?= $filtres['a'] ?? '' ?>" aria-label="Année de fin">
                    </div>
                </fieldset>

                <button type="submit" class="btn btn-sombre btn-sm w-100">Appliquer les filtres</button>
                <?php if ($filtresActifs): ?>
                    <a href="index.php?page=timbres" class="btn btn-link btn-sm w-100 text-secondary mt-1">Réinitialiser</a>
                <?php endif; ?>
            </form>
        </aside>

        <!-- Résultats -->
        <section class="col-lg-9" aria-label="Résultats">
            <?php if (!$timbres): ?>
                <div class="border rounded p-5 text-center text-muted">
                    <i class="bi bi-search fs-2 d-block mb-2"></i>
                    Aucun timbre ne correspond à votre recherche.
                    <?php if ($filtresActifs): ?>
                        <div class="mt-3"><a href="index.php?page=timbres" class="btn btn-contour btn-sm">Voir tout le catalogue</a></div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php $actionCatalogue = 'ajouter'; require __DIR__ . '/partials/barre_selection.php'; ?>


                <div class="liste-timbres">
                    <?php $avecSelection = true; ?>
                    <?php foreach ($timbres as $t): ?>
                        <?php require __DIR__ . '/partials/ligne_timbre.php'; ?>
                    <?php endforeach; ?>
                </div>
                <?php $routePagination = 'timbres'; require __DIR__ . '/partials/pagination.php'; ?>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
