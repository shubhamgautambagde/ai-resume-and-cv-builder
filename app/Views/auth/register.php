<h1>Create your account</h1>
<p class="muted small">Free plan: three resumes, local wording suggestions and one share link.</p>
<form method="post" action="<?= url('/register') ?>">
    <?= csrf_field() ?>
    <div class="field">
        <label for="full_name">Full name</label>
        <input class="input" id="full_name" name="full_name" required minlength="2" maxlength="120" value="<?= e(old('full_name')) ?>" autocomplete="name">
    </div>
    <div class="field">
        <label for="email">Email</label>
        <input class="input" id="email" name="email" type="email" required maxlength="190" value="<?= e(old('email')) ?>" autocomplete="email">
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input class="input" id="password" name="password" type="password" required minlength="10" autocomplete="new-password">
        <p class="hint">At least 10 characters, with upper and lower case and a digit.</p>
    </div>
    <div class="field">
        <label for="password_confirmation">Confirm password</label>
        <input class="input" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
    </div>
    <button class="btn btn-primary btn-block" type="submit">Create account</button>
</form>
<p class="auth-alt">Already registered? <a href="<?= url('/login') ?>">Sign in</a></p>
