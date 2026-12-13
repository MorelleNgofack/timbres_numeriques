<?php
// ============================================================
// Maquette 7.5 — Page d'inscription
// ============================================================
$pageTitle    = 'Créer un compte — ' . APP_NAME;
$enteteSimple = true;
require __DIR__ . '/../layouts/header.php';
$v = fn(string $c) => htmlspecialchars($_POST[$c] ?? '');
?>

<div class="page-auth">
    <div class="carte-auth large">
        <h1>Créer un compte</h1>
        <p class="sous-titre">Rejoignez la communauté de collectionneurs</p>

        <?php if ($erreur): ?>
            <div class="alert alert-danger py-2 small" role="alert"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <form method="post" action="index.php?page=inscription">
            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label for="nom" class="form-label">Nom</label>
                    <input type="text" id="nom" name="nom" class="form-control" value="<?= $v('nom') ?>"
                           maxlength="100" required autocomplete="family-name">
                </div>
                <div class="col-sm-6">
                    <label for="prenom" class="form-label">Prénom</label>
                    <input type="text" id="prenom" name="prenom" class="form-control" value="<?= $v('prenom') ?>"
                           maxlength="100" required autocomplete="given-name">
                </div>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Adresse email</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="nom@exemple.com"
                       value="<?= $v('email') ?>" maxlength="150" required autocomplete="email">
            </div>
            <div class="mb-3">
                <label for="mdp" class="form-label">Mot de passe</label>
                <input type="password" id="mdp" name="mot_de_passe" class="form-control" placeholder="••••••••"
                       minlength="8" required autocomplete="new-password" aria-describedby="aideMdp">
                <div id="aideMdp" class="form-text">8 caractères minimum.</div>
            </div>
            <div class="mb-3">
                <label for="mdp2" class="form-label">Confirmer le mot de passe</label>
                <input type="password" id="mdp2" name="mot_de_passe_confirm" class="form-control" placeholder="••••••••"
                       minlength="8" required autocomplete="new-password">
            </div>
            <div class="form-check mb-4 small">
                <input class="form-check-input" type="checkbox" name="conditions" value="1" id="conditions" required
                       <?= !empty($_POST['conditions']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="conditions">
                    J'accepte les conditions d'utilisation et la politique de confidentialité
                </label>
            </div>
            <button type="submit" class="btn btn-sombre w-100 py-2">Créer mon compte</button>
        </form>

        <div class="bas">
            Déjà un compte ?<br>
            <a href="index.php?page=connexion">Se connecter</a>
        </div>
    </div>
    <p class="text-center small mt-3"><a href="index.php?page=accueil" class="text-secondary">← Retour au site</a></p>
</div>

<script>
// Signale tout de suite si les deux mots de passe diffèrent
document.getElementById('mdp2').addEventListener('input', function () {
    this.setCustomValidity(this.value === document.getElementById('mdp').value ? '' : 'Les mots de passe ne correspondent pas.');
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
