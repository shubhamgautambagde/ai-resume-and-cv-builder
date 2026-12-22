<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class PlanRepository
{
    public static function findByKey(string $key): ?array
    {
        $stmt = Database::query('SELECT * FROM plans WHERE `key` = ? AND active = 1', [$key]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return Database::query('SELECT * FROM plans ORDER BY price_monthly ASC')->fetchAll();
    }

    /** @return array<string, mixed> */
    public static function limits(?array $planRow): array
    {
        $fallback = [
            'max_resumes'           => 3,
            'suggestions_per_month' => 15,
            'layouts'               => ['one_column'],
            'cover_letters'         => false,
            'max_share_links'       => 1,
            'versions_kept'         => 10,
        ];
        if (!$planRow || empty($planRow['limits_json'])) {
            return $fallback;
        }
        $decoded = json_decode((string)$planRow['limits_json'], true);
        return is_array($decoded) ? array_merge($fallback, $decoded) : $fallback;
    }

    public static function idForKey(string $key): ?int
    {
        $row = self::findByKey($key);
        return $row ? (int)$row['id'] : null;
    }
}
