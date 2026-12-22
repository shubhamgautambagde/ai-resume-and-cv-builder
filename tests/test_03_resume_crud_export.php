<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use App\Models\ResumeRepository;
use App\Services\ExportService;

test_header('03 — Resume CRUD, dates persist, structured export');

reset_business_rows();
$user = make_user('crud@example.test');
$resume = make_resume($user['id']);

ResumeRepository::addEmployment($resume['id'], [
    'company' => 'ACME GmbH',
    'role_title' => 'Business Analyst',
    'location' => 'Berlin',
    'start_date' => '2023-01-15',
    'end_date' => '2024-06-30',
    'current' => 0,
    'bullets' => ['Prepared weekly performance reports', 'Reviewed data quality with the ops team'],
]);
ResumeRepository::addEducation($resume['id'], [
    'institution' => 'State University',
    'degree' => 'BSc',
    'field' => 'Economics',
    'start_date' => '2018-09-01',
    'end_date' => '2022-06-30',
]);
ResumeRepository::addSkill($resume['id'], ['name' => 'Excel', 'category' => 'Tools', 'level' => 4]);

$assembled = ResumeRepository::assemble($resume['id']);
assert_equals('2023-01-15', $assembled['employment'][0]['start_date'], 'employment start date assembled');
assert_equals('2024-06-30', $assembled['employment'][0]['end_date'], 'employment end date assembled');
assert_equals(2, count($assembled['employment'][0]['bullets']), 'bullet list assembled');
assert_equals('2022-06-30', $assembled['education'][0]['end_date'], 'education end date assembled');
assert_equals('Excel', $assembled['skills'][0]['name'], 'skill assembled');

$export = ExportService::resume($resume['id'], $user['id']);
assert_equals('2024-06-30', $export['resume']['employment'][0]['end_date'], 'export keeps dates and sections');
assert_true(count($export['resume']['skills']) === 1, 'export includes skills section');

ResumeRepository::updateBasics($resume['id'], ['title' => 'Updated title', 'status' => 'completed']);
$row = ResumeRepository::find($resume['id']);
assert_equals('completed', $row['status'], 'status transition persisted');

ResumeRepository::setStatus($resume['id'], 'archived');
assert_equals('archived', ResumeRepository::find($resume['id'])['status'], 'archive transition persisted');

echo "PASS CRUD, dates and export\n";
