<?php
// ============================================================
// Panel admin : gestion des utilisateurs
// ============================================================
$pageTitle  = 'Utilisateurs — Administration';
$titreAdmin = 'Utilisateurs';
$actionsTopbar = '<a href="index.php?page=admin_utilisateur_ajouter" class="btn btn-sm btn-admin">'
               . '<i class="bi bi-person-plus me-1"></i>Ajouter un utilisateur</a>';
require __DIR__ . '/../layouts/admin_header.php';
?>

<?php if ($mdpTemporaire): ?>
    <div class="alert alert-warning alert-dismissible" role="alert" data-garder="1">
        <i class="bi bi-key me-2"></i>Nouveau mot de passe de <strong><?= htmlspecialchars($mdpTemporaire['nom']) ?></strong> :
        <code class="fs-6 user-select-all"><?= htmlspecialchars($mdpTemporaire['mdp']) ?></code>
        <div class="small mt-1">Notez-le maintenant, il ne sera plus affiché. L'utilisateur pourra le changer dans « Paramètres du compte ».</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
<?php endif; ?>

<div class="admin-filtres">
    <div class="recherche">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" class="form-control" placeholder="Filtrer par nom, e-mail…"
               data-filtre-table="#tableUtilisateurs" aria-label="Filtrer les utilisateurs">
    </div>
</div>

<div class="admin-carte" data-selection>
    <form method="post" action="index.php?page=admin_suppr_user">
        <?= csrf_champ() ?>
        <div class="barre-lot">
            <strong><span class="js-nb-selection">0</span> sélectionné(s)</strong>
            <button type="submit" class="btn btn-sm btn-danger ms-auto" data-besoin-selection
                    data-confirm="Supprimer les comptes sélectionnés ? Leurs téléchargements restent dans l'historique, de façon anonyme."
                    data-confirm-libelle="Supprimer">
                <i class="bi bi-trash3 me-1"></i>Supprimer la sélection
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-admin" id="tableUtilisateurs">
                <thead>
                    <tr>
                        <th class="col-check"><input class="form-check-input js-tout-cocher" type="checkbox" aria-label="Tout sélectionner"></th>
                        <th><?= entete_tri_js('Nom', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th><?= entete_tri_js('E-mail', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th><?= entete_tri_js('Inscription', 'date', ['desc' => 'Plus récent d\'abord', 'asc' => 'Plus ancien d\'abord']) ?></th>
                        <th class="text-end"><?= entete_tri_js('Téléchargements', 'nombre', ['asc' => 'Croissant', 'desc' => 'Décroissant']) ?></th>
                        <th><?= entete_tri_js('Compte', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$utilisateurs): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">Aucun utilisateur inscrit.</td></tr>
                <?php endif; ?>
                <?php foreach ($utilisateurs as $u): $nom = $u['prenom'] . ' ' . $u['nom']; ?>
                    <tr data-ligne>
                        <td><input class="form-check-input js-ligne" type="checkbox" name="ids[]" value="<?= $u['id_utilisateur'] ?>"
                                   aria-label="Sélectionner <?= htmlspecialchars($nom) ?>"></td>
                        <td class="fw-semibold"><?= htmlspecialchars($nom) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><?= date('d/m/Y', strtotime($u['date_inscription'])) ?></td>
                        <td class="text-end"><?= (int) $u['nb_telechargements'] ?></td>
                        <td>
                            <?php if ($u['est_actif']): ?>
                                <span class="statut statut-ok"><i class="bi bi-check-circle"></i>Actif</span>
                            <?php else: ?>
                                <span class="statut statut-bloque"><i class="bi bi-slash-circle"></i>Désactivé</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <a href="index.php?page=admin_utilisateur_modifier&amp;id=<?= $u['id_utilisateur'] ?>" class="btn-icone" title="Modifier">
                                <i class="bi bi-pencil"></i></a>
                            <button type="button" class="btn-icone" title="<?= $u['est_actif'] ? 'Désactiver' : 'Réactiver' ?> le compte"
                                    data-post-url="index.php?page=admin_toggle_user" data-post-id="<?= $u['id_utilisateur'] ?>">
                                <i class="bi <?= $u['est_actif'] ? 'bi-person-slash' : 'bi-person-check' ?>"></i></button>
                            <button type="button" class="btn-icone" title="Réinitialiser le mot de passe"
                                    data-post-url="index.php?page=admin_reset_mdp" data-post-id="<?= $u['id_utilisateur'] ?>"
                                    data-confirm="Générer un nouveau mot de passe pour <?= htmlspecialchars($nom) ?> ? L'ancien ne fonctionnera plus."
                                    data-confirm-libelle="Réinitialiser">
                                <i class="bi bi-key"></i></button>
                            <button type="button" class="btn-icone danger" title="Supprimer"
                                    data-post-url="index.php?page=admin_suppr_user" data-post-id="<?= $u['id_utilisateur'] ?>"
                                    data-confirm="Supprimer le compte de <?= htmlspecialchars($nom) ?> ?" data-confirm-libelle="Supprimer">
                                <i class="bi bi-trash3"></i></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
    <?php
    $outilsTable = 'utilisateurs'; $outilsRetour = 'admin_utilisateurs'; $outilsNb = count($utilisateurs);
    require __DIR__ . '/partials/outils_table.php';
    ?>
</div>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
