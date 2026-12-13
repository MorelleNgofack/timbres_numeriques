<?php
// ============================================================
// Maquette 7.3 — Détail d'un timbre
// ============================================================
$pageTitle = $timbre['titre'] . ' — ' . APP_NAME;
require __DIR__ . '/../layouts/header.php';
$valeurTxt = number_format((float) $timbre['valeur'], 2, ',', ' ') . ' ' . ($timbre['devise'] === 'EUR' ? '€' : htmlspecialchars($timbre['devise']));
$aDrapeau  = !empty($timbre['drapeau_url']) && is_file(ROOT_PATH . '/assets/' . $timbre['drapeau_url']);
?>

<div class="conteneur">
    <nav class="fil-ariane" aria-label="Fil d'Ariane">
        <a href="index.php?page=accueil">Accueil</a> &gt;
        <a href="index.php?page=timbres">Timbres</a> &gt;
        <a href="index.php?page=timbres&amp;pays%5B%5D=<?= $timbre['id_pays'] ?>"><?= htmlspecialchars($timbre['nom_pays']) ?></a> &gt;
        <strong class="text-dark"><?= htmlspecialchars($timbre['titre']) ?></strong>
    </nav>

    <?php if ($succes): ?>
        <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
            <?= htmlspecialchars($succes) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endif; ?>
    <?php if (($timbre['statut'] ?? 'VALIDE') !== 'VALIDE'): ?>
        <div class="alert alert-warning py-2">Aperçu administrateur : ce timbre n'est pas encore publié.</div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-5">
            <div class="grande-image">
                <?php if ($timbre['image_url']): ?>
                    <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($timbre['image_url']) ?>" alt="<?= htmlspecialchars($timbre['titre']) ?>">
                <?php else: ?>
                    <span class="text-muted">grande image du timbre</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-7">
            <h1 class="h3 fw-bold mb-2"><?= htmlspecialchars($timbre['titre']) ?></h1>
            <div class="d-flex align-items-center gap-2 mb-3 text-muted">
                <?php if ($aDrapeau): ?>
                    <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($timbre['drapeau_url']) ?>" class="drapeau petit" alt="">
                <?php else: ?>
                    <span class="drapeau petit" aria-hidden="true"></span>
                <?php endif; ?>
                <?= htmlspecialchars($timbre['nom_pays']) ?>
            </div>

            <dl class="row infos-timbre mb-0" style="max-width:420px">
                <dt class="col-6">Date de parution :</dt>
                <dd class="col-6"><?= date_parution_texte($timbre) ?: '—' ?></dd>
                <dt class="col-6">Valeur :</dt>
                <dd class="col-6"><?= $valeurTxt ?></dd>
                <dt class="col-6">Disponibilité :</dt>
                <dd class="col-6">
                    <?php if ($timbre['est_disponible']): ?>
                        <span class="en-ligne"><i class="bi bi-check-circle me-1"></i>En ligne</span>
                    <?php else: ?>
                        <span class="text-danger"><i class="bi bi-x-circle me-1"></i>Indisponible</span>
                    <?php endif; ?>
                </dd>
            </dl>

            <hr>
            <h2 class="h6 fw-bold">Description</h2>
            <p class="text-muted"><?= $timbre['description'] ? nl2br(htmlspecialchars($timbre['description'])) : 'Aucune description.' ?></p>
            <?php if (!empty($timbre['licence'])): ?>
                <p class="small text-muted">
                    Image : <?= htmlspecialchars($timbre['auteur'] ?: 'auteur inconnu') ?> — <?= htmlspecialchars($timbre['licence']) ?>
                    <?php if ($timbre['source_url']): ?>
                        (<a href="<?= htmlspecialchars($timbre['source_url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars(nom_source($timbre['source'])) ?></a>)
                        <?php endif; ?>
                </p>
            <?php endif; ?>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <?php if ($timbre['est_disponible']): ?>
                    <a href="index.php?page=telecharger&amp;id=<?= $timbre['id_timbre'] ?>" class="btn btn-sombre px-4">
                        <i class="bi bi-download me-1"></i>Télécharger</a>
                <?php endif; ?>

                <?php if (!empty($_SESSION['user_id'])): ?>
                    <form method="post" action="index.php?page=favori">
                        <?= csrf_champ() ?>
                        <input type="hidden" name="id" value="<?= $timbre['id_timbre'] ?>">
                        <button type="submit" class="btn btn-contour px-4">
                            <?php if ($estFavori): ?>
                                <i class="bi bi-bookmark-check-fill me-1"></i>Retirer de mon catalogue
                            <?php else: ?>
                                <i class="bi bi-bookmark-plus me-1"></i>Ajouter à mon catalogue
                            <?php endif; ?>
                        </button>
                    </form>
                <?php elseif (empty($_SESSION['admin'])): ?>
                    <a href="index.php?page=connexion" class="btn btn-contour px-4" title="Connectez-vous pour ajouter ce timbre à votre catalogue">
                        <i class="bi bi-bookmark-plus me-1"></i>Ajouter à mon catalogue</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($similaires): ?>
        <h2 class="titre-section">Timbres similaires</h2>
        <div class="row g-3">
            <?php foreach ($similaires as $s): ?>
                <div class="col-6 col-md-4 col-lg">
                    <a href="index.php?page=timbre&amp;id=<?= $s['id_timbre'] ?>" class="carte-timbre carte-mini text-decoration-none">
                        <span class="visuel">
                            <?php if ($s['image_url']): ?>
                                <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($s['image_url']) ?>" alt="" loading="lazy">
                            <?php endif; ?>
                        </span>
                        <span class="titre"><?= htmlspecialchars($s['titre']) ?></span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
