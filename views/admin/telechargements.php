<?php
// ============================================================
// Panel admin : historique des téléchargements
// ============================================================
$pageTitle  = 'Téléchargements — Administration';
$titreAdmin = 'Historique des téléchargements';
$actionsTopbar = '<a href="index.php?page=admin_statistiques" class="btn btn-sm btn-outline-secondary">'
               . '<i class="bi bi-bar-chart-line me-1"></i>Statistiques</a>';
require __DIR__ . '/../layouts/admin_header.php';
?>

<div class="admin-filtres">
    <div class="recherche">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" class="form-control" placeholder="Filtrer par timbre, utilisateur, IP…"
               data-filtre-table="#tableDl" aria-label="Filtrer l'historique">
    </div>
    <span class="text-muted small align-self-center">500 derniers téléchargements</span>
</div>

<div class="admin-carte" data-selection>
    <form method="post" action="index.php?page=admin_telechargements_supprimer">
        <?= csrf_champ() ?>
        <div class="barre-lot">
            <strong><span class="js-nb-selection">0</span> sélectionné(s)</strong>
            <button type="submit" class="btn btn-sm btn-danger ms-auto" data-besoin-selection
                    data-confirm="Supprimer ces lignes de l'historique ? Les statistiques en tiendront compte."
                    data-confirm-libelle="Supprimer">
                <i class="bi bi-trash3 me-1"></i>Supprimer la sélection
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-admin" id="tableDl">
                <thead>
                    <tr>
                        <th class="col-check"><input class="form-check-input js-tout-cocher" type="checkbox" aria-label="Tout sélectionner"></th>
                        <th><?= entete_tri_js('Date', 'date', ['desc' => 'Plus récent d\'abord', 'asc' => 'Plus ancien d\'abord']) ?></th>
                        <th><?= entete_tri_js('Timbre', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th><?= entete_tri_js('Utilisateur', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th><?= entete_tri_js('Adresse IP', 'texte', ['asc' => 'Croissant', 'desc' => 'Décroissant']) ?></th>
                        <th><?= entete_tri_js('Format', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$telechargements): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">Aucun téléchargement enregistré.</td></tr>
                <?php endif; ?>
                <?php foreach ($telechargements as $dl): ?>
                    <tr data-ligne>
                        <td><input class="form-check-input js-ligne" type="checkbox" name="ids[]" value="<?= $dl['id_download'] ?>"
                                   aria-label="Sélectionner"></td>
                        <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($dl['date_download'])) ?></td>
                        <td><?= htmlspecialchars($dl['titre']) ?></td>
                        <td>
                            <?php if ($dl['nom_utilisateur']): ?>
                                <?= htmlspecialchars($dl['nom_utilisateur']) ?>
                                <br><small class="text-muted"><?= htmlspecialchars($dl['email']) ?></small>
                            <?php else: ?>
                                <span class="text-muted">Anonyme</span>
                            <?php endif; ?>
                        </td>
                        <td><code><?= htmlspecialchars($dl['adresse_ip'] ?? '—') ?></code></td>
                        <td><?= strtoupper(htmlspecialchars($dl['format_fichier'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
    <?php
    $outilsTable = 'telechargements'; $outilsRetour = 'admin_telechargements'; $outilsNb = $nbLignesTable;
    require __DIR__ . '/partials/outils_table.php';
    ?>
</div>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
