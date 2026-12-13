<?php
// ============================================================
// Maquette 7.22 / dossier §2.4 — Application mobile (QR code)
// Variable : $ongletEspace
// ============================================================
$pageTitle = 'Application mobile — ' . APP_NAME;
require __DIR__ . '/../layouts/header.php';
?>

<div class="espace">
    <?php require __DIR__ . '/partials/espace_menu.php'; ?>

    <section class="espace-contenu" style="max-width:760px">
        <h1>Application mobile</h1>

        <div class="row g-4 align-items-start">
            <div class="col-md-5">
                <div class="carte-profil text-center">
                    <!-- Emplacement réservé : le vrai QR code et le lien .apk arriveront avec l'application -->
                    <div class="d-flex flex-column align-items-center justify-content-center mx-auto mb-3 border rounded bg-light text-muted"
                         style="width:180px;height:180px">
                        <i class="bi bi-qr-code fs-1"></i>
                        <span class="small mt-1">Bientôt disponible</span>
                    </div>
                    <button type="button" class="btn btn-contour btn-sm" disabled>
                        <i class="bi bi-download me-1"></i>Télécharger le fichier .apk</button>
                </div>
            </div>
            <div class="col-md-7">
                <h2 class="mt-0">Installer l'application (Android)</h2>
                <ol class="small">
                    <li>Scannez le QR code avec l'appareil photo de votre téléphone Android.</li>
                    <li>Ouvrez le lien proposé : le fichier <strong>.apk</strong> se télécharge.</li>
                    <li>Autorisez l'installation depuis cette source si le téléphone le demande.</li>
                    <li>Ouvrez l'application et connectez-vous avec votre compte habituel.</li>
                </ol>
                <p class="small text-muted"><i class="bi bi-wifi me-1"></i>Le téléphone doit être sur le même réseau
                    Wi-Fi que le serveur.</p>
                
            </div>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>