<div class="stats-grid">
    <div class="stat-card"><div class="num"><?= (int)$counts['users'] ?></div><div class="label">Active users</div></div>
    <div class="stat-card"><div class="num"><?= (int)$counts['resumes'] ?></div><div class="label">Resumes</div></div>
    <div class="stat-card"><div class="num"><?= (int)$counts['suggestions_pending'] ?></div><div class="label">Pending suggestions</div></div>
    <div class="stat-card"><div class="num"><?= (int)$counts['shares_active'] ?></div><div class="label">Active share links</div></div>
</div>

<div class="grid-2">
    <div class="card">
        <h3>Recent audit events</h3>
        <table class="data">
            <thead><tr><th>Action</th><th>User</th><th>When</th></tr></thead>
            <tbody>
            <?php foreach ($audits as $a): ?>
                <tr>
                    <td class="small"><?= e($a['action']) ?> · <?= e($a['entity_type']) ?>#<?= e((string)$a['entity_id']) ?></td>
                    <td class="small muted"><?= e($a['email'] ?? $a['actor_role']) ?></td>
                    <td class="small muted"><?= e(format_date($a['created_at'], 'M j, H:i')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card">
        <h3>Newest users</h3>
        <table class="data">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td class="small"><?= e($u['full_name']) ?></td>
                    <td class="small muted"><?= e($u['email']) ?></td>
                    <td class="small"><?= e($u['role_name']) ?></td>
                    <td class="small"><?= e($u['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
