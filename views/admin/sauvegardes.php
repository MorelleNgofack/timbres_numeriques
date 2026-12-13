<?php
// ============================================================
// Sauvegardes — 4 boutons : dossier de sauvegarde (fenêtre
// Windows), sauvegarder la base, charger une sauvegarde
// (liste, la plus récente d'abord), vider la base
// ============================================================
$pageTitle  = 'Sauvegardes — Administration';
$titreAdmin = 'Sauvegardes';
require __DIR__ . '/../layouts/admin_header.php';
?>

<?php if ($indisponible): ?>
    <div class="alert alert-warning" data-garder="1">
        <i class="bi bi-usb-drive me-2"></i>Le dossier de sauvegarde choisi <code><?= htmlspecialchars($indisponible) ?></code>
        n'est pas accessible (clé USB ou disque débranché ?). En attendant, les sauvegardes vont dans le dossier par défaut.
    </div>
<?php endif; ?>

<div class="admin-carte p-3 p-md-4" style="max-width:640px">

    <!-- 1. Dossier de sauvegarde -->
    <form method="post" action="index.php?page=admin_sauvegarde_dossier_windows" class="d-grid">
        <?= csrf_champ() ?>
        <button type="submit" class="btn btn-outline-secondary btn-lg">
            <i class="bi bi-folder2-open me-2"></i>Répertoire de sauvegarde</button>
    </form>
    <div class="small mt-2 mb-4">
        <span class="text-muted">Dossier par défaut des sauvegardes :</span>
        <code class="text-break"><?= htmlspecialchars($dossier) ?></code>
        <div class="text-muted mt-1">Choisir un autre dossier le remplace pour toutes les prochaines sauvegardes.
            Les sauvegardes déjà faites restent dans l'ancien dossier.</div>
    </div>

    <!-- 2. Sauvegarder la base de données -->
    <form method="post" action="index.php?page=admin_sauvegarde_creer" class="d-grid mb-4">
        <?= csrf_champ() ?>
        <input type="hidden" name="retour" value="admin_sauvegardes">
        <button type="submit" class="btn btn-admin btn-lg"
                <?php if ($lignes['timbres'] === 0): ?>
                data-confirm="La base est vide (0 timbre). Voulez-vous vraiment sauvegarder une base vide ?"
                data-confirm-libelle="Oui" data-confirm-non="Non"
                <?php endif; ?>>
            <i class="bi bi-floppy me-2"></i>Sauvegarder la base de données</button>
    </form>

    <!-- 3. Charger une sauvegarde du dossier (la plus récente est proposée) -->
    <form method="post" action="index.php?page=admin_sauvegarde_restaurer" class="mb-4">
        <?= csrf_champ() ?>
        <?php if ($completes): ?>
            <label for="fichier" class="form-label small text-muted mb-1">Sauvegarde à charger</label>
            <select name="fichier" id="fichier" class="form-select mb-2">
                <?php foreach ($completes as $s): ?>
                    <option value="<?= htmlspecialchars($s['nom']) ?>">
                        <?= date('d/m/Y à H:i:s', strtotime($s['date'])) ?> — <?= taille_lisible($s['taille']) ?>
                        <?= match (true) {
                            str_starts_with($s['motif'], 'avant vidage')      => ' — automatique, faite avant le vidage',
                            str_starts_with($s['motif'], 'avant restauration') => ' — automatique, faite avant un chargement',
                            default => '',
                        } ?><?= $s['images'] ? ' — avec images' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php else: ?>
            <div class="small text-muted mb-2">Aucune sauvegarde complète dans ce dossier.</div>
        <?php endif; ?>
        <div class="d-grid">
            <button type="submit" class="btn btn-outline-primary btn-lg" <?= $completes ? '' : 'disabled' ?>
                    data-confirm="Êtes-vous sûr ? Toute la base actuelle sera remplacée par la sauvegarde choisie."
                    data-confirm-libelle="Oui" data-confirm-non="Non">
                <i class="bi bi-arrow-counterclockwise me-2"></i>Charger la sauvegarde</button>
        </div>
    </form>

    <!-- 4. Vider la base de données -->
    <div class="d-grid">
        <button type="button" class="btn btn-outline-danger btn-lg"
                data-post-url="index.php?page=admin_base_vider"
                data-confirm="Êtes-vous sûr ? Toutes les données (timbres, pays, utilisateurs, téléchargements, favoris, soumissions) seront supprimées. Les comptes administrateurs et les sources sont conservés."
                data-confirm-libelle="Oui" data-confirm-non="Non">
            <i class="bi bi-trash3 me-2"></i>Vider la base de données</button>
    </div>

    <div class="small text-muted border-top pt-3 mt-4">
        Contenu actuel : <?= $lignes['timbres'] ?> timbre(s) · <?= $lignes['pays'] ?> pays ·
        <?= $lignes['utilisateurs'] ?> utilisateur(s) · <?= $lignes['administrateurs'] ?> administrateur(s)
    </div>
</div>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>