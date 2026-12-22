<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use App\Core\Database;

test_header('01 — Schema and seed data');

rebuild_database();

$expectedTables = [
    'users', 'roles', 'permissions', 'role_permissions', 'password_reset_tokens', 'auth_sessions',
    'plans', 'subscriptions', 'usage_events', 'payment_transactions',
    'resumes', 'resume_sections', 'employment', 'education', 'skills',
    'resume_versions', 'job_targets', 'suggestions', 'share_tokens',
    'audit_logs', 'notifications', 'settings', 'webhook_events', 'job_queue',
    'rate_limits', 'contact_messages', 'cover_letters',
];
$existing = Database::pdo()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach ($expectedTables as $table) {
    assert_true(in_array($table, $existing, true), "table $table exists");
}

$roleCount = (int)Database::query('SELECT COUNT(*) FROM roles')->fetchColumn();
assert_true($roleCount >= 2, 'roles seeded (admin, user)');

$free = Database::query("SELECT * FROM plans WHERE `key` = 'free'")->fetch();
$pro = Database::query("SELECT * FROM plans WHERE `key` = 'pro'")->fetch();
assert_true((bool)$free, 'free plan seeded');
assert_true((bool)$pro, 'pro plan seeded');
assert_true((string)$free['price_monthly'] === '0.00', 'free price stored as decimal string');

$moneyType = Database::query("SHOW COLUMNS FROM payment_transactions LIKE 'amount'")->fetch();
assert_true(str_contains((string)$moneyType['Type'], 'decimal'), 'money column is DECIMAL, not float');

$settings = (int)Database::query('SELECT COUNT(*) FROM settings')->fetchColumn();
assert_true($settings >= 5, 'core settings seeded');

echo "PASS schema and seed\n";
