<?php
// ============================================================
// Panel admin : ajout / modification d'un pays
// ============================================================
$estAjout   = $action === 'ajouter';
$pageTitle  = ($estAjout ? 'Ajouter' : 'Modifier') . ' un pays — Administration';
$titreAdmin = $estAjout ? 'Ajouter un pays' : 'Modifier le pays';
$actionsTopbar = '<a href="index.php?page=admin_pays" class="btn btn-sm btn-outline-secondary">'
               . '<i class="bi bi-arrow-left me-1"></i>Retour à la liste</a>';
require __DIR__ . '/../layouts/admin_header.php';

// Valeurs pré-remplies (saisie en erreur prioritaire, sinon valeurs en base)
$source = $_POST ?: ($paysEdition ?? []);
$val = [
    'nom_pays'  => htmlspecialchars($source['nom_pays']  ?? ''),
    'code_pays' => htmlspecialchars($source['code_pays'] ?? ''),
    'continent' => $source['continent'] ?? '',
];
$urlAction = 'index.php?page=admin_pays_' . $action . ($estAjout ? '' : '&id=' . (int) $paysEdition['id_pays']);
?>

<?php if ($erreur): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<form method="post" action="<?= htmlspecialchars($urlAction) ?>" enctype="multipart/form-data" style="max-width:720px">
    <?= csrf_champ() ?>
    <div class="admin-carte p-3">
        <div class="row g-3">
            <div class="col-md-8">
                <label for="nom_pays" class="form-label small fw-semibold">Nom du pays *</label>
                <input type="text" id="nom_pays" name="nom_pays" class="form-control" value="<?= $val['nom_pays'] ?>"
                       maxlength="100" required placeholder="ex : Belgique">
            </div>
            <div class="col-md-4">
                <label for="code_pays" class="form-label small fw-semibold">Code ISO *</label>
                <input type="text" id="code_pays" name="code_pays" class="form-control text-uppercase" value="<?= $val['code_pays'] ?>"
                       minlength="2" maxlength="3" pattern="[A-Za-z]{2,3}" required placeholder="BE ou BEL">
                <div class="form-text">2 ou 3 lettres, unique.</div>
            </div>
            <div class="col-md-6">
                <label for="continent" class="form-label small fw-semibold">Continent *</label>
                <select id="continent" name="continent" class="form-select" required>
                    <option value="">— Choisir —</option>
                    <?php foreach (PaysController::CONTINENTS as $c): ?>
                        <option <?= $val['continent'] === $c ? 'selected' : '' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="drapeau" class="form-label small fw-semibold">Drapeau <span class="text-muted fw-normal">(image, 5 Mo max)</span></label>
                <input type="file" id="drapeau" name="drapeau" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                <?php if (!empty($paysEdition['drapeau_url']) && is_file(ROOT_PATH . '/assets/' . $paysEdition['drapeau_url'])): ?>
                    <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($paysEdition['drapeau_url']) ?>" alt="Drapeau actuel"
                         class="mt-2 rounded border" style="height:40px">
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn btn-admin"><i class="bi bi-floppy me-1"></i><?= $estAjout ? 'Ajouter le pays' : 'Enregistrer' ?></button>
        <a href="index.php?page=admin_pays" class="btn btn-outline-secondary">Annuler</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
