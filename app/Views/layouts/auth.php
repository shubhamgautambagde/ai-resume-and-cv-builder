<?php $noindex = true; require APP_ROOT . '/app/Views/partials/head.php'; ?>
<div class="auth-wrap">
    <div>
        <div style="text-align:center; margin-bottom:1.2rem;">
            <a class="brand" href="<?= url('/') ?>">Resume<span>Forge</span></a>
        </div>
        <div class="auth-card">
            <?php require APP_ROOT . '/app/Views/partials/flash.php'; ?>
            <?= $content ?>
            <div class="auth-alt">
                <a href="<?= url('/') ?>">← Back to home</a>
            </div>
        </div>
    </div>
</div>
<?php require APP_ROOT . '/app/Views/partials/foot.php'; ?>
