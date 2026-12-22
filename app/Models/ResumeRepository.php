<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ResumeRepository
{
    private const BASIC_FIELDS = [
        'title', 'full_name', 'job_title', 'email', 'phone', 'location',
        'website', 'summary', 'layout_key', 'visibility', 'status', 'locale',
    ];

    /** @param array<string, mixed> $data */
    public static function create(array $data): int
    {
        Database::query(
            'INSERT INTO resumes
                (user_id, title, full_name, job_title, email, phone, location, website,
                 summary, layout_key, visibility, status, locale, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
            [
                (int)$data['user_id'],
                (string)($data['title'] ?? 'Untitled resume'),
                (string)($data['full_name'] ?? ''),
                (string)($data['job_title'] ?? ''),
                (string)($data['email'] ?? ''),
                (string)($data['phone'] ?? ''),
                (string)($data['location'] ?? ''),
                (string)($data['website'] ?? ''),
                $data['summary'] ?? null,
                (string)($data['layout_key'] ?? 'one_column'),
                (string)($data['visibility'] ?? 'private'),
                (string)($data['status'] ?? 'draft'),
                (string)($data['locale'] ?? 'en_US'),
            ]
        );
        $id = Database::lastInsertId();
        Database::query(
            'INSERT INTO resume_sections (resume_id, section_type, title, sort_order, content)
             VALUES (?, "summary", "Professional summary", 0, ?)',
            [$id, $data['summary'] ?? null]
        );
        return $id;
    }

    /** @param array<string, mixed> $data */
    public static function updateBasics(int $id, array $data): void
    {
        $sets = [];
        $params = [];
        foreach (self::BASIC_FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                $sets[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        if (!$sets) {
            return;
        }
        $sets[] = 'updated_at = NOW()';
        $params[] = $id;
        Database::query('UPDATE resumes SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);

        if (array_key_exists('summary', $data)) {
            Database::query(
                'UPDATE resume_sections SET content = ?, updated_at = NOW()
                 WHERE resume_id = ? AND section_type = "summary" ORDER BY sort_order LIMIT 1',
                [$data['summary'], $id]
            );
        }
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::query('SELECT * FROM resumes WHERE id = ?', [$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findOwned(int $id, int $userId): ?array
    {
        $stmt = Database::query('SELECT * FROM resumes WHERE id = ? AND user_id = ?', [$id, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: array<int, array<string, mixed>>, 1: int}
     */
    public static function listFor(int $userId, array $filters, int $perPage = 10, int $offset = 0): array
    {
        $where = ['user_id = ?'];
        $params = [$userId];
        if (!empty($filters['status']) && in_array($filters['status'], ['draft', 'completed', 'archived'], true)) {
            $where[] = 'status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(title LIKE ? OR full_name LIKE ? OR job_title LIKE ?)';
            $params[] = '%' . $filters['q'] . '%';
            $params[] = '%' . $filters['q'] . '%';
            $params[] = '%' . $filters['q'] . '%';
        }
        $whereSql = implode(' AND ', $where);

        $total = (int)Database::query("SELECT COUNT(*) FROM resumes WHERE $whereSql", $params)->fetchColumn();
        $rows = Database::query(
            "SELECT * FROM resumes WHERE $whereSql ORDER BY updated_at DESC LIMIT $perPage OFFSET $offset",
            $params
        )->fetchAll();
        return [$rows, $total];
    }

    public static function countByUser(int $userId, ?string $status = null): int
    {
        $sql = 'SELECT COUNT(*) FROM resumes WHERE user_id = ?';
        $params = [$userId];
        if ($status) {
            $sql .= ' AND status = ?';
            $params[] = $status;
        }
        return (int)Database::query($sql, $params)->fetchColumn();
    }

    public static function setStatus(int $id, string $status): void
    {
        Database::query('UPDATE resumes SET status = ?, updated_at = NOW() WHERE id = ?', [$status, $id]);
    }

    // ----- Employment -------------------------------------------------

    /** @return array<int, array<string, mixed>> */
    public static function employment(int $resumeId): array
    {
        $rows = Database::query(
            'SELECT * FROM employment WHERE resume_id = ? ORDER BY sort_order ASC, id ASC',
            [$resumeId]
        )->fetchAll();
        foreach ($rows as &$row) {
            $row['bullets'] = json_decode((string)($row['bullets_json'] ?? '[]'), true) ?: [];
        }
        return $rows;
    }

    /** @param array<string, mixed> $data */
    public static function addEmployment(int $resumeId, array $data): int
    {
        $sort = (int)Database::query('SELECT COALESCE(MAX(sort_order),0)+1 FROM employment WHERE resume_id = ?', [$resumeId])->fetchColumn();
        Database::query(
            'INSERT INTO employment (resume_id, company, role_title, location, start_date, end_date, current, bullets_json, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $resumeId,
                (string)$data['company'],
                (string)($data['role_title'] ?? ''),
                (string)($data['location'] ?? ''),
                ($data['start_date'] ?? null) ?: null,
                empty($data['current']) ? (($data['end_date'] ?? null) ?: null) : null,
                !empty($data['current']) ? 1 : 0,
                json_encode(array_values(array_filter((array)($data['bullets'] ?? []), 'strlen')), JSON_UNESCAPED_UNICODE),
                $sort,
            ]
        );
        return Database::lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public static function updateEmployment(int $id, int $resumeId, array $data): void
    {
        Database::query(
            'UPDATE employment SET company = ?, role_title = ?, location = ?, start_date = ?, end_date = ?,
              current = ?, bullets_json = ?, updated_at = NOW() WHERE id = ? AND resume_id = ?',
            [
                (string)$data['company'],
                (string)($data['role_title'] ?? ''),
                (string)($data['location'] ?? ''),
                ($data['start_date'] ?? null) ?: null,
                empty($data['current']) ? (($data['end_date'] ?? null) ?: null) : null,
                !empty($data['current']) ? 1 : 0,
                json_encode(array_values(array_filter((array)($data['bullets'] ?? []), 'strlen')), JSON_UNESCAPED_UNICODE),
                $id,
                $resumeId,
            ]
        );
    }

    public static function deleteEmployment(int $id, int $resumeId): void
    {
        Database::query('DELETE FROM employment WHERE id = ? AND resume_id = ?', [$id, $resumeId]);
    }

    // ----- Education --------------------------------------------------

    /** @return array<int, array<string, mixed>> */
    public static function education(int $resumeId): array
    {
        return Database::query(
            'SELECT * FROM education WHERE resume_id = ? ORDER BY sort_order ASC, id ASC',
            [$resumeId]
        )->fetchAll();
    }

    /** @param array<string, mixed> $data */
    public static function addEducation(int $resumeId, array $data): int
    {
        $sort = (int)Database::query('SELECT COALESCE(MAX(sort_order),0)+1 FROM education WHERE resume_id = ?', [$resumeId])->fetchColumn();
        Database::query(
            'INSERT INTO education (resume_id, institution, degree, field, location, start_date, end_date, details, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $resumeId,
                (string)$data['institution'],
                (string)($data['degree'] ?? ''),
                (string)($data['field'] ?? ''),
                (string)($data['location'] ?? ''),
                ($data['start_date'] ?? null) ?: null,
                ($data['end_date'] ?? null) ?: null,
                $data['details'] ?? null,
                $sort,
            ]
        );
        return Database::lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public static function updateEducation(int $id, int $resumeId, array $data): void
    {
        Database::query(
            'UPDATE education SET institution = ?, degree = ?, field = ?, location = ?, start_date = ?,
              end_date = ?, details = ?, updated_at = NOW() WHERE id = ? AND resume_id = ?',
            [
                (string)$data['institution'],
                (string)($data['degree'] ?? ''),
                (string)($data['field'] ?? ''),
                (string)($data['location'] ?? ''),
                ($data['start_date'] ?? null) ?: null,
                ($data['end_date'] ?? null) ?: null,
                $data['details'] ?? null,
                $id,
                $resumeId,
            ]
        );
    }

    public static function deleteEducation(int $id, int $resumeId): void
    {
        Database::query('DELETE FROM education WHERE id = ? AND resume_id = ?', [$id, $resumeId]);
    }

    // ----- Skills -----------------------------------------------------

    /** @return array<int, array<string, mixed>> */
    public static function skills(int $resumeId): array
    {
        return Database::query(
            'SELECT * FROM skills WHERE resume_id = ? ORDER BY sort_order ASC, id ASC',
            [$resumeId]
        )->fetchAll();
    }

    /** @param array<string, mixed> $data */
    public static function addSkill(int $resumeId, array $data): int
    {
        $sort = (int)Database::query('SELECT COALESCE(MAX(sort_order),0)+1 FROM skills WHERE resume_id = ?', [$resumeId])->fetchColumn();
        Database::query(
            'INSERT INTO skills (resume_id, name, category, level, sort_order) VALUES (?, ?, ?, ?, ?)',
            [
                $resumeId,
                mb_substr(trim((string)$data['name']), 0, 80),
                mb_substr(trim((string)($data['category'] ?? 'General')), 0, 60),
                max(1, min(5, (int)($data['level'] ?? 3))),
                $sort,
            ]
        );
        return Database::lastInsertId();
    }

    public static function deleteSkill(int $id, int $resumeId): void
    {
        Database::query('DELETE FROM skills WHERE id = ? AND resume_id = ?', [$id, $resumeId]);
    }

    // ----- Custom sections --------------------------------------------

    /** @return array<int, array<string, mixed>> */
    public static function sections(int $resumeId): array
    {
        return Database::query(
            'SELECT * FROM resume_sections WHERE resume_id = ? ORDER BY sort_order ASC, id ASC',
            [$resumeId]
        )->fetchAll();
    }

    /** @param array<string, mixed> $data */
    public static function addSection(int $resumeId, array $data): int
    {
        $sort = (int)Database::query('SELECT COALESCE(MAX(sort_order),0)+1 FROM resume_sections WHERE resume_id = ?', [$resumeId])->fetchColumn();
        Database::query(
            'INSERT INTO resume_sections (resume_id, section_type, title, sort_order, content) VALUES (?, ?, ?, ?, ?)',
            [
                $resumeId,
                (string)($data['section_type'] ?? 'custom'),
                (string)($data['title'] ?? 'Section'),
                $sort,
                $data['content'] ?? null,
            ]
        );
        return Database::lastInsertId();
    }

    public static function deleteSection(int $id, int $resumeId): void
    {
        Database::query('DELETE FROM resume_sections WHERE id = ? AND resume_id = ? AND section_type <> "summary"', [$id, $resumeId]);
    }

    // ----- Assembly for preview, snapshots and export -----------------

    /** @return array<string, mixed> */
    public static function assemble(int $id): array
    {
        $resume = self::find($id);
        if (!$resume) {
            return [];
        }
        $resume['employment'] = self::employment($id);
        $resume['education'] = self::education($id);
        $resume['skills'] = self::skills($id);
        $resume['sections'] = self::sections($id);
        return $resume;
    }
}
