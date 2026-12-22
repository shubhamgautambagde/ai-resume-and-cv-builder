<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class AuditRepository
{
    /** @param array<string, mixed> $data */
    public static function insert(array $data): void
    {
        Database::query(
            'INSERT INTO audit_logs (user_id, actor_role, action, entity_type, entity_id, detail_json, ip_hash, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
            [
                $data['user_id'] ?? null,
                (string)($data['actor_role'] ?? 'guest'),
                (string)$data['action'],
                (string)($data['entity_type'] ?? ''),
                $data['entity_id'] ?? null,
                isset($data['detail']) ? json_encode($data['detail'], JSON_UNESCAPED_UNICODE) : null,
                (string)($data['ip_hash'] ?? ''),
            ]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public static function list(int $limit = 50, int $offset = 0): array
    {
        return Database::query(
            'SELECT a.*, u.email FROM audit_logs a
               LEFT JOIN users u ON u.id = a.user_id
              ORDER BY a.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset
        )->fetchAll();
    }

    public static function count(): int
    {
        return (int)Database::query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
    }
}
