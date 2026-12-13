<?php
// ============================================================
// Choix du dossier de sauvegarde (navigateur de dossiers)
// Un site web ne peut pas ouvrir la fenêtre « Parcourir » de
// Windows : on parcourt les dossiers du PC depuis le panel.
// ============================================================
$pageTitle  = 'Dossier de sauvegarde — Administration';
$titreAdmin = 'Choisir le dossier de sauvegarde';
$actionsTopbar = '<a href="index.php?page=admin_sauvegardes" class="btn btn-sm btn-outline-secondary">'
               . '<i class="bi bi-arrow-left me-1"></i>Retour aux sauvegardes</a>';
require __DIR__ . '/../layouts/admin_header.php';

$lien = fn(string $chemin): string => 'index.php?page=admin_sauvegarde_parcourir&amp;chemin=' . urlencode($chemin);
?>

<p class="small text-muted mb-2">Dossier actuel : <code><?= htmlspecialchars($dossier) ?></code></p>

<div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($vue['racines'] as $libelle => $chemin): ?>
        <a href="<?= $lien($chemin) ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi <?= str_starts_with($libelle, 'Lecteur') ? 'bi-device-hdd' : 'bi-folder' ?> me-1"></i><?= htmlspecialchars($libelle) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($vue['courant'] !== ''): ?>
    <div class="admin-carte" style="max-width:900px">
        <div class="d-flex flex-wrap align-items-center gap-2 p-3 pb-2 border-bottom">
            <i class="bi bi-folder2-open"></i>
            <code class="text-break me-auto"><?= htmlspecialchars($vue['courant']) ?></code>
            <?php if ($vue['parent'] !== ''): ?>
                <a href="<?= $lien($vue['parent']) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-90deg-up me-1"></i>Dossier parent</a>
            <?php endif; ?>
        </div>

        <div class="list-group list-group-flush" style="max-height:360px;overflow:auto">
            <?php if (!$vue['dossiers']): ?>
                <div class="list-group-item small text-muted">Aucun sous-dossier.</div>
            <?php endif; ?>
            <?php foreach ($vue['dossiers'] as $nom => $chemin): ?>
                <a href="<?= $lien($chemin) ?>" class="list-group-item list-group-item-action small">
                    <i class="bi bi-folder me-2 text-warning"></i><?= htmlspecialchars($nom) ?></a>
            <?php endforeach; ?>
        </div>

        <div class="p-3 border-top d-flex flex-wrap gap-3 align-items-end">
            <form method="post" action="index.php?page=admin_sauvegarde_dossier" class="me-auto">
                <?= csrf_champ() ?>
                <input type="hidden" name="chemin" value="<?= htmlspecialchars($vue['courant']) ?>">
                <div class="form-check small mb-2">
                    <input class="form-check-input" type="checkbox" name="deplacer" value="1" id="deplacer" checked>
                    <label class="form-check-label" for="deplacer">Déplacer aussi les sauvegardes existantes dans ce dossier</label>
                </div>
                <button type="submit" class="btn btn-admin"><i class="bi bi-check2 me-1"></i>Choisir ce dossier</button>
            </form>
            <form method="post" action="index.php?page=admin_sauvegarde_dossier" class="d-flex gap-2">
                <?= csrf_champ() ?>
                <input type="hidden" name="chemin" value="<?= htmlspecialchars($vue['courant']) ?>">
                <input type="hidden" name="action" value="creer">
                <input type="text" name="nom" class="form-control form-control-sm" placeholder="Nouveau sous-dossier" maxlength="100" required
                       aria-label="Nom du nouveau sous-dossier">
                <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap"><i class="bi bi-folder-plus me-1"></i>Créer</button>
            </form>
        </div>
    </div>
    <p class="small text-muted mt-2" style="max-width:900px">
        <i class="bi bi-info-circle me-1"></i>Conseil : un disque externe, une clé USB ou un dossier synchronisé
        (OneDrive…) protège aussi contre une panne du PC. Les dossiers du site lui-même sont refusés, sauf
        <code>database</code>, car leurs fichiers seraient visibles depuis le navigateur.
    </p>
<?php else: ?>
    <p class="small text-muted">Choisissez un lecteur ou un raccourci ci-dessus pour parcourir les dossiers.</p>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
