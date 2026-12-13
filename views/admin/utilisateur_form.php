<?php
// ============================================================
// Panel admin : ajout / modification d'un compte utilisateur
// ============================================================
$estAjout   = $edition === null;
$pageTitle  = ($estAjout ? 'Ajouter' : 'Modifier') . ' un utilisateur — Administration';
$titreAdmin = $estAjout ? 'Ajouter un utilisateur' : 'Modifier l\'utilisateur';
$actionsTopbar = '<a href="index.php?page=admin_utilisateurs" class="btn btn-sm btn-outline-secondary">'
               . '<i class="bi bi-arrow-left me-1"></i>Retour à la liste</a>';
require __DIR__ . '/../layouts/admin_header.php';

$urlAction = $estAjout ? 'index.php?page=admin_utilisateur_ajouter'
                       : 'index.php?page=admin_utilisateur_modifier&id=' . (int) $edition['id_utilisateur'];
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
            <div class="col-md-8">
                <label for="email" class="form-label small fw-semibold">Adresse e-mail *</label>
                <input type="email" id="email" name="email" class="form-control" maxlength="150" required
                       value="<?= htmlspecialchars($valeurs['email'] ?? '') ?>">
                <div class="form-text">Sert d'identifiant de connexion.</div>
            </div>
            <div class="col-md-4 d-flex align-items-center">
                <div class="form-check form-switch mt-md-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="est_actif" name="est_actif" value="1"
                           <?= !empty($valeurs['est_actif']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="est_actif">Compte actif</label>
                </div>
            </div>
            <?php if ($estAjout): ?>
                <div class="col-md-8">
                    <label for="mot_de_passe" class="form-label small fw-semibold">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control"
                           minlength="8" autocomplete="new-password">
                    <div class="form-text">Laissez vide pour générer un mot de passe temporaire, affiché une seule fois
                        après l'enregistrement. L'utilisateur le changera dans « Paramètres du compte ».</div>
                </div>
            <?php else: ?>
                <div class="col-12 small text-muted">
                    <i class="bi bi-key me-1"></i>Pour un nouveau mot de passe, utilisez le bouton
                    « Réinitialiser le mot de passe » de la liste des utilisateurs.
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn btn-admin"><i class="bi bi-floppy me-1"></i><?= $estAjout ? 'Créer le compte' : 'Enregistrer' ?></button>
        <a href="index.php?page=admin_utilisateurs" class="btn btn-outline-secondary">Annuler</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
