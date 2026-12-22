<div class="auth-wrap">
    <div class="auth-card">
        <h1>Page expired</h1>
        <p><?= e($message ?? 'Your session expired. Please reload the page and try again.') ?></p>
        <a class="btn btn-primary btn-block" href="<?= url('/dashboard') ?>">Reload</a>
    </div>
</div>
