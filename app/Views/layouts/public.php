<?php require APP_ROOT . '/app/Views/partials/head.php'; ?>
<header class="site-header">
    <div class="container bar">
        <a class="brand" href="<?= url('/') ?>">Resume<span>Forge</span></a>
        <nav class="nav-links" aria-label="Main navigation">
            <a href="<?= url('/features') ?>" class="<?= ($activeNav ?? '') === 'features' ? 'active' : '' ?>">Features</a>
            <a href="<?= url('/pricing') ?>" class="<?= ($activeNav ?? '') === 'pricing' ? 'active' : '' ?>">Pricing</a>
            <a href="<?= url('/faq') ?>" class="<?= ($activeNav ?? '') === 'faq' ? 'active' : '' ?>">FAQ</a>
            <a href="<?= url('/contact') ?>" class="<?= ($activeNav ?? '') === 'contact' ? 'active' : '' ?>">Contact</a>
        </nav>
        <div class="actions no-print">
            <?php if (\App\Core\Auth::check()): ?>
                <a class="btn btn-ghost btn-sm" href="<?= url('/dashboard') ?>">Dashboard</a>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= url('/login') ?>">Sign in</a>
                <a class="btn btn-primary btn-sm" href="<?= url('/register') ?>">Free account</a>
            <?php endif; ?>
            <button class="nav-toggle" aria-label="Toggle menu">☰</button>
        </div>
    </div>
</header>

<main class="container">
    <?php require APP_ROOT . '/app/Views/partials/flash.php'; ?>
    <?= $content ?>
</main>

<footer class="site-footer no-print">
    <div class="container bar">
        <div>© <?= date('Y') ?> <?= e(app_name()) ?>. Replace branding, support email and legal pages under owner review.</div>
        <div>
            <a href="<?= url('/privacy') ?>">Privacy</a>
            <a href="<?= url('/terms') ?>">Terms</a>
            <a href="<?= url('/contact') ?>">Help</a>
        </div>
    </div>
</footer>
<?php require APP_ROOT . '/app/Views/partials/foot.php'; ?>
