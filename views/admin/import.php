<?php
// ============================================================
// Import API externe — source choisie ($source, SourceImport)
// 1. Choisir un pays  2. Parcourir son catalogue et importer
//    une sélection ou tout le catalogue (doublons écartés)
// 3. Valider
// ============================================================
$pageTitle  = 'Import API externe — Administration';
$titreAdmin = 'Import depuis une source externe';
$actionsTopbar = '<a href="index.php?page=admin_sources" class="btn btn-sm btn-outline-secondary">'
            . '<i class="bi bi-diagram-3 me-1"></i>Gérer les sources</a>'
            . '<a href="index.php?page=admin_validation" class="btn btn-sm btn-admin">'
            . '<i class="bi bi-check2-square me-1"></i>Timbres à valider</a>';
require __DIR__ . '/../layouts/admin_header.php';

$styleStatut = [
    ImportTimbres::NOUVEAU         => ['statut-ok',      'bi-plus-circle'],
    ImportTimbres::TITRE_SIMILAIRE => ['statut-attente', 'bi-exclamation-triangle'],
    ImportTimbres::DEJA_IMPORTE    => ['statut-bloque',  'bi-files'],
    ImportTimbres::EXCLU           => ['statut-bloque',  'bi-slash-circle'],
    ImportTimbres::IMAGE_EXISTANTE => ['statut-bloque',  'bi-images'],
    ImportTimbres::DOUBLON_LOT     => ['statut-bloque',  'bi-intersect'],
];
$compteStatuts = array_count_values(array_column($resultats, 'statut'));
$nbImportables = count(array_filter($resultats, fn($c) => !$c['bloque']));
$devises = ['EUR', 'USD', 'GBP', 'JPY', 'MAD', 'BRL', 'AUD', 'CAD', 'CHF', 'CNY'];
// Pagination du catalogue (chaque source a sa limite : 10 000 résultats pour Commons)
$parPage    = $source->parPage();
$accessible = min($total, $source->rangMax());
$nbPages    = max(1, (int) ceil($accessible / $parPage));
$pageCour   = intdiv((int) $criteres['offset'], $parPage) + 1;
$nomPays    = $paysChoisi['nom_pays'] ?? '';
$fmt        = fn(int $n) => number_format($n, 0, ',', ' ');
// Pays de chaque source à catalogue (Smithsonian, Wikidata), pour la liste des pays.
// null = liste pas encore chargée ; les sources absentes (Commons) proposent tous les pays
$inventaires = [];
foreach ($sourcesImport as $code => $s) {
    if ($s['inventaire'] !== false) {
        $inventaires[$code] = $s['inventaire'] === null ? null : [
            'pays'      => (object) $s['inventaire']['pays'],
            'total'     => $s['inventaire']['total'],
            'sans_pays' => $s['inventaire']['sans_pays'],
            'date'      => date('d/m/Y', strtotime($s['inventaire']['date'])),
        ];
    }
}
?>

<div class="row g-3">
    <!-- ================= 1. RECHERCHE ================= -->
    <div class="col-xl-8">
        <div class="admin-carte h-100">
            <h2 class="admin-carte-titre">1. Choisir un pays : son catalogue de timbres s'affiche</h2>
            <form method="post" action="index.php?page=admin_import_rechercher" class="p-3 pt-2" id="formRecherche">
                <?= csrf_champ() ?>
                <div class="row g-3">
                                        <!-- Source : programmée (models/sources) ET active (table sources) -->
                    <div class="col-md-6">
                        <label for="source" class="form-label small fw-semibold">Source</label>
                        <select name="source" id="source" class="form-select">
                            <?php foreach ($sourcesImport as $code => $s): ?>
                                <?php if (!$s['active']) continue; // source désactivée : pas proposée ?>
                                <option value="<?= $code ?>" data-licence="<?= htmlspecialchars($s['licence']) ?>" data-cle="<?= $s['cle'] ?? '' ?>" data-valeur-cle="<?= htmlspecialchars($s['valeur_cle'] ?? '') ?>"
                                    <?= $criteres['source'] === $code ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($s['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 small text-muted d-flex align-items-end">
                        <span><i class="bi bi-c-circle me-1"></i>Licence : <span id="licenceSource"><?=
                            htmlspecialchars($sourcesImport[$criteres['source']]['licence'] ?? '') ?></span>
                            — auteur et licence sont enregistrés avec le timbre.</span>
                    </div>
                    <!-- Clé d'API (Smithsonian, Europeana) : vérifiée à la recherche, puis gardée dans la session.
                         La clé connue est réaffichée dans la case pour pouvoir la modifier. -->
                    <div class="col-12 js-cle" hidden>
                        <label for="cle_api" class="form-label small fw-semibold">Clé API
                            <span class="js-cle-source" data-source="smithsonian">api.data.gov</span><span class="js-cle-source" data-source="europeana">Europeana</span> *</label>
                        <div class="input-group" style="max-width: 30rem">
                            <input type="password" name="cle_api" id="cle_api" class="form-control" maxlength="64"
                                   autocomplete="off" spellcheck="false">
                            <button type="button" class="btn btn-outline-secondary" id="voirCle"
                                    title="Afficher ou masquer la clé" aria-label="Afficher ou masquer la clé">
                                <i class="bi bi-eye"></i></button>
                        </div>
                        <div class="form-text">
                            <span class="js-cle-session text-success"><i class="bi bi-key me-1"></i>Clé gardée pour cette session.
                                <button type="submit" form="formOublierCle" class="btn btn-link btn-sm p-0 align-baseline">Oublier la clé</button></span>
                            <span class="js-cle-variable text-success"><i class="bi bi-key me-1"></i>Clé lue dans la variable
                                <code>TIMBRES_SMITHSONIAN_KEY</code> de cet ordinateur.</span>
                            Pour la changer, tapez la nouvelle clé puis lancez la recherche : elle est vérifiée, puis gardée
                            jusqu'à votre déconnexion (ni dans le code ni dans la base).
                            <span class="js-cle-source" data-source="smithsonian">Créer ou retrouver une clé :
                            <a href="https://api.data.gov/signup/" target="_blank" rel="noopener">api.data.gov</a>.
                            </span>
                            <span class="js-cle-source" data-source="europeana">Créer ou retrouver une clé :
                            <a href="https://www.europeana.eu/account" target="_blank" rel="noopener">europeana.eu</a>
                            (votre compte → « Manage API keys », clé personnelle gratuite).
                            </span>    
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="id_pays" class="form-label small fw-semibold">Pays *</label>
                        <select name="id_pays" id="id_pays" class="form-select" required>
                            <option value="">— Choisir —</option>
                            <optgroup label="Pays déjà dans le catalogue">
                            <?php foreach ($listePays as $p): ?>
                                <option value="<?= $p['id_pays'] ?>" <?= (int) $criteres['id_pays'] === (int) $p['id_pays'] ? 'selected' : '' ?>
                                        data-code="<?= htmlspecialchars(ImportTimbres::paysParCode($p['code_pays'])['code'] ?? $p['code_pays']) ?>"
                                        data-nom="<?= htmlspecialchars($p['nom_pays'] . ' (' . $p['code_pays'] . ')') ?>">
                                    <?= htmlspecialchars($p['nom_pays']) ?> (<?= htmlspecialchars($p['code_pays']) ?>)
                                </option>
                            <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="Autres pays (ajoutés au premier import)">
                            <?php foreach ($paysAbsents as $code => $nom): ?>
                                <option value="nouveau:<?= $code ?>" <?= $criteres['code_nouveau'] === $code && empty($criteres['autre']) ? 'selected' : '' ?>
                                        data-code="<?= $code ?>" data-nom="<?= htmlspecialchars($nom . ' (' . $code . ')') ?>">
                                        <?= htmlspecialchars($nom) ?> (<?= $code ?>)
                                </option>
                            <?php endforeach; ?>
                            </optgroup>
                            <!-- Smithsonian, Wikidata : timbres dont le pays n'est pas reconnu (rempli par le script) -->
                            <optgroup label="Pays non reconnu">
                                <option value="autre" <?= !empty($criteres['autre']) ? 'selected' : '' ?>>Autre (pays non reconnu)</option>
                            </optgroup>                        </select>
                        <div class="form-text">Commons : tous les pays. Smithsonian, Wikidata, Europeana : seuls les pays où la source
                            a des timbres sont proposés, avec leur nombre de timbres.
                            Un pays pas encore dans le catalogue y est ajouté au premier import.
                            « Autre » : timbres dont le pays n'est pas reconnu (URSS, Bavière…) ; vous choisissez leur pays à l'import.</div>
                        <!-- Liste des pays de la source (texte rempli par le script) et bouton pour la relire -->
                        <div class="form-text js-catalogue" hidden>
                            <i class="bi bi-info-circle me-1"></i><span class="js-inventaire"></span>
                            <button type="submit" class="btn btn-link btn-sm p-0 align-baseline js-actualiser"
                                    formaction="index.php?page=admin_import_actualiser" formnovalidate>Actualiser la liste des pays</button>
                        </div>
                    </div>
                    <div class="col-md-6 js-commons">                        <label for="categorie" class="form-label small fw-semibold">Catégorie Commons</label>
                        <input type="text" name="categorie" id="categorie" class="form-control"
                            value="<?= htmlspecialchars($criteres['categorie']) ?>" placeholder="ex : Stamps of France">
                        <div class="form-text">Proposée selon le pays ; sous-catégories incluses.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="mot_cle" class="form-label small fw-semibold">Filtrer par mot-clé <span class="fw-normal text-muted">(facultatif)</span></label>
                        <input type="text" name="mot_cle" id="mot_cle" class="form-control" maxlength="100"
                               value="<?= htmlspecialchars($criteres['mot_cle']) ?>" placeholder="ex : Marianne, Atomium, Fuji…">
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="devise" class="form-label small fw-semibold">Devise</label>
                        <select name="devise" id="devise" class="form-select">
                            <?php foreach ($devises as $d): ?>
                                <option <?= $criteres['devise'] === $d ? 'selected' : '' ?>><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 js-commons">                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="strict" value="1" id="strict"
                                   <?= !empty($criteres['strict']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="strict"><strong>Mode strict</strong> :
                                seulement les fichiers dont le nom cite le pays (ex. « Stamp of Belgium… »).
                                Beaucoup moins de timbres, mais presque plus de timbres d'autres pays.</label>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-admin mt-3">
                    <i class="bi bi-collection me-1"></i>Afficher le catalogue du pays
                </button>
            </form>
            <!-- « Oublier la clé » : formulaire séparé (un formulaire ne peut pas en contenir un autre) -->
            <form method="post" action="index.php?page=admin_import_oublier_cle" id="formOublierCle" hidden>
                <?= csrf_champ() ?>
            </form>
        </div>
    </div>

    <!-- Règles de contrôle des doublons -->
    <div class="col-xl-4">
        <div class="admin-carte h-100">
            <h2 class="admin-carte-titre"><i class="bi bi-shield-check me-1"></i>Contrôle des doublons</h2>
            <ol class="small px-4 pt-2 mb-2">
                <li><strong>Référence de la source</strong> déjà présente en base → écarté</li>                <li><strong>Référence exclue</strong> (timbre supprimé/rejeté) → écarté</li>
                <li><strong>Image identique</strong> (empreinte SHA-1) même sous un autre nom → écarté</li>
                <li><strong>Même image deux fois</strong> dans les résultats → écarté</li>
                <li><strong>Même titre</strong> dans le pays choisi → signalé, décoché</li>
                <li><strong>Autre pays</strong> dans le nom du fichier (ex. colonies) → signalé, décoché</li>
            </ol>
            <p class="small text-muted px-3">Les contrôles sont refaits au moment de l'import, puis la base
                refuse toute référence en double (clé unique). Les timbres importés restent
                <strong>invisibles</strong> jusqu'à leur validation.</p>
        </div>
    </div>
</div>

<!-- ================= 2. RÉSULTATS ================= -->
<?php if ($resultats): ?>
<section id="resultats" class="mt-4" data-selection>
    <!-- Catalogue complet du pays -->
    <div class="admin-carte p-3 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div>
                <h2 class="h6 fw-bold mb-1">2. Catalogue « <?= htmlspecialchars($nomPays) ?> » :
                    <?= $fmt($total) ?> timbre(s) sur <?= htmlspecialchars($source->nom()) ?></h2>                <div class="small text-muted">
                    Page <?= $pageCour ?> / <?= $fmt($nbPages) ?> —
                    timbres <?= $fmt((int) $criteres['offset'] + 1) ?> à <?= $fmt((int) $criteres['offset'] + count($resultats)) ?>.
                    Choisissez quelques timbres ci-dessous, ou importez tout le catalogue.
                    <?php if (!empty($criteres['strict'])): ?>
                        <br><span class="statut statut-ok"><i class="bi bi-funnel"></i>Mode strict : fichiers dont le nom cite le pays</span>
                    <?php endif; ?>
                                        <?php if ($total > $source->rangMax()): ?>
                        <br><?= htmlspecialchars($source->nom()) ?> ne donne accès qu'aux <?= $fmt($source->rangMax()) ?> premiers résultats :
                        filtrez par mot-clé pour atteindre les autres.
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!empty($criteres['autre'])): ?>
                <div class="ms-auto small text-muted" style="max-width: 22rem">
                    <i class="bi bi-info-circle me-1"></i>« Importer tout » n'est pas proposé ici : ces timbres viennent
                    de pays différents. Cochez ceux d'un même pays, puis choisissez ce pays sous la liste.</div>
            <?php else: ?>            <form method="post" action="index.php?page=admin_import_tout" id="formImportTout" class="ms-auto">
                <?= csrf_champ() ?>
                <button type="submit" class="btn btn-admin" id="btnImportTout"
                        data-confirm="Importer tout le catalogue « <?= htmlspecialchars($nomPays) ?> » (<?= $fmt($accessible) ?> fichiers) ? Les doublons et les timbres d'autres pays sont écartés. Comptez environ 1 seconde par timbre ; vous pouvez arrêter à tout moment."
                        data-confirm-libelle="Tout importer">
                    <i class="bi bi-cloud-download me-1"></i>Importer tout le catalogue (<?= $fmt($accessible) ?>)
                </button>
            </form>
            <?php endif; ?>
        </div>
        <!-- Progression de l'import complet -->
        <div id="progressionImport" class="mt-3" hidden>
            <div class="progress" role="progressbar" aria-label="Progression de l'import">
                <div class="progress-bar progress-bar-striped progress-bar-animated" id="barreImport" style="width: 0%"></div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-3 mt-2 small">
                <span id="texteImport"></span>
                <button type="button" class="btn btn-sm btn-outline-danger ms-auto" id="btnArretImport">
                    <i class="bi bi-stop-circle me-1"></i>Arrêter</button>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <span class="small fw-semibold me-1">Sur cette page :</span>
        <?php foreach ($compteStatuts as $st => $nb): ?>
            <span class="statut <?= $styleStatut[$st][0] ?>"><i class="bi <?= $styleStatut[$st][1] ?>"></i>
                <?= ImportTimbres::LIBELLES[$st] ?> : <?= $nb ?></span>        <?php endforeach; ?>
    </div>
    <p class="small text-muted mb-3">Requête envoyée : <code><?= htmlspecialchars($requete) ?></code></p>

    <form method="post" action="index.php?page=admin_import_importer">
        <?= csrf_champ() ?>
        <div class="d-flex align-items-center gap-3 mb-3">
            <div class="form-check mb-0">
                <input class="form-check-input js-tout-cocher" type="checkbox" id="toutCocher">
                <label class="form-check-label small" for="toutCocher">Tout sélectionner sur cette page (hors doublons)</label>
            </div>
            <?php if (!empty($criteres['autre'])): ?>
                <!-- « Autre » : pays dans lequel la sélection est importée (créé s'il n'est pas encore dans le catalogue) -->
                <div class="ms-auto d-flex align-items-center gap-2">
                    <label for="pays_cible" class="small fw-semibold text-nowrap">Importer dans le pays *</label>
                    <select name="pays_cible" id="pays_cible" class="form-select form-select-sm" required style="max-width: 16rem">
                        <option value="">— Choisir —</option>
                        <optgroup label="Pays déjà dans le catalogue">
                        <?php foreach ($listePays as $p): ?>
                            <option value="<?= $p['id_pays'] ?>"><?= htmlspecialchars($p['nom_pays']) ?> (<?= htmlspecialchars($p['code_pays']) ?>)</option>
                        <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Autres pays (ajoutés au premier import)">
                        <?php foreach ($paysAbsents as $code => $nom): ?>
                            <option value="nouveau:<?= $code ?>"><?= htmlspecialchars($nom) ?> (<?= $code ?>)</option>
                        <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>
            <?php endif; ?>
            <button type="submit" class="btn btn-admin btn-sm <?= empty($criteres['autre']) ? 'ms-auto' : '' ?>" data-besoin-selection>
                <i class="bi bi-cloud-download me-1"></i>Importer la sélection (<span class="js-nb-selection">0</span>)
            </button>
        </div>

        <div class="row g-3">
        <?php $n = 0; foreach ($resultats as $c):
            [$classe, $icone] = $styleStatut[$c['statut']];
            $autrePays = $source->estAutrePays($c, $criteres, $paysChoisi['code_pays'] ?? '');
            $idCase    = 'c' . (++$n);   // la référence (commons:123…) n'est pas un id HTML valable
        ?>
            <div class="col-sm-6 col-lg-4 col-xxl-3 js-carte">
                <label class="card import-resultat h-100 <?= $c['bloque'] ? 'bloque' : '' ?>" for="<?= $idCase ?>">
                    <div class="p-2 pb-0"><img src="<?= htmlspecialchars($c['apercu_url'] ?? $c['image_url']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer"></div>
                    <div class="card-body">
                        <div class="d-flex gap-2 align-items-start">
                            <input class="form-check-input js-ligne mt-1" type="checkbox" name="refs[]"
                                id="<?= $idCase ?>" value="<?= htmlspecialchars($c['ref']) ?>"
                                <?= $c['bloque'] ? 'disabled' : '' ?>
                                <?= $c['statut'] === ImportTimbres::NOUVEAU && !$autrePays && empty($criteres['autre']) ? 'checked' : '' ?>>
                                <div class="fw-semibold"><?= htmlspecialchars($c['titre']) ?></div>
                        </div>
                        <div class="mt-2"><span class="statut <?= $classe ?>"><i class="bi <?= $icone ?>"></i><?= ImportTimbres::LIBELLES[$c['statut']] ?></span></div>
                        <?php if ($autrePays): ?>
                            <div class="mt-1"><span class="statut statut-attente"><i class="bi bi-geo-alt"></i>
                                Autre pays : <?= htmlspecialchars(ImportTimbres::paysDetecte($c)) ?></span></div>
                        <?php endif; ?>
                        <?php if (!empty($criteres['autre'])): ?>
                            <div class="mt-1"><span class="statut statut-attente"><i class="bi bi-geo-alt"></i>
                                Pays indiqué : <?= htmlspecialchars(ImportTimbres::paysDetecte($c)) ?></span></div>
                        <?php endif; ?>                        <?php if ($c['existant']): ?>
                            <div class="mt-1 small">
                                → <a href="index.php?page=admin_timbres_modifier&amp;id=<?= $c['existant']['id_timbre'] ?>" target="_blank">
                                    n°<?= $c['existant']['id_timbre'] ?> « <?= htmlspecialchars(mb_strimwidth($c['existant']['titre'], 0, 40, '…')) ?> »</a>
                            </div>
                        <?php endif; ?>
                        <dl class="row small mb-0 mt-2 text-muted">
                            <dt class="col-5 fw-normal">Année</dt><dd class="col-7 mb-0"><?= $c['annee'] ?: '<em>inconnue</em>' ?></dd>
                            <?php if (!empty($c['valeur'])): ?>
                                <dt class="col-5 fw-normal">Valeur</dt><dd class="col-7 mb-0"><?= number_format($c['valeur'], 2, ',', ' ') ?> <?= htmlspecialchars($c['devise']) ?></dd>
                            <?php endif; ?>
                            <dt class="col-5 fw-normal">Licence</dt><dd class="col-7 mb-0"><?= htmlspecialchars($c['licence'] ?: '—') ?></dd>
                            <dt class="col-5 fw-normal">Auteur</dt><dd class="col-7 mb-0 text-truncate"><?= htmlspecialchars($c['auteur'] ?: '—') ?></dd>
                        </dl>
                        <a href="<?= htmlspecialchars($c['page_url']) ?>" target="_blank" rel="noopener" class="small">
                            Voir sur <?= htmlspecialchars($source->nom()) ?> <i class="bi bi-box-arrow-up-right"></i></a>                    </div>
                </label>
            </div>
        <?php endforeach; ?>
        </div>
    </form>

    <!-- Pagination du catalogue -->
    <?php if ($nbPages > 1): ?>
        <div class="d-flex flex-wrap justify-content-center align-items-center gap-2 mt-3">
            <?php if ($pageCour > 1): ?>
                <form method="post" action="index.php?page=admin_import_rechercher">
                    <?= csrf_champ() ?>
                    <input type="hidden" name="offset" value="<?= ($pageCour - 2) * $parPage ?>">
                    <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-chevron-left"></i> Précédente</button>
                </form>
            <?php endif; ?>
            <form method="post" action="index.php?page=admin_import_rechercher" class="d-flex align-items-center gap-1 small"
                id="formAllerPage" data-par-page="<?= $parPage ?>" data-nb-pages="<?= $nbPages ?>">
                <?= csrf_champ() ?>
                <input type="hidden" name="offset" value="0">
                Page <input type="number" name="numero" min="1" max="<?= $nbPages ?>" value="<?= $pageCour ?>"
                            class="form-control form-control-sm" style="width: 5.5rem" aria-label="Numéro de page">
                / <?= $fmt($nbPages) ?>
                <button type="submit" class="btn btn-outline-secondary btn-sm">Aller</button>
            </form>
            <?php if ($suite !== null): ?>
                <form method="post" action="index.php?page=admin_import_rechercher">
                    <?= csrf_champ() ?>
                    <input type="hidden" name="offset" value="<?= (int) $suite ?>">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Suivante <i class="bi bi-chevron-right"></i></button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
<?php elseif (isset($session['resultats']) && !$rechercheAuto): ?>
    <div class="admin-carte p-4 text-center text-muted mt-4">
        Aucun résultat. Essayez un autre mot-clé ou retirez la catégorie.
    </div>
<?php endif; ?>

<!-- ================= RAPPORT D'IMPORT ================= -->
<?php if ($rapport): ?>
<section id="rapport" class="admin-carte mt-4">
    <h2 class="admin-carte-titre">Rapport du dernier import</h2>
    <div class="table-responsive">
        <table class="table table-admin">
            <thead><tr><th>Img</th><th>Timbre</th><th>Résultat</th></tr></thead>
            <tbody>
            <?php foreach ($rapport['lignes'] as $l): ?>
                <tr>
                    <td><img src="<?= htmlspecialchars($l['image']) ?>" class="miniature" alt="" referrerpolicy="no-referrer"></td>
                    <td><?= htmlspecialchars($l['titre']) ?></td>
                    <td>
                        <?php if ($l['ok']): ?>
                            <span class="statut statut-ok"><i class="bi bi-check-circle"></i><?= htmlspecialchars($l['message']) ?></span>
                            <a href="index.php?page=admin_timbres_modifier&amp;id=<?= $l['id'] ?>" class="small ms-2">Compléter</a>
                        <?php else: ?>
                            <span class="statut statut-bloque"><i class="bi bi-x-circle"></i>Refusé : <?= htmlspecialchars($l['message']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($rapport['importes']): ?>
        <div class="p-3 pt-0">
            <a href="index.php?page=admin_validation" class="btn btn-admin btn-sm">
                3. Vérifier et valider les <?= $rapport['importes'] ?> timbre(s) importé(s) <i class="bi bi-arrow-right"></i></a>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<!-- ================= RÉFÉRENCES EXCLUES ================= -->
<section id="exclusions" class="admin-carte mt-4" data-selection>
    <h2 class="admin-carte-titre">Références exclues des imports</h2>
    <p class="small text-muted px-3 mb-2">Timbres importés puis supprimés ou rejetés : ils ne sont plus proposés.
        Retirez une exclusion pour pouvoir le réimporter.</p>
    <form method="post" action="index.php?page=admin_exclusion_retirer">
        <?= csrf_champ() ?>
        <div class="barre-lot">
            <strong><span class="js-nb-selection">0</span> sélectionnée(s)</strong>
            <button type="submit" class="btn btn-sm btn-outline-dark ms-auto" data-besoin-selection>
                <i class="bi bi-unlock me-1"></i>Rendre importable</button>
        </div>
        <div class="table-responsive">
            <table class="table table-admin">
                <thead>
                    <tr>
                        <th class="col-check"><input class="form-check-input js-tout-cocher" type="checkbox" aria-label="Tout sélectionner"></th>
                        <th>Référence</th><th>Titre</th><th>Motif</th><th>Par</th><th>Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$exclusions): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Aucune référence exclue.</td></tr>
                <?php endif; ?>
                <?php foreach ($exclusions as $e): ?>
                    <tr>
                        <td><input class="form-check-input js-ligne" type="checkbox" name="ids[]" value="<?= $e['id_exclusion'] ?>" aria-label="Sélectionner"></td>
                        <td><code><?= htmlspecialchars($e['ref_externe']) ?></code></td>
                        <td><?= htmlspecialchars($e['titre'] ?? '') ?></td>
                        <td class="small"><?= htmlspecialchars($e['motif'] ?? '') ?></td>
                        <td class="small"><?= htmlspecialchars($e['exclu_par'] ?? '') ?></td>
                        <td class="small text-nowrap"><?= date('d/m/Y H:i', strtotime($e['date_exclusion'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
    <?php
    $outilsTable = 'references_exclues'; $outilsRetour = 'admin_import'; $outilsNb = $nbExclusions;
    require __DIR__ . '/partials/outils_table.php';
    ?>
</section>

<?php
// - choisir un pays pré-remplit sa catégorie Commons et affiche son catalogue
// - « Aller à la page n » calcule l'offset
// - import du catalogue complet : appels successifs, un lot à la fois
$scriptsPage = '<script>(function () {
    var categories = ' . json_encode($categories, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';
    var inventaires = ' . json_encode($inventaires, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';
    var form = document.getElementById("formRecherche");
        var pays = document.getElementById("id_pays"), cat = document.getElementById("categorie");
    var source = document.getElementById("source"), licence = document.getElementById("licenceSource");
    var derniere = categories[pays.value] || "";
    function majSource() {
        var commons = source.value === "commons";
        document.querySelectorAll(".js-commons").forEach(function (el) { el.hidden = !commons; });
        licence.textContent = source.selectedOptions[0] ? source.selectedOptions[0].dataset.licence : "";
            // Clé API : case affichée seulement pour une source qui en exige une
        var etatCle = source.selectedOptions[0] ? source.selectedOptions[0].dataset.cle : "";
        document.querySelector(".js-cle").hidden = !etatCle;
        document.querySelector(".js-cle-session").hidden = etatCle !== "session";
        document.querySelector(".js-cle-variable").hidden = etatCle !== "variable";
        // Libellé, lien et clé de test propres à la source choisie
        document.querySelectorAll(".js-cle-source").forEach(function (el) { el.hidden = el.dataset.source !== source.value; });
        document.getElementById("cle_api").required = !!etatCle;
        document.getElementById("cle_api").disabled = !etatCle;
        // Clé déjà connue (session ou variable) : réaffichée dans la case pour pouvoir la modifier
        document.getElementById("cle_api").value = source.selectedOptions[0] ? source.selectedOptions[0].dataset.valeurCle : "";
    }
    // Bouton oeil : affiche la clé en clair ou en points
    document.getElementById("voirCle").addEventListener("click", function () {
        var champ = document.getElementById("cle_api");
        champ.type = champ.type === "password" ? "text" : "password";
        this.querySelector("i").className = champ.type === "password" ? "bi bi-eye" : "bi bi-eye-slash";
    });
    source.addEventListener("change", majSource);
    majSource();
    // Liste des pays selon la source : Smithsonian et Wikidata ne proposent que leurs pays
    function majPays() {
        var avecCatalogue = Object.prototype.hasOwnProperty.call(inventaires, source.value);
        var inv = avecCatalogue ? inventaires[source.value] : null;
        Array.prototype.forEach.call(pays.options, function (opt) {
            if (opt.value === "autre") {
                var nbAutre = inv ? inv.sans_pays : 0;
                opt.hidden = opt.disabled = !nbAutre;
                opt.textContent = "Autre (pays non reconnu)" + (nbAutre ? " — " + nbAutre + " timbre(s)" : "");
                return;
            }            if (!opt.dataset.code) { return; }
            var nb = inv ? (inv.pays[opt.dataset.code] || 0) : 0;
            opt.hidden = opt.disabled = inv !== null && nb === 0;
            opt.textContent = opt.dataset.nom + (nb > 0 ? " — " + nb + " timbre(s)" : "");
        });
        if (pays.selectedOptions[0] && pays.selectedOptions[0].disabled) { pays.value = ""; }
        pays.querySelectorAll("optgroup").forEach(function (g) { g.hidden = !g.querySelector("option:not([hidden])"); });
        document.querySelector(".js-catalogue").hidden = !avecCatalogue;
        var bouton = document.querySelector(".js-actualiser"), texte = document.querySelector(".js-inventaire");
        if (avecCatalogue && !inv) {
            texte.textContent = "Liste des pays pas encore chargée : tous les pays sont affichés. ";
            bouton.textContent = "Charger la liste des pays (environ 30 secondes)";
        } else if (inv) {
            texte.textContent = inv.total + " timbres, " + Object.keys(inv.pays).length + " pays (liste du " + inv.date + ")"
                + (inv.sans_pays ? ", dont " + inv.sans_pays + " sans pays reconnu (choix « Autre »)" : "") + ". ";
            bouton.textContent = "Actualiser la liste des pays";
        }
    }
    source.addEventListener("change", majPays);
    majPays();
    pays.addEventListener("change", function () {
        if (cat.value === "" || cat.value === derniere) { cat.value = categories[pays.value] || ""; }
        derniere = categories[pays.value] || "";
        // Commons : il faut une catégorie ; Wikidata : le pays suffit
        if (pays.value !== "" && (source.value !== "commons" || cat.value !== "")) { form.requestSubmit(); }
    });
    if (' . ($rechercheAuto ? 'true' : 'false') . ') { form.requestSubmit(); }

    var allerPage = document.getElementById("formAllerPage");
    if (allerPage) {
        allerPage.addEventListener("submit", function () {
            var n = Math.max(1, Math.min(+allerPage.dataset.nbPages, allerPage.numero.value | 0));
            allerPage.offset.value = (n - 1) * allerPage.dataset.parPage;
        });
    }

    var formTout = document.getElementById("formImportTout");
    if (!formTout) { return; }
    var jeton = document.querySelector("meta[name=\"csrf-token\"]").content;
    var bouton = document.getElementById("btnImportTout"), arret = document.getElementById("btnArretImport");
    var zone = document.getElementById("progressionImport"), barre = document.getElementById("barreImport");
    var texte = document.getElementById("texteImport");
    var aTraiter = ' . (int) $accessible . ';
    var bilan = { traites: 0, importes: 0, ecartes: 0, erreurs: 0 }, motifs = {}, offset = 0, stop = false, lents = 0;

    function echapper(s) {
        var div = document.createElement("div");
        div.textContent = s;
        return div.innerHTML;
    }

    function afficher(message) {
        barre.style.width = Math.min(100, Math.round(bilan.traites * 100 / Math.max(1, aTraiter))) + "%";
        // Motifs des refus : « Format non pris en charge (3), Wikimedia a répondu 429 (2) »
        var detail = Object.keys(motifs).map(function (m) { return echapper(m) + " (" + motifs[m] + ")"; }).join(", ");
        texte.innerHTML = (message ? "<strong>" + echapper(message) + "</strong> — " : "")
            + bilan.traites + " / " + aTraiter + " traités : <strong>" + bilan.importes + " importé(s)</strong>, "
            + bilan.ecartes + " écarté(s) (doublons, autres pays), " + bilan.erreurs + " refusé(s)"
            + (detail ? "<br><span class=\"text-muted\">Refus : " + detail + "</span>" : "");
    }

    function terminer(message) {
        barre.classList.remove("progress-bar-animated");
        arret.hidden = true;
        bouton.disabled = false;
        afficher(message);
        if (offset !== null) { bouton.innerHTML = "<i class=\"bi bi-play-circle me-1\"></i>Reprendre l\'import"; }
        else { bouton.hidden = true; }
        if (bilan.importes) {
            texte.innerHTML += " — <a href=\"index.php?page=admin_validation\">valider les timbres importés</a>";
        }
    }

    function lot() {
        var donnees = new FormData();
        donnees.append("csrf_token", jeton);
        donnees.append("offset", offset);
        fetch("index.php?page=admin_import_tout", { method: "POST", body: donnees, credentials: "same-origin" })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.ok) { return terminer("Erreur : " + d.message); }
                ["traites", "importes", "ecartes", "erreurs"].forEach(function (k) { bilan[k] += d[k]; });
                Object.keys(d.motifs || {}).forEach(function (m) { motifs[m] = (motifs[m] || 0) + d.motifs[m]; });
                offset = d.suite;
                if (offset === null) { return terminer("Import terminé"); }
                if (stop) { return terminer("Import arrêté"); }
                if (d.pause === "lent") {
                    // Serveur lent : nouvel essai du même timbre dans 15 s (pas compté comme refus) ;
                    // après 5 pauses d\'affilée sans aucun progrès, on s\'arrête (bouton « Reprendre »)
                    lents = d.traites ? 1 : lents + 1;
                    if (lents > 5) { return terminer("Le serveur ne répond plus : reprenez l\'import plus tard"); }
                    afficher("Serveur lent : nouvel essai dans 15 s…");
                    return setTimeout(function () { stop ? terminer("Import arrêté") : lot(); }, 15000);
                }
                if (d.pause) {
                    // Wikimedia limite le débit : on patiente avant de reprendre au même timbre
                    afficher("Wikimedia demande une pause : reprise dans 60 s…");
                    return setTimeout(function () { stop ? terminer("Import arrêté") : lot(); }, 60000);
                }
                lents = 0;
                afficher("Import en cours…");
                lot();
            })
            .catch(function () { terminer("Connexion interrompue"); });
    }

    // Appelé après la confirmation (admin.js)
    formTout.addEventListener("submit", function (e) {
        e.preventDefault();
        stop = false;
        zone.hidden = false;
        arret.hidden = false;
        arret.disabled = false;
        bouton.disabled = true;
        barre.classList.add("progress-bar-animated");
        afficher("Import en cours…");
        lot();
    });
    arret.addEventListener("click", function () {
        stop = true;
        arret.disabled = true;
        afficher("Arrêt après le lot en cours…");
    });
}());</script>';
require __DIR__ . '/../layouts/admin_footer.php';
?>
