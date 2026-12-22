<div class="card">
    <h3>Active sessions</h3>
    <table class="data">
        <thead><tr><th>Device / agent</th><th>Last active</th><th>Started</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td class="small"><?= e(truncate_text($row['user_agent'], 90)) ?></td>
                <td class="small"><?= e(format_date($row['last_active_at'], 'M j, H:i')) ?></td>
                <td class="small muted"><?= e(format_date($row['created_at'], 'M j, Y')) ?></td>
                <td>
                    <?php if ($row['revoked_at']): ?><span class="status-pill status-rejected">Revoked</span>
                    <?php elseif ($row['id'] == $currentId): ?><span class="status-pill status-completed">This device</span>
                    <?php else: ?><span class="status-pill status-pending">Active</span><?php endif; ?>
                </td>
                <td>
                    <?php if (empty($row['revoked_at']) && $row['id'] != $currentId): ?>
                        <form method="post" action="<?= url('/account/sessions/' . $row['id'] . '/revoke') ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn-danger btn-sm" data-confirm="Revoke this session?">Revoke</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
