<?php
// ============================================================
// Maquette 7.10 — Panel admin : statistiques
// ============================================================
$pageTitle  = 'Statistiques — Administration';
$titreAdmin = 'Statistiques';
require __DIR__ . '/../layouts/admin_header.php';

// Couleur fixe par continent (palette catégorielle validée, ordre fixe :
// une couleur suit toujours le même continent, quel que soit son rang)
$couleursContinents = [
    'Afrique'     => '#eb6834',
    'Amérique'    => '#2a78d6',
    'Asie'        => '#1baf7a',
    'Europe'      => '#6250d6',
    'Océanie'     => '#eda100',
    'Antarctique' => '#e87ba4',
];
$totalContinents = array_sum(array_column($stats['par_continent'], 'nb'));
$topTimbre = $stats['top_timbres'][0] ?? null;
?>

<!-- Indicateurs clés -->
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="admin-carte admin-kpi">
            <div class="libelle">Total téléchargements</div>
            <div class="valeur"><?= number_format($stats['total_dl'], 0, ',', ' ') ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="admin-carte admin-kpi">
            <div class="libelle">Timbre le + téléchargé</div>
            <div class="valeur texte"><?= $topTimbre ? htmlspecialchars($topTimbre['titre']) : '—' ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="admin-carte admin-kpi">
            <div class="libelle">Pays le plus populaire</div>
            <div class="valeur texte"><?= $stats['top_pays'] ? htmlspecialchars($stats['top_pays']['nom_pays']) : '—' ?></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <!-- Téléchargements par mois -->
    <div class="col-lg-8">
        <div class="admin-carte h-100">
            <h2 class="admin-carte-titre">Téléchargements par mois <small class="text-muted fw-normal">(12 derniers mois)</small></h2>
            <div class="p-3">
                <div class="graphique"><canvas id="grapheMois" role="img"
                    aria-label="Téléchargements par mois sur les 12 derniers mois"></canvas></div>
            </div>
        </div>
    </div>

    <!-- Répartition par continent -->
    <div class="col-lg-4">
        <div class="admin-carte h-100">
            <h2 class="admin-carte-titre">Par continent</h2>
            <div class="p-3">
                <?php if ($totalContinents === 0): ?>
                    <p class="text-muted small text-center py-5 mb-0">Aucun téléchargement pour l'instant.</p>
                <?php else: ?>
                    <div class="graphique" style="height:180px"><canvas id="grapheContinent" role="img"
                        aria-label="Répartition des téléchargements par continent"></canvas></div>
                    <!-- Légende = tableau de valeurs (l'identité n'est jamais portée par la seule couleur) -->
                    <ul class="legende mt-3">
                        <?php foreach ($stats['par_continent'] as $c): ?>
                            <li>
                                <span class="pastille" style="background:<?= $couleursContinents[$c['continent']] ?? '#8b8f99' ?>"></span>
                                <?= htmlspecialchars($c['continent']) ?>
                                <span class="nb"><?= $c['nb'] ?> · <?= round($c['nb'] * 100 / $totalContinents) ?> %</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Top 5 -->
<div class="admin-carte mb-3">
    <h2 class="admin-carte-titre">Top 5 timbres téléchargés</h2>
    <div class="table-responsive">
        <table class="table table-admin">
            <thead><tr><th>Timbre</th><th>Pays</th><th class="text-end">Téléchargements</th></tr></thead>
            <tbody>
            <?php if (!$stats['top_timbres']): ?>
                <tr><td colspan="3" class="text-center text-muted py-4">Aucun téléchargement pour l'instant.</td></tr>
            <?php endif; ?>
            <?php foreach ($stats['top_timbres'] as $t): ?>
                <tr>
                    <td><a href="index.php?page=admin_timbres_modifier&amp;id=<?= $t['id_timbre'] ?>" class="text-decoration-none">
                        <?= htmlspecialchars($t['titre']) ?></a></td>
                    <td><?= htmlspecialchars($t['nom_pays']) ?></td>
                    <td class="text-end"><?= $t['nb'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Origine du catalogue -->
<div class="admin-carte">
    <h2 class="admin-carte-titre">Origine des timbres du catalogue</h2>
    <div class="table-responsive">
        <table class="table table-admin">
            <thead><tr><th>Source</th><th>Statut</th><th class="text-end">Timbres</th></tr></thead>
            <tbody>
            <?php foreach ($stats['par_source'] as $s): ?>
                <tr>
                    <td><?= htmlspecialchars(nom_source($s['source'])) ?></td>                    
                    <td><?= ['VALIDE' => 'Validé', 'EN_ATTENTE' => 'En attente', 'REJETE' => 'Rejeté'][$s['statut']] ?? $s['statut'] ?></td>
                    <td class="text-end"><?= $s['nb'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$donneesMois = [
    'labels' => array_column($stats['par_mois'], 'label'),
    'valeurs' => array_column($stats['par_mois'], 'nb'),
];
$donneesContinent = [
    'labels'   => array_column($stats['par_continent'], 'continent'),
    'valeurs'  => array_map('intval', array_column($stats['par_continent'], 'nb')),
    'couleurs' => array_map(fn($c) => $couleursContinents[$c] ?? '#8b8f99', array_column($stats['par_continent'], 'continent')),
];
$scriptsPage = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var mois = ' . json_encode($donneesMois, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';
    var cont = ' . json_encode($donneesContinent, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = "#5c606a";

    new Chart(document.getElementById("grapheMois"), {
        type: "bar",
        data: { labels: mois.labels, datasets: [{
            label: "Téléchargements", data: mois.valeurs, backgroundColor: "#2a78d6",
            borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: "bottom", maxBarThickness: 28
        }] },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false },
                tooltip: { callbacks: { label: function (c) { return c.parsed.y + " téléchargement(s)"; } } } },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: "#ececee" }, border: { display: false } }
            }
        }
    });

    var canvas = document.getElementById("grapheContinent");
    if (canvas) {
        new Chart(canvas, {
            type: "doughnut",
            data: { labels: cont.labels, datasets: [{
                data: cont.valeurs, backgroundColor: cont.couleurs, borderColor: "#ffffff", borderWidth: 2
            }] },
            options: { maintainAspectRatio: false, cutout: "62%", plugins: { legend: { display: false } } }
        });
    }
}());
</script>';
require __DIR__ . '/../layouts/admin_footer.php';
?>
