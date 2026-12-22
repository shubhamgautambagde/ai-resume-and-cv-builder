<div class="auth-wrap">
    <div class="auth-card">
        <h1>Check your entries</h1>
        <p><?= e($message ?? 'Some entries need correction before continuing.') ?></p>
        <button class="btn btn-primary btn-block" onclick="history.back()">Go back</button>
    </div>
</div>
