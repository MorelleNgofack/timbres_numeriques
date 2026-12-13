<?php
// ============================================================
// Barre d'outils « données » placée sous chaque tableau admin :
// sauvegarder / télécharger / restaurer / vider la table.
// Variables : $outilsTable (nom SQL), $outilsRetour (page admin),
//             $outilsNb (nombre de lignes)
// ============================================================
require_once __DIR__ . '/../../../models/Sauvegarde.php';

$infoTable = Sauvegarde::TABLES[$outilsTable];
$idModal   = 'modalVider_' . $outilsTable;
$cascade   = array_map(fn($t) => Sauvegarde::TABLES[$t]['libelle'], $infoTable['cascade']);
?>
<div class="outils-table">
    <span class="info">
        <i class="bi bi-database me-1"></i>Table <code><?= $outilsTable ?></code>
        · <?= (int) $outilsNb ?> ligne<?= $outilsNb > 1 ? 's' : '' ?>
    </span>

    <form method="post" action="index.php?page=admin_sauvegarde_creer" class="d-inline">
        <?= csrf_champ() ?>
        <input type="hidden" name="tables[]" value="<?= $outilsTable ?>">
        <input type="hidden" name="retour" value="<?= $outilsRetour ?>">
        <button type="submit" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-floppy me-1"></i>Sauvegarder
        </button>
        <button type="submit" name="telecharger" value="1" class="btn btn-sm btn-outline-secondary"
                title="Crée la sauvegarde et télécharge le fichier .sql">
            <i class="bi bi-file-earmark-arrow-down me-1"></i>Exporter .sql
        </button>
    </form>

    <a href="index.php?page=admin_sauvegardes&amp;table=<?= $outilsTable ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-counterclockwise me-1"></i>Restaurer…
    </a>

    <?php if ($infoTable['vidable']): ?>
        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                data-bs-target="#<?= $idModal ?>" <?= $outilsNb ? '' : 'disabled' ?>>
            <i class="bi bi-trash3 me-1"></i>Vider la table
        </button>
    <?php endif; ?>
</div>

<?php if ($infoTable['vidable']): ?>
<div class="modal fade" id="<?= $idModal ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="index.php?page=admin_table_vider" class="modal-content">
            <?= csrf_champ() ?>
            <input type="hidden" name="table" value="<?= $outilsTable ?>">
            <input type="hidden" name="retour" value="<?= $outilsRetour ?>">
            <div class="modal-header">
                <h5 class="modal-title text-danger">
                    <i class="bi bi-trash3 me-2"></i>Vider la table « <?= $infoTable['libelle'] ?> »
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p>Les <strong><?= (int) $outilsNb ?></strong> lignes de la table <code><?= $outilsTable ?></code>
                   seront supprimées.</p>
                <?php if ($cascade): ?>
                    <div class="alert alert-warning small py-2">
                        <i class="bi bi-diagram-3 me-1"></i>
                        Effet en cascade sur : <strong><?= implode(', ', $cascade) ?></strong>
                        (règles d'intégrité du dossier §5.2).
                    </div>
                <?php endif; ?>
                <p class="small text-muted mb-2">
                    <i class="bi bi-shield-check me-1"></i>Une sauvegarde de ces tables est créée
                    automatiquement juste avant : l'opération peut être annulée depuis « Sauvegardes ».
                </p>
                <?php if (in_array($outilsTable, ['timbres', 'pays'], true)): ?>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="exclure" value="1"
                               id="exclure_<?= $outilsTable ?>">
                        <label class="form-check-label small" for="exclure_<?= $outilsTable ?>">
                            Ne plus jamais réimporter les timbres importés supprimés
                        </label>
                    </div>
                <?php endif; ?>
                <label class="form-label small" for="confirm_<?= $outilsTable ?>">
                    Pour confirmer, tapez <code><?= $outilsTable ?></code> :
                </label>
                <input type="text" class="form-control" name="confirmation" id="confirm_<?= $outilsTable ?>"
                       autocomplete="off" data-confirmation-attendue="<?= $outilsTable ?>"
                       data-bouton="#btnVider_<?= $outilsTable ?>">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-danger" id="btnVider_<?= $outilsTable ?>" disabled>
                    Vider la table
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
