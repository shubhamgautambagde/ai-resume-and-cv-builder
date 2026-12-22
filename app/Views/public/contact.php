<section class="section container-narrow">
    <h1>Contact &amp; help</h1>
    <p class="muted">Questions about the tool, billing or data? Send a message and the support owner responds at the address configured in settings.</p>
    <form method="post" action="<?= url('/contact') ?>" class="card mt-2">
        <?= csrf_field() ?>
        <div class="form-row">
            <div class="field">
                <label for="name">Your name</label>
                <input class="input" id="name" name="name" required maxlength="120" value="<?= e(old('name')) ?>">
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input class="input" id="email" name="email" type="email" required maxlength="190" value="<?= e(old('email')) ?>">
            </div>
        </div>
        <div class="field">
            <label for="subject">Subject</label>
            <input class="input" id="subject" name="subject" required maxlength="190" value="<?= e(old('subject')) ?>">
        </div>
        <div class="field">
            <label for="body">Message</label>
            <textarea class="input" id="body" name="body" required minlength="10" maxlength="4000"><?= e(old('body')) ?></textarea>
        </div>
        <button class="btn btn-primary" type="submit">Send message</button>
    </form>
</section>
