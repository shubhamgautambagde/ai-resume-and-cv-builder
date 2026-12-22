<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Models\PlanRepository;
use App\Models\ResumeRepository;
use App\Models\ShareRepository;

final class PlanService
{
    /** @return array<string, mixed> */
    public static function currentLimits(?array $user = null): array
    {
        $user ??= Auth::user();
        $planRow = null;
        if ($user && !empty($user['plan_id'])) {
            $stmt = Database::query('SELECT * FROM plans WHERE id = ?', [(int)$user['plan_id']]);
            $planRow = $stmt->fetch() ?: null;
        }
        return PlanRepository::limits($planRow);
    }

    public static function monthSuggestionsUsed(int $userId): int
    {
        $start = date('Y-m-01 00:00:00');
        $stmt = Database::query(
            'SELECT COUNT(*) FROM suggestions WHERE user_id = ? AND created_at >= ?',
            [$userId, $start]
        );
        return (int)$stmt->fetchColumn();
    }

    public static function canCreateResume(?array $user = null): bool
    {
        $user ??= Auth::user();
        if (!$user) {
            return false;
        }
        $limits = self::currentLimits($user);
        $used = ResumeRepository::countByUser((int)$user['id']);
        $max = (int)($limits['max_resumes'] ?? 3);
        return $used < $max;
    }

    public static function canUseLayout(string $layoutKey, ?array $user = null): bool
    {
        $limits = self::currentLimits($user);
        $allowed = (array)($limits['layouts'] ?? ['one_column']);
        return in_array($layoutKey, $allowed, true);
    }

    public static function canCoverLetter(?array $user = null): bool
    {
        $limits = self::currentLimits($user);
        return (bool)($limits['cover_letters'] ?? false);
    }

    public static function canCreateShare(?array $user = null): bool
    {
        $user ??= Auth::user();
        if (!$user) {
            return false;
        }
        $limits = self::currentLimits($user);
        $active = ShareRepository::countActiveForUser((int)$user['id']);
        $max = (int)($limits['max_share_links'] ?? 1);
        return $active < $max;
    }

    public static function canCreateSuggestion(?array $user = null): bool
    {
        $user ??= Auth::user();
        if (!$user) {
            return false;
        }
        $limits = self::currentLimits($user);
        $max = (int)($limits['suggestions_per_month'] ?? 15);
        return self::monthSuggestionsUsed((int)$user['id']) < $max;
    }

    public static function recordUsage(int $userId, string $eventType, int $count = 1): void
    {
        Database::query(
            'INSERT INTO usage_events (user_id, event_type, count, created_at) VALUES (?, ?, ?, NOW())',
            [$userId, $eventType, $count]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public static function usageSummary(int $userId): array
    {
        return Database::query(
            "SELECT event_type, COUNT(*) AS events, SUM(count) AS units
               FROM usage_events
              WHERE user_id = ? AND created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')
              GROUP BY event_type",
            [$userId]
        )->fetchAll();
    }
}
