<?php
// ============================================================
// Mot de passe oublié (lien de la maquette 7.4)
// ============================================================
$pageTitle    = 'Mot de passe oublié — ' . APP_NAME;
$enteteSimple = true;
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-auth">
    <div class="carte-auth">
        <h1>Mot de passe oublié</h1>
        <p class="sous-titre">Récupérez l'accès à votre espace collectionneur</p>

        <ol class="small ps-3 mb-4">
            <li class="mb-2">Écrivez à l'administrateur du site à l'adresse
                <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>"><?= htmlspecialchars(CONTACT_EMAIL) ?></a>
                depuis l'adresse e-mail de votre compte.</li>
            <li class="mb-2">Il vous communiquera un mot de passe temporaire.</li>
            <li>Connectez-vous avec ce mot de passe puis changez-le dans
                <strong>Paramètres du compte</strong>.</li>
        </ol>

        <a href="index.php?page=connexion" class="btn btn-sombre w-100 py-2">Retour à la connexion</a>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
