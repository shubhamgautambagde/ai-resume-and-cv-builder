<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ResumeRepository;

final class VersionService
{
    public static function save(int $resumeId, string $note, ?int $userId, string $label = 'Version'): int
    {
        $snapshot = ResumeRepository::assemble($resumeId);
        Database::query(
            'INSERT INTO resume_versions (resume_id, label, change_note, snapshot_json, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())',
            [
                $resumeId,
                $label,
                mb_substr($note, 0, 255),
                json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                $userId,
            ]
        );
        $versionId = Database::lastInsertId();
        self::prune($resumeId);
        return $versionId;
    }

    /** @return array<int, array<string, mixed>> */
    public static function list(int $resumeId): array
    {
        return Database::query(
            'SELECT v.id, v.label, v.change_note, v.created_at, v.created_by, u.full_name AS author
               FROM resume_versions v
               LEFT JOIN users u ON u.id = v.created_by
              WHERE v.resume_id = ? ORDER BY v.id DESC',
            [$resumeId]
        )->fetchAll();
    }

    public static function find(int $versionId, int $resumeId): ?array
    {
        $stmt = Database::query('SELECT * FROM resume_versions WHERE id = ? AND resume_id = ?', [$versionId, $resumeId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Restore snapshot inside a transaction; first keep a safety copy of the current state. */
    public static function restore(int $versionId, int $resumeId, int $userId): bool
    {
        $version = self::find($versionId, $resumeId);
        if (!$version) {
            return false;
        }
        $snapshot = json_decode((string)$version['snapshot_json'], true);
        if (!is_array($snapshot)) {
            return false;
        }

        Database::beginTransaction();
        try {
            // Safety snapshot of the state being replaced.
            self::save($resumeId, 'Auto-snapshot before restore from #' . $versionId, $userId, 'Pre-restore snapshot');

            ResumeRepository::updateBasics($resumeId, [
                'title'     => $snapshot['title'] ?? 'Untitled resume',
                'full_name' => $snapshot['full_name'] ?? '',
                'job_title' => $snapshot['job_title'] ?? '',
                'email'     => $snapshot['email'] ?? '',
                'phone'     => $snapshot['phone'] ?? '',
                'location'  => $snapshot['location'] ?? '',
                'website'   => $snapshot['website'] ?? '',
                'summary'   => $snapshot['summary'] ?? null,
                'layout_key' => $snapshot['layout_key'] ?? 'one_column',
                'status'    => $snapshot['status'] ?? 'draft',
            ]);

            Database::query('DELETE FROM employment WHERE resume_id = ?', [$resumeId]);
            foreach ((array)($snapshot['employment'] ?? []) as $entry) {
                ResumeRepository::addEmployment($resumeId, [
                    'company'    => $entry['company'] ?? '',
                    'role_title' => $entry['role_title'] ?? '',
                    'location'   => $entry['location'] ?? '',
                    'start_date' => $entry['start_date'] ?? null,
                    'end_date'   => $entry['end_date'] ?? null,
                    'current'    => !empty($entry['current']),
                    'bullets'   => $entry['bullets'] ?? [],
                ]);
            }

            Database::query('DELETE FROM education WHERE resume_id = ?', [$resumeId]);
            foreach ((array)($snapshot['education'] ?? []) as $entry) {
                ResumeRepository::addEducation($resumeId, [
                    'institution' => $entry['institution'] ?? '',
                    'degree'      => $entry['degree'] ?? '',
                    'field'       => $entry['field'] ?? '',
                    'location'    => $entry['location'] ?? '',
                    'start_date'  => $entry['start_date'] ?? null,
                    'end_date'    => $entry['end_date'] ?? null,
                    'details'     => $entry['details'] ?? null,
                ]);
            }

            Database::query('DELETE FROM skills WHERE resume_id = ?', [$resumeId]);
            foreach ((array)($snapshot['skills'] ?? []) as $skill) {
                ResumeRepository::addSkill($resumeId, [
                    'name'     => $skill['name'] ?? '',
                    'category' => $skill['category'] ?? 'General',
                    'level'    => $skill['level'] ?? 3,
                ]);
            }

            Database::commit();
            return true;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    private static function prune(int $resumeId): void
    {
        $limits = PlanService::currentLimits();
        $keep = (int)($limits['versions_kept'] ?? 10);
        $ids = Database::query(
            'SELECT id FROM resume_versions WHERE resume_id = ? ORDER BY id DESC',
            [$resumeId]
        )->fetchAll(\PDO::FETCH_COLUMN);
        if (count($ids) > $keep) {
            $drop = array_slice($ids, $keep);
            $in = implode(',', array_map('intval', $drop));
            Database::query("DELETE FROM resume_versions WHERE resume_id = ? AND id IN ($in)", [$resumeId]);
        }
    }
}
