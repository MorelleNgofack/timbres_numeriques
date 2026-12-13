<?php
// ============================================================
// Panel admin : ajout de timbres en lot (images ou .zip)
// ============================================================
$pageTitle  = 'Ajouter des timbres en lot — Administration';
$titreAdmin = 'Ajouter des timbres en lot';
$actionsTopbar = '<a href="index.php?page=admin_timbres" class="btn btn-sm btn-outline-secondary">'
               . '<i class="bi bi-arrow-left me-1"></i>Retour à la liste</a>';
require __DIR__ . '/../layouts/admin_header.php';
?>

<?php if ($rapport): ?>
    <?php
    $ajoutes = array_filter($rapport, fn($l) => $l['ok']);
    $publies = array_filter($ajoutes, fn($l) => $l['publie']);
    $refuses = count($rapport) - count($ajoutes);
    ?>
    <div class="admin-carte mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2 p-3 pb-2">
            <h2 class="admin-carte-titre p-0 m-0 me-auto">Résultat de l'envoi</h2>
            <span class="statut statut-ok"><i class="bi bi-check-circle"></i><?= count($ajoutes) ?> ajouté(s)</span>
            <?php if (count($ajoutes) - count($publies) > 0): ?>
                <span class="statut statut-attente"><i class="bi bi-hourglass-split"></i><?= count($ajoutes) - count($publies) ?> en attente</span>
            <?php endif; ?>
            <?php if ($refuses): ?>
                <span class="statut statut-bloque"><i class="bi bi-x-circle"></i><?= $refuses ?> refusé(s)</span>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-admin mb-0">
                <thead><tr><th>Fichier</th><th>Timbre créé</th><th>Résultat</th></tr></thead>
                <tbody>
                <?php foreach ($rapport as $l): ?>
                    <tr>
                        <td class="small"><?= htmlspecialchars($l['fichier']) ?></td>
                        <td class="small">
                            <?php if ($l['ok']): ?>
                                <a href="index.php?page=admin_timbres_modifier&amp;id=<?= (int) $l['id'] ?>"><?= htmlspecialchars($l['titre']) ?></a>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td class="small <?= $l['ok'] ? '' : 'text-danger' ?>"><?= htmlspecialchars($l['message']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($ajoutes) > count($publies)): ?>
            <div class="p-3 pt-2 small">
                <i class="bi bi-info-circle me-1"></i>Les timbres en attente sont invisibles pour les membres :
                complétez-les puis publiez-les dans <a href="index.php?page=admin_validation">Validation</a>.
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<form method="post" action="index.php?page=admin_timbres_lot" enctype="multipart/form-data" style="max-width:820px">
    <?= csrf_champ() ?>
    <div class="admin-carte p-3">
        <div class="mb-3">
            <label for="fichiers" class="form-label small fw-semibold">Images des timbres *</label>
            <input type="file" id="fichiers" name="fichiers[]" class="form-control" multiple required
                   accept="image/jpeg,image/png,image/gif,image/webp,.zip,application/zip">
            <div class="form-text">
                Sélectionnez plusieurs images à la fois (Ctrl + clic), ou un fichier <strong>.zip</strong> qui les contient.
                JPEG, PNG, GIF ou WebP, 5 Mo maximum par image. Le titre de chaque timbre est tiré du nom du fichier
                (« marianne_1982.jpg » devient « Marianne 1982 ») et se corrige ensuite.
                Une image déjà présente dans le catalogue est refusée.
            </div>
        </div>

        <p class="small fw-semibold mb-2">Informations communes à tous les timbres de l'envoi</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="id_pays" class="form-label small">Pays *</label>
                <select id="id_pays" name="id_pays" class="form-select" required>
                    <option value="">— Choisir —</option>
                    <?php foreach ($listePays as $p): ?>
                        <option value="<?= $p['id_pays'] ?>" <?= (int) $valeurs['id_pays'] === (int) $p['id_pays'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['nom_pays']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="date_parution" class="form-label small">Date de parution</label>
                <input type="date" id="date_parution" name="date_parution" class="form-control"
                       value="<?= htmlspecialchars($valeurs['date_parution']) ?>">
                <div class="form-text">Facultative ici, mais obligatoire pour publier.</div>
            </div>
            <div class="col-md-3">
                <label for="valeur" class="form-label small">Valeur</label>
                <input type="text" id="valeur" name="valeur" class="form-control" inputmode="decimal"
                       value="<?= htmlspecialchars($valeurs['valeur']) ?>">
            </div>
            <div class="col-md-3">
                <label for="devise" class="form-label small">Devise</label>
                <input type="text" id="devise" name="devise" class="form-control text-uppercase" maxlength="3"
                       value="<?= htmlspecialchars($valeurs['devise']) ?>">
            </div>
            <div class="col-md-6">
                <label for="description" class="form-label small">Description</label>
                <input type="text" id="description" name="description" class="form-control"
                       value="<?= htmlspecialchars($valeurs['description']) ?>">
            </div>
        </div>

        <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" name="publier" value="1" id="publier"
                   <?= !empty($_POST['publier']) ? 'checked' : '' ?>>
            <label class="form-check-label small" for="publier">
                Publier directement pour les membres les timbres complets (titre, image, date de parution).
                Sinon, ou s'il manque une information, ils restent <strong>en attente</strong> dans l'écran Validation.
            </label>
        </div>
    </div>
    <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn btn-admin"><i class="bi bi-cloud-arrow-up me-1"></i>Envoyer les images</button>
        <a href="index.php?page=admin_timbres" class="btn btn-outline-secondary">Annuler</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
