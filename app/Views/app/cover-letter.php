<div class="actions no-print mb-2">
    <a class="btn btn-ghost btn-sm" href="<?= url('/resume/' . $resume['id']) ?>">← Back to editor</a>
</div>

<?php if (!$canUse): ?>
    <div class="notice warn">Cover letters are a Pro feature. <a href="<?= url('/billing') ?>">View plans</a>.</div>
<?php else: ?>
    <form class="card mb-2" data-api="POST <?= url('/api/resumes/' . $resume['id'] . '/cover-letters') ?>">
        <?= csrf_field() ?>
        <h3>Generate draft from this resume</h3>
        <p class="muted small">The draft combines your job title and skills. Personalize employer-specific details before sending.</p>
        <button class="btn btn-primary" type="submit">Generate cover-letter draft</button>
    </form>
<?php endif; ?>

<?php foreach ($letters as $letter): ?>
    <div class="sheet mb-2">
        <h2><?= e($letter['title']) ?></h2>
        <p><?= e($letter['salutation']) ?></p>
        <p><?= nl2br(e($letter['body'])) ?></p>
        <p>Kind regards,<br><?= e($resume['full_name']) ?></p>
        <div class="actions no-print mt-2">
            <button class="btn btn-ghost btn-sm" data-print>Print / PDF</button>
        </div>
    </div>
<?php endforeach; ?>
<?php if (!$letters): ?><div class="empty-state">No cover letters yet.</div><?php endif; ?>
