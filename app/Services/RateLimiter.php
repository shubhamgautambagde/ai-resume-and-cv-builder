<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class RateLimiter
{
    /** True when the call is allowed; false when the bucket quota is exhausted. */
    public static function check(string $bucket, string $identifier, int $maxHits, int $windowSeconds): bool
    {
        $now = time();
        $windowStart = (int)floor($now / $windowSeconds) * $windowSeconds;

        Database::query(
            'INSERT INTO rate_limits (bucket, identifier, hits, window_start) VALUES (?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE
                hits = IF(window_start = VALUES(window_start), hits + 1, 1),
                window_start = VALUES(window_start)',
            [$bucket, $identifier, $windowStart]
        );

        $stmt = Database::query(
            'SELECT hits FROM rate_limits WHERE bucket = ? AND identifier = ? AND window_start = ?',
            [$bucket, $identifier, $windowStart]
        );
        $hits = (int)$stmt->fetchColumn();

        // Best-effort pruning of stale rows.
        Database::query('DELETE FROM rate_limits WHERE window_start < ?', [$now - 86400]);

        return $hits <= $maxHits;
    }

    public static function retryAfter(string $bucket, string $identifier, int $windowSeconds): int
    {
        $now = time();
        $windowStart = (int)floor($now / $windowSeconds) * $windowSeconds;
        return max(1, $windowStart + $windowSeconds - $now);
    }
}
