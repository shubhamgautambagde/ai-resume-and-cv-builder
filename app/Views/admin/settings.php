<form class="card mb-2" method="post" action="<?= url('/admin/settings') ?>">
    <?= csrf_field() ?>
    <h3>Branding &amp; feature flags</h3>
    <div class="form-row">
        <div class="field"><label>Site name</label><input class="input" name="app_name" maxlength="80" value="<?= e($settings['app.name']) ?>"></div>
        <div class="field"><label>Brand color</label><input class="input" name="brand_color" maxlength="16" value="<?= e($settings['app.brand_color']) ?>"></div>
    </div>
    <div class="form-row">
        <div class="field"><label>Suggestion provider</label>
            <select class="input" name="ai_provider">
                <option value="local" <?= $settings['ai.provider'] === 'local' ? 'selected' : '' ?>>Local templates (no external key)</option>
                <option value="openai_compatible" <?= $settings['ai.provider'] === 'openai_compatible' ? 'selected' : '' ?>>OpenAI-compatible API (configure key in config.php)</option>
            </select>
        </div>
        <div class="field checkbox-row" style="padding-top:1.6rem;">
            <label><input type="checkbox" name="maintenance" value="1" <?= !empty($settings['maintenance.enabled']) ? 'checked' : '' ?>> Maintenance mode flag</label>
        </div>
    </div>
    <button class="btn btn-primary" type="submit">Save settings</button>
</form>

<div class="card mb-2">
    <h3>Plans (read-only limits)</h3>
    <table class="data">
        <thead><tr><th>Key</th><th>Name</th><th>Price</th><th>Limits</th></tr></thead>
        <tbody>
        <?php foreach ($plans as $p): ?>
            <tr>
                <td><?= e($p['key']) ?></td>
                <td><?= e($p['name']) ?></td>
                <td><?= format_money((string)$p['price_monthly'], $p['currency']) ?></td>
                <td class="small muted"><?= e(mb_substr((string)$p['limits_json'], 0, 160)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Secrets and integrations</h3>
    <p class="small muted">
        Provider API keys, SMTP passwords and gateway credentials are <strong>not</strong> stored in this UI.
        Set them in <code>config/config.php</code> or environment variables (see README “Integrations”).
        Current billing gateway: <code><?= e($settings['billing.gateway']) ?></code> (none configured by default).
    </p>
</div>
