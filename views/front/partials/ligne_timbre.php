<?php
// ============================================================
// Un timbre par ligne : image à gauche, informations à droite
// (accueil, catalogue, Mon catalogue)
// Variables : $t            timbre + nom_pays + drapeau_url
//             $idsCatalogue identifiants des timbres de « Mon catalogue »
//                           (en clés du tableau, vide pour un visiteur)
//             $avecSelection true : case à cocher reliée au formulaire #formSelection
// ============================================================

// Message après « Ajouter / Retirer » : lu une seule fois par page,
// puis affiché sur la ligne du timbre concerné
if (!isset($messageTimbre)) {
    $messageTimbre = $_SESSION['message_timbre'] ?? [];
    unset($_SESSION['message_timbre']);
}

$idT           = (int) $t['id_timbre'];
$valeurTxt     = number_format((float) $t['valeur'], 2, ',', ' ') . ' ' . ($t['devise'] === 'EUR' ? '€' : htmlspecialchars($t['devise']));
$aDrapeau      = !empty($t['drapeau_url']) && is_file(ROOT_PATH . '/assets/' . $t['drapeau_url']);
$dansCatalogue = isset($idsCatalogue[$idT]);
$urlDetail     = 'index.php?page=timbre&amp;id=' . $idT;
// Page actuelle (avec ses filtres) : on y revient après « Ajouter à mon catalogue »
$retourPage    = ($_SERVER['QUERY_STRING'] ?? '') ?: 'page=accueil';
?>
<article class="ligne-timbre" id="timbre-<?= $idT ?>">
    <?php if (!empty($avecSelection)): ?>
        <input type="checkbox" name="ids[]" value="<?= $idT ?>" form="formSelection"
            class="form-check-input case-selection" aria-label="Sélectionner « <?= htmlspecialchars($t['titre']) ?> »">
    <?php endif; ?>
    <a href="<?= $urlDetail ?>" class="visuel" tabindex="-1" aria-hidden="true">
        <?php if ($t['image_url']): ?>
            <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($t['image_url']) ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="text-muted small">image</span>
        <?php endif; ?>
    </a>

    <div class="infos">
        <a href="<?= $urlDetail ?>" class="titre"><?= htmlspecialchars($t['titre']) ?></a>
        <div class="pays">
            <?php if ($aDrapeau): ?>
                <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($t['drapeau_url']) ?>" class="drapeau petit" alt="">
            <?php endif; ?>
            <?= htmlspecialchars($t['nom_pays']) ?>
        </div>

        <dl class="details">
            <dt>Date de parution</dt>
            <dd><?= date_parution_texte($t) ?: '—' ?></dd>
            <dt>Valeur</dt>
            <dd><?= $valeurTxt ?></dd>
        </dl>

        <?php if ($t['description']): ?>
            <p class="description"><?= nl2br(htmlspecialchars($t['description'])) ?></p>
        <?php endif; ?>
        <?php if (!empty($t['licence'])): ?>
            <p class="credit">
                Image : <?= htmlspecialchars($t['auteur'] ?: 'auteur inconnu') ?> — <?= htmlspecialchars($t['licence']) ?>
                <?php if ($t['source_url']): ?>
                    (<a href="<?= htmlspecialchars($t['source_url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars(nom_source($t['source'])) ?></a>)
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <div class="actions">
            <?php if ($t['est_disponible']): ?>
                <a href="index.php?page=telecharger&amp;id=<?= $idT ?>" class="btn btn-sombre btn-sm">
                    <i class="bi bi-download me-1"></i>Télécharger</a>
            <?php else: ?>
                <button type="button" class="btn btn-sombre btn-sm" disabled>Indisponible</button>
            <?php endif; ?>

            <?php if (!empty($_SESSION['user_id'])): ?>
                <form method="post" action="index.php?page=favori">
                    <?= csrf_champ() ?>
                    <input type="hidden" name="id" value="<?= $idT ?>">
                    <input type="hidden" name="retour" value="<?= htmlspecialchars($retourPage) ?>">
                    <button type="submit" class="btn btn-contour btn-sm">
                        <?php if ($dansCatalogue): ?>
                            <i class="bi bi-bookmark-check-fill me-1"></i>Retirer de mon catalogue
                        <?php else: ?>
                            <i class="bi bi-bookmark-plus me-1"></i>Ajouter à mon catalogue
                        <?php endif; ?>
                    </button>
                </form>
            <?php elseif (empty($_SESSION['admin'])): ?>
                <a href="index.php?page=connexion" class="btn btn-contour btn-sm" title="Connectez-vous pour ajouter ce timbre à votre catalogue">
                    <i class="bi bi-bookmark-plus me-1"></i>Ajouter à mon catalogue</a>
            <?php endif; ?>

            <?php if (($messageTimbre['id'] ?? 0) === $idT): ?>
                <span class="message-ok"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($messageTimbre['texte']) ?></span>
            <?php endif; ?>
        </div>
    </div>
</article>