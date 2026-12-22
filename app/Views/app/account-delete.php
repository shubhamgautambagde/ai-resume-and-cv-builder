<div class="card" style="max-width:560px;">
    <h3>Delete account</h3>
    <div class="notice warn">
        This deactivates your account and marks personal content for removal per the retention policy.
        Export your data first if you need a copy.
    </div>
    <p><a class="btn btn-ghost" href="<?= url('/account/export') ?>">Download my data export</a></p>
    <form method="post" action="<?= url('/account/delete') ?>" data-confirm="Permanently deactivate this account? This cannot be undone from the UI.">
        <?= csrf_field() ?>
        <div class="field"><label>Confirm with your password</label>
            <input class="input" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-danger" type="submit">Deactivate account</button>
    </form>
</div>
