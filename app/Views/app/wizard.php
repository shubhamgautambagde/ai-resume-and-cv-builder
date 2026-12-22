<?php $allowedLayouts = (array)($limits['layouts'] ?? ['one_column']); ?>

<?php if ($isGuest): ?>
    <div class="notice warn">You are browsing as a guest: entries are kept only in this browser session.
        <a href="<?= url('/register') ?>">Create a free account</a> or <a href="<?= url('/login') ?>">sign in</a> to save resumes, versions and share links.</div>
<?php endif; ?>

<div class="steps no-print">
    <span class="step" data-step-index>1 · Basics</span>
    <span class="step" data-step-index>2 · Summary</span>
    <span class="step" data-step-index>3 · Role & skills</span>
    <span class="step" data-step-index>4 · Review</span>
</div>

<form data-api="POST <?= url('/api/resumes') ?>" class="card">
    <div data-step-panel class="tab-panel active">
        <h3>Contact details</h3>
        <div class="form-row">
            <div class="field"><label>Title (internal)</label><input class="input" name="title" required maxlength="160" placeholder="e.g. Marketing manager — Acme"></div>
            <div class="field"><label>Full name</label><input class="input" name="full_name" required minlength="2" maxlength="120" autocomplete="name"></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Target job title</label><input class="input" name="job_title" maxlength="120" placeholder="e.g. Senior UX Designer"></div>
            <div class="field"><label>Layout</label>
                <select class="input" name="layout_key">
                    <?php foreach (['one_column' => 'ATS one-column (recommended)', 'classic' => 'Classic', 'modern' => 'Modern'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= in_array($key, $allowedLayouts, true) ? '' : 'disabled' ?>><?= e($label) ?><?= in_array($key, $allowedLayouts, true) ? '' : ' (Pro)' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="field"><label>Email</label><input class="input" name="email" type="email" maxlength="190"></div>
            <div class="field"><label>Phone</label><input class="input" name="phone" maxlength="40"></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Location</label><input class="input" name="location" maxlength="120"></div>
            <div class="field"><label>Website / LinkedIn</label><input class="input" name="website" maxlength="190" placeholder="https://…"></div>
        </div>
        <button class="btn btn-primary" type="button" data-step-next>Next</button>
    </div>

    <div data-step-panel class="tab-panel">
        <h3>Professional summary</h3>
        <div class="field">
            <label>2–4 factual sentences</label>
            <textarea class="input" name="summary" maxlength="2000" placeholder="e.g. Operations coordinator with 4 years in logistics, experienced in scheduling vendors and tracking KPIs. Replace this text with verified facts."></textarea>
            <p class="hint">Avoid invented awards or percentages. Add measurable facts you can defend in an interview.</p>
        </div>
        <div class="actions">
            <button class="btn btn-ghost" type="button" data-step-prev>Back</button>
            <button class="btn btn-primary" type="button" data-step-next>Next</button>
        </div>
    </div>

    <div data-step-panel class="tab-panel">
        <h3>Role keywords and skills</h3>
        <p class="muted small">These help the matcher and suggestion engine. Full work history and education are added on the editor after creating the resume.</p>
        <div class="field"><label>Key skills (comma separated)</label><input class="input" name="skills_hint" placeholder="Excel, scheduling, stakeholder communication"></div>
        <div class="actions">
            <button class="btn btn-ghost" type="button" data-step-prev>Back</button>
            <button class="btn btn-primary" type="button" data-step-next>Next</button>
        </div>
    </div>

    <div data-step-panel class="tab-panel">
        <h3>Review and create</h3>
        <p class="muted small">Create the resume, then use the editor to add work history, education and skills, generate wording suggestions and match job descriptions.</p>
        <div class="actions">
            <button class="btn btn-ghost" type="button" data-step-prev>Back</button>
            <button class="btn btn-primary" type="submit">Create my resume</button>
        </div>
    </div>
</form>
