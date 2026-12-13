<?php
// ============================================================
// Carte d'un timbre (maquettes 7.1 et 7.2)
// Variables : $t (ligne timbre + nom_pays)
//             $actionCarte 'detail' (accueil) | 'telecharger' (catalogue)
// ============================================================
$annee = $t['date_parution'] ? date('Y', strtotime($t['date_parution'])) : null;
$valeurTxt = number_format((float) $t['valeur'], 2, ',', ' ') . ' ' . ($t['devise'] === 'EUR' ? '€' : htmlspecialchars($t['devise']));
?>
<article class="carte-timbre">
    <a href="index.php?page=timbre&amp;id=<?= $t['id_timbre'] ?>" class="visuel" tabindex="-1" aria-hidden="true">
        <?php if ($t['image_url']): ?>
            <img src="<?= APP_URL ?>/assets/<?= htmlspecialchars($t['image_url']) ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="text-muted small">image</span>
        <?php endif; ?>
    </a>
    <a href="index.php?page=timbre&amp;id=<?= $t['id_timbre'] ?>" class="titre"><?= htmlspecialchars($t['titre']) ?></a>
    <?php if (($actionCarte ?? 'detail') === 'detail'): ?>
        <div class="meta"><?= htmlspecialchars($t['nom_pays']) ?><?= $annee ? ' · ' . $annee : '' ?></div>
        <div class="valeur"><?= $valeurTxt ?></div>
        <a href="index.php?page=timbre&amp;id=<?= $t['id_timbre'] ?>" class="btn btn-sm btn-contour w-100">Voir le détail</a>
    <?php else: ?>
        <div class="meta mb-2"><?= htmlspecialchars($t['nom_pays']) ?><?= $annee ? ' · ' . $annee : '' ?> · <?= $valeurTxt ?></div>
        <?php if ($t['est_disponible']): ?>
            <a href="index.php?page=telecharger&amp;id=<?= $t['id_timbre'] ?>" class="btn btn-sm btn-contour w-100">
                <i class="bi bi-download me-1"></i>Télécharger</a>
        <?php else: ?>
            <button type="button" class="btn btn-sm btn-contour w-100" disabled>Indisponible</button>
        <?php endif; ?>
    <?php endif; ?>
</article>
