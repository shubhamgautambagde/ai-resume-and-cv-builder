<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use App\Models\ResumeRepository;
use App\Models\SuggestionRepository;
use App\Services\PlanService;

test_header('08 — Plan limits enforced server-side');

reset_business_rows();
$user = make_user('quota@example.test');
$limits = PlanService::currentLimits($user['row']);

assert_equals(3, (int)$limits['max_resumes'], 'free plan allows three resumes');
assert_true(PlanService::canUseLayout('one_column', $user['row']), 'free layout allowed');
assert_true(!PlanService::canUseLayout('modern', $user['row']), 'modern layout gated to Pro');
assert_true(!PlanService::canCoverLetter($user['row']), 'cover letters gated to Pro');
assert_true(PlanService::canCreateShare($user['row']), 'one share link allowed on free');

for ($i = 0; $i < 3; $i++) {
    make_resume($user['id'], ['title' => "Quota resume $i"]);
}
assert_equals(3, ResumeRepository::countByUser($user['id']), 'three resumes counted');
assert_true(!PlanService::canCreateResume($user['row']), 'fourth resume blocked by quota');

PlanService::recordUsage($user['id'], 'suggestion.created', 3);
$seedResume = make_resume($user['id'], ['title' => 'Suggestion quota baseline']);
for ($i = 0; $i < 3; $i++) {
    SuggestionRepository::create([
        'user_id' => $user['id'],
        'resume_id' => $seedResume['id'],
        'section_type' => 'experience',
        'source' => 'local',
        'title' => "Suggestion $i",
        'body' => 'Verified wording placeholder.',
    ]);
}
assert_equals(3, PlanService::monthSuggestionsUsed($user['id']), 'suggestion usage metered monthly');

echo "PASS quota enforcement\n";
