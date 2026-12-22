<div class="card" style="max-width:560px;">
    <h3>Profile</h3>
    <form method="post" action="<?= url('/account/profile') ?>">
        <?= csrf_field() ?>
        <div class="field"><label>Full name</label>
            <input class="input" name="full_name" required minlength="2" maxlength="120" value="<?= e($user['full_name']) ?>">
        </div>
        <div class="field"><label>Headline</label>
            <input class="input" name="headline" maxlength="160" value="<?= e($user['headline']) ?>">
        </div>
        <div class="field muted small">Email: <?= e($user['email']) ?></div>
        <button class="btn btn-primary" type="submit">Save profile</button>
    </form>
</div>
<div class="card mt-2" style="max-width:560px;">
    <h3>Data</h3>
    <p class="muted small">Export everything tied to your account as JSON.</p>
    <a class="btn btn-ghost" href="<?= url('/account/export') ?>">Download account export</a>
</div>
