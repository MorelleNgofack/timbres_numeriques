<?php
// ============================================================
// Panel admin : comptes administrateurs (super administrateur)
// ============================================================
$pageTitle  = 'Administrateurs — Administration';
$titreAdmin = 'Administrateurs';
$actionsTopbar = '<a href="index.php?page=admin_administrateur_ajouter" class="btn btn-sm btn-admin">'
               . '<i class="bi bi-person-plus me-1"></i>Ajouter un administrateur</a>';
require __DIR__ . '/../layouts/admin_header.php';

$moi = (int) $_SESSION['admin_id'];
?>

<?php if ($mdpTemporaire): ?>
    <div class="alert alert-warning alert-dismissible" role="alert" data-garder="1">
        <i class="bi bi-key me-2"></i>Mot de passe de <strong><?= htmlspecialchars($mdpTemporaire['nom']) ?></strong> :
        <code class="fs-6 user-select-all"><?= htmlspecialchars($mdpTemporaire['mdp']) ?></code>
        <div class="small mt-1">Notez-le maintenant, il ne sera plus affiché. L'administrateur pourra le changer dans « Mon compte ».</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
<?php endif; ?>

<div class="alert alert-light border small py-2">
    <i class="bi bi-info-circle me-1"></i>
    <strong>Super administrateur</strong> : gère aussi les comptes administrateurs.
    <strong>Administrateur</strong> : gère timbres, pays, utilisateurs et sauvegardes.
    Il reste toujours au moins un super administrateur.
</div>

<div class="admin-carte">
    <div class="table-responsive">
        <table class="table table-hover table-admin">
            <thead>
                <tr><th><?= entete_tri_js('Nom', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th><th><?= entete_tri_js('E-mail', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th><th><?= entete_tri_js('Niveau', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th><th><?= entete_tri_js('Dernière connexion', 'date', ['desc' => 'Plus récent d\'abord', 'asc' => 'Plus ancien d\'abord']) ?></th><th><?= entete_tri_js('Créé le', 'date', ['desc' => 'Plus récent d\'abord', 'asc' => 'Plus ancien d\'abord']) ?></th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($administrateurs as $a): $nom = $a['prenom'] . ' ' . $a['nom']; $id = (int) $a['id_admin']; ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($nom) ?>
                        <?php if ($id === $moi): ?><span class="badge text-bg-light border ms-1">vous</span><?php endif; ?></td>
                    <td><?= htmlspecialchars($a['email']) ?></td>
                    <td>
                        <?php if ((int) $a['niveau_acces'] === 2): ?>
                            <span class="statut statut-ok"><i class="bi bi-shield-check"></i>Super administrateur</span>
                        <?php else: ?>
                            <span class="statut"><i class="bi bi-person-gear"></i>Administrateur</span>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= $a['derniere_connexion'] ? date('d/m/Y H:i', strtotime($a['derniere_connexion'])) : '<span class="text-muted">jamais</span>' ?></td>
                    <td class="small"><?= $a['date_creation'] ? date('d/m/Y', strtotime($a['date_creation'])) : '—' ?></td>
                    <td class="actions">
                        <a href="index.php?page=admin_administrateur_modifier&amp;id=<?= $id ?>" class="btn-icone" title="Modifier">
                            <i class="bi bi-pencil"></i></a>
                        <?php if ($id !== $moi): ?>
                            <button type="button" class="btn-icone" title="Réinitialiser le mot de passe"
                                    data-post-url="index.php?page=admin_administrateur_reset_mdp" data-post-id="<?= $id ?>"
                                    data-confirm="Générer un nouveau mot de passe pour <?= htmlspecialchars($nom) ?> ? L'ancien ne fonctionnera plus."
                                    data-confirm-libelle="Réinitialiser"><i class="bi bi-key"></i></button>
                            <button type="button" class="btn-icone danger" title="Supprimer"
                                    data-post-url="index.php?page=admin_administrateur_supprimer" data-post-id="<?= $id ?>"
                                    data-confirm="Supprimer le compte administrateur de <?= htmlspecialchars($nom) ?> ? Il sera déconnecté immédiatement."
                                    data-confirm-libelle="Supprimer"><i class="bi bi-trash3"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>
