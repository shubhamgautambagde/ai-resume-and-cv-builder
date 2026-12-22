<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Models\AuditRepository;

final class AuditService
{
    /** @param array<string, mixed> $detail */
    public static function log(string $action, string $entityType = '', ?int $entityId = null, array $detail = []): void
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        AuditRepository::insert([
            'user_id'    => Auth::id(),
            'actor_role' => Auth::user()['role_name'] ?? 'guest',
            'action'     => $action,
            'entity_type' => $entityType,
            'entity_id'  => $entityId !== null ? (string)$entityId : null,
            'detail'     => $detail,
            'ip_hash'    => $ip !== '' ? hash('sha256', $ip) : '',
        ]);
    }
}
