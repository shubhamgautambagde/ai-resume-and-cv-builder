<?php require APP_ROOT . '/app/Views/partials/resume-render.php'; ?>
<p class="small muted" style="margin-top:1rem;">
    Shared view · <?= (int)($share['view_count'] ?? 0) ?> view<?= (int)($share['view_count'] ?? 0) === 1 ? '' : 's' ?>
    <?php if (!empty($share['expires_at'])): ?> · expires <?= e(format_date($share['expires_at'], 'M j, Y')) ?><?php endif; ?>
</p>
