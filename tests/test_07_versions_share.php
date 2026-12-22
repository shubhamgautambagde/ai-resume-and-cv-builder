<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use App\Models\ResumeRepository;
use App\Models\ShareRepository;
use App\Services\ShareService;
use App\Services\VersionService;

test_header('07 — Versions snapshot/restore and share token lifecycle');

reset_business_rows();
$user = make_user('version@example.test');
$resume = make_resume($user['id'], ['title' => 'Original title']);
ResumeRepository::addEmployment($resume['id'], [
    'company' => 'Old Co',
    'role_title' => 'Analyst',
    'bullets' => ['Original verified bullet'],
]);

$firstVersionId = VersionService::save($resume['id'], 'Before major rewrite', $user['id'], 'v1');
assert_true($firstVersionId > 0, 'version row created');

ResumeRepository::updateBasics($resume['id'], ['title' => 'Rewritten title']);
ResumeRepository::addEmployment($resume['id'], [
    'company' => 'New Co',
    'role_title' => 'Senior Analyst',
    'bullets' => ['Later bullet'],
]);

$restored = VersionService::restore($firstVersionId, $resume['id'], $user['id']);
assert_true($restored, 'restore transaction succeeds');
$after = ResumeRepository::find($resume['id']);
assert_equals('Original title', $after['title'], 'title rolled back to snapshot');
$versions = VersionService::list($resume['id']);
assert_true(count($versions) >= 2, 'pre-restore safety snapshot kept');

// Share lifecycle
$share = ShareService::issue($resume['id'], $user['id']);
assert_true(strlen($share['token']) >= 20, 'plain random token issued once');
assert_true(ShareService::lookup($share['token']) !== null, 'valid token resolves');

ShareService::revoke($share['id'], $user['id']);
assert_true(ShareService::lookup($share['token']) === null, 'revoked token no longer resolves');

ShareRepository::create([
    'resume_id' => $resume['id'],
    'token_hash' => hash('sha256', 'expired-token-xyz'),
    'expires_at' => date('Y-m-d H:i:s', time() - 3600),
    'created_by' => $user['id'],
]);
assert_true(ShareService::lookup('expired-token-xyz') === null, 'expired token rejected');

echo "PASS versions and share lifecycle\n";
