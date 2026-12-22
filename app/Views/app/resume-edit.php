<?php
$id = (int)$resume['id'];
$allowedLayouts = (array)($limits['layouts'] ?? ['one_column']);
$targets = array_map(static function ($t) {
    $t['matched'] = json_decode((string)($t['matched_json'] ?? '[]'), true) ?: [];
    $t['missing'] = json_decode((string)($t['missing_json'] ?? '[]'), true) ?: [];
    return $t;
}, $targets ?? []);
?>

<div class="actions no-print mb-2">
    <a class="btn btn-ghost btn-sm" href="<?= url('/resumes') ?>">← All resumes</a>
    <a class="btn btn-ghost btn-sm" href="<?= url('/resume/' . $id . '/preview') ?>">Preview</a>
    <a class="btn btn-ghost btn-sm" href="<?= url('/resume/' . $id . '/print') ?>">Print / PDF</a>
    <a class="btn btn-ghost btn-sm" href="<?= url('/resume/' . $id . '/versions') ?>">Versions</a>
</div>

<div class="tabs" data-tabs>
    <button type="button" data-tab="basics" class="active">Basics</button>
    <button type="button" data-tab="experience">Experience</button>
    <button type="button" data-tab="education">Education</button>
    <button type="button" data-tab="skills">Skills</button>
    <button type="button" data-tab="suggestions">Suggestions (<?= count($suggestions) ?>)</button>
    <button type="button" data-tab="matching">Job match</button>
    <button type="button" data-tab="share">Share</button>
    <?php if (!empty($limits['cover_letters'])): ?><button type="button" data-tab="cover">Cover letter</button><?php endif; ?>
</div>

<div data-panel="basics" class="tab-panel active card">
    <form data-api="PATCH <?= url('/api/resumes/' . $id) ?>">
        <?= csrf_field() ?>
        <div class="form-row">
            <div class="field"><label>Internal title</label><input class="input" name="title" maxlength="160" value="<?= e($resume['title']) ?>"></div>
            <div class="field"><label>Full name</label><input class="input" name="full_name" maxlength="120" value="<?= e($resume['full_name']) ?>"></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Job title</label><input class="input" name="job_title" maxlength="120" value="<?= e($resume['job_title']) ?>"></div>
            <div class="field"><label>Layout</label>
                <select class="input" name="layout_key">
                    <?php foreach (['one_column' => 'ATS one-column', 'classic' => 'Classic', 'modern' => 'Modern'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $resume['layout_key'] === $key ? 'selected' : '' ?> <?= in_array($key, $allowedLayouts, true) ? '' : 'disabled' ?>><?= e($label) ?><?= in_array($key, $allowedLayouts, true) ? '' : ' (Pro)' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="field"><label>Email</label><input class="input" name="email" type="email" maxlength="190" value="<?= e($resume['email']) ?>"></div>
            <div class="field"><label>Phone</label><input class="input" name="phone" maxlength="40" value="<?= e($resume['phone']) ?>"></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Location</label><input class="input" name="location" maxlength="120" value="<?= e($resume['location']) ?>"></div>
            <div class="field"><label>Website</label><input class="input" name="website" maxlength="190" value="<?= e($resume['website']) ?>"></div>
        </div>
        <div class="field"><label>Professional summary</label>
            <textarea class="input" name="summary" maxlength="2000"><?= e($resume['summary']) ?></textarea>
        </div>
        <div class="field"><label>Status</label>
            <select class="input" name="status">
                <?php foreach (['draft', 'completed', 'archived'] as $s): ?>
                    <option value="<?= $s ?>" <?= $resume['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Save basics</button>
    </form>
</div>

<div data-panel="experience" class="tab-panel">
    <?php foreach ($resume['employment'] as $job): ?>
        <div class="card mb-2">
            <div class="item-head">
                <strong><?= e($job['role_title'] ?: $job['company']) ?></strong>
                <span class="muted small"><?= e(format_date($job['start_date'], 'M Y')) ?> – <?= !empty($job['current']) ? 'Present' : e(format_date($job['end_date'], 'M Y')) ?></span>
            </div>
            <div class="muted small"><?= e($job['company']) ?> · <?= e($job['location']) ?></div>
            <?php if ($job['bullets']): ?><ul class="small"><?php foreach ($job['bullets'] as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul><?php endif; ?>
            <form data-api="DELETE <?= url('/api/experience/' . $job['id']) ?>" data-reload class="no-print">
                <?= csrf_field() ?>
                <button class="btn btn-danger btn-sm" data-confirm="Remove this role?">Remove</button>
            </form>
        </div>
    <?php endforeach; ?>
    <form class="card" data-api="POST <?= url('/api/resumes/' . $id . '/experience') ?>" data-reload>
        <?= csrf_field() ?>
        <h3>Add work experience</h3>
        <div class="form-row">
            <div class="field"><label>Company *</label><input class="input" name="company" required maxlength="160"></div>
            <div class="field"><label>Role title</label><input class="input" name="role_title" maxlength="160"></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Start date</label><input class="input" type="date" name="start_date"></div>
            <div class="field"><label>End date (blank if current)</label><input class="input" type="date" name="end_date"></div>
        </div>
        <div class="field checkbox-row"><label><input type="checkbox" name="current" value="1"> Current position</label></div>
        <div class="field"><label>Bullets (one per line — facts you can verify)</label>
            <textarea class="input" name="bullets" rows="4" placeholder="Led a weekly stand-up that exposed blockers two days earlier."></textarea>
        </div>
        <button class="btn btn-primary" type="submit">Add experience</button>
    </form>
</div>

<div data-panel="education" class="tab-panel">
    <?php foreach ($resume['education'] as $edu): ?>
        <div class="card mb-2">
            <strong><?= e($edu['institution']) ?></strong>
            <div class="muted small"><?= e(trim($edu['degree'] . ' ' . $edu['field'])) ?> · <?= e(format_date($edu['start_date'], 'Y')) ?> – <?= e(format_date($edu['end_date'], 'Y')) ?></div>
            <form data-api="DELETE <?= url('/api/education/' . $edu['id']) ?>" data-reload class="no-print">
                <?= csrf_field() ?>
                <button class="btn btn-danger btn-sm" data-confirm="Remove this education entry?">Remove</button>
            </form>
        </div>
    <?php endforeach; ?>
    <form class="card" data-api="POST <?= url('/api/resumes/' . $id . '/education') ?>" data-reload>
        <?= csrf_field() ?>
        <h3>Add education</h3>
        <div class="form-row">
            <div class="field"><label>Institution *</label><input class="input" name="institution" required maxlength="160"></div>
            <div class="field"><label>Degree</label><input class="input" name="degree" maxlength="120"></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Field of study</label><input class="input" name="field" maxlength="120"></div>
            <div class="field"><label>Location</label><input class="input" name="location" maxlength="120"></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Start</label><input class="input" type="date" name="start_date"></div>
            <div class="field"><label>End</label><input class="input" type="date" name="end_date"></div>
        </div>
        <div class="field"><label>Details</label><textarea class="input" name="details" rows="2" maxlength="2000"></textarea></div>
        <button class="btn btn-primary" type="submit">Add education</button>
    </form>
</div>

<div data-panel="skills" class="tab-panel card">
    <div class="keyword-chips mb-2">
        <?php foreach ($resume['skills'] as $skill): ?>
            <form data-api="DELETE <?= url('/api/skill/' . $skill['id']) ?>" data-reload style="display:inline;">
                <?= csrf_field() ?>
                <span class="chip"><?= e($skill['name']) ?>
                    <button class="btn btn-danger btn-sm" style="padding:0 .35rem;" data-confirm="Remove skill?" aria-label="Remove skill">×</button>
                </span>
            </form>
        <?php endforeach; ?>
    </div>
    <form data-api="POST <?= url('/api/resumes/' . $id . '/skills') ?>" data-reload class="form-row" style="align-items:end;">
        <?= csrf_field() ?>
        <div class="field"><label>Skill name *</label><input class="input" name="name" required maxlength="80"></div>
        <div class="field"><label>Category</label><input class="input" name="category" maxlength="60" placeholder="Tools · Methods · Languages"></div>
        <button class="btn btn-primary" type="submit">Add skill</button>
    </form>
    <p class="hint small">Only list skills you can demonstrate. Honest levels matter more than a long keyword list.</p>
</div>

<div data-panel="suggestions" class="tab-panel card">
    <div class="notice">Suggestions are wording aids, not facts. Accept only bullets matching your real experience, and replace placeholder metrics with verified figures or remove them.</div>
    <form data-api="POST <?= url('/api/resumes/' . $id . '/suggestions') ?>" class="actions mb-2">
        <?= csrf_field() ?>
        <select class="input" name="section_type" style="max-width:220px;">
            <option value="experience">Experience bullets</option>
            <option value="summary">Summary</option>
            <option value="skills">Skills phrasing</option>
        </select>
        <button class="btn btn-primary" type="submit">Generate local suggestions</button>
    </form>
    <?php if (!$suggestions): ?>
        <p class="muted small">No pending suggestions yet. Generate wording for a section above.</p>
    <?php endif; ?>
    <?php foreach ($suggestions as $sug): ?>
        <div class="card mb-2" style="box-shadow:none;">
            <div class="actions" style="justify-content:space-between;">
                <strong><?= e($sug['title']) ?> <span class="status-pill status-<?= e($sug['status']) ?>"><?= e($sug['status']) ?></span></strong>
                <span class="small muted"><?= e($sug['source']) ?></span>
            </div>
            <p class="small"><?= e($sug['body']) ?></p>
            <?php if ($sug['status'] === 'pending'): ?>
                <div class="actions no-print">
                    <button class="btn btn-primary btn-sm" data-suggestion-action="<?= url('/api/suggestions/' . $sug['id'] . '/accept') ?>">Accept into resume</button>
                    <button class="btn btn-ghost btn-sm" data-suggestion-action="<?= url('/api/suggestions/' . $sug['id'] . '/reject') ?>">Reject</button>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<div data-panel="matching" class="tab-panel">
    <form class="card" data-api="POST <?= url('/api/resumes/' . $id . '/targets') ?>">
        <?= csrf_field() ?>
        <h3>Paste a job description</h3>
        <div class="form-row">
            <div class="field"><label>Company</label><input class="input" name="company" maxlength="160"></div>
            <div class="field"><label>Role title</label><input class="input" name="title" maxlength="160"></div>
        </div>
        <div class="field"><label>Description * (20+ characters)</label>
            <textarea class="input" name="description" required minlength="20" maxlength="8000" rows="6"></textarea>
        </div>
        <button class="btn btn-primary" type="submit">Analyze overlap</button>
        <p class="hint small">Local keyword indicator only; not an official ATS score.</p>
    </form>
    <?php foreach (array_slice($targets, 0, 5) as $target): ?>
        <div class="card mt-2">
            <div class="actions" style="justify-content:space-between;">
                <strong><?= e($target['title'] ?: 'Target') ?> · <?= e($target['company']) ?></strong>
                <span class="status-pill"><?= (int)$target['match_score'] ?>% overlap</span>
            </div>
            <div class="score-bar mt-1"><span style="width:<?= (int)$target['match_score'] ?>%"></span></div>
            <?php if ($target['matched']): ?>
                <div class="keyword-chips"><?php foreach ($target['matched'] as $m): ?><span class="chip match"><?= e($m) ?></span><?php endforeach; ?></div>
            <?php endif; ?>
            <?php if ($target['missing']): ?>
                <p class="small muted mt-1">Consider addressing:
                    <?php foreach ($target['missing'] as $m): ?><span class="chip miss"><?= e($m) ?></span><?php endforeach; ?>
                </p>
            <?php endif; ?>
            <form data-api="DELETE <?= url('/api/targets/' . $target['id']) ?>" data-reload class="no-print">
                <?= csrf_field() ?>
                <button class="btn btn-danger btn-sm">Delete analysis</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>

<div data-panel="share" class="tab-panel card">
    <h3>Private share link</h3>
    <p class="muted small">Anyone with the random link can view a read-only page. Revoke it any time; expired links stop working.</p>
    <form data-api="POST <?= url('/api/resumes/' . $id . '/shares') ?>" data-reload class="actions mb-2">
        <?= csrf_field() ?>
        <button class="btn btn-primary" type="submit">Create share link</button>
        <span class="small muted">Active links: <?= count(array_filter($shares, static fn($s) => empty($s['revoked_at']) && (empty($s['expires_at']) || strtotime($s['expires_at']) > time()))) ?> / <?= (int)($limits['max_share_links'] ?? 1) ?></span>
    </form>
    <table class="data">
        <thead><tr><th>Created</th><th>Expires</th><th>Views</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($shares as $share): ?>
            <tr>
                <td class="small"><?= e(format_date($share['created_at'], 'M j, Y')) ?></td>
                <td class="small"><?= $share['expires_at'] ? e(format_date($share['expires_at'], 'M j, Y')) : 'No expiry' ?></td>
                <td><?= (int)$share['view_count'] ?></td>
                <td><?= $share['revoked_at'] ? '<span class="status-pill status-rejected">Revoked</span>' : '<span class="status-pill status-completed">Active</span>' ?></td>
                <td>
                    <?php if (!$share['revoked_at']): ?>
                        <form data-api="POST <?= url('/api/shares/' . $share['id'] . '/revoke') ?>" data-reload>
                            <?= csrf_field() ?>
                            <button class="btn btn-danger btn-sm" data-confirm="Revoke this share link? Existing viewers will be blocked.">Revoke</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (!empty($limits['cover_letters'])): ?>
<div data-panel="cover" class="tab-panel card">
    <h3>Cover letter</h3>
    <form data-api="POST <?= url('/api/resumes/' . $id . '/cover-letters') ?>" data-reload class="actions">
        <?= csrf_field() ?>
        <button class="btn btn-primary" type="submit">Generate draft from resume</button>
    </form>
    <p class="hint small">Template draft you must personalize before sending.</p>
</div>
<?php endif; ?>
