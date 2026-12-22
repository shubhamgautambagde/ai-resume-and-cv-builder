<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use App\Models\ResumeRepository;
use App\Models\SuggestionRepository;
use App\Services\PlanService;
use App\Services\SuggestionService;

test_header('05 — Suggestion lifecycle: pending by default, accepted/rejected explicitly');

reset_business_rows();
$user = make_user('sug@example.test');
$resume = make_resume($user['id'], ['job_title' => 'Marketing Specialist']);
ResumeRepository::addSkill($resume['id'], ['name' => 'Google Analytics']);

$generated = SuggestionService::generate([
    'section_type' => 'experience',
    'role_title' => 'Marketing Specialist',
    'company' => 'ACME',
    'skills' => [['name' => 'Google Analytics']],
]);
assert_true(count($generated) >= 3, 'local engine produces multiple wording options');

$ids = [];
foreach ($generated as $item) {
    $ids[] = SuggestionRepository::create([
        'user_id' => $user['id'],
        'resume_id' => $resume['id'],
        'section_type' => 'experience',
        'source' => 'local',
        'title' => $item['title'],
        'body' => $item['body'],
    ]);
}

$pending = SuggestionRepository::pendingForUser($user['id'], $resume['id']);
assert_equals(count($ids), count($pending), 'all generated suggestions start pending');

// Acceptance case: unreviewed wording must not appear in the resume until accepted.
$before = ResumeRepository::assemble($resume['id']);
$allText = json_encode($before);
foreach ($pending as $sug) {
    assert_true(str_contains($allText, (string)$sug['body']) === false, 'pending wording not published into resume');
}

// Accept the first suggestion (mirrors controller persistence).
$first = $pending[0];
SuggestionRepository::markAccepted((int)$first['id']);
ResumeRepository::addEmployment($resume['id'], [
    'company' => 'ACME',
    'role_title' => 'Marketing Specialist',
    'bullets' => [$first['body']],
]);
$after = ResumeRepository::assemble($resume['id']);
assert_equals(1, count($after['employment'][0]['bullets']), 'accepted wording written into a bullet');

// Reject the second; its body must never land in the resume.
$second = $pending[1];
SuggestionRepository::markRejected((int)$second['id']);
$rejectedRow = SuggestionRepository::findForUser((int)$second['id'], $user['id']);
assert_equals('rejected', $rejectedRow['status'], 'rejection recorded');
$finalText = json_encode(ResumeRepository::assemble($resume['id']));
assert_true(!str_contains($finalText, (string)$second['body']), 'rejected wording stays out of the resume');

PlanService::recordUsage($user['id'], 'suggestion.created', count($ids));
assert_equals(count($ids), PlanService::monthSuggestionsUsed($user['id']), 'suggestion usage counted for quota');

echo "PASS suggestion lifecycle and no auto-publication\n";
