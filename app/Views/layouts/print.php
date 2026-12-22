<?php $noindex = true; require APP_ROOT . '/app/Views/partials/head.php'; ?>
<main class="container-narrow" style="padding:1.4rem 0;">
    <div class="actions no-print" style="margin-bottom:1rem; justify-content:flex-end;">
        <button class="btn btn-primary btn-sm" data-print>Print / Save as PDF</button>
        <a class="btn btn-ghost btn-sm" href="<?= url('/resumes') ?>">Back to resumes</a>
    </div>
    <?= $content ?>
</main>
<?php require APP_ROOT . '/app/Views/partials/foot.php'; ?>
