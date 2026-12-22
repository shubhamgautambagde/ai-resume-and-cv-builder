<?php
/** @var int $total @var int $page @var int $perPage @var string $queryBase */
$pages = max(1, (int)ceil($total / $perPage));
if ($pages <= 1) { return; }
?>
<nav class="pagination" aria-label="Pagination">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
        <?php $sep = ($i > 1 && str_contains((string)$queryBase, '?')) ? '&' : '?'; ?>
        <?php if ($i === $page): ?>
            <span class="current"><?= $i ?></span>
        <?php else: ?>
            <a href="<?= e(url($queryBase . $sep . 'page=' . $i)) ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>
</nav>
