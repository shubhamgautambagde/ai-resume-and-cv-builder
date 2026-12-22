<h1>Choose a new password</h1>
<?php if (empty($validToken)): ?>
    <p class="flash flash-warning">This reset link is invalid or has expired. Request a new one below.</p>
    <p class="auth-alt"><a class="btn btn-primary" href="<?= url('/forgot') ?>">Request a new link</a></p>
<?php else: ?>
<form method="post" action="<?= url('/reset') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="field">
        <label for="password">New password</label>
        <input class="input" id="password" name="password" type="password" required minlength="10" autocomplete="new-password">
        <p class="hint">At least 10 characters, with upper and lower case and a digit.</p>
    </div>
    <div class="field">
        <label for="password_confirmation">Confirm new password</label>
        <input class="input" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
    </div>
    <button class="btn btn-primary btn-block" type="submit">Update password</button>
</form>
<?php endif; ?>
