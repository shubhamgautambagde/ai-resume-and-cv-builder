<div class="hero">
    <h1>403 — Access denied</h1>
    <p class="lead"><?= e($message ?? 'You are not allowed to view this page.') ?></p>
    <div class="hero-actions">
        <a class="btn btn-primary" href="<?= url('/dashboard') ?>">Go to dashboard</a>
    </div>
</div>
