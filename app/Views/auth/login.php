<h1>Sign in</h1>
<p class="muted small">Welcome back. Save and restore your resumes and versions.</p>
<form method="post" action="<?= url('/login') ?>">
    <?= csrf_field() ?>
    <div class="field">
        <label for="email">Email</label>
        <input class="input" id="email" name="email" type="email" required value="<?= e(old('email')) ?>" autocomplete="email">
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input class="input" id="password" name="password" type="password" required autocomplete="current-password">
    </div>
    <button class="btn btn-primary btn-block" type="submit">Sign in</button>
</form>
<p class="auth-alt">
    No account yet? <a href="<?= url('/register') ?>">Create one free</a> ·
    <a href="<?= url('/forgot') ?>">Forgot password?</a>
</p>
