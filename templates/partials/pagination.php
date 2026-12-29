<?php
/**
 * Newer and older links under a post list. A side with nowhere to go is left out.
 *
 * Required in scope:
 *   $pageBase     string  the list's own address, with no trailing slash
 *   $currentPage  int
 *   $totalPages   int
 */

use CMS\Helpers;

if ($totalPages > 1):
?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($currentPage > 1): ?>
    <a href="<?= Helpers::e($pageBase . ($currentPage === 2 ? '/' : '/page/' . ($currentPage - 1) . '/')) ?>"
       class="pagination__prev" rel="prev">Newer posts</a>
    <?php endif; ?>

    <span class="pagination__info">Page <?= $currentPage ?> of <?= $totalPages ?></span>

    <?php if ($currentPage < $totalPages): ?>
    <a href="<?= Helpers::e($pageBase . '/page/' . ($currentPage + 1) . '/') ?>"
       class="pagination__next" rel="next">Older posts</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
