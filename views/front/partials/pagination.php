<?php
// ============================================================
// Pagination du site public (maquettes 7.2 et 7.6)
// Variables : $page, $pages, $routePagination
// Les filtres présents dans l'URL sont conservés.
// ============================================================
if ($pages <= 1) {
    return;
}
$urlPage = function (int $p) use ($routePagination): string {
    $params = $_GET;
    unset($params['page'], $params['recherche']);
    $params['p'] = $p;
    return htmlspecialchars('index.php?' . http_build_query(['page' => $routePagination] + $params));
};
$debut = max(1, $page - 2);
$fin   = min($pages, $page + 2);
?>
<nav aria-label="Pagination" class="d-flex justify-content-center mt-4">
    <ul class="pagination pagination-site mb-0">
        <?php if ($page > 1): ?>
            <li class="page-item"><a class="page-link" href="<?= $urlPage($page - 1) ?>" aria-label="Page précédente">&laquo;</a></li>
        <?php endif; ?>
        <?php if ($debut > 1): ?>
            <li class="page-item"><a class="page-link" href="<?= $urlPage(1) ?>">1</a></li>
            <?php if ($debut > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
        <?php endif; ?>
        <?php for ($i = $debut; $i <= $fin; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= $urlPage($i) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
            </li>
        <?php endfor; ?>
        <?php if ($fin < $pages): ?>
            <?php if ($fin < $pages - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
            <li class="page-item"><a class="page-link" href="<?= $urlPage($pages) ?>"><?= $pages ?></a></li>
        <?php endif; ?>
        <?php if ($page < $pages): ?>
            <li class="page-item"><a class="page-link" href="<?= $urlPage($page + 1) ?>" aria-label="Page suivante">&raquo;</a></li>
        <?php endif; ?>
    </ul>
</nav>
