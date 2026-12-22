<?php $noindex = true; require APP_ROOT . '/app/Views/partials/head.php'; ?>
<div class="app-shell">
    <aside class="app-sidebar no-print">
        <a class="brand" href="<?= url('/dashboard') ?>">Resume<span>Forge</span></a>
        <a href="<?= url('/dashboard') ?>" class="<?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="<?= url('/resumes') ?>" class="<?= ($activeNav ?? '') === 'resumes' ? 'active' : '' ?>">My resumes</a>
        <a href="<?= url('/wizard') ?>" class="<?= ($activeNav ?? '') === 'wizard' ? 'active' : '' ?>">New resume</a>
        <a href="<?= url('/billing') ?>" class="<?= ($activeNav ?? '') === 'billing' ? 'active' : '' ?>">Plans & billing</a>
        <hr style="border-color:#334155; margin:.8rem .4rem;">
        <a href="<?= url('/account/profile') ?>">Profile</a>
        <a href="<?= url('/account/security') ?>">Security</a>
        <a href="<?= url('/account/sessions') ?>">Sessions</a>
        <a href="<?= url('/account/delete') ?>">Delete account</a>
        <form method="post" action="<?= url('/logout') ?>">
            <?= csrf_field() ?>
            <button class="btn btn-ghost btn-sm btn-block" type="submit" style="margin-top:.6rem;">Sign out</button>
        </form>
    </aside>
    <main class="app-main">
        <div class="app-topbar no-print">
            <h1 style="margin:0;"><?= e($pageTitle ?? 'Workspace') ?></h1>
            <div class="actions">
                <span class="small muted"><?= e(\App\Core\Auth::user()['full_name'] ?? '') ?></span>
                <a class="btn btn-primary btn-sm" href="<?= url('/wizard') ?>">+ New resume</a>
            </div>
        </div>
        <?php require APP_ROOT . '/app/Views/partials/flash.php'; ?>
        <?= $content ?>
    </main>
</div>
<?php require APP_ROOT . '/app/Views/partials/foot.php'; ?>
