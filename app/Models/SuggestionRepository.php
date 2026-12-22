<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class SuggestionRepository
{
    /** @param array<string, mixed> $data */
    public static function create(array $data): int
    {
        Database::query(
            'INSERT INTO suggestions (user_id, resume_id, section_type, source, status, title, body, payload_json, created_at)
             VALUES (?, ?, ?, ?, "pending", ?, ?, ?, NOW())',
            [
                (int)$data['user_id'],
                $data['resume_id'] ?? null,
                (string)($data['section_type'] ?? 'experience'),
                (string)($data['source'] ?? 'local'),
                (string)($data['title'] ?? 'Suggestion'),
                (string)$data['body'],
                isset($data['payload']) ? json_encode($data['payload'], JSON_UNESCAPED_UNICODE) : null,
            ]
        );
        return Database::lastInsertId();
    }

    public static function findForUser(int $id, int $userId): ?array
    {
        $stmt = Database::query('SELECT * FROM suggestions WHERE id = ? AND user_id = ?', [$id, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function markAccepted(int $id): void
    {
        Database::query('UPDATE suggestions SET status = "accepted", accepted_at = NOW() WHERE id = ?', [$id]);
    }

    public static function markRejected(int $id): void
    {
        Database::query('UPDATE suggestions SET status = "rejected", rejected_at = NOW() WHERE id = ?', [$id]);
    }

    /** @return array<int, array<string, mixed>> */
    public static function pendingForUser(int $userId, ?int $resumeId = null, int $limit = 20): array
    {
        if ($resumeId) {
            return Database::query(
                'SELECT * FROM suggestions WHERE user_id = ? AND resume_id = ? AND status = "pending"
                 ORDER BY created_at DESC LIMIT ' . $limit,
                [$userId, $resumeId]
            )->fetchAll();
        }
        return Database::query(
            'SELECT * FROM suggestions WHERE user_id = ? AND status = "pending" ORDER BY created_at DESC LIMIT ' . $limit,
            [$userId]
        )->fetchAll();
    }

    public static function countSince(int $userId, string $isoStart): int
    {
        $stmt = Database::query(
            "SELECT COUNT(*) FROM suggestions WHERE user_id = ? AND created_at >= ?",
            [$userId, $isoStart]
        );
        return (int)$stmt->fetchColumn();
    }
}
