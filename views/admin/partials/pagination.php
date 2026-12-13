<?php
// ============================================================
// Pagination admin (conserve les filtres de l'URL)
// Variables : $page, $pages, $pagePagination (route admin)
// ============================================================
if ($pages <= 1) {
    return;
}
$debut = max(1, $page - 2);
$fin   = min($pages, $page + 2);
?>
<nav aria-label="Pagination" class="d-flex justify-content-center mt-3">
    <ul class="pagination pagination-sm pagination-admin mb-0">
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= htmlspecialchars(admin_url($pagePagination, ['p' => $page - 1], true)) ?>"
               aria-label="Page précédente">&laquo;</a>
        </li>
        <?php if ($debut > 1): ?>
            <li class="page-item"><a class="page-link" href="<?= htmlspecialchars(admin_url($pagePagination, ['p' => 1], true)) ?>">1</a></li>
            <?php if ($debut > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
        <?php endif; ?>
        <?php for ($i = $debut; $i <= $fin; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= htmlspecialchars(admin_url($pagePagination, ['p' => $i], true)) ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>
        <?php if ($fin < $pages): ?>
            <?php if ($fin < $pages - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
            <li class="page-item"><a class="page-link" href="<?= htmlspecialchars(admin_url($pagePagination, ['p' => $pages], true)) ?>"><?= $pages ?></a></li>
        <?php endif; ?>
        <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= htmlspecialchars(admin_url($pagePagination, ['p' => $page + 1], true)) ?>"
               aria-label="Page suivante">&raquo;</a>
        </li>
    </ul>
</nav>
