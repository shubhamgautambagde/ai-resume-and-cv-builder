<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ShareRepository
{
    /** @param array<string, mixed> $data */
    public static function create(array $data): int
    {
        Database::query(
            'INSERT INTO share_tokens (resume_id, token_hash, expires_at, created_by, created_at)
             VALUES (?, ?, ?, ?, NOW())',
            [
                (int)$data['resume_id'],
                (string)$data['token_hash'],
                $data['expires_at'] ?? null,
                (int)$data['created_by'],
            ]
        );
        return Database::lastInsertId();
    }

    public static function findByHash(string $hash): ?array
    {
        $stmt = Database::query(
            'SELECT st.*, r.user_id, r.title, r.status AS resume_status
               FROM share_tokens st
               INNER JOIN resumes r ON r.id = st.resume_id
              WHERE st.token_hash = ?',
            [$hash]
        );
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return array<int, array<string, mixed>> */
    public static function listForResume(int $resumeId): array
    {
        return Database::query(
            'SELECT id, resume_id, expires_at, revoked_at, view_count, created_at
               FROM share_tokens WHERE resume_id = ? ORDER BY created_at DESC',
            [$resumeId]
        )->fetchAll();
    }

    public static function countActiveForUser(int $userId): int
    {
        $stmt = Database::query(
            'SELECT COUNT(*) FROM share_tokens st
               INNER JOIN resumes r ON r.id = st.resume_id
              WHERE r.user_id = ? AND st.revoked_at IS NULL
                AND (st.expires_at IS NULL OR st.expires_at > NOW())',
            [$userId]
        );
        return (int)$stmt->fetchColumn();
    }

    public static function revoke(int $id, int $userId): bool
    {
        $stmt = Database::query(
            'UPDATE share_tokens st
               INNER JOIN resumes r ON r.id = st.resume_id
                SET st.revoked_at = NOW()
              WHERE st.id = ? AND r.user_id = ? AND st.revoked_at IS NULL',
            [$id, $userId]
        );
        return $stmt->rowCount() > 0;
    }

    public static function incrementViews(int $id): void
    {
        Database::query('UPDATE share_tokens SET view_count = view_count + 1 WHERE id = ?', [$id]);
    }
}
