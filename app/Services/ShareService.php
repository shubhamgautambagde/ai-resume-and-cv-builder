<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ShareRepository;

final class ShareService
{
    /**
     * @return array{id:int, token:string, url:string, expires_at:?string}
     */
    public static function issue(int $resumeId, int $userId, ?int $ttlDays = null): array
    {
        $plain = bin2hex(random_bytes(12)); // 24-character secret; shown once
        $hash = hash('sha256', $plain);
        $ttl = $ttlDays ?? (int)SettingService::get('share.default_ttl_days', 30);
        $expiresAt = $ttl > 0 ? date('Y-m-d H:i:s', time() + $ttl * 86400) : null;

        $id = ShareRepository::create([
            'resume_id'  => $resumeId,
            'token_hash' => $hash,
            'expires_at' => $expiresAt,
            'created_by' => $userId,
        ]);

        return [
            'id'         => $id,
            'token'      => $plain,
            'url'        => url('/share/' . $plain),
            'expires_at' => $expiresAt,
        ];
    }

    /** Public lookup; returns null when revoked, expired or unknown. */
    public static function lookup(string $plain): ?array
    {
        $row = ShareRepository::findByHash(hash('sha256', $plain));
        if (!$row || !empty($row['revoked_at'])) {
            return null;
        }
        if (!empty($row['expires_at']) && strtotime((string)$row['expires_at']) < time()) {
            return null;
        }
        if (($row['resume_status'] ?? '') === 'archived') {
            return null;
        }
        return $row;
    }

    public static function recordView(int $shareId): void
    {
        ShareRepository::incrementViews($shareId);
    }

    public static function revoke(int $shareId, int $userId): bool
    {
        return ShareRepository::revoke($shareId, $userId);
    }

    /** @return array<int, array<string, mixed>> */
    public static function list(int $resumeId): array
    {
        return ShareRepository::listForResume($resumeId);
    }
}
