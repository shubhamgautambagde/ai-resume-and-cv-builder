<h1>Reset password</h1>
<p class="muted small">Enter your account email and we will send a time-limited reset link.</p>
<form method="post" action="<?= url('/forgot') ?>">
    <?= csrf_field() ?>
    <div class="field">
        <label for="email">Email</label>
        <input class="input" id="email" name="email" type="email" required value="<?= e(old('email')) ?>" autocomplete="email">
    </div>
    <button class="btn btn-primary btn-block" type="submit">Send reset link</button>
</form>
<p class="auth-alt"><a href="<?= url('/login') ?>">Back to sign in</a></p>
