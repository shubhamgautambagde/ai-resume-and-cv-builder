<div class="hero">
    <h1>404 — Page not found</h1>
    <p class="lead"><?= e($message ?? 'The page you requested does not exist or was moved.') ?></p>
    <div class="hero-actions">
        <a class="btn btn-primary" href="<?= url('/') ?>">Back to home</a>
        <a class="btn btn-ghost" href="<?= url('/login') ?>">Sign in</a>
    </div>
</div>
