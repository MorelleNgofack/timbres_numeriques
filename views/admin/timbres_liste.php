<?php
// ============================================================
// Maquette 7.8 — Panel admin : gestion des timbres
// ============================================================
$pageTitle  = 'Gestion des timbres — Administration';
$titreAdmin = 'Gestion des timbres';
$actionsTopbar = '<a href="index.php?page=telecharger_catalogue" class="btn btn-sm btn-outline-secondary"'
               . ' title="Toutes les images publiées dans un .zip, rangées par pays">'
               . '<i class="bi bi-file-earmark-zip me-1"></i>Télécharger le catalogue</a>'
               . '<a href="index.php?page=admin_import" class="btn btn-sm btn-outline-secondary">'
               . '<i class="bi bi-arrow-left-right me-1"></i>Importer</a>'
               . '<a href="index.php?page=admin_timbres_lot" class="btn btn-sm btn-outline-secondary">'
               . '<i class="bi bi-images me-1"></i>Ajouter en lot</a>'
               . '<a href="index.php?page=admin_timbres_ajouter" class="btn btn-sm btn-admin">'
               . '<i class="bi bi-plus-lg me-1"></i>Ajouter un timbre</a>';
require __DIR__ . '/../layouts/admin_header.php';

$statuts = [
    'VALIDE'     => ['statut-ok',      'bi-check-circle',  'Validé'],
    'EN_ATTENTE' => ['statut-attente', 'bi-hourglass-split', 'En attente'],
    'REJETE'     => ['statut-bloque',  'bi-x-circle',      'Rejeté'],
];
$filtresActifs = $filtres['q'] !== '' || $filtres['pays'] || $filtres['dispo'] !== '' || $filtres['statut'] !== '';
?>

<?php if ($nbAttente > 0): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2 py-2">
        <i class="bi bi-hourglass-split"></i>
        <span><?= $nbAttente ?> timbre(s) importé(s) attendent une validation avant d'être publiés.</span>
        <a href="index.php?page=admin_validation" class="ms-auto btn btn-sm btn-warning">Valider</a>
    </div>
<?php endif; ?>

<!-- Recherche + filtres (maquette : Rechercher / Pays / Disponible) -->
<form method="get" action="index.php" class="admin-filtres">
    <input type="hidden" name="page" value="admin_timbres">
    <div class="recherche">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" class="form-control" placeholder="Rechercher un timbre…"
               value="<?= htmlspecialchars($filtres['q']) ?>" aria-label="Rechercher un timbre">
    </div>
    <select name="pays" class="form-select" aria-label="Pays" onchange="this.form.submit()">
        <option value="">Pays : tous</option>
        <?php foreach ($listePays as $p): ?>
            <option value="<?= $p['id_pays'] ?>" <?= $filtres['pays'] === (int) $p['id_pays'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($p['nom_pays']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="dispo" class="form-select" aria-label="Disponible" onchange="this.form.submit()">
        <option value="">Disponible : tous</option>
        <option value="1" <?= $filtres['dispo'] === '1' ? 'selected' : '' ?>>Disponible</option>
        <option value="0" <?= $filtres['dispo'] === '0' ? 'selected' : '' ?>>Non disponible</option>
    </select>
    <select name="statut" class="form-select" aria-label="Statut" onchange="this.form.submit()">
        <option value="">Statut : tous</option>
        <?php foreach ($statuts as $cle => $s): ?>
            <option value="<?= $cle ?>" <?= $filtres['statut'] === $cle ? 'selected' : '' ?>><?= $s[2] ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($tri): ?>
        <!-- Le classement choisi est gardé quand on change de filtre -->
        <input type="hidden" name="tri" value="<?= $tri ?>">
        <input type="hidden" name="ordre" value="<?= $ordre ?>">
    <?php endif; ?>
    <?php if ($filtresActifs || $tri): ?>
        <a href="index.php?page=admin_timbres" class="btn btn-link text-secondary">Réinitialiser</a>
    <?php endif; ?>
</form>

<div class="admin-carte" data-selection>
    <form method="post" action="index.php?page=admin_timbres_supprimer" id="formLotTimbres">
        <?= csrf_champ() ?>
        <div class="barre-lot">
            <strong><span class="js-nb-selection">0</span> sélectionné(s)</strong>
            <div class="form-check ms-2 mb-0">
                <input class="form-check-input" type="checkbox" name="exclure" value="1" id="exclureLot" checked>
                <label class="form-check-label small" for="exclureLot">Ne plus réimporter</label>
            </div>
            <button type="submit" class="btn btn-sm btn-danger ms-auto" data-besoin-selection
                    data-confirm="Supprimer les timbres sélectionnés ? Leur historique de téléchargements sera aussi supprimé."
                    data-confirm-libelle="Supprimer">
                <i class="bi bi-trash3 me-1"></i>Supprimer la sélection
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-admin">
                <thead>
                    <tr>
                        <th class="col-check">
                            <input class="form-check-input js-tout-cocher" type="checkbox" aria-label="Tout sélectionner">
                        </th>
                        <th>Img</th>
                        <!-- Flèche à côté de chaque titre : choix du classement -->
                        <th><?= entete_tri('admin_timbres', 'titre', 'Titre', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th><?= entete_tri('admin_timbres', 'pays', 'Pays', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th><?= entete_tri('admin_timbres', 'date', 'Date parution', ['asc' => 'Croissant (plus ancien d\'abord)', 'desc' => 'Décroissant (plus récent d\'abord)']) ?></th>
                        <th><?= entete_tri('admin_timbres', 'valeur', 'Valeur', ['asc' => 'Croissant', 'desc' => 'Décroissant']) ?></th>
                        <th><?= entete_tri('admin_timbres', 'dispo', 'Disponible', ['desc' => 'Disponibles d\'abord', 'asc' => 'Non disponibles d\'abord']) ?></th>
                        <th><?= entete_tri('admin_timbres', 'statut', 'Statut', ['asc' => 'En attente d\'abord', 'desc' => 'Rejetés d\'abord']) ?></th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$timbres): ?>
                    <tr><td colspan="9" class="text-center text-muted py-5">
                        <?= $filtresActifs ? 'Aucun timbre ne correspond à ces filtres.' : 'Aucun timbre enregistré.' ?>
                    </td></tr>
                <?php endif; ?>
                <?php foreach ($timbres as $t): $s = $statuts[$t['statut']] ?? $statuts['VALIDE']; ?>
                    <tr>
                        <td><input class="form-check-input js-ligne" type="checkbox" name="ids[]"
                                value="<?= $t['id_timbre'] ?>" aria-label="Sélectionner <?= htmlspecialchars($t['titre']) ?>"></td>
                        <td>
                            <?php if ($t['image_url']): ?>
                                <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($t['image_url']) ?>" class="miniature" alt="" loading="lazy">
                            <?php else: ?>
                                <span class="miniature d-inline-block"></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="fw-semibold"><?= htmlspecialchars(mb_strimwidth($t['titre'], 0, 48, '…')) ?></span>
                            <?php if (!empty($t['source']) && $t['source'] !== 'manuel'): ?>
                                <br><small class="text-muted"><i class="bi bi-cloud-download me-1"></i><?= htmlspecialchars(nom_source($t['source'])) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($t['nom_pays']) ?></td>
                        <td><?= date_parution_texte($t) ?: '<span class="text-muted">—</span>' ?></td>                        <td class="text-nowrap"><?= number_format((float) $t['valeur'], 2, ',', ' ') ?> <?= htmlspecialchars($t['devise']) ?></td>
                        <td>
                            <?php if ($t['est_disponible']): ?>
                                <i class="bi bi-check-lg text-success" aria-hidden="true"></i><span class="visually-hidden">Oui</span>
                            <?php else: ?>
                                <i class="bi bi-x-lg text-danger" aria-hidden="true"></i><span class="visually-hidden">Non</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="statut <?= $s[0] ?>"><i class="bi <?= $s[1] ?>"></i><?= $s[2] ?></span></td>
                        <td class="actions">
                            <a href="index.php?page=timbre&amp;id=<?= $t['id_timbre'] ?>" class="btn-icone" title="Voir sur le site" target="_blank">
                                <i class="bi bi-eye"></i></a>
                            <a href="index.php?page=admin_timbres_modifier&amp;id=<?= $t['id_timbre'] ?>" class="btn-icone" title="Modifier">
                                <i class="bi bi-pencil"></i></a>
                            <button type="button" class="btn-icone danger" title="Supprimer"
                                    data-post-url="index.php?page=admin_timbres_supprimer"
                                    data-post-id="<?= $t['id_timbre'] ?>" data-post-exclure="1"
                                    data-confirm="Supprimer « <?= htmlspecialchars($t['titre']) ?> » ? Son historique de téléchargements (<?= (int) $t['nb_dl'] ?>) sera aussi supprimé."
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
    $outilsTable = 'timbres'; $outilsRetour = 'admin_timbres'; $outilsNb = $nbLignesTable;
    require __DIR__ . '/partials/outils_table.php';
    ?>
</div>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-2">
    <small class="text-muted"><?= $total ?> timbre<?= $total > 1 ? 's' : '' ?><?= $filtresActifs ? ' (filtrés)' : '' ?></small>
    <?php $pagePagination = 'admin_timbres'; require __DIR__ . '/partials/pagination.php'; ?>
    <span></span>
</div>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
