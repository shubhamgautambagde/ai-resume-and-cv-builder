<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\ForbiddenException;
use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\ResumeRepository;
use App\Models\ShareRepository;
use App\Models\SuggestionRepository;
use App\Services\AuditService;
use App\Services\MatcherService;
use App\Services\PlanService;
use App\Services\ShareService;
use App\Services\SuggestionService;
use App\Services\VersionService;
use App\Services\ExportService;

final class ResumeController extends BaseController
{
    // ---------------- Pages ----------------

    public function wizard(Request $request): Response
    {
        return $this->view('app/wizard', [
            'pageTitle' => 'Resume wizard',
            'limits'    => PlanService::currentLimits(),
            'guestDraft' => Auth::guestDraft(),
            'isGuest'   => Auth::guest(),
        ], 'app');
    }

    public function wizardPreview(Request $request): Response
    {
        $draft = Auth::guestDraft();
        return $this->view('app/wizard-preview', [
            'pageTitle' => 'Preview (unsaved draft)',
            'draft'     => $draft,
        ], 'print');
    }

    public function saveGuestDraft(Request $request): Response
    {
        $draft = Auth::guestDraft();
        $keys = ['full_name', 'job_title', 'email', 'phone', 'location', 'summary'];
        foreach ($keys as $key) {
            $value = $request->input($key);
            if (is_string($value)) {
                $draft[$key] = mb_substr(trim($value), 0, 500);
            }
        }
        foreach (['skills', 'experience', 'education'] as $list) {
            $value = $request->input($list);
            if (is_array($value)) {
                $draft[$list] = $value;
            }
        }
        $_SESSION['guest_draft'] = $draft;
        return $this->json(['ok' => true, 'saved' => time()]);
    }

    public function index(Request $request): Response
    {
        $userId = (int)Auth::id();
        $status = (string)$request->query('status', '');
        $q = trim((string)$request->query('q', ''));
        $page = max(1, (int)$request->query('page', 1));
        $perPage = 10;
        $offset = ($page - 1) * $perPage;

        [$rows, $total] = ResumeRepository::listFor($userId, ['status' => $status, 'q' => $q], $perPage, $offset);
        return $this->view('app/resumes-index', [
            'pageTitle' => 'My resumes',
            'rows'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'perPage'   => $perPage,
            'status'    => $status,
            'q'         => $q,
            'limits'    => PlanService::currentLimits(),
        ], 'app');
    }

    public function edit(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        $data = ResumeRepository::assemble((int)$resume['id']);
        return $this->view('app/resume-edit', [
            'pageTitle' => 'Edit: ' . $resume['title'],
            'resume'    => $data,
            'suggestions' => SuggestionRepository::pendingForUser((int)Auth::id(), (int)$resume['id']),
            'targets'   => Database::query(
                'SELECT * FROM job_targets WHERE resume_id = ? ORDER BY id DESC LIMIT 10',
                [(int)$resume['id']]
            )->fetchAll(),
            'versions'  => VersionService::list((int)$resume['id']),
            'shares'    => ShareService::list((int)$resume['id']),
            'limits'    => PlanService::currentLimits(),
        ], 'app');
    }

    public function preview(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        $data = ResumeRepository::assemble((int)$resume['id']);
        return $this->view('app/resume-preview', [
            'pageTitle' => 'Preview: ' . $resume['title'],
            'resume'    => $data,
        ], 'app');
    }

    public function printView(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        $data = ResumeRepository::assemble((int)$resume['id']);
        return $this->view('share/resume-render', [
            'pageTitle' => $resume['title'],
            'resume'    => $data,
            'printMode' => true,
        ], 'print');
    }

    public function versionsPage(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        return $this->view('app/resume-versions', [
            'pageTitle' => 'Version history',
            'resume'    => $resume,
            'versions'  => VersionService::list((int)$resume['id']),
        ], 'app');
    }

    public function coverLetterPage(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        $letters = Database::query(
            'SELECT * FROM cover_letters WHERE resume_id = ? ORDER BY id DESC',
            [(int)$resume['id']]
        )->fetchAll();
        return $this->view('app/cover-letter', [
            'pageTitle' => 'Cover letters',
            'resume'    => $resume,
            'letters'   => $letters,
            'canUse'    => PlanService::canCoverLetter(),
        ], 'app');
    }

    // ---------------- JSON API: resume basics ----------------

    public function store(Request $request): Response
    {
        $userId = (int)Auth::id();
        if (!PlanService::canCreateResume()) {
            return $this->json(['error' => true, 'message' => 'Free plan limit reached (3 resumes). Upgrade to Pro for more.'], 402);
        }

        $validator = Validator::make($request->body, [
            'title'     => 'required|max:160',
            'full_name' => 'required|min:2|max:120',
            'job_title' => 'max:120',
            'email'     => 'email|max:190',
            'layout_key' => 'in:one_column,classic,modern',
        ]);
        if (!$validator->passes()) {
            return $this->json(['error' => true, 'errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        $data['user_id'] = $userId;
        $data['layout_key'] = $data['layout_key'] ?? 'one_column';
        if (!PlanService::canUseLayout($data['layout_key'])) {
            return $this->json(['error' => true, 'message' => 'This layout is part of the Pro plan.'], 403);
        }

        $id = ResumeRepository::create($data);
        PlanService::recordUsage($userId, 'resume.created');
        AuditService::log('resume.create', 'resume', $id, ['title' => $data['title']]);
        Auth::clearGuestDraft();

        return $this->json(['ok' => true, 'id' => $id, 'redirect' => url('/resume/' . $id)]);
    }

    public function update(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        $allowed = ['title', 'full_name', 'job_title', 'email', 'phone', 'location', 'website', 'summary', 'layout_key', 'visibility', 'status'];
        $data = [];
        foreach ($allowed as $field) {
            if ($request->input($field) !== null) {
                $data[$field] = $request->input($field);
            }
        }

        $validator = Validator::make($data, [
            'title'     => 'max:160',
            'full_name' => 'max:120',
            'job_title' => 'max:120',
            'email'     => 'email|max:190',
            'website'   => 'url|max:190',
            'summary'   => 'max:2000',
            'layout_key' => 'in:one_column,classic,modern',
            'visibility' => 'in:private,public_link',
            'status'    => 'in:draft,completed,archived',
        ]);
        if (!$validator->passes()) {
            return $this->json(['error' => true, 'errors' => $validator->errors()], 422);
        }
        if (isset($data['layout_key']) && !PlanService::canUseLayout($data['layout_key'])) {
            return $this->json(['error' => true, 'message' => 'This layout is part of the Pro plan.'], 403);
        }

        ResumeRepository::updateBasics((int)$resume['id'], $data);
        AuditService::log('resume.update', 'resume', (int)$resume['id']);
        return $this->json(['ok' => true, 'resume' => ResumeRepository::find((int)$resume['id'])]);
    }

    public function destroy(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        ResumeRepository::setStatus((int)$resume['id'], 'archived');
        AuditService::log('resume.archive', 'resume', (int)$resume['id']);
        return $this->json(['ok' => true, 'message' => 'Resume archived. You can restore it from the list.']);
    }

    public function exportJson(Request $request, array $params): Response
    {
        $payload = ExportService::resume((int)$params['id'], (int)Auth::id());
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        return new Response($body, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="resume-' . (int)$params['id'] . '.json"',
        ]);
    }

    // ---------------- Experience ----------------

    private function normalizeBullets(mixed $value): array
    {
        if (is_string($value)) {
            $lines = preg_split('/\r?\n/', $value) ?: [];
            $value = array_map('trim', $lines);
        }
        return array_values(array_filter((array)$value, static fn($b) => trim((string)$b) !== ''));
    }

    public function addExperience(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        $validator = Validator::make($request->body, [
            'company'    => 'required|max:160',
            'role_title' => 'max:160',
            'start_date' => 'date',
            'end_date'   => 'date',
        ]);
        if (!$validator->passes()) {
            return $this->json(['error' => true, 'errors' => $validator->errors()], 422);
        }
        $this->assertDateOrder($request->body);
        $payload = $request->body;
        $payload['bullets'] = $this->normalizeBullets($payload['bullets'] ?? []);
        $id = ResumeRepository::addEmployment((int)$resume['id'], $payload);
        return $this->json(['ok' => true, 'id' => $id, 'row' => ResumeRepository::employment((int)$resume['id'])]);
    }

    public function updateExperience(Request $request, array $params): Response
    {
        $row = Database::query('SELECT * FROM employment WHERE id = ?', [(int)$params['id']])->fetch();
        if (!$row) {
            throw new NotFoundException();
        }
        $this->ownedResume((int)$row['resume_id']);
        $validator = Validator::make($request->body, [
            'company'    => 'required|max:160',
            'role_title' => 'max:160',
            'start_date' => 'date',
            'end_date'   => 'date',
        ]);
        if (!$validator->passes()) {
            return $this->json(['error' => true, 'errors' => $validator->errors()], 422);
        }
        $this->assertDateOrder($request->body);
        $payload = $request->body;
        $payload['bullets'] = $this->normalizeBullets($payload['bullets'] ?? []);
        ResumeRepository::updateEmployment((int)$row['id'], (int)$row['resume_id'], $payload);
        return $this->json(['ok' => true, 'row' => ResumeRepository::employment((int)$row['resume_id'])]);
    }

    public function deleteExperience(Request $request, array $params): Response
    {
        $row = Database::query('SELECT * FROM employment WHERE id = ?', [(int)$params['id']])->fetch();
        if (!$row) {
            throw new NotFoundException();
        }
        $this->ownedResume((int)$row['resume_id']);
        ResumeRepository::deleteEmployment((int)$row['id'], (int)$row['resume_id']);
        return $this->json(['ok' => true, 'row' => ResumeRepository::employment((int)$row['resume_id'])]);
    }

    // ---------------- Education ----------------

    public function addEducation(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        $validator = Validator::make($request->body, [
            'institution' => 'required|max:160',
            'degree'       => 'max:120',
            'field'        => 'max:120',
            'start_date'   => 'date',
            'end_date'     => 'date',
        ]);
        if (!$validator->passes()) {
            return $this->json(['error' => true, 'errors' => $validator->errors()], 422);
        }
        $this->assertDateOrder($request->body);
        $id = ResumeRepository::addEducation((int)$resume['id'], $request->body);
        return $this->json(['ok' => true, 'id' => $id, 'row' => ResumeRepository::education((int)$resume['id'])]);
    }

    public function updateEducation(Request $request, array $params): Response
    {
        $row = Database::query('SELECT * FROM education WHERE id = ?', [(int)$params['id']])->fetch();
        if (!$row) {
            throw new NotFoundException();
        }
        $this->ownedResume((int)$row['resume_id']);
        $validator = Validator::make($request->body, [
            'institution' => 'required|max:160',
            'degree'      => 'max:120',
            'field'       => 'max:120',
            'start_date'  => 'date',
            'end_date'    => 'date',
        ]);
        if (!$validator->passes()) {
            return $this->json(['error' => true, 'errors' => $validator->errors()], 422);
        }
        $this->assertDateOrder($request->body);
        ResumeRepository::updateEducation((int)$row['id'], (int)$row['resume_id'], $request->body);
        return $this->json(['ok' => true, 'row' => ResumeRepository::education((int)$row['resume_id'])]);
    }

    public function deleteEducation(Request $request, array $params): Response
    {
        $row = Database::query('SELECT * FROM education WHERE id = ?', [(int)$params['id']])->fetch();
        if (!$row) {
            throw new NotFoundException();
        }
        $this->ownedResume((int)$row['resume_id']);
        ResumeRepository::deleteEducation((int)$row['id'], (int)$row['resume_id']);
        return $this->json(['ok' => true, 'row' => ResumeRepository::education((int)$row['resume_id'])]);
    }

    // ---------------- Skills & custom sections ----------------

    public function addSkill(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        $validator = Validator::make($request->body, ['name' => 'required|max:80']);
        if (!$validator->passes()) {
            return $this->json(['error' => true, 'errors' => $validator->errors()], 422);
        }
        $id = ResumeRepository::addSkill((int)$resume['id'], $request->body);
        return $this->json(['ok' => true, 'id' => $id, 'row' => ResumeRepository::skills((int)$resume['id'])]);
    }

    public function deleteSkill(Request $request, array $params): Response
    {
        $row = Database::query('SELECT * FROM skills WHERE id = ?', [(int)$params['id']])->fetch();
        if (!$row) {
            throw new NotFoundException();
        }
        $this->ownedResume((int)$row['resume_id']);
        ResumeRepository::deleteSkill((int)$row['id'], (int)$row['resume_id']);
        return $this->json(['ok' => true, 'row' => ResumeRepository::skills((int)$row['resume_id'])]);
    }

    public function addSection(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        $validator = Validator::make($request->body, [
            'title' => 'required|max:120',
            'content' => 'max:4000',
        ]);
        if (!$validator->passes()) {
            return $this->json(['error' => true, 'errors' => $validator->errors()], 422);
        }
        $id = ResumeRepository::addSection((int)$resume['id'], [
            'section_type' => 'custom',
            'title'        => (string)$request->input('title'),
            'content'      => (string)$request->input('content', ''),
        ]);
        return $this->json(['ok' => true, 'id' => $id, 'row' => ResumeRepository::sections((int)$resume['id'])]);
    }

    public function deleteSection(Request $request, array $params): Response
    {
        $row = Database::query('SELECT * FROM resume_sections WHERE id = ?', [(int)$params['id']])->fetch();
        if (!$row) {
            throw new NotFoundException();
        }
        $this->ownedResume((int)$row['resume_id']);
        ResumeRepository::deleteSection((int)$row['id'], (int)$row['resume_id']);
        return $this->json(['ok' => true, 'row' => ResumeRepository::sections((int)$row['resume_id'])]);
    }

    // ---------------- Suggestions ----------------

    public function suggest(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        if (!PlanService::canCreateSuggestion()) {
            return $this->json([
                'error' => true,
                'message' => 'Monthly suggestion quota reached on the Free plan. Upgrade to Pro or wait for next month.',
            ], 402);
        }

        $sectionType = (string)$request->input('section_type', 'experience');
        $allowedTypes = ['experience', 'summary', 'skills'];
        if (!in_array($sectionType, $allowedTypes, true)) {
            $sectionType = 'experience';
        }

        $data = ResumeRepository::assemble((int)$resume['id']);
        $latestCompany = '';
        foreach ($data['employment'] ?? [] as $entry) {
            $latestCompany = $entry['company'];
            break;
        }
        $context = [
            'section_type' => $sectionType,
            'role_title'   => $resume['job_title'],
            'company'      => $latestCompany,
            'skills'       => $data['skills'] ?? [],
        ];

        $generated = SuggestionService::generate($context);
        $rows = [];
        foreach ($generated as $item) {
            $source = $item['source'] ?? 'local';
            $id = SuggestionRepository::create([
                'user_id'     => (int)Auth::id(),
                'resume_id'  => (int)$resume['id'],
                'section_type' => $sectionType,
                'source'      => $source,
                'title'       => $item['title'] ?? 'Suggestion',
                'body'        => $item['body'] ?? '',
                'payload'     => ['generated_at' => date('c')],
            ]);
            $rows[] = SuggestionRepository::findForUser($id, (int)Auth::id());
        }
        PlanService::recordUsage((int)Auth::id(), 'suggestion.created', count($rows));
        AuditService::log('suggestion.generate', 'resume', (int)$resume['id'], ['count' => count($rows)]);

        return $this->json(['ok' => true, 'rows' => $rows, 'quota_remaining' => PlanService::currentLimits()['suggestions_per_month'] - PlanService::monthSuggestionsUsed((int)Auth::id())]);
    }

    public function acceptSuggestion(Request $request, array $params): Response
    {
        $suggestion = SuggestionRepository::findForUser((int)$params['id'], (int)Auth::id());
        if (!$suggestion || $suggestion['status'] !== 'pending') {
            return $this->json(['error' => true, 'message' => 'Suggestion not available.'], 404);
        }
        if (!$suggestion['resume_id']) {
            return $this->json(['error' => true, 'message' => 'Open a resume before accepting wording.'], 422);
        }
        $resume = $this->ownedResume((int)$suggestion['resume_id']);

        SuggestionRepository::markAccepted((int)$suggestion['id']);

        if ($suggestion['section_type'] === 'experience') {
            $rows = ResumeRepository::employment((int)$resume['id']);
            if (!$rows) {
                ResumeRepository::addEmployment((int)$resume['id'], [
                    'company' => (string)$request->input('company', 'Your employer'),
                    'role_title' => (string)$resume['job_title'],
                    'bullets' => [$suggestion['body']],
                ]);
            } else {
                $first = $rows[0];
                $bullets = $first['bullets'] ?? [];
                $bullets[] = $suggestion['body'];
                ResumeRepository::updateEmployment((int)$first['id'], (int)$resume['id'], [
                    'company' => $first['company'],
                    'role_title' => $first['role_title'],
                    'location' => $first['location'],
                    'start_date' => $first['start_date'],
                    'end_date' => $first['end_date'],
                    'current' => (bool)$first['current'],
                    'bullets' => $bullets,
                ]);
            }
        } else {
            $existing = (string)$resume['summary'];
            ResumeRepository::updateBasics((int)$resume['id'], [
                'summary' => trim($existing . "\n" . $suggestion['body']),
            ]);
        }
        AuditService::log('suggestion.accept', 'suggestion', (int)$suggestion['id']);
        return $this->json(['ok' => true, 'message' => 'Wording added. Review every metric and keep only facts you can prove.']);
    }

    public function rejectSuggestion(Request $request, array $params): Response
    {
        $suggestion = SuggestionRepository::findForUser((int)$params['id'], (int)Auth::id());
        if (!$suggestion || $suggestion['status'] !== 'pending') {
            return $this->json(['error' => true, 'message' => 'Suggestion not available.'], 404);
        }
        SuggestionRepository::markRejected((int)$suggestion['id']);
        return $this->json(['ok' => true]);
    }

    // ---------------- Job description matching ----------------

    public function matchJob(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        $validator = Validator::make($request->body, [
            'description' => 'required|min:20|max:8000',
            'company'     => 'max:160',
            'title'       => 'max:160',
        ]);
        if (!$validator->passes()) {
            return $this->json(['error' => true, 'errors' => $validator->errors()], 422);
        }

        $data = ResumeRepository::assemble((int)$resume['id']);
        $result = MatcherService::score((string)$request->input('description'), $data);

        Database::query(
            'INSERT INTO job_targets (resume_id, company, title, description, match_score, matched_json, missing_json, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
            [
                (int)$resume['id'],
                (string)$request->input('company', ''),
                (string)$request->input('title', ''),
                (string)$request->input('description'),
                $result['score'],
                json_encode($result['matched'], JSON_UNESCAPED_UNICODE),
                json_encode($result['missing'], JSON_UNESCAPED_UNICODE),
            ]
        );
        AuditService::log('resume.match', 'resume', (int)$resume['id'], ['score' => $result['score']]);
        return $this->json(['ok' => true, 'result' => $result, 'id' => Database::lastInsertId()]);
    }

    public function deleteTarget(Request $request, array $params): Response
    {
        $row = Database::query('SELECT * FROM job_targets WHERE id = ?', [(int)$params['id']])->fetch();
        if (!$row) {
            throw new NotFoundException();
        }
        $this->ownedResume((int)$row['resume_id']);
        Database::query('DELETE FROM job_targets WHERE id = ?', [(int)$params['id']]);
        return $this->json(['ok' => true]);
    }

    // ---------------- Versions ----------------

    public function saveVersion(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        $note = (string)$request->input('note', 'Manual save point');
        $id = VersionService::save((int)$resume['id'], $note, (int)Auth::id(), (string)$request->input('label', 'Version'));
        AuditService::log('version.save', 'resume', (int)$resume['id'], ['version_id' => $id]);
        return $this->json(['ok' => true, 'id' => $id, 'versions' => VersionService::list((int)$resume['id'])]);
    }

    public function restoreVersion(Request $request, array $params): Response
    {
        $version = Database::query('SELECT * FROM resume_versions WHERE id = ?', [(int)$params['id']])->fetch();
        if (!$version) {
            throw new NotFoundException();
        }
        $this->ownedResume((int)$version['resume_id']);
        $ok = VersionService::restore((int)$version['id'], (int)$version['resume_id'], (int)Auth::id());
        AuditService::log('version.restore', 'resume', (int)$version['resume_id'], ['version_id' => (int)$version['id']]);
        return $this->json(['ok' => $ok, 'message' => 'Snapshot restored. A safety version of the previous state was kept.']);
    }

    // ---------------- Share links ----------------

    public function createShare(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        if (!PlanService::canCreateShare()) {
            return $this->json(['error' => true, 'message' => 'Share link limit reached on the Free plan (1 active link).'], 403);
        }
        $result = ShareService::issue((int)$resume['id'], (int)Auth::id());
        AuditService::log('share.create', 'resume', (int)$resume['id']);
        return $this->json(['ok' => true, 'share' => $result, 'list' => ShareService::list((int)$resume['id'])]);
    }

    public function revokeShare(Request $request, array $params): Response
    {
        $row = Database::query('SELECT * FROM share_tokens WHERE id = ?', [(int)$params['id']])->fetch();
        if (!$row) {
            throw new NotFoundException();
        }
        $this->ownedResume((int)$row['resume_id']);
        $ok = ShareService::revoke((int)$row['id'], (int)Auth::id());
        AuditService::log('share.revoke', 'resume', (int)$row['resume_id']);
        return $this->json(['ok' => $ok, 'list' => ShareService::list((int)$row['resume_id'])]);
    }

    // ---------------- Cover letters (Pro) ----------------

    public function generateCoverLetter(Request $request, array $params): Response
    {
        $resume = $this->ownedResume((int)$params['id']);
        if (!PlanService::canCoverLetter()) {
            return $this->json(['error' => true, 'message' => 'Cover letters are a Pro feature.'], 403);
        }
        $data = ResumeRepository::assemble((int)$resume['id']);
        $target = null;
        if ($request->input('target_id')) {
            $target = Database::query(
                'SELECT * FROM job_targets WHERE id = ? AND resume_id = ?',
                [(int)$request->input('target_id'), (int)$resume['id']]
            )->fetch() ?: null;
        }

        $greeting = $target && $target['title']
            ? 'Dear Hiring Manager, re: ' . $target['title'] . ($target['company'] ? ' at ' . $target['company'] : '')
            : 'Dear Hiring Manager,';

        $firstSkill = $data['skills'][0]['name'] ?? 'relevant skills';
        $body = "As a " . ($resume['job_title'] ?: 'experienced professional')
            . " with a background in {$firstSkill}, I am writing to express my interest"
            . ($target && $target['company'] ? ' in the ' . $target['title'] . ' position at ' . $target['company'] : ' in the advertised position') . ".\n\n"
            . "In my most recent role I focused on delivering consistent results and collaborating across teams. "
            . "My background includes the experience and qualifications listed in the attached resume, and I am confident I can contribute quickly.\n\n"
            . "I would welcome the chance to discuss how my experience fits your needs. Thank you for your consideration.";

        Database::query(
            'INSERT INTO cover_letters (user_id, resume_id, job_target_id, title, salutation, body, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, "draft", NOW(), NOW())',
            [
                (int)Auth::id(),
                (int)$resume['id'],
                $target['id'] ?? null,
                $target['title'] ?: 'Cover letter',
                $greeting,
                $body,
            ]
        );
        PlanService::recordUsage((int)Auth::id(), 'coverletter.created');
        return $this->json(['ok' => true, 'id' => Database::lastInsertId(), 'redirect' => url('/resume/' . $resume['id'] . '/cover-letter')]);
    }

    // ---------------- Validation helpers ----------------

    /** @param array<string, mixed> $data */
    private function assertDateOrder(array $data): void
    {
        if (!empty($data['start_date']) && !empty($data['end_date'])
            && $data['end_date'] < $data['start_date']) {
            throw new \App\Core\ValidationException(['dates' => 'End date cannot be earlier than start date.']);
        }
    }
}
