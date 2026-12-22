<div class="notice warn no-print">Unsaved guest draft. <a href="<?= url('/register') ?>">Create an account</a> to persist this resume.</div>
<div class="sheet">
    <header class="res-header">
        <h2><?= e($draft['full_name'] ?: 'Your name') ?></h2>
        <?php if (!empty($draft['job_title'])): ?><div class="role"><?= e($draft['job_title']) ?></div><?php endif; ?>
        <div class="res-contact"><?= e(trim(($draft['email'] ?? '') . ' · ' . ($draft['phone'] ?? '') . ' · ' . ($draft['location'] ?? ''), ' ·')) ?></div>
    </header>
    <?php if (!empty($draft['summary'])): ?>
        <section class="res-section"><h3>Professional summary</h3><p><?= nl2br(e($draft['summary'])) ?></p></section>
    <?php endif; ?>
    <?php if (!empty($draft['skills'])): ?>
        <section class="res-section"><h3>Skills</h3>
            <ul class="res-skills-list">
                <?php foreach ($draft['skills'] as $skill): ?><li><?= e(is_array($skill) ? ($skill['name'] ?? '') : $skill) ?></li><?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</div>
