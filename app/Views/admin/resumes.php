<div class="card">
    <p class="small muted">Metadata only. Private resume content stays with its owner; support staff do not get a content dump by default.</p>
    <table class="data">
        <thead><tr><th>ID</th><th>Title</th><th>Owner</th><th>Layout</th><th>Status</th><th>Updated</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= (int)$r['id'] ?></td>
                <td><?= e($r['title']) ?></td>
                <td class="small muted"><?= e($r['email']) ?></td>
                <td class="small"><?= e($r['layout_key']) ?></td>
                <td><span class="status-pill status-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
                <td class="small muted"><?= e(format_date($r['updated_at'], 'M j, Y')) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php $queryBase = '/admin/resumes'; ?>
    <?php require APP_ROOT . '/app/Views/partials/pagination.php'; ?>
</div>
