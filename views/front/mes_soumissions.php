<?php
// ============================================================
// Maquette 7.22 — Espace utilisateur : Mes soumissions
// Variables : $soumissions (table soumissions_timbres), $filtre,
//             $succes, $ongletEspace
// ============================================================
$pageTitle = 'Mes soumissions — ' . APP_NAME;
require __DIR__ . '/../layouts/header.php';
$statuts = SoumissionController::STATUTS;
// Parution : année seule ou date complète (precision_date)
$parution = fn(array $s) => $s['precision_date'] === 'ANNEE'
    ? date('Y', strtotime($s['date_parution']))
    : date('d/m/Y', strtotime($s['date_parution']));
?>

<div class="espace">
    <?php require __DIR__ . '/partials/espace_menu.php'; ?>

    <section class="espace-contenu">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h1 class="mb-0">Mes soumissions</h1>
            <a href="index.php?page=proposer_timbre" class="btn btn-sombre btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Proposer un timbre</a>
        </div>

        <?php if ($succes): ?>
            <div class="alert alert-success py-2" role="status"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($succes) ?></div>
        <?php endif; ?>

        <!-- Filtre par statut -->
        <form method="get" class="d-flex align-items-center gap-2 mb-3">
            <input type="hidden" name="page" value="mes_soumissions">
            <label for="statut" class="small text-muted">Statut</label>
            <select name="statut" id="statut" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                <option value="">Tous</option>
                <?php foreach ($statuts as $code => [$libelle]): ?>
                    <option value="<?= $code ?>" <?= $filtre === $code ? 'selected' : '' ?>><?= $libelle ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="btn btn-contour btn-sm">Filtrer</button></noscript>
        </form>

        <?php if (!$soumissions): ?>
            <p class="text-muted">
                <?php if ($filtre): ?>
                    Aucune soumission avec ce statut.
                <?php else: ?>
                    Vous n'avez encore proposé aucun timbre.
                    <a href="index.php?page=proposer_timbre">Proposer un timbre</a>
                <?php endif; ?>
            </p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-site align-middle">
                    <thead><tr><th>Photo</th><th>Titre</th><th>Pays</th><th>Parution</th><th>Envoyée le</th><th>Statut</th><th>Motif / timbre publié</th></tr></thead>
                    <tbody>
                    <?php foreach ($soumissions as $s): [$libelle, $classe, $icone] = $statuts[$s['statut']]; ?>
                        <tr>
                            <td>
                                <!-- Photo servie par index.php (dossier interdit au web) -->
                                <a href="index.php?page=soumission_photo&amp;id=<?= (int) $s['id_soumission'] ?>" target="_blank" title="Voir la photo">
                                    <img src="index.php?page=soumission_photo&amp;id=<?= (int) $s['id_soumission'] ?>" alt=""
                                        class="rounded border" style="width:48px;height:48px;object-fit:cover" loading="lazy"></a>
                            </td>
                            <td class="fw-semibold"><?= htmlspecialchars($s['titre']) ?></td>
                            <td><?= htmlspecialchars($s['nom_pays']) ?></td>
                            <td><?= $parution($s) ?></td>
                            <td class="text-nowrap"><?= date('d/m/Y', strtotime($s['date_soumission'])) ?></td>
                            <td><span class="statut <?= $classe ?>"><i class="bi <?= $icone ?>"></i><?= $libelle ?></span></td>
                            <td class="small">
                                <?php if ($s['statut'] === 'ACCEPTEE' && $s['id_timbre_cree']): ?>
                                    <a href="index.php?page=timbre&amp;id=<?= (int) $s['id_timbre_cree'] ?>">Voir dans le catalogue</a>
                                <?php elseif ($s['statut'] === 'REFUSEE'): ?>
                                    <?= htmlspecialchars($s['motif_refus'] ?? '') ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <p class="small text-muted"><i class="bi bi-info-circle me-1"></i>Une soumission ne peut être ni modifiée
            ni retirée après l'envoi ; une soumission refusée ne peut pas être corrigée.</p>
    </section>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>