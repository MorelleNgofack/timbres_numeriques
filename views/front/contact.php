<?php
// ============================================================
// Contact (lien du pied de page, maquette 7.1)
// ============================================================
require __DIR__ . '/../layouts/header.php';
?>

<div class="conteneur page-texte">
    <h1>Contact</h1>
    <p>Une question sur un timbre, un problème de compte ou une suggestion ? Écrivez à l'administrateur du site :</p>
    <p class="fs-5"><i class="bi bi-envelope me-2"></i>
        <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>"><?= htmlspecialchars(CONTACT_EMAIL) ?></a></p>
    <h2 class="h5 fw-bold mt-4">Mot de passe oublié</h2>
    <p>Envoyez votre demande depuis l'adresse e-mail de votre compte : l'administrateur vous communiquera un mot
       de passe temporaire, à changer ensuite dans <em>Paramètres du compte</em>.</p>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
