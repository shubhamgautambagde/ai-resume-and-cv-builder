<div class="card" style="max-width:560px;">
    <h3>Change password</h3>
    <form method="post" action="<?= url('/account/password') ?>">
        <?= csrf_field() ?>
        <div class="field"><label>Current password</label>
            <input class="input" name="current_password" type="password" required autocomplete="current-password">
        </div>
        <div class="field"><label>New password</label>
            <input class="input" name="password" type="password" required minlength="10" autocomplete="new-password">
            <p class="hint">At least 10 characters, upper/lower case and a digit.</p>
        </div>
        <div class="field"><label>Confirm new password</label>
            <input class="input" name="password_confirmation" type="password" required autocomplete="new-password">
        </div>
        <button class="btn btn-primary" type="submit">Update password</button>
    </form>
    <p class="small muted mt-2">Other active sessions are revoked when the password changes.
        <a href="<?= url('/account/sessions') ?>">Review sessions</a>.</p>
</div>
