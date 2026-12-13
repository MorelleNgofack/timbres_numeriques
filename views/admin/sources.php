<?php
// ============================================================
// Dossier §9.14 — Sources de données (administration)
// Variables : $sources (table sources + 'programmee'), $succes, $erreur
// // ============================================================
$pageTitle  = 'Sources — Administration';
$titreAdmin = 'Sources de données';
$actionsTopbar = '<a href="index.php?page=admin_import" class="btn btn-sm btn-outline-secondary">'
            . '<i class="bi bi-arrow-left-right me-1"></i>Import multi-sources</a>';
require __DIR__ . '/../layouts/admin_header.php';
?>

<div class="admin-carte">
    <div class="table-responsive">
        <table class="table table-admin mb-0">
            <thead>
                <tr><th><?= entete_tri_js('Code', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th><th><?= entete_tri_js('Source', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th><th><?= entete_tri_js('Accès', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th><th><?= entete_tri_js('Licence par défaut', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th><th>Conditions d'utilisation</th><th><?= entete_tri_js('État', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th><th class="text-end">Action</th></tr>
            </thead>
            <tbody>
            <?php foreach ($sources as $src): ?>
                <tr>
                    <td><code><?= htmlspecialchars($src['code_source']) ?></code></td>
                    <td class="fw-semibold">
                        <?php if ($src['url_site']): ?>
                            <a href="<?= htmlspecialchars($src['url_site']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($src['nom_source']) ?></a>
                        <?php else: ?>
                            <?= htmlspecialchars($src['nom_source']) ?>
                        <?php endif; ?>
                    </td>
                    <td><span class="statut statut-info"><?= $src['type_acces'] === 'API' ? 'API externe' : 'Saisie' ?></span></td>
                    <td class="small"><?= htmlspecialchars($src['licence_defaut'] ?? '—') ?></td>
                    <td class="small"><?= htmlspecialchars($src['conditions_utilisation'] ?? '') ?></td>
                    <td>
                        <?php if ($src['est_active']): ?>
                            <span class="statut statut-ok"><i class="bi bi-check-circle"></i>Active</span>
                        <?php else: ?>
                            <span class="statut statut-bloque"><i class="bi bi-pause-circle"></i>Inactive</span>
                        <?php endif; ?>
                        <?php if ($src['type_acces'] === 'API' && !$src['programmee']): ?>
                            <br><span class="statut statut-attente mt-1"><i class="bi bi-hourglass-split"></i>Non programmée</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <?php if ($src['type_acces'] !== 'API'): ?>
                            <span class="small text-muted">Toujours active</span>
                        <?php elseif ($src['est_active']): ?>
                            <button type="button" class="btn btn-sm btn-outline-danger"
                                    data-post-url="index.php?page=admin_source_etat" data-post-code="<?= htmlspecialchars($src['code_source']) ?>"
                                    data-confirm="Désactiver « <?= htmlspecialchars($src['nom_source']) ?> » ? Elle ne sera plus proposée dans l'import ; les timbres déjà importés restent dans le catalogue."
                                    data-confirm-libelle="Désactiver">
                                <i class="bi bi-pause-circle me-1"></i>Désactiver</button>
                        <?php elseif ($src['programmee']): ?>
                            <button type="button" class="btn btn-sm btn-admin"
                                    data-post-url="index.php?page=admin_source_etat" data-post-code="<?= htmlspecialchars($src['code_source']) ?>"
                                    data-confirm="Activer « <?= htmlspecialchars($src['nom_source']) ?> » ? Ses conditions d'utilisation, sa licence et ses quotas doivent avoir été vérifiés."
                                    data-confirm-libelle="Activer">
                                <i class="bi bi-play-circle me-1"></i>Activer</button>
                        <?php else: ?>
                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                                    title="Le code de cette source n'est pas encore écrit">Activer</button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<p class="small text-muted mt-3">Une source inactive n'apparaît pas dans l'import ; les timbres déjà importés
    depuis cette source restent dans le catalogue. Avant d'activer une source, ses conditions d'utilisation,
    sa licence et ses quotas doivent être vérifiés.</p>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>