<?php
// ============================================================
// Maquette 7.4 — Page de connexion
// ============================================================
$pageTitle    = 'Connexion — ' . APP_NAME;
$enteteSimple = true;
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-auth">
    <div class="carte-auth">
        <h1>Connexion</h1>
        <p class="sous-titre">Accédez à votre espace collectionneur</p>

        <?php if ($succes): ?>
            <div class="alert alert-success py-2 small" role="status"><?= htmlspecialchars($succes) ?></div>
        <?php endif; ?>
        <?php if ($erreur): ?>
            <div class="alert alert-danger py-2 small" role="alert"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <form method="post" action="index.php?page=connexion">
            <div class="mb-3">
                <label for="email" class="form-label">Adresse email</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="nom@exemple.com"
                       value="<?= htmlspecialchars($email) ?>" required autocomplete="email" autofocus>
            </div>
            <div class="mb-3">
                <label for="mot_de_passe" class="form-label">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control"
                       placeholder="••••••••" required autocomplete="current-password">
            </div>
            <div class="d-flex justify-content-between align-items-center mb-4 small">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="souvenir" value="1" id="souvenir">
                    <label class="form-check-label" for="souvenir">Se souvenir de moi</label>
                </div>
                <a href="index.php?page=mot_de_passe_oublie">Mot de passe oublié ?</a>
            </div>
            <button type="submit" class="btn btn-sombre w-100 py-2">Se connecter</button>
        </form>

        <div class="bas">
            Pas encore de compte ?<br>
            <a href="index.php?page=inscription">Créer un compte</a>
        </div>
    </div>
    <p class="text-center small mt-3"><a href="index.php?page=accueil" class="text-secondary">← Retour au site</a></p>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
