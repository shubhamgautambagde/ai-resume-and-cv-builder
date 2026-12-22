<?php
declare(strict_types=1);

/**
 * Fictional demo data generator. Loaded optionally by the installer (--demo)
 * and by the local test fixtures. All persons, employers and metrics are
 * invented and must not be copied into real applications.
 *
 * @return callable(\PDO):void
 */
return function (PDO $pdo): void {
    $hash = password_hash('Password123!', PASSWORD_DEFAULT);

    $users = [];
    $people = [
        ['jane.doe@example.test', 'Jane Doe', 'Marketing specialist'],
        ['mark.lee@example.test', 'Mark Lee', 'Junior web developer'],
    ];
    foreach ($people as [$email, $name, $headline]) {
        $exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $exists->execute([$email]);
        if ($row = $exists->fetch()) {
            $users[] = (int)$row['id'];
            continue;
        }
        $pdo->prepare(
            'INSERT INTO users (email, password_hash, full_name, headline, role_id, plan_id, status, email_verified_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, 2, 1, "active", NOW(), NOW(), NOW())'
        )->execute([$email, $hash, $name, $headline]);
        $users[] = (int)$pdo->lastInsertId();
    }

    $resumeFixtures = [
        [
            'user' => $users[0],
            'title' => 'Marketing specialist — general application',
            'full_name' => 'Jane Doe',
            'job_title' => 'Marketing Specialist',
            'email' => 'jane.doe@example.test',
            'location' => 'Berlin, Germany',
            'summary' => 'Marketing specialist with three years of content and campaign coordination experience. Skilled with scheduling tools, performance reporting and cross-team follow-through. Replace this summary with facts verified for each application.',
            'employment' => [
                ['Northstar Media', 'Campaign Coordinator', 'Berlin', '2022-03-01', null, 1,
                    ['Coordinated weekly campaign calendars across three channels and documented publishing handovers.',
                     'Compiled performance summaries shared with stakeholders every two weeks.',
                     'Supported A/B test setup and kept assets organised in the shared drive.']],
                ['Brightside Agency', 'Marketing Assistant', 'Hamburg', '2020-06-01', '2022-02-28', 0,
                    ['Drafted social posts and reviewed copy against the brand style guide.',
                     'Maintained the contact list used for newsletter sends.']],
            ],
            'education' => [
                ['Berlin School of Applied Sciences', 'B.A. Communication Studies', 'Public Relations', 'Berlin', '2016-10-01', '2020-06-30', 'Minor in digital media.'],
            ],
            'skills' => ['Content planning', 'Google Analytics', 'Email newsletters', 'Social scheduling', 'Reporting'],
        ],
        [
            'user' => $users[1],
            'title' => 'Junior developer — general application',
            'full_name' => 'Mark Lee',
            'job_title' => 'Junior Web Developer',
            'email' => 'mark.lee@example.test',
            'location' => 'Remote / EU',
            'summary' => 'Junior web developer comfortable with HTML, CSS and JavaScript fundamentals, supporting small business sites and internal tooling. Seeking a team where code review and mentorship are part of daily work.',
            'employment' => [
                ['Freelance', 'Web support assistant', 'Remote', '2023-01-01', null, 1,
                    ['Maintained static marketing pages for two local clients and fixed reported display issues.',
                     'Wrote small JavaScript enhancements with accessible form labels and keyboard focus states.']],
            ],
            'education' => [
                ['Online curriculum', 'Web development certificate', 'Frontend fundamentals', 'Remote', '2022-01-01', '2022-12-31', 'Self-paced projects hosted publicly.'],
            ],
            'skills' => ['HTML5', 'CSS3', 'JavaScript ES6', 'Git', 'Basic SQL', 'Responsive design'],
        ],
    ];

    foreach ($resumeFixtures as $fixture) {
        $pdo->prepare(
            'INSERT INTO resumes (user_id, title, full_name, job_title, email, location, summary, layout_key, status, locale, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, "one_column", "draft", "en_US", NOW(), NOW())'
        )->execute([
            $fixture['user'], $fixture['title'], $fixture['full_name'], $fixture['job_title'],
            $fixture['email'], $fixture['location'], $fixture['summary'],
        ]);
        $resumeId = (int)$pdo->lastInsertId();

        foreach ($fixture['employment'] as $i => $job) {
            [$company, $role, $location, $start, $end, $current, $bullets] = $job;
            $pdo->prepare(
                'INSERT INTO employment (resume_id, company, role_title, location, start_date, end_date, current, bullets_json, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$resumeId, $company, $role, $location, $start, $end ?: null, $current, json_encode($bullets, JSON_UNESCAPED_UNICODE), $i]);
        }
        foreach ($fixture['education'] as $i => $edu) {
            [$institution, $degree, $field, $location, $start, $end, $details] = $edu;
            $pdo->prepare(
                'INSERT INTO education (resume_id, institution, degree, field, location, start_date, end_date, details, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$resumeId, $institution, $degree, $field, $location, $start, $end, $details, $i]);
        }
        foreach ($fixture['skills'] as $i => $skill) {
            $pdo->prepare('INSERT INTO skills (resume_id, name, category, level, sort_order) VALUES (?, ?, "General", 3, ?)')
                ->execute([$resumeId, $skill, $i]);
        }

        // One fictional match record.
        $pdo->prepare(
            'INSERT INTO job_targets (resume_id, company, title, description, match_score, matched_json, missing_json, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        )->execute([
            $resumeId, 'Example Corp', $fixture['job_title'],
            'We look for organised team members with communication skills, basic analytics and reliable delivery on scheduled work.',
            62, json_encode(['communication', 'scheduling'], JSON_UNESCAPED_UNICODE),
            json_encode(['leadership', 'stakeholder'], JSON_UNESCAPED_UNICODE),
        ]);

        $pdo->prepare(
            'INSERT INTO resume_versions (resume_id, label, change_note, snapshot_json, created_by, created_at)
             VALUES (?, "Version 1", "Initial demo snapshot", ?, ?, NOW())'
        )->execute([$resumeId, json_encode(['demo' => true], JSON_UNESCAPED_UNICODE), $fixture['user']]);

        // One pending local suggestion.
        $pdo->prepare(
            'INSERT INTO suggestions (user_id, resume_id, section_type, source, status, title, body, created_at)
             VALUES (?, ?, "experience", "local", "pending", "Bullet suggestion #1", "Verify this wording against your real tasks before accepting.", NOW())'
        )->execute([$fixture['user'], $resumeId]);
    }
};
