<?php
// ============================================================
// Maquette 7.7 — Espace utilisateur : Mes téléchargements
// ============================================================
$pageTitle = 'Mes téléchargements — ' . APP_NAME;
require __DIR__ . '/../layouts/header.php';
?>

<div class="espace">
    <?php require __DIR__ . '/partials/espace_menu.php'; ?>

    <section class="espace-contenu">
        <h1>Mes téléchargements</h1>
        <?php if (!$telechargements): ?>
            <p class="text-muted">Vous n'avez encore téléchargé aucun timbre.
                <a href="index.php?page=timbres">Parcourir le catalogue</a></p>
        <?php else: ?>
            <p class="text-muted small"><?= count($telechargements) ?> téléchargement<?= count($telechargements) > 1 ? 's' : '' ?></p>
            <div class="table-responsive">
                <table class="table table-site align-middle">
                    <thead><tr><th>Timbre</th><th>Pays</th><th>Date</th><th>Format</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($telechargements as $dl): ?>
                        <tr>
                            <td>
                                <a href="index.php?page=timbre&amp;id=<?= $dl['id_timbre'] ?>" class="d-flex align-items-center gap-2 text-decoration-none">
                                    <?php if ($dl['image_url']): ?>
                                        <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($dl['image_url']) ?>" alt="" width="40" height="40"
                                             class="rounded border" style="object-fit:cover">
                                    <?php endif; ?>
                                    <?= htmlspecialchars($dl['titre']) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($dl['nom_pays']) ?></td>
                            <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($dl['date_download'])) ?></td>
                            <td><?= strtoupper(htmlspecialchars($dl['format_fichier'] ?? '')) ?></td>
                            <td class="text-end">
                                <a href="index.php?page=telecharger&amp;id=<?= $dl['id_timbre'] ?>" class="btn btn-sm btn-contour" title="Télécharger à nouveau">
                                    <i class="bi bi-download"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
