<?php
/** @var array<string, mixed> $resume Assembled resume data. */
$layout = $resume['layout_key'] ?? 'one_column';
$employment = $resume['employment'] ?? [];
$education = $resume['education'] ?? [];
$skills = $resume['skills'] ?? [];
$customSections = array_values(array_filter($resume['sections'] ?? [], static fn($s) => ($s['section_type'] ?? '') === 'custom'));
?>
<div class="sheet layout-<?= e($layout) ?>">
    <header class="res-header">
        <?php if (!empty($resume['full_name'])): ?><h2><?= e($resume['full_name']) ?></h2><?php endif; ?>
        <?php if (!empty($resume['job_title'])): ?><div class="role"><?= e($resume['job_title']) ?></div><?php endif; ?>
        <div class="res-contact">
            <?php $contact = array_filter([
                $resume['email'] ?? '', $resume['phone'] ?? '', $resume['location'] ?? '', $resume['website'] ?? '',
            ]); ?>
            <?= e(implode(' · ', $contact)) ?>
        </div>
    </header>

    <?php if (!empty($resume['summary'])): ?>
        <section class="res-section">
            <h3>Professional summary</h3>
            <p><?= nl2br(e($resume['summary'])) ?></p>
        </section>
    <?php endif; ?>

    <?php if ($employment): ?>
        <section class="res-section">
            <h3>Experience</h3>
            <?php foreach ($employment as $job): ?>
                <div class="res-item">
                    <div class="item-head">
                        <div>
                            <span class="item-title"><?= e($job['role_title'] ?: $job['company']) ?></span>
                            <?php if (!empty($job['company']) && $job['role_title']): ?>
                                <span class="muted"> — <?= e($job['company']) ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="item-meta">
                            <?= e(format_date($job['start_date'], 'M Y')) ?>
                            – <?= !empty($job['current']) ? 'Present' : e(format_date($job['end_date'], 'M Y')) ?>
                            <?php if (!empty($job['location'])): ?> · <?= e($job['location']) ?><?php endif; ?>
                        </span>
                    </div>
                    <?php if (!empty($job['bullets'])): ?>
                        <ul>
                            <?php foreach ($job['bullets'] as $bullet): ?>
                                <?php if (trim((string)$bullet) !== ''): ?><li><?= e($bullet) ?></li><?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($education): ?>
        <section class="res-section">
            <h3>Education</h3>
            <?php foreach ($education as $edu): ?>
                <div class="res-item">
                    <div class="item-head">
                        <div class="item-title"><?= e($edu['institution']) ?></div>
                        <span class="item-meta">
                            <?= e(format_date($edu['start_date'], 'M Y')) ?>
                            – <?= e(format_date($edu['end_date'], 'M Y')) ?>
                        </span>
                    </div>
                    <div class="muted small">
                        <?= e(trim(($edu['degree'] ?? '') . ' ' . ($edu['field'] ?? ''))) ?>
                        <?php if (!empty($edu['location'])): ?> · <?= e($edu['location']) ?><?php endif; ?>
                    </div>
                    <?php if (!empty($edu['details'])): ?><p class="small muted"><?= nl2br(e($edu['details'])) ?></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($skills): ?>
        <section class="res-section">
            <h3>Skills</h3>
            <ul class="res-skills-list">
                <?php foreach ($skills as $skill): ?>
                    <li><?= e($skill['name']) ?><?php if (!empty($skill['category']) && $skill['category'] !== 'General'): ?>
                        <span class="muted"> (<?= e($skill['category']) ?>)</span><?php endif; ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php foreach ($customSections as $section): ?>
        <section class="res-section">
            <h3><?= e($section['title'] ?: 'Section') ?></h3>
            <?php if (!empty($section['content'])): ?><p><?= nl2br(e($section['content'])) ?></p><?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
