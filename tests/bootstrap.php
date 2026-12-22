<?php
declare(strict_types=1);

/**
 * Shared test bootstrap: connects to the dedicated test database, rebuilds
 * the schema from SQL files and exposes small factory helpers.
 * No live credentials: defaults are local test values overridable with env.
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

require APP_ROOT . '/app/Core/helpers.php';
require APP_ROOT . '/app/Core/Exceptions.php';

use App\Core\Database;
use App\Models\PlanRepository;
use App\Models\ResumeRepository;
use App\Models\UserRepository;
use Installer\Installer;

$cfg = [
    'driver' => 'mysql',
    'host'   => getenv('TEST_DB_HOST') ?: '127.0.0.1',
    'port'   => (int)(getenv('TEST_DB_PORT') ?: 3306),
    'name'   => getenv('TEST_DB_NAME') ?: 'resume_builder_test',
    'user'   => getenv('TEST_DB_USER') ?: 'resume',
    'pass'   => getenv('TEST_DB_PASS') ?: 'resume_pass_2026',
    'charset' => 'utf8mb4',
];

function test_cfg(): array
{
    global $cfg;
    return $cfg;
}

function rebuild_database(): void
{
    $cfg = test_cfg();
    // Best-effort create; restricted test users may lack CREATE DATABASE rights,
    // in which case the existing test database is reused and tables are reconciled.
    try {
        $master = new PDO(
            sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $cfg['host'], $cfg['port']),
            $cfg['user'],
            $cfg['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true]
        );
        $master->exec("CREATE DATABASE IF NOT EXISTS `{$cfg['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    } catch (\Throwable) {
        // Continue with the existing test database.
    }

    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['host'], $cfg['port'], $cfg['name']),
        $cfg['user'],
        $cfg['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true]
    );
    Installer::importSqlFile(APP_ROOT . '/database/schema.sql', $pdo);
    foreach (glob(APP_ROOT . '/database/migrations/*.sql') ?: [] as $migration) {
        Installer::importSqlFile($migration, $pdo);
    }
    Installer::importSqlFile(APP_ROOT . '/database/seeds/bootstrap_seed.sql', $pdo);
}

Database::init($cfg);

function reset_business_rows(): void
{
    $pdo = Database::pdo();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ([
        'audit_logs', 'notifications', 'usage_events', 'payment_transactions', 'subscriptions',
        'suggestions', 'share_tokens', 'job_targets', 'resume_versions', 'skills',
        'education', 'employment', 'resume_sections', 'resumes', 'cover_letters',
        'auth_sessions', 'password_reset_tokens', 'rate_limits', 'contact_messages',
        'webhook_events', 'job_queue',
    ] as $table) {
        $pdo->exec("DELETE FROM `{$table}`");
    }
    $pdo->exec('DELETE FROM users');
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    // Roles, permissions, plans and settings are seeded once by rebuild_database().
}

/** @return array{id:int,email:string,password:string,row:array<string,mixed>} */
function make_user(string $email, string $password = 'Password123!', array $extra = []): array
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $id = UserRepository::create(array_merge([
        'email' => $email,
        'password_hash' => $hash,
        'full_name' => 'Test User',
        'headline' => 'Tester',
    ], $extra));
    UserRepository::setPlan($id, 1);
    UserRepository::markEmailVerified($id);
    return ['id' => $id, 'email' => $email, 'password' => $password, 'row' => UserRepository::findById($id)];
}

/** @return array{id:int,row:array<string,mixed>} */
function make_resume(int $userId, array $over = []): array
{
    $id = ResumeRepository::create(array_merge([
        'user_id' => $userId,
        'title' => 'Test resume',
        'full_name' => 'Test User',
        'job_title' => 'Analyst',
        'email' => 'test@example.test',
        'layout_key' => 'one_column',
        'summary' => 'Verified facts only.',
    ], $over));
    return ['id' => $id, 'row' => ResumeRepository::find($id)];
}

function assert_true(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException("ASSERT FAILED: $message");
    }
}

function assert_equals(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("ASSERT FAILED: $message (expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . ')');
    }
}

function test_header(string $name): void
{
    echo "\n== $name ==\n";
}
