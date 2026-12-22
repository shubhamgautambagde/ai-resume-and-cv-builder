<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use App\Core\ForbiddenException;
use App\Models\ResumeRepository;
use App\Models\ShareRepository;
use App\Models\SuggestionRepository;
use App\Services\ExportService;
use App\Services\ShareService;

test_header('04 — Object-level isolation (no IDOR)');

reset_business_rows();
$owner = make_user('owner@example.test');
$other = make_user('other@example.test');
$resume = make_resume($owner['id']);

assert_true(ResumeRepository::findOwned($resume['id'], $other['id']) === null, 'second account cannot load the owner resume by ID');
assert_equals(0, ResumeRepository::countByUser($other['id']), 'second account sees no resumes');

try {
    ExportService::resume($resume['id'], $other['id']);
    assert_true(false, 'export must be denied for non-owner');
} catch (ForbiddenException) {
    assert_true(true, 'export denied for non-owner');
}

$sugId = SuggestionRepository::create([
    'user_id' => $owner['id'],
    'resume_id' => $resume['id'],
    'section_type' => 'experience',
    'body' => 'Owner-only suggestion.',
]);
assert_true(SuggestionRepository::findForUser($sugId, $other['id']) === null, 'suggestion not readable by other account');

// Share tokens: unknown random token rejected; active token only resolves its own record.
assert_true(ShareService::lookup('definitely-not-a-valid-token') === null, 'unknown share token rejected');
$share = ShareService::issue($resume['id'], $owner['id']);
$resolved = ShareService::lookup($share['token']);
assert_true($resolved !== null && (int)$resolved['resume_id'] === $resume['id'], 'valid token resolves owner resume');
assert_equals(0, ShareRepository::countActiveForUser($other['id']), 'other account has no active share tokens');

echo "PASS isolation and share authorization\n";
