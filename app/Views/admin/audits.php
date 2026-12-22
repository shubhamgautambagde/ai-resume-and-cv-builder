<div class="card">
    <table class="data">
        <thead><tr><th>ID</th><th>Action</th><th>Entity</th><th>Actor</th><th>IP hash</th><th>When</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $a): ?>
            <tr>
                <td><?= (int)$a['id'] ?></td>
                <td class="small"><?= e($a['action']) ?></td>
                <td class="small muted"><?= e($a['entity_type']) ?>#<?= e((string)$a['entity_id']) ?></td>
                <td class="small"><?= e($a['email'] ?? $a['actor_role']) ?></td>
                <td class="small muted"><?= e(mb_substr($a['ip_hash'], 0, 12)) ?>…</td>
                <td class="small muted"><?= e(format_date($a['created_at'], 'M j, H:i')) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
