<div class="hero">
    <h1>Something went wrong</h1>
    <p class="lead"><?= e($message ?? 'The server could not complete your request. Please try again in a moment.') ?></p>
    <div class="hero-actions">
        <a class="btn btn-primary" href="<?= url('/') ?>">Back to home</a>
    </div>
</div>
