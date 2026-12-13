<?php
// ============================================================
// Maquette 7.7 — Espace utilisateur : Paramètres du compte
// ============================================================
$pageTitle = 'Paramètres du compte — ' . APP_NAME;
require __DIR__ . '/../layouts/header.php';
$formulaire = $_POST['formulaire'] ?? '';
// Saisie conservée en cas d'erreur sur le formulaire « informations »
$val = fn(string $c) => htmlspecialchars($erreur && $formulaire === 'informations' ? ($_POST[$c] ?? '') : $utilisateur[$c]);
?>

<div class="espace">
    <?php require __DIR__ . '/partials/espace_menu.php'; ?>

    <section class="espace-contenu" style="max-width:760px">
        <h1>Paramètres du compte</h1>

        <?php if ($succes): ?>
            <div class="alert alert-success py-2" role="status"><?= htmlspecialchars($succes) ?></div>
        <?php endif; ?>
        <?php if ($erreur): ?>
            <div class="alert alert-danger py-2" role="alert"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <h2 class="mt-0">Informations personnelles</h2>
        <form method="post" action="index.php?page=parametres" enctype="multipart/form-data" class="carte-profil">
            <?= csrf_champ() ?>
            <input type="hidden" name="formulaire" value="informations">
            <div class="row g-3">
                <div class="col-sm-6">
                    <label for="nom" class="form-label">Nom</label>
                    <input type="text" id="nom" name="nom" class="form-control" value="<?= $val('nom') ?>" maxlength="100" required>
                </div>
                <div class="col-sm-6">
                    <label for="prenom" class="form-label">Prénom</label>
                    <input type="text" id="prenom" name="prenom" class="form-control" value="<?= $val('prenom') ?>" maxlength="100" required>
                </div>
                <div class="col-12">
                    <label for="email" class="form-label">Adresse email</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?= $val('email') ?>" maxlength="150" required>
                </div>
                <div class="col-12">
                    <label for="photo" class="form-label">Photo de profil <span class="text-muted">(JPEG/PNG, 5 Mo max)</span></label>
                    <input type="file" id="photo" name="photo" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                </div>
            </div>
            <button type="submit" class="btn btn-sombre mt-3">Enregistrer</button>
        </form>

        <h2>Mot de passe</h2>
        <form method="post" action="index.php?page=parametres" class="carte-profil">
            <?= csrf_champ() ?>
            <input type="hidden" name="formulaire" value="mot_de_passe">
            <div class="row g-3">
                <div class="col-12">
                    <label for="actuel" class="form-label">Mot de passe actuel</label>
                    <input type="password" id="actuel" name="mot_de_passe_actuel" class="form-control" required autocomplete="current-password">
                </div>
                <div class="col-sm-6">
                    <label for="nouveau" class="form-label">Nouveau mot de passe</label>
                    <input type="password" id="nouveau" name="nouveau_mot_de_passe" class="form-control" minlength="8" required autocomplete="new-password">
                    <div class="form-text">8 caractères minimum.</div>
                </div>
                <div class="col-sm-6">
                    <label for="confirmation" class="form-label">Confirmer</label>
                    <input type="password" id="confirmation" name="confirmation" class="form-control" minlength="8" required autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="btn btn-sombre mt-3">Changer le mot de passe</button>
        </form>
    </section>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
