<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use App\Services\MatcherService;

test_header('06 — Job-description keyword matching');

$jd = 'We seek a marketing specialist with Google Analytics, Excel and strong communication skills '
    . 'to plan campaigns, report performance and coordinate stakeholder updates.';

$result = MatcherService::score($jd, [
    'job_title' => 'Marketing Specialist',
    'summary' => 'Campaign planning and performance reporting for digital channels.',
    'skills' => [['name' => 'Google Analytics'], ['name' => 'Excel']],
]);

assert_true($result['score'] >= 30, 'overlap score reflects shared keywords');
assert_true($result['score'] <= 100, 'score bounded at 100');
assert_true(count($result['matched']) > 0, 'matched terms listed');
assert_true(is_array($result['missing']), 'missing-term list present');

$bare = MatcherService::score('a an the of to', ['skills' => []]);
assert_equals(0, $bare['score'], 'stopword-only description yields zero and no division error');

echo "PASS matcher scoring\n";
