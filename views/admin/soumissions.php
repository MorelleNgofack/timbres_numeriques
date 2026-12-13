<?php
// ============================================================
// Maquette 7.20 — Soumissions des utilisateurs (administration)
// Variables : $soumissions (avec 'doublons'), $filtre, $choisie,
//             $listePays, $paysAbsents, $devises, $succes, $erreur// 
// ============================================================
$pageTitle  = 'Soumissions — Administration';
$titreAdmin = 'Soumissions des utilisateurs';
$statuts    = SoumissionController::STATUTS;

// Filtre par statut dans la barre du haut
$options = '<option value="TOUS"' . ($filtre === 'TOUS' ? ' selected' : '') . '>Tous les statuts</option>';
foreach ($statuts as $code => [$libelle]) {
    $options .= '<option value="' . $code . '"' . ($filtre === $code ? ' selected' : '') . '>' . $libelle . '</option>';
}
$actionsTopbar = '<form method="get" class="d-flex align-items-center gap-2">'
               . '<input type="hidden" name="page" value="admin_soumissions">'
               . '<label for="statut" class="small text-muted">Statut</label>'
               . '<select name="statut" id="statut" class="form-select form-select-sm w-auto" onchange="this.form.submit()">'
               . $options . '</select></form>';
require __DIR__ . '/../layouts/admin_header.php';

// Parution : année seule ou date complète (precision_date)
$parution = fn(array $s) => $s['precision_date'] === 'ANNEE'
    ? date('Y', strtotime($s['date_parution']))
    : date('d/m/Y', strtotime($s['date_parution']));
$montant = fn(array $s) => number_format((float) $s['valeur'], 2, ',', ' ') . ' ' . $s['devise'];
// Photo servie par index.php (dossier interdit au web, réservé à l'auteur et aux admins)
$photo = fn(array $s) => 'index.php?page=soumission_photo&amp;id=' . (int) $s['id_soumission'];
?>

<!-- ================= LISTE ================= -->
<div class="admin-carte mb-3">
    <?php if (!$soumissions): ?>
        <div class="p-5 text-center text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>Aucune soumission avec ce statut.
        </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-admin mb-0">
            <thead>
                <tr><th>Photo</th><th><?= entete_tri_js('Titre', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th><th><?= entete_tri_js('Pays', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th><th><?= entete_tri_js('Parution', 'date', ['asc' => 'Croissant (plus ancien d\'abord)', 'desc' => 'Décroissant (plus récent d\'abord)']) ?></th><th><?= entete_tri_js('Valeur', 'nombre', ['asc' => 'Croissant', 'desc' => 'Décroissant']) ?></th>
                    <th><?= entete_tri_js('Proposé par', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th><th><?= entete_tri_js('Envoyé le', 'date', ['desc' => 'Plus récent d\'abord', 'asc' => 'Plus ancien d\'abord']) ?></th><th>Doublons</th><th><?= entete_tri_js('Statut', 'texte', ['asc' => 'A → Z', 'desc' => 'Z → A']) ?></th></tr>
            </thead>
            <tbody>
            <?php foreach ($soumissions as $s): [$libelle, $classe, $icone] = $statuts[$s['statut']]; ?>
                <tr class="<?= $choisie && (int) $choisie['id_soumission'] === (int) $s['id_soumission'] ? 'table-warning' : '' ?>">
                    <td><img src="<?= $photo($s) ?>" alt="" class="rounded border" loading="lazy"
                             style="width:40px;height:32px;object-fit:cover"></td>
                    <td class="fw-semibold">
                        <a href="index.php?page=admin_soumissions&amp;statut=<?= $filtre ?>&amp;id=<?= (int) $s['id_soumission'] ?>"
                           class="text-reset"><?= htmlspecialchars($s['titre']) ?></a></td>
                    <td><?= htmlspecialchars($s['nom_pays']) ?></td>
                    <td><?= $parution($s) ?></td>
                    <td class="text-nowrap"><?= htmlspecialchars($montant($s)) ?></td>
                    <td><?= $s['auteur'] !== null ? htmlspecialchars($s['auteur']) : '<i class="text-muted">compte supprimé</i>' ?></td>
                    <td class="text-nowrap"><?= date('d/m/Y', strtotime($s['date_soumission'])) ?></td>
                    <td>
                        <?php $images = array_filter($s['doublons'], fn($d) => $d['type'] === 'image'); ?>
                        <?php if (!$s['doublons']): ?>
                            <span class="statut statut-ok"><i class="bi bi-check-circle"></i>Aucun</span>
                        <?php elseif ($images): ?>
                            <span class="statut statut-attente"><i class="bi bi-images"></i>Image identique</span>
                        <?php else: ?>
                            <span class="statut statut-attente"><i class="bi bi-exclamation-triangle"></i><?= count($s['doublons']) ?> possible(s)</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="statut <?= $classe ?>"><i class="bi <?= $icone ?>"></i><?= $libelle ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- ================= TRAITEMENT ================= -->
<?php if ($choisie): ?>
<div class="admin-carte p-3">
    <h2 class="h6 fw-bold mb-3">Traiter la soumission « <?= htmlspecialchars($choisie['titre']) ?> »</h2>
    <div class="row g-3">
        <div class="col-md-4">
            <a href="<?= $photo($choisie) ?>" target="_blank" title="Ouvrir la photo en grand">
                <img src="<?= $photo($choisie) ?>" alt="Photo envoyée" class="img-fluid rounded border w-100 bg-light"
                     style="aspect-ratio:4/3;object-fit:contain"></a>
            <p class="small text-muted mt-2 mb-0">
                Proposé par <?= $choisie['auteur'] !== null ? htmlspecialchars($choisie['auteur']) : '<i>compte supprimé</i>' ?>
                le <?= date('d/m/Y à H:i', strtotime($choisie['date_soumission'])) ?>.
            </p>
            <?php if (!empty($choisie['description'])): ?>
                <p class="small mt-2 mb-0"><strong>Description :</strong> <?= nl2br(htmlspecialchars($choisie['description'])) ?></p>
            <?php endif; ?>
        </div>
        <div class="col-md-8">
            <?php foreach ($choisie['doublons'] as $d): ?>
                <div class="alert alert-warning py-2 small">
                    <strong><i class="bi bi-exclamation-triangle me-1"></i>Doublon possible</strong>
                    (contrôle administratif, aucun rejet automatique)<br>
                    <a href="<?= htmlspecialchars($d['lien']) ?>" target="_blank"><?= htmlspecialchars($d['libelle']) ?></a>
                    — <em><?= htmlspecialchars($d['raison']) ?></em>
                </div>
            <?php endforeach; ?>

            <?php if ($choisie['statut'] !== 'EN_ATTENTE'): ?>
                <p class="small text-muted">Cette soumission a déjà été traitée
                    (<?= $statuts[$choisie['statut']][0] ?><?= $choisie['date_traitement'] ? ' le ' . date('d/m/Y', strtotime($choisie['date_traitement'])) : '' ?>) :
                    elle ne peut plus être modifiée.</p>
                <?php if ($choisie['statut'] === 'ACCEPTEE' && $choisie['id_timbre_cree']): ?>
                    <a href="index.php?page=admin_timbres_modifier&amp;id=<?= (int) $choisie['id_timbre_cree'] ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-pencil me-1"></i>Voir le timbre n°<?= (int) $choisie['id_timbre_cree'] ?></a>
                <?php elseif ($choisie['statut'] === 'REFUSEE'): ?>
                    <p class="small mb-0"><strong>Motif :</strong> <?= htmlspecialchars($choisie['motif_refus'] ?? '') ?></p>
                <?php endif; ?>
            <?php else: ?>
            <form method="post" action="index.php?page=admin_soumissions">
                <?= csrf_champ() ?>
                <input type="hidden" name="id" value="<?= (int) $choisie['id_soumission'] ?>">
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label for="titre" class="form-label small fw-semibold">Titre</label>
                        <input type="text" id="titre" name="titre" class="form-control form-control-sm" maxlength="200"
                               value="<?= htmlspecialchars($choisie['titre']) ?>">
                    </div>
                    <div class="col-sm-6">
                        <label for="id_pays" class="form-label small fw-semibold">Pays</label>
                        <?php // Pays choisi : « 12 » (catalogue) ou « nouveau:ALB » (pas encore dans le catalogue)
                        $choixPays = $choisie['id_pays'] !== null ? (string) $choisie['id_pays'] : 'nouveau:' . $choisie['code_pays_monde']; ?>
                        <select id="id_pays" name="id_pays" class="form-select form-select-sm">
                            <option value="">— Choisir —</option>
                            <optgroup label="Pays du catalogue">
                                <?php foreach ($listePays as $p): ?>
                                    <option value="<?= (int) $p['id_pays'] ?>" <?= (string) $p['id_pays'] === $choixPays ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['nom_pays']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="Autres pays du monde (créés à l'acceptation)">
                                <?php foreach ($paysAbsents as $code => $nom): ?>
                                    <option value="nouveau:<?= $code ?>" <?= 'nouveau:' . $code === $choixPays ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($nom) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                        <?php if ($choisie['id_pays'] === null): ?>
                            <div class="form-text">Pas encore dans le catalogue : il sera ajouté si vous acceptez.</div>
                        <?php endif; ?>
                    </div>
                    <div class="col-sm-4">
                        <label for="date_parution" class="form-label small fw-semibold">Parution <span class="fw-normal text-muted">(1958 ou JJ/MM/AAAA)</span></label>
                        <input type="text" id="date_parution" name="date_parution" class="form-control form-control-sm"
                               value="<?= $parution($choisie) ?>">
                    </div>
                    <div class="col-6 col-sm-4">
                        <label for="valeur" class="form-label small fw-semibold">Valeur</label>
                        <input type="number" id="valeur" name="valeur" class="form-control form-control-sm" min="0" step="0.01"
                               value="<?= number_format((float) $choisie['valeur'], 2, '.', '') ?>">
                    </div>
                    <div class="col-6 col-sm-4">
                        <label for="devise" class="form-label small fw-semibold">Devise</label>
                        <select id="devise" name="devise" class="form-select form-select-sm">
                            <?php foreach ($devises as $dv): ?>
                                <option <?= $dv === $choisie['devise'] ? 'selected' : '' ?>><?= $dv ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="motif_refus" class="form-label small fw-semibold">Motif du refus
                            <span class="fw-normal text-muted">(obligatoire en cas de refus, visible par l'utilisateur)</span></label>
                        <textarea id="motif_refus" name="motif_refus" class="form-control form-control-sm" rows="2" maxlength="500"
                                placeholder="Ex. : timbre déjà présent dans le catalogue (n°412)."></textarea>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="submit" name="action" value="refuser" class="btn btn-sm btn-outline-danger"
                            data-confirm="Refuser cette soumission ? L'utilisateur verra le motif." data-confirm-libelle="Refuser">
                        <i class="bi bi-x-lg me-1"></i>Refuser</button>
                    <button type="submit" name="action" value="accepter" class="btn btn-sm btn-admin"
                            data-confirm="Accepter et publier ce timbre dans le catalogue ?" data-confirm-libelle="Accepter et publier">
                        <i class="bi bi-check2 me-1"></i>Accepter et publier</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<p class="small text-muted mt-3">Accepter crée le timbre dans le catalogue (source « soumission », statut Validé)
    et copie la photo dans le dossier public. Refuser conserve la soumission avec son motif ;
    l'utilisateur le voit dans « Mes soumissions ».</p>

<?php require __DIR__ . '/../layouts/admin_footer.php'; ?>