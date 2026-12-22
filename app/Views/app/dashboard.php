<div class="stats-grid">
    <div class="stat-card"><div class="num"><?= (int)$stats['total'] ?></div><div class="label">Resumes</div></div>
    <div class="stat-card"><div class="num"><?= (int)$stats['draft'] ?></div><div class="label">Drafts</div></div>
    <div class="stat-card"><div class="num"><?= (int)$stats['suggestions_pending'] ?></div><div class="label">Suggestions to review</div></div>
    <div class="stat-card"><div class="num"><?= (int)$stats['active_shares'] ?></div><div class="label">Active share links</div></div>
</div>

<div class="card mb-2">
    <div class="actions" style="justify-content:space-between;">
        <h3 style="margin:0;">Recent resumes</h3>
        <a class="btn btn-primary btn-sm" href="<?= url('/wizard') ?>">New resume</a>
    </div>
    <?php if (!$recent): ?>
        <div class="empty-state">No resumes yet. Start the wizard to create your first one.</div>
    <?php else: ?>
        <table class="data mt-2">
            <thead><tr><th>Title</th><th>Role</th><th>Status</th><th>Updated</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recent as $row): ?>
                <tr>
                    <td><?= e($row['title']) ?></td>
                    <td><?= e($row['job_title']) ?></td>
                    <td><span class="status-pill status-<?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                    <td class="small muted"><?= e(format_date($row['updated_at'], 'M j, Y')) ?></td>
                    <td><a class="btn btn-ghost btn-sm" href="<?= url('/resume/' . $row['id']) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Monthly usage</h3>
    <?php if (!$usage): ?>
        <p class="muted small">No usage recorded this month yet. Creating a resume or suggestion counts toward plan limits.</p>
    <?php else: ?>
        <table class="data">
            <thead><tr><th>Event</th><th>Records</th><th>Units</th></tr></thead>
            <tbody>
            <?php foreach ($usage as $event): ?>
                <tr><td><?= e($event['event_type']) ?></td><td><?= (int)$event['events'] ?></td><td><?= (int)$event['units'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <p class="small muted mt-2">Current plan: <strong><?= e($user['plan_key'] ?? 'free') ?></strong> ·
        resumes limit <?= (int)($limits['max_resumes'] ?? 3) ?> · suggestions / month <?= (int)($limits['suggestions_per_month'] ?? 15) ?></p>
</div>
