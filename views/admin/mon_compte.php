<?php
// ============================================================
// Panel admin : compte de l'administrateur connecté
// ============================================================
$pageTitle  = 'Mon compte — Administration';
$titreAdmin = 'Mon compte';
require __DIR__ . '/../layouts/admin_header.php';

$identite = ($_POST['formulaire'] ?? '') === 'identite' ? $_POST : $moi;
?>

<div class="row g-3" style="max-width:980px">
    <div class="col-lg-6">
        <form method="post" action="index.php?page=admin_mon_compte" class="admin-carte p-3 h-100">
            <?= csrf_champ() ?>
            <input type="hidden" name="formulaire" value="identite">
            <h2 class="admin-carte-titre p-0 mb-3">Mes informations</h2>
            <div class="row g-3">
                <div class="col-sm-6">
                    <label for="nom" class="form-label small fw-semibold">Nom</label>
                    <input type="text" id="nom" name="nom" class="form-control" maxlength="100" required
                        value="<?= htmlspecialchars($identite['nom'] ?? '') ?>">
                </div>
                <div class="col-sm-6">
                    <label for="prenom" class="form-label small fw-semibold">Prénom</label>
                    <input type="text" id="prenom" name="prenom" class="form-control" maxlength="100" required
                        value="<?= htmlspecialchars($identite['prenom'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label for="email" class="form-label small fw-semibold">Adresse e-mail (identifiant)</label>
                    <input type="email" id="email" name="email" class="form-control" maxlength="150" required
                        value="<?= htmlspecialchars($identite['email'] ?? '') ?>">
                </div>
                <div class="col-12 small text-muted">
                    Niveau : <strong><?= (int) $moi['niveau_acces'] === 2 ? 'Super administrateur' : 'Administrateur' ?></strong>
                </div>
            </div>
            <button type="submit" class="btn btn-admin mt-3"><i class="bi bi-floppy me-1"></i>Enregistrer</button>
        </form>
    </div>

    <div class="col-lg-6">
        <form method="post" action="index.php?page=admin_mon_compte" class="admin-carte p-3 h-100">
            <?= csrf_champ() ?>
            <input type="hidden" name="formulaire" value="mot_de_passe">
            <h2 class="admin-carte-titre p-0 mb-3">Changer mon mot de passe</h2>
            <div class="mb-3">
                <label for="ancien" class="form-label small fw-semibold">Mot de passe actuel</label>
                <input type="password" id="ancien" name="ancien" class="form-control" required autocomplete="current-password">
            </div>
            <div class="mb-3">
                <label for="nouveau" class="form-label small fw-semibold">Nouveau mot de passe</label>
                <input type="password" id="nouveau" name="nouveau" class="form-control" minlength="8" required autocomplete="new-password">
                <div class="form-text">8 caractères minimum.</div>
            </div>
            <div class="mb-3">
                <label for="confirmation" class="form-label small fw-semibold">Confirmer le nouveau mot de passe</label>
                <input type="password" id="confirmation" name="confirmation" class="form-control" minlength="8" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-admin"><i class="bi bi-key me-1"></i>Changer le mot de passe</button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
