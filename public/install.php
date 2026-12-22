<?php
declare(strict_types=1);

/**
 * Temporary web setup wizard. Active only while storage/private/install.lock
 * does not exist. After a successful install the lock file is created and this
 * file returns 404. On shared hosts, also remove this file after verification.
 */

define('APP_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'Installer\\', 10) !== 0) {
        return;
    }
    $relative = ltrim(substr($class, 10), '\\');
    $file = APP_ROOT . '/install/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use Installer\Installer;

http_response_code(200);
header('Content-Type: text/html; charset=UTF-8');

if (Installer::isLocked()) {
    http_response_code(404);
    echo '<h1>Not found</h1><p>The installer has been disabled.</p>';
    exit;
}

$errors = [];
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = [
        'host' => trim((string)($_POST['db_host'] ?? '127.0.0.1')),
        'port' => (int)($_POST['db_port'] ?? 3306),
        'name' => trim((string)($_POST['db_name'] ?? '')),
        'user' => trim((string)($_POST['db_user'] ?? '')),
        'pass' => (string)($_POST['db_pass'] ?? ''),
    ];
    $adminEmail = trim((string)($_POST['admin_email'] ?? ''));
    $adminPassword = (string)($_POST['admin_password'] ?? '');

    if (!$db['name'] || !$db['user']) {
        $errors[] = 'Database name and user are required.';
    }
    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid administrator email.';
    }
    if (strlen($adminPassword) < 10 || !preg_match('/[A-Z]/', $adminPassword) || !preg_match('/[0-9]/', $adminPassword)) {
        $errors[] = 'Admin password: at least 10 characters, one uppercase letter and one digit.';
    }

    if (!$errors) {
        try {
            $log = Installer::install($db, $adminEmail, $adminPassword, false);
            $done = true;
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install · ResumeForge</title>
    <style>
        body{font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:2rem;}
        .card{max-width:560px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1.8rem;}
        label{display:block;font-weight:600;font-size:.9rem;margin:.8rem 0 .3rem;}
        input{width:100%;padding:.6rem .75rem;border:1px solid #e2e8f0;border-radius:8px;font:inherit;}
        button{margin-top:1rem;background:#1d4ed8;color:#fff;border:0;border-radius:8px;padding:.7rem 1.2rem;font-weight:600;}
        .error{background:#fee2e2;color:#b91c1c;padding:.7rem .9rem;border-radius:8px;margin:.8rem 0;}
        .ok{background:#dcfce7;color:#15803d;padding:.7rem .9rem;border-radius:8px;margin:.8rem 0;}
        code{background:#f1f5f9;padding:.1rem .3rem;border-radius:4px;}
    </style>
</head>
<body>
<div class="card">
    <h1>ResumeForge setup</h1>
    <?php if ($done): ?>
        <div class="ok">Installation complete. The wizard is now locked.</div>
        <p><a href="/login">Go to sign in</a></p>
    <?php else: ?>
        <?php foreach ($errors as $error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endforeach; ?>
        <form method="post">
            <h3>Database</h3>
            <label>Host</label><input name="db_host" value="<?= htmlspecialchars($_POST['db_host'] ?? '127.0.0.1') ?>">
            <label>Port</label><input name="db_port" value="<?= htmlspecialchars($_POST['db_port'] ?? '3306') ?>">
            <label>Database name</label><input name="db_name" required value="<?= htmlspecialchars($_POST['db_name'] ?? 'resume_builder') ?>">
            <label>Database user</label><input name="db_user" required value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>">
            <label>Database password</label><input type="password" name="db_pass" value="<?= htmlspecialchars($_POST['db_pass'] ?? '') ?>">
            <h3>First administrator</h3>
            <label>Email</label><input type="email" name="admin_email" required value="<?= htmlspecialchars($_POST['admin_email'] ?? '') ?>">
            <label>Password</label><input type="password" name="admin_password" required>
            <button type="submit">Install now</button>
        </form>
        <p class="small" style="color:#475569;font-size:.85rem;">
            Existing databases are never dropped: schema uses <code>CREATE TABLE IF NOT EXISTS</code>.
            Store the generated <code>config/config.php</code> outside version control.
        </p>
    <?php endif; ?>
</div>
</body>
</html>
