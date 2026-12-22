<?php $noindex = true; require APP_ROOT . '/app/Views/partials/head.php'; ?>
<header class="site-header no-print">
    <div class="container bar">
        <a class="brand" href="<?= url('/') ?>">Resume<span>Forge</span></a>
        <div class="actions">
            <button class="btn btn-primary btn-sm" data-print>Print / Save as PDF</button>
        </div>
    </div>
</header>
<main class="container-narrow" style="padding:1.6rem 0 3rem;">
    <?= $content ?>
    <p class="small muted" style="text-align:center; margin-top:1.5rem;">
        Shared privately with a secure link. Hosted by <?= e(app_name()) ?>.
    </p>
</main>
<?php require APP_ROOT . '/app/Views/partials/foot.php'; ?>
