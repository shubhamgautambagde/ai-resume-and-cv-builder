<form method="get" action="<?= url('/resumes') ?>" class="card mb-2">
    <div class="actions">
        <input class="input" name="q" placeholder="Search title, name or role" value="<?= e($q) ?>" style="max-width:280px;">
        <select class="input" name="status" style="max-width:180px;">
            <option value="">All statuses</option>
            <?php foreach (['draft', 'completed', 'archived'] as $s): ?>
                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
        <a class="btn btn-primary btn-sm" href="<?= url('/wizard') ?>">New resume</a>
    </div>
</form>

<div class="card">
    <?php if (!$rows): ?>
        <div class="empty-state">No resumes match. <a href="<?= url('/wizard') ?>">Create your first resume</a>.</div>
    <?php else: ?>
        <table class="data">
            <thead><tr><th>Title</th><th>Name</th><th>Role</th><th>Layout</th><th>Status</th><th>Updated</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><a href="<?= url('/resume/' . $row['id']) ?>"><?= e($row['title']) ?></a></td>
                    <td><?= e($row['full_name']) ?></td>
                    <td><?= e($row['job_title']) ?></td>
                    <td class="small muted"><?= e($row['layout_key']) ?></td>
                    <td><span class="status-pill status-<?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                    <td class="small muted"><?= e(format_date($row['updated_at'], 'M j, Y')) ?></td>
                    <td class="actions">
                        <a class="btn btn-ghost btn-sm" href="<?= url('/resume/' . $row['id']) ?>">Edit</a>
                        <a class="btn btn-ghost btn-sm" href="<?= url('/resume/' . $row['id'] . '/preview') ?>">Preview</a>
                        <a class="btn btn-ghost btn-sm" href="<?= url('/resume/' . $row['id'] . '/print') ?>">Print</a>
                        <form method="post" data-api="DELETE <?= url('/api/resumes/' . $row['id']) ?>" data-reload>
                            <?= csrf_field() ?>
                            <button class="btn btn-danger btn-sm" data-confirm="Archive this resume? You can restore it from the list.">Archive</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php $queryBase = '/resumes?q=' . urlencode($q) . '&status=' . urlencode($status); ?>
        <?php require APP_ROOT . '/app/Views/partials/pagination.php'; ?>
    <?php endif; ?>
    <p class="small muted mt-2">Free plan allows up to <?= (int)($limits['max_resumes'] ?? 3) ?> resumes.
        <a href="<?= url('/billing') ?>">See Pro limits</a>.</p>
</div>
