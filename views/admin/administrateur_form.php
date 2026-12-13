<?php
// ============================================================
// Panel admin : ajout / modification d'un administrateur
// ============================================================
$estAjout   = $edition === null;
$pageTitle  = ($estAjout ? 'Ajouter' : 'Modifier') . ' un administrateur — Administration';
$titreAdmin = $estAjout ? 'Ajouter un administrateur' : 'Modifier l\'administrateur';
$actionsTopbar = '<a href="index.php?page=admin_administrateurs" class="btn btn-sm btn-outline-secondary">'
               . '<i class="bi bi-arrow-left me-1"></i>Retour à la liste</a>';
require __DIR__ . '/../layouts/admin_header.php';

$urlAction = $estAjout ? 'index.php?page=admin_administrateur_ajouter'
                       : 'index.php?page=admin_administrateur_modifier&id=' . (int) $edition['id_admin'];
$niveau = (int) ($valeurs['niveau_acces'] ?? 1);
?>

<form method="post" action="<?= htmlspecialchars($urlAction) ?>" style="max-width:720px">
    <?= csrf_champ() ?>
    <div class="admin-carte p-3">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="nom" class="form-label small fw-semibold">Nom *</label>
                <input type="text" id="nom" name="nom" class="form-control" maxlength="100" required
                       value="<?= htmlspecialchars($valeurs['nom'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label for="prenom" class="form-label small fw-semibold">Prénom *</label>
                <input type="text" id="prenom" name="prenom" class="form-control" maxlength="100" required
                       value="<?= htmlspecialchars($valeurs['prenom'] ?? '') ?>">
            </div>
            <div class="col-md-7">
                <label for="email" class="form-label small fw-semibold">Adresse e-mail *</label>
                <input type="email" id="email" name="email" class="form-control" maxlength="150" required
                       value="<?= htmlspecialchars($valeurs['email'] ?? '') ?>">
            </div>
            <div class="col-md-5">
                <label for="niveau_acces" class="form-label small fw-semibold">Niveau d'accès *</label>
                <select id="niveau_acces" name="niveau_acces" class="form-select">
                    <option value="1" <?= $niveau === 1 ? 'selected' : '' ?>>Administrateur</option>
                    <option value="2" <?= $niveau === 2 ? 'selected' : '' ?>>Super administrateur</option>
                </select>
            </div>
            <?php if ($estAjout): ?>
                <div class="col-md-7">
                    <label for="mot_de_passe" class="form-label small fw-semibold">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control"
                           minlength="8" autocomplete="new-password">
                    <div class="form-text">Laissez vide pour générer un mot de passe temporaire, affiché une seule fois.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn btn-admin"><i class="bi bi-floppy me-1"></i><?= $estAjout ? 'Créer le compte' : 'Enregistrer' ?></button>
        <a href="index.php?page=admin_administrateurs" class="btn btn-outline-secondary">Annuler</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
