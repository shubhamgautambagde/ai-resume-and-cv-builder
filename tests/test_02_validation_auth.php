<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use App\Core\Database;
use App\Core\Validator;
use App\Services\PasswordResetService;
use App\Services\RateLimiter;
use App\Models\UserRepository;

test_header('02 — Validation, password policy, reset flow, rate limiting');

reset_business_rows();

$v = Validator::make(['email' => 'not-an-email', 'password' => 'abc'], [
    'email' => 'required|email',
    'password' => 'required|strong:10',
]);
assert_true(!$v->passes(), 'invalid email and weak password rejected');
assert_true(isset($v->errors()['email']) && isset($v->errors()['password']), 'field-level errors reported');

$v2 = Validator::make(['start_date' => '2024-01-01', 'end_date' => 'bad-date'], [
    'start_date' => 'date', 'end_date' => 'date',
]);
assert_true(isset($v2->errors()['end_date']), 'malformed date rejected');

$user = make_user('reset.user@example.test', 'OldPass12345!');

// Reset token issue + consume
PasswordResetService::issue('reset.user@example.test');
$tokenRow = Database::query('SELECT * FROM password_reset_tokens WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$user['id']])->fetch();
assert_true((bool)$tokenRow, 'reset token row created');

// Recover plaintext is impossible (hash only); recreate flow through service internals:
$plain = bin2hex(random_bytes(24));
Database::query('UPDATE password_reset_tokens SET token_hash = ? WHERE id = ?', [hash('sha256', $plain), $tokenRow['id']]);
$found = PasswordResetService::findValid($plain);
assert_true((bool)$found, 'valid token resolves by hash');

$newHash = password_hash('NewPass12345!', PASSWORD_DEFAULT);
PasswordResetService::consume((int)$found['id'], $user['id'], $newHash);
$updated = UserRepository::findById($user['id']);
assert_true(password_verify('NewPass12345!', (string)$updated['password_hash']), 'password hash changed and verifies');
$used = Database::query('SELECT used_at FROM password_reset_tokens WHERE id = ?', [$tokenRow['id']])->fetch();
assert_true($used['used_at'] !== null, 'single-use token marked used');

// Rate limiter allows until threshold then blocks
$bucket = 'test-login';
for ($i = 0; $i < 5; $i++) {
    assert_true(RateLimiter::check($bucket, 'ident-a', 5, 300), "hit $i within quota allowed");
}
assert_true(!RateLimiter::check($bucket, 'ident-a', 5, 300), 'quota exceeded blocks further hits');
assert_true(RateLimiter::check($bucket, 'ident-b', 5, 300), 'per-identifier isolation works');

echo "PASS validation, reset flow and rate limiter\n";
