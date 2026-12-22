<div class="actions no-print mb-2">
    <a class="btn btn-ghost btn-sm" href="<?= url('/resume/' . $resume['id']) ?>">← Back to editor</a>
</div>
<div class="card mb-2">
    <h3>Save a version</h3>
    <form data-api="POST <?= url('/api/resumes/' . $resume['id'] . '/versions') ?>" data-reload class="actions">
        <?= csrf_field() ?>
        <input class="input" name="label" maxlength="120" placeholder="Label (e.g. Before marketing application)" style="max-width:280px;">
        <input class="input" name="note" maxlength="255" placeholder="Change note" style="max-width:320px;">
        <button class="btn btn-primary" type="submit">Snapshot current state</button>
    </form>
</div>
<div class="card">
    <table class="data">
        <thead><tr><th>#</th><th>Label</th><th>Note</th><th>Saved by</th><th>When</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($versions as $v): ?>
            <tr>
                <td><?= (int)$v['id'] ?></td>
                <td><?= e($v['label']) ?></td>
                <td class="small muted"><?= e($v['change_note']) ?></td>
                <td class="small"><?= e($v['author'] ?? 'You') ?></td>
                <td class="small muted"><?= e(format_date($v['created_at'], 'M j, Y H:i')) ?></td>
                <td>
                    <form data-api="POST <?= url('/api/versions/' . $v['id'] . '/restore') ?>" data-reload>
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost btn-sm" data-confirm="Restore this snapshot? The current state is kept as an automatic safety version.">Restore</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if (!$versions): ?><div class="empty-state">No versions yet. Save a snapshot before a major edit.</div><?php endif; ?>
</div>
