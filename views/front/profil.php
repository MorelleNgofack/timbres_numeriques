<?php
// ============================================================
// Maquette 7.7 — Espace utilisateur : Mon profil
// ============================================================
$pageTitle = 'Mon profil — ' . APP_NAME;
require __DIR__ . '/../layouts/header.php';
?>

<div class="espace">
    <?php require __DIR__ . '/partials/espace_menu.php'; ?>

    <section class="espace-contenu">
        <h1>Mon profil</h1>
        <div class="carte-profil">
            <div class="row">
                <div class="col-sm-6">
                    <div class="lib">Nom</div><div class="val"><?= htmlspecialchars($utilisateur['nom']) ?></div>
                    <div class="lib">Email</div><div class="val mb-0"><?= htmlspecialchars($utilisateur['email']) ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="lib">Prénom</div><div class="val"><?= htmlspecialchars($utilisateur['prenom']) ?></div>
                    <div class="lib">Membre depuis</div>
                    <div class="val mb-0"><?= ucfirst(mois_fr((int) date('n', strtotime($utilisateur['date_inscription'])))) ?>
                        <?= date('Y', strtotime($utilisateur['date_inscription'])) ?></div>
                </div>
            </div>
        </div>

        <h2>Historique des téléchargements</h2>
        <?php if (!$telechargements): ?>
            <p class="text-muted">Vous n'avez encore téléchargé aucun timbre.
                <a href="index.php?page=timbres">Parcourir le catalogue</a></p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-site">
                    <thead><tr><th>Timbre</th><th>Date</th><th>Format</th></tr></thead>
                    <tbody>
                    <?php foreach ($telechargements as $dl): ?>
                        <tr>
                            <td><a href="index.php?page=timbre&amp;id=<?= $dl['id_timbre'] ?>" class="text-decoration-none"><?= htmlspecialchars($dl['titre']) ?></a></td>
                            <td><?= date('d/m/Y', strtotime($dl['date_download'])) ?></td>
                            <td><?= strtoupper(htmlspecialchars($dl['format_fichier'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <a href="index.php?page=historique" class="small">Voir tout l'historique →</a>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
