<?php $noindex = true; require APP_ROOT . '/app/Views/partials/head.php'; ?>
<div class="admin-shell">
    <aside class="admin-sidebar no-print">
        <strong style="color:#fff; display:block; padding:.4rem .75rem .8rem;">Administration</strong>
        <a href="<?= url('/admin') ?>" class="<?= ($activeNav ?? '') === 'admin' ? 'active' : '' ?>">Overview</a>
        <a href="<?= url('/admin/users') ?>" class="<?= ($activeNav ?? '') === 'users' ? 'active' : '' ?>">Users</a>
        <a href="<?= url('/admin/resumes') ?>" class="<?= ($activeNav ?? '') === 'resumes' ? 'active' : '' ?>">Resumes</a>
        <a href="<?= url('/admin/audits') ?>" class="<?= ($activeNav ?? '') === 'audits' ? 'active' : '' ?>">Audit log</a>
        <a href="<?= url('/admin/settings') ?>" class="<?= ($activeNav ?? '') === 'settings' ? 'active' : '' ?>">Settings</a>
        <hr style="border-color:#374151; margin:.8rem .4rem;">
        <a href="<?= url('/dashboard') ?>">← Back to app</a>
    </aside>
    <main class="admin-main">
        <div class="app-topbar no-print">
            <h1 style="margin:0;"><?= e($pageTitle ?? 'Administration') ?></h1>
        </div>
        <?php require APP_ROOT . '/app/Views/partials/flash.php'; ?>
        <?= $content ?>
    </main>
</div>
<?php require APP_ROOT . '/app/Views/partials/foot.php'; ?>
