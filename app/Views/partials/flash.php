<?php $messages = flash_messages(); ?>
<?php if ($messages): ?>
    <div class="flash-list" data-flash-outlet>
        <?php foreach ($messages as $type => $message): ?>
            <div class="flash flash-<?= e($type) ?>" role="status"><?= e($message) ?></div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="flash-list" data-flash-outlet></div>
<?php endif; ?>
