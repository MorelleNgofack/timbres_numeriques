<?php
// ============================================================
// Barre de sélection de timbres, page par page
// (catalogue et Mon catalogue). Les cases des lignes sont reliées
// à ce formulaire par l'attribut form="formSelection".
// Variables : $actionCatalogue  'ajouter' (catalogue) | 'retirer' (Mon catalogue)
//             $messageSelection message après une action (sans JavaScript)
// ============================================================
?>
<form method="post" action="index.php?page=selection" id="formSelection" class="barre-selection">
    <?= csrf_champ() ?>
    <input type="hidden" name="retour" value="<?= htmlspecialchars($_SERVER['QUERY_STRING'] ?? '') ?>">
    <div class="form-check mb-0">
        <input type="checkbox" class="form-check-input" id="toutSelectionner">
        <label class="form-check-label" for="toutSelectionner">Tout sélectionner sur cette page</label>
    </div>
    <div class="d-flex flex-wrap gap-2 ms-auto">
        <button type="submit" name="action" value="telecharger" class="btn btn-sombre btn-sm" disabled>
            <i class="bi bi-download me-1"></i>Télécharger la sélection (<span class="nb-selection">0</span>)</button>
        <?php if ($actionCatalogue === 'retirer'): ?>
            <button type="submit" name="action" value="retirer" class="btn btn-contour btn-sm" disabled>
                <i class="bi bi-bookmark-dash me-1"></i>Retirer la sélection de mon catalogue</button>
        <?php elseif (!empty($_SESSION['user_id']) || empty($_SESSION['admin'])): ?>
            <button type="submit" name="action" value="ajouter" class="btn btn-contour btn-sm" disabled>
                <i class="bi bi-bookmark-plus me-1"></i>Ajouter la sélection à mon catalogue</button>
        <?php endif; ?>
    </div>
    <div class="message-ok w-100" role="status" <?= $messageSelection ? '' : 'hidden' ?>>
        <i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($messageSelection) ?>
    </div>
</form>