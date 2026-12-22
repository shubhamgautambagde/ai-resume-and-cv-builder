<div class="actions no-print mb-2">
    <a class="btn btn-ghost btn-sm" href="<?= url('/resume/' . $resume['id']) ?>">← Back to editor</a>
    <a class="btn btn-primary btn-sm" href="<?= url('/resume/' . $resume['id'] . '/print') ?>">Open print view</a>
    <a class="btn btn-ghost btn-sm" href="<?= url('/api/resumes/' . $resume['id'] . '/export') ?>">Download JSON</a>
</div>
<?php require APP_ROOT . '/app/Views/partials/resume-render.php'; ?>
