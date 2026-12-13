<?php
// ============================================================
// Panel admin : ajout / modification d'un timbre
// ============================================================
$estAjout   = $action === 'ajouter';
$pageTitle  = ($estAjout ? 'Ajouter' : 'Modifier') . ' un timbre — Administration';
$titreAdmin = $estAjout ? 'Ajouter un timbre' : 'Modifier le timbre';
$actionsTopbar = '<a href="index.php?page=admin_timbres" class="btn btn-sm btn-outline-secondary">'
               . '<i class="bi bi-arrow-left me-1"></i>Retour à la liste</a>';
require __DIR__ . '/../layouts/admin_header.php';

$source = $timbreEdition ?? $_POST;
$val = [
    'titre'          => htmlspecialchars($source['titre']         ?? ''),
    'date_parution'  => htmlspecialchars($source['date_parution'] ?? ''),
    'precision_date' => ($source['precision_date'] ?? 'JOUR') === 'ANNEE' ? 'ANNEE' : 'JOUR',
    // Année seule : saisie de nouveau (formulaire refusé) ou tirée de la date enregistrée
    'annee'          => htmlspecialchars($_POST['annee_parution'] ?? substr($source['date_parution'] ?? '', 0, 4)),
    'description'    => htmlspecialchars($source['description']   ?? ''),
    'valeur'         => htmlspecialchars((string) ($source['valeur'] ?? '0')),
    'devise'         => $source['devise'] ?? 'EUR',
    'id_pays'        => (int) ($source['id_pays'] ?? 0),
    'est_disponible' => $timbreEdition ? (bool) $timbreEdition['est_disponible'] : ($_POST ? isset($_POST['est_disponible']) : true),
];
$enAttente = ($timbreEdition['statut'] ?? '') === 'EN_ATTENTE';
$devises = ['EUR', 'USD', 'GBP', 'JPY', 'MAD', 'BRL', 'AUD', 'CAD', 'CHF', 'CNY'];
if (!in_array($val['devise'], $devises, true)) {
    $devises[] = $val['devise'];
}
$urlAction = 'index.php?page=admin_timbres_' . $action . ($estAjout ? '' : '&id=' . (int) $timbreEdition['id_timbre']);
?>

<?php if ($erreur): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<?php if ($enAttente): ?>
    <div class="alert alert-warning py-2">
        <i class="bi bi-hourglass-split me-1"></i>Timbre importé <strong>en attente de validation</strong> :
        complétez les informations puis cliquez sur « Enregistrer et valider » pour le publier.
    </div>
<?php endif; ?>

<form method="post" action="<?= htmlspecialchars($urlAction) ?>" enctype="multipart/form-data">
    <?= csrf_champ() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="admin-carte p-3">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="titre" class="form-label small fw-semibold">Titre *</label>
                        <input type="text" id="titre" name="titre" class="form-control" value="<?= $val['titre'] ?>"
                               maxlength="200" required placeholder="ex : Marianne 1982">
                    </div>
                    <div class="col-md-6">
                        <label for="id_pays" class="form-label small fw-semibold">Pays *</label>
                        <select id="id_pays" name="id_pays" class="form-select" required>
                            <option value="">— Sélectionner un pays —</option>
                            <?php foreach ($listePays as $p): ?>
                                <option value="<?= $p['id_pays'] ?>" <?= $val['id_pays'] === (int) $p['id_pays'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['nom_pays']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="date_parution" class="form-label small fw-semibold">Date de parution</label>
                        <?php $anneeSeule = $val['precision_date'] === 'ANNEE'; ?>
                        <div class="input-group">
                            <select name="precision_date" id="precision_date" class="form-select" style="max-width: 9.5rem"
                                    aria-label="Précision de la date">
                                <option value="JOUR" <?= $anneeSeule ? '' : 'selected' ?>>Date exacte</option>
                                <option value="ANNEE" <?= $anneeSeule ? 'selected' : '' ?>>Année seule</option>
                            </select>
                            <input type="date" id="date_parution" name="date_parution" class="form-control"
                                value="<?= $val['date_parution'] ?>" <?= $anneeSeule ? 'hidden' : '' ?>>
                            <input type="number" id="annee_parution" name="annee_parution" class="form-control"
                                min="1840" max="<?= date('Y') ?>" placeholder="AAAA" aria-label="Année de parution"
                                value="<?= $val['annee'] ?>" <?= $anneeSeule ? '' : 'hidden' ?>>
                        </div>
                        <?php if ($enAttente && empty($source['date_parution'])): ?>
                            <div class="form-text text-warning-emphasis">Date inconnue de la source : indiquez au moins l'année (obligatoire pour valider).</div>
                        <?php elseif ($enAttente && $anneeSeule): ?>
                            <div class="form-text text-warning-emphasis">Seule l'année est connue : indiquez la date exacte si vous la trouvez.</div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label for="valeur" class="form-label small fw-semibold">Valeur faciale</label>
                        <input type="number" id="valeur" name="valeur" class="form-control" value="<?= $val['valeur'] ?>" min="0" step="0.01">
                    </div>
                    <div class="col-md-6">
                        <label for="devise" class="form-label small fw-semibold">Devise</label>
                        <select id="devise" name="devise" class="form-select">
                            <?php foreach ($devises as $d): ?>
                                <option <?= $val['devise'] === $d ? 'selected' : '' ?>><?= htmlspecialchars($d) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label small fw-semibold">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="4"
                                  placeholder="Histoire ou sujet du timbre…"><?= $val['description'] ?></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="est_disponible" name="est_disponible"
                                   <?= $val['est_disponible'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="est_disponible">Disponible au téléchargement</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="admin-carte p-3 mb-3">
                <label for="image" class="form-label small fw-semibold">
                    Image du timbre <?= $estAjout ? '*' : '' ?> <span class="text-muted fw-normal">(JPEG/PNG/GIF/WebP, 5 Mo max)</span>
                </label>
                <div id="previewImage" class="mb-2">
                    <?php if (!empty($timbreEdition['image_url'])): ?>
                        <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($timbreEdition['image_url']) ?>" alt="Image actuelle"
                             class="img-fluid rounded border" style="max-height:220px">
                    <?php endif; ?>
                </div>
                <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp"
                       <?= $estAjout ? 'required' : '' ?>>
                <div class="form-text">Une image déjà présente en base est refusée (contrôle des doublons).</div>
            </div>

            <?php if (!empty($timbreEdition['source']) && $timbreEdition['source'] !== 'manuel'): ?>
                <div class="admin-carte p-3 mb-3 small">
                    <div class="fw-semibold mb-1"><i class="bi bi-cloud-download me-1"></i>Provenance</div>
                    <div>Source : <a href="<?= htmlspecialchars($timbreEdition['source_url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars(nom_source($timbreEdition['source'])) ?></a></div>                    <div>Référence : <code><?= htmlspecialchars($timbreEdition['ref_externe']) ?></code></div>
                    <div>Licence : <?= htmlspecialchars($timbreEdition['licence'] ?: '—') ?></div>
                    <div>Auteur : <?= htmlspecialchars($timbreEdition['auteur'] ?: '—') ?></div>
                    <div>Importé le : <?= $timbreEdition['date_import'] ? date('d/m/Y H:i', strtotime($timbreEdition['date_import'])) : '—' ?></div>
                </div>
            <?php endif; ?>

            <div class="d-grid gap-2">
                <?php if ($enAttente): ?>
                    <button type="submit" name="valider" value="1" class="btn btn-success">
                        <i class="bi bi-check2 me-1"></i>Enregistrer et valider</button>
                <?php endif; ?>
                <button type="submit" class="btn btn-admin">
                    <i class="bi bi-floppy me-1"></i><?= $estAjout ? 'Ajouter le timbre' : 'Enregistrer' ?></button>
                <a href="index.php?page=<?= $enAttente ? 'admin_validation' : 'admin_timbres' ?>" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </div>
    </div>
</form>

<?php
$scriptsPage = '<script>
// Date exacte ou année seule : un seul des deux champs est affiché
var precision = document.getElementById("precision_date");
precision.addEventListener("change", function () {
    var anneeSeule = precision.value === "ANNEE";
    document.getElementById("date_parution").hidden = anneeSeule;
    document.getElementById("annee_parution").hidden = !anneeSeule;
});
document.getElementById("image").addEventListener("change", function () {
    var zone = document.getElementById("previewImage");
    if (!this.files[0]) return;
    var lecteur = new FileReader();
    lecteur.onload = function (e) {
        zone.innerHTML = "";
        var img = document.createElement("img");
        img.src = e.target.result; img.alt = "Aperçu"; img.className = "img-fluid rounded border";
        img.style.maxHeight = "220px";
        zone.appendChild(img);
    };
    lecteur.readAsDataURL(this.files[0]);
});
</script>';
require __DIR__ . '/../layouts/admin_footer.php';
?>
