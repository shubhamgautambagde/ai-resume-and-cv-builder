<section class="section">
    <h1>Pricing</h1>
    <p class="muted">Prices, currency and feature limits are configurable by the site owner. No payment is collected on this build until a gateway is configured.</p>
    <div class="grid-3 mt-2">
        <?php foreach ($plans as $plan):
            $limits = json_decode((string)($plan['limits_json'] ?? '{}'), true) ?: [];
            $features = json_decode((string)($plan['features_json'] ?? '[]'), true) ?: [];
            $featured = ($plan['key'] ?? '') === 'pro';
        ?>
        <div class="card price-card <?= $featured ? 'featured' : '' ?>">
            <h3><?= e($plan['name'] ?? $plan['key']) ?></h3>
            <div class="price"><?= format_money((string)($plan['price_monthly'] ?? '0.00'), $plan['currency'] ?? null) ?><span class="small muted">/month</span></div>
            <ul>
                <?php foreach ($features as $feature): ?><li><?= e($feature) ?></li><?php endforeach; ?>
                <li class="small muted">Resumes: <?= e((string)($limits['max_resumes'] ?? 'unlimited')) ?></li>
                <li class="small muted">Suggestions / month: <?= e((string)($limits['suggestions_per_month'] ?? 0)) ?></li>
            </ul>
            <?php if (\App\Core\Auth::check()): ?>
                <a class="btn <?= $featured ? 'btn-primary' : 'btn-ghost' ?> btn-block" href="<?= url('/billing') ?>">Manage plan</a>
            <?php else: ?>
                <a class="btn <?= $featured ? 'btn-primary' : 'btn-ghost' ?> btn-block" href="<?= url('/register') ?>"><?= $featured ? 'Try Pro' : 'Start free' ?></a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <p class="small muted mt-3">Billing requires an authorized payment gateway with verified webhooks; see the administrator setup guide. This instance shows plan limits without charging cards.</p>
</section>
