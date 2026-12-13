<?php
// ============================================================
// Panel admin : tableau de bord (vue d'ensemble — dossier §6.2)
// ============================================================
$pageTitle  = 'Dashboard — Administration';
$titreAdmin = 'Dashboard';
$actionsTopbar = '<form method="post" action="index.php?page=admin_sauvegarde_creer" class="d-inline">'
               . csrf_champ() . '<input type="hidden" name="retour" value="admin_dashboard">'
               . '<input type="hidden" name="images" value="1">'
               . '<button type="submit" class="btn btn-sm btn-outline-secondary" title="Base de données + images, dans le dossier de sauvegarde">'
               . '<i class="bi bi-floppy me-1"></i>Sauvegarde complète</button></form>'
               . '<a href="index.php?page=admin_import" class="btn btn-sm btn-admin"><i class="bi bi-arrow-left-right me-1"></i>Importer des timbres</a>';
require __DIR__ . '/../layouts/admin_header.php';

$cartes = [
    ['Timbres',         $stats['nb_timbres'],         'admin_timbres'],
    ['Pays',            $stats['nb_pays'],            'admin_pays'],
    ['Utilisateurs',    $stats['nb_utilisateurs'],    'admin_utilisateurs'],
    ['Téléchargements', $stats['nb_telechargements'], 'admin_telechargements'],
];
$libStatut = [
    'VALIDE'     => ['statut-ok', 'bi-check-circle', 'Validé'],
    'EN_ATTENTE' => ['statut-attente', 'bi-hourglass-split', 'En attente'],
    'REJETE'     => ['statut-bloque', 'bi-x-circle', 'Rejeté'],
];
?>

<div class="row g-3 mb-3">
    <?php foreach ($cartes as [$libelle, $valeur, $lien]): ?>
        <div class="col-6 col-xl-3">
            <a href="index.php?page=<?= $lien ?>" class="admin-carte admin-kpi d-block text-reset text-decoration-none">
                <div class="libelle"><?= $libelle ?></div>
                <div class="valeur"><?= number_format($valeur, 0, ',', ' ') ?></div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($nbAttente > 0): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2 py-2">
        <i class="bi bi-hourglass-split"></i>
        <span><strong><?= $nbAttente ?></strong> timbre(s) importé(s) en attente de validation.</span>
        <a href="index.php?page=admin_validation" class="ms-auto btn btn-sm btn-warning">Valider</a>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="admin-carte h-100">
            <h2 class="admin-carte-titre">Derniers imports</h2>
            <div class="table-responsive">
                <table class="table table-admin">
                    <thead><tr><th>Img</th><th>Titre</th><th>Pays</th><th>Statut</th><th>Importé le</th></tr></thead>
                    <tbody>
                    <?php if (!$derniersImports): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">
                            Aucun import pour l'instant. <a href="index.php?page=admin_import">Lancer un import</a>
                        </td></tr>
                    <?php endif; ?>
                    <?php foreach ($derniersImports as $t): $s = $libStatut[$t['statut']]; ?>
                        <tr>
                            <td><img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($t['image_url']) ?>" class="miniature" alt=""></td>
                            <td><a href="index.php?page=admin_timbres_modifier&amp;id=<?= $t['id_timbre'] ?>" class="text-decoration-none">
                                <?= htmlspecialchars(mb_strimwidth($t['titre'], 0, 40, '…')) ?></a></td>
                            <td><?= htmlspecialchars($t['nom_pays']) ?></td>
                            <td><span class="statut <?= $s[0] ?>"><i class="bi <?= $s[1] ?>"></i><?= $s[2] ?></span></td>
                            <td class="small text-nowrap"><?= date('d/m/Y H:i', strtotime($t['date_import'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="admin-carte mb-3">
            <h2 class="admin-carte-titre">Ce mois-ci</h2>
            <p class="px-3 pb-3 mb-0">
                <span class="fs-3 fw-bold"><?= $stats['dl_mois'] ?></span>
                téléchargement<?= $stats['dl_mois'] > 1 ? 's' : '' ?> en <?= mois_fr((int) date('n')) . ' ' . date('Y') ?>
                · <a href="index.php?page=admin_statistiques">voir les statistiques</a>
            </p>
        </div>
        <div class="admin-carte">
            <h2 class="admin-carte-titre">Dernières sauvegardes</h2>
            <ul class="list-unstyled px-3 pb-3 mb-0 small">
                <?php if (!$sauvegardes): ?>
                    <li class="text-muted">Aucune sauvegarde. Pensez à en faire une avant un gros import.</li>
                <?php endif; ?>
                <?php foreach ($sauvegardes as $s): ?>
                    <li class="d-flex gap-2 py-1 border-bottom">
                        <i class="bi <?= $s['images'] ? 'bi-file-earmark-zip' : 'bi-file-earmark-code' ?> text-muted"></i>
                        <span><?= date('d/m/Y H:i', strtotime($s['date'])) ?> — <?= htmlspecialchars($s['motif']) ?></span>
                        <span class="ms-auto text-muted"><?= taille_lisible($s['taille']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="px-3 pb-3"><a href="index.php?page=admin_sauvegardes" class="small">Gérer les sauvegardes →</a></div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
