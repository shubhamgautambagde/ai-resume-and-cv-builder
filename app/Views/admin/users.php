<form method="get" action="<?= url('/admin/users') ?>" class="card mb-2 actions">
    <input class="input" name="q" value="<?= e($q) ?>" placeholder="Search name or email" style="max-width:280px;">
    <button class="btn btn-ghost btn-sm" type="submit">Search</button>
    <span class="small muted"><?= (int)$total ?> accounts</span>
</form>
<div class="card">
    <table class="data">
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Plan</th><th>Status</th><th>Last login</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $u): ?>
            <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><?= e($u['full_name']) ?></td>
                <td class="small muted"><?= e($u['email']) ?></td>
                <td><?= e($u['role_name']) ?></td>
                <td class="small"><?= e($u['plan_key'] ?? 'free') ?></td>
                <td><?= e($u['status']) ?></td>
                <td class="small muted"><?= $u['last_login_at'] ? e(format_date($u['last_login_at'], 'M j, Y')) : '—' ?></td>
                <td class="actions">
                    <form method="post" action="<?= url('/admin/users/' . $u['id'] . '/role') ?>">
                        <?= csrf_field() ?>
                        <select class="input" name="role" style="max-width:130px;">
                            <option value="user" <?= $u['role_name'] === 'user' ? 'selected' : '' ?>>Member</option>
                            <option value="admin" <?= $u['role_name'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                        <button class="btn btn-ghost btn-sm">Set role</button>
                    </form>
                    <form method="post" action="<?= url('/admin/users/' . $u['id'] . '/status') ?>">
                        <?= csrf_field() ?>
                        <select class="input" name="status" style="max-width:130px;">
                            <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="suspended" <?= $u['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                        </select>
                        <button class="btn btn-danger btn-sm" data-confirm="Change this account status?">Apply</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php $queryBase = '/admin/users?q=' . urlencode($q); ?>
    <?php require APP_ROOT . '/app/Views/partials/pagination.php'; ?>
</div>
