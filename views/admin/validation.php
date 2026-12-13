<?php
// ============================================================
// Validation des données importées (dossier §6.2)
// Un timbre importé n'est publié qu'une fois validé.
// ============================================================
$pageTitle  = 'Validation des imports — Administration';
$titreAdmin = 'Validation des timbres importés';
$actionsTopbar = '<a href="index.php?page=admin_import" class="btn btn-sm btn-outline-secondary">'
               . '<i class="bi bi-arrow-left-right me-1"></i>Nouvel import</a>';
require __DIR__ . '/../layouts/admin_header.php';
$nbConformes = count(array_filter($timbres, fn($t) => !$t['problemes']));
?>

<?php if (!$timbres): ?>
    <div class="admin-carte p-5 text-center text-muted">
        <i class="bi bi-check2-all fs-1 d-block mb-2"></i>
        Aucun timbre en attente de validation.
        <div class="mt-3"><a href="index.php?page=admin_import" class="btn btn-admin btn-sm">Importer des timbres</a></div>
    </div>
<?php else: ?>

<p class="small text-muted">
    <?= count($timbres) ?> timbre(s) en attente, dont <strong><?= $nbConformes ?></strong> conforme(s).
    Les données incomplètes (date de parution, valeur…) doivent être corrigées avant validation :
    cliquez sur <i class="bi bi-pencil"></i> pour compléter puis « Enregistrer et valider ».
</p>

<div class="admin-carte" data-selection>
    <form method="post" action="index.php?page=admin_validation_action">
        <?= csrf_champ() ?>
        <div class="barre-lot">
            <strong><span class="js-nb-selection">0</span> sélectionné(s)</strong>
            <button type="submit" name="action" value="valider" class="btn btn-sm btn-success ms-auto" data-besoin-selection>
                <i class="bi bi-check2 me-1"></i>Valider et publier
            </button>
            <button type="submit" name="action" value="rejeter" class="btn btn-sm btn-outline-danger" data-besoin-selection
                    data-confirm="Rejeter les timbres sélectionnés ? Ils seront supprimés et ne seront plus jamais proposés à l'import."
                    data-confirm-libelle="Rejeter">
                <i class="bi bi-x-lg me-1"></i>Rejeter
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-admin">
                <thead>
                    <tr>
                        <th class="col-check"><input class="form-check-input js-tout-cocher" type="checkbox" aria-label="Tout sélectionner"></th>
                        <th>Img</th>
                                <th><?= entete_tri_js('Titre', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th><?= entete_tri_js('Pays', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th><?= entete_tri_js('Parution', 'date', ['asc' => 'Croissant (plus ancien d\'abord)', 'desc' => 'Décroissant (plus récent d\'abord)']) ?></th>
                        <th><?= entete_tri_js('Valeur', 'nombre', ['asc' => 'Croissant', 'desc' => 'Décroissant']) ?></th>
                        <th><?= entete_tri_js('Source', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th>Contrôle</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($timbres as $t): ?>
                    <tr>
                        <td><input class="form-check-input js-ligne" type="checkbox" name="ids[]" value="<?= $t['id_timbre'] ?>"
                                aria-label="Sélectionner <?= htmlspecialchars($t['titre']) ?>"></td>
                        <td><img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($t['image_url']) ?>" class="miniature" alt=""></td>
                        <td class="fw-semibold"><?= htmlspecialchars($t['titre']) ?></td>
                        <td><?= htmlspecialchars($t['nom_pays']) ?></td>
                        <td><?= date_parution_texte($t) ?: '<span class="text-danger">—</span>' ?></td>                        <td class="text-nowrap"><?= number_format((float) $t['valeur'], 2, ',', ' ') ?> <?= htmlspecialchars($t['devise']) ?></td>
                        <td class="small">
                            <?php if ($t['source_url']): ?>
                            <a href="<?= htmlspecialchars($t['source_url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars(nom_source($t['source'])) ?></a>                            <?php endif; ?>
                            <br><span class="text-muted"><?= htmlspecialchars($t['licence'] ?? '') ?></span>
                        </td>
                        <td>
                            <?php if ($t['problemes']): ?>
                                <span class="statut statut-attente"><i class="bi bi-exclamation-triangle"></i>À compléter</span>
                                <div class="small text-muted mt-1"><?= htmlspecialchars(implode(', ', $t['problemes'])) ?></div>
                            <?php else: ?>
                                <span class="statut statut-ok"><i class="bi bi-check-circle"></i>Conforme</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <a href="index.php?page=admin_timbres_modifier&amp;id=<?= $t['id_timbre'] ?>" class="btn-icone" title="Compléter / modifier">
                                <i class="bi bi-pencil"></i></a>
                            <?php if (!$t['problemes']): ?>
                                <button type="button" class="btn-icone" title="Valider"
                                        data-post-url="index.php?page=admin_validation_action"
                                        data-post-id="<?= $t['id_timbre'] ?>" data-post-action="valider">
                                    <i class="bi bi-check2 text-success"></i></button>
                            <?php endif; ?>
                            <button type="button" class="btn-icone danger" title="Rejeter"
                                    data-post-url="index.php?page=admin_validation_action"
                                    data-post-id="<?= $t['id_timbre'] ?>" data-post-action="rejeter"
                                    data-confirm="Rejeter « <?= htmlspecialchars($t['titre']) ?> » ? Il ne sera plus proposé à l'import."
                                    data-confirm-libelle="Rejeter">
                                <i class="bi bi-x-lg"></i></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
