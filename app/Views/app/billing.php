<?php if ($gateway === 'none' || $gateway === ''): ?>
    <div class="notice warn">
        Online checkout is <strong>not configured</strong> on this instance. No payment can be processed here;
        plan limits below reflect configuration only. An authorized gateway with verified webhooks is required before selling anything.
    </div>
<?php endif; ?>

<div class="grid-3">
    <?php foreach ($plans as $plan):
        $limits = json_decode((string)($plan['limits_json'] ?? '{}'), true) ?: [];
        $features = json_decode((string)($plan['features_json'] ?? '[]'), true) ?: [];
        $isCurrent = $plan['key'] === $currentPlanKey;
    ?>
    <div class="card price-card <?= $isCurrent ? 'featured' : '' ?>">
        <h3><?= e($plan['name']) ?> <?php if ($isCurrent): ?><span class="status-pill status-completed">Current</span><?php endif; ?></h3>
        <div class="price"><?= format_money((string)$plan['price_monthly'], $plan['currency']) ?><span class="small muted">/month</span></div>
        <ul>
            <?php foreach ($features as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
            <li class="small muted">Resumes: <?= e((string)($limits['max_resumes'] ?? '—')) ?></li>
            <li class="small muted">Suggestions / month: <?= e((string)($limits['suggestions_per_month'] ?? 0)) ?></li>
        </ul>
        <?php if (!$isCurrent): ?>
            <form method="post" action="<?= url('/billing/checkout') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="plan" value="<?= e($plan['key']) ?>">
                <button class="btn btn-ghost btn-block" type="submit">Switch to <?= e($plan['name']) ?></button>
            </form>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<div class="card mt-3">
    <h3>This month's usage</h3>
    <?php if (!$usage): ?><p class="muted small">No events recorded yet.</p><?php else: ?>
        <table class="data">
            <thead><tr><th>Event</th><th>Records</th><th>Units</th></tr></thead>
            <tbody>
            <?php foreach ($usage as $u): ?>
                <tr><td><?= e($u['event_type']) ?></td><td><?= (int)$u['events'] ?></td><td><?= (int)$u['units'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <p class="small muted mt-2">Active subscription: <?= $sub ? e($sub['status'] . ' · ' . $sub['plan_key']) : 'none (free plan)' ?></p>
</div>
