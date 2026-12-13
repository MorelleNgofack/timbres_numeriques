<?php
// ============================================================
// Maquette 7.9 — Panel admin : gestion des pays
// ============================================================
$pageTitle  = 'Gestion des pays — Administration';
$titreAdmin = 'Gestion des pays';
$actionsTopbar = '<a href="index.php?page=admin_pays_ajouter" class="btn btn-sm btn-admin">'
               . '<i class="bi bi-plus-lg me-1"></i>Ajouter un pays</a>';
require __DIR__ . '/../layouts/admin_header.php';
?>

<form method="get" action="index.php" class="admin-filtres">
    <input type="hidden" name="page" value="admin_pays">
    <div class="recherche">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" class="form-control" placeholder="Rechercher un pays…"
               value="<?= htmlspecialchars($motCle) ?>" aria-label="Rechercher un pays">
    </div>
    <?php if ($motCle !== ''): ?>
        <a href="index.php?page=admin_pays" class="btn btn-link text-secondary">Réinitialiser</a>
    <?php endif; ?>
</form>

<div class="admin-carte" data-selection>
    <form method="post" action="index.php?page=admin_pays_supprimer">
        <?= csrf_champ() ?>
        <div class="barre-lot">
            <strong><span class="js-nb-selection">0</span> sélectionné(s)</strong>
            <button type="submit" class="btn btn-sm btn-danger ms-auto" data-besoin-selection
                    data-confirm="Supprimer les pays sélectionnés ? TOUS leurs timbres (et téléchargements) seront supprimés en cascade."
                    data-confirm-libelle="Supprimer">
                <i class="bi bi-trash3 me-1"></i>Supprimer la sélection
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-admin">
                <thead>
                    <tr>
                        <th class="col-check"><input class="form-check-input js-tout-cocher" type="checkbox" aria-label="Tout sélectionner"></th>
                        <th>Drapeau</th>
                        <th><?= entete_tri_js('Nom du pays', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th><?= entete_tri_js('Code', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th><?= entete_tri_js('Continent', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th class="text-end"><?= entete_tri_js('Nb timbres', 'nombre', ['asc' => 'Croissant', 'desc' => 'Décroissant']) ?></th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$pays): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">Aucun pays trouvé.</td></tr>
                <?php endif; ?>
                <?php foreach ($pays as $p): ?>
                    <tr>
                        <td><input class="form-check-input js-ligne" type="checkbox" name="ids[]" value="<?= $p['id_pays'] ?>"
                                   aria-label="Sélectionner <?= htmlspecialchars($p['nom_pays']) ?>"></td>
                        <td>
                            <?php if ($p['drapeau_url'] && is_file(ROOT_PATH . '/assets/' . $p['drapeau_url'])): ?>
                                <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($p['drapeau_url']) ?>" class="miniature" alt="">
                            <?php else: ?>
                                <span class="miniature d-inline-flex align-items-center justify-content-center text-muted"><i class="bi bi-flag"></i></span>
                            <?php endif; ?>
                        </td>
                        <td class="fw-semibold"><?= htmlspecialchars($p['nom_pays']) ?></td>
                        <td><code><?= htmlspecialchars($p['code_pays']) ?></code></td>
                        <td><?= htmlspecialchars($p['continent']) ?></td>
                        <td class="text-end">
                            <a href="index.php?page=admin_timbres&amp;pays=<?= $p['id_pays'] ?>" class="text-decoration-none">
                                <?= (int) $p['nb_timbres'] ?></a>
                        </td>
                        <td class="actions">
                            <a href="index.php?page=admin_import&amp;pays=<?= $p['id_pays'] ?>" class="btn-icone" title="Importer des timbres pour ce pays">
                                <i class="bi bi-cloud-download"></i></a>
                            <a href="index.php?page=admin_pays_modifier&amp;id=<?= $p['id_pays'] ?>" class="btn-icone" title="Modifier">
                                <i class="bi bi-pencil"></i></a>
                            <button type="button" class="btn-icone danger" title="Supprimer"
                                    data-post-url="index.php?page=admin_pays_supprimer" data-post-id="<?= $p['id_pays'] ?>"
                                    data-confirm="Supprimer « <?= htmlspecialchars($p['nom_pays']) ?> » ?<?= $p['nb_timbres'] ? ' Ses ' . (int) $p['nb_timbres'] . ' timbre(s) seront aussi supprimés.' : '' ?>"
                                    data-confirm-libelle="Supprimer">
                                <i class="bi bi-trash3"></i></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
    <?php
    $outilsTable = 'pays'; $outilsRetour = 'admin_pays'; $outilsNb = $nbLignesTable;
    require __DIR__ . '/partials/outils_table.php';
    ?>
</div>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
