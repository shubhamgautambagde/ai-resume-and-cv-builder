<?php
declare(strict_types=1);

/**
 * Secure CLI installer.
 * Usage:
 *   php install/cli_install.php \
 *     --db-host=127.0.0.1 --db-name=resume_builder --db-user=resume --db-pass=secret \
 *     --admin-email=you@example.com --admin-password='StrongPass123!' [--demo]
 *
 * Environment variables DB_HOST DB_NAME DB_USER DB_PASS ADMIN_EMAIL ADMIN_PASSWORD
 * are used when matching arguments are omitted. Non-interactive runs fail on
 * missing required values instead of prompting.
 */

define('APP_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0 && strncmp($class, 'Installer\\', 10) !== 0) {
        return;
    }
    $prefix = str_starts_with($class, 'Installer\\') ? 'Installer' : 'App';
    $relative = ltrim(substr($class, strlen($prefix) + 1), '\\');
    $base = $prefix === 'Installer' ? APP_ROOT . '/install' : APP_ROOT . '/app';
    $file = $base . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use Installer\Installer;

$args = [];
foreach ($argv ?? [] as $arg) {
    if (str_starts_with($arg, '--')) {
        [$k, $v] = array_pad(explode('=', substr($arg, 2), 2), 2, null);
        $args[$k] = $v;
    }
}
$env = static fn(string $k, ?string $default = null): ?string => getenv($k) !== false ? (string)getenv($k) : $default;

$db = [
    'host' => $args['db-host'] ?? $env('DB_HOST', '127.0.0.1'),
    'port' => (int)($args['db-port'] ?? $env('DB_PORT', '3306')),
    'name' => $args['db-name'] ?? $env('DB_NAME', 'resume_builder'),
    'user' => $args['db-user'] ?? $env('DB_USER', 'root'),
    'pass' => $args['db-pass'] ?? $env('DB_PASS', ''),
];
$adminEmail = $args['admin-email'] ?? $env('ADMIN_EMAIL', '');
$adminPassword = $args['admin-password'] ?? $env('ADMIN_PASSWORD', '');
$withDemo = isset($args['demo']) || $env('WITH_DEMO') === '1';

echo "== ResumeForge installer ==\n";

foreach (Installer::checkExtensions() as $check) {
    echo ($check['ok'] ? '[ok] ' : '[!!] ') . $check['line'] . "\n";
    if (!$check['ok'] && str_contains($check['line'], 'required')) {
        fwrite(STDERR, "Required extension missing. Aborting.\n");
        exit(1);
    }
}

if ($db['name'] === '' || $db['user'] === '') {
    fwrite(STDERR, "Database name and user are required (--db-name / --db-user or DB_NAME / DB_USER).\n");
    exit(1);
}
if ($adminEmail === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Valid --admin-email (or ADMIN_EMAIL) is required.\n");
    exit(1);
}
if (strlen($adminPassword) < 10 || !preg_match('/[A-Z]/', $adminPassword) || !preg_match('/[0-9]/', $adminPassword)) {
    fwrite(STDERR, "Admin password must be at least 10 characters with an uppercase letter and a digit.\n");
    exit(1);
}

try {
    $log = Installer::install($db, $adminEmail, $adminPassword, $withDemo);
    foreach ($log as $line) {
        echo "[done] $line\n";
    }
} catch (\Throwable $e) {
    fwrite(STDERR, '[error] ' . $e->getMessage() . "\n");
    exit(1);
}

echo "\nNext: start the web server with document root = public/  (e.g. php -S 0.0.0.0:8000 -t public)\n";
echo "Sign in at /login with $adminEmail. Delete storage/private/install.lock only after reviewing security.\n";
