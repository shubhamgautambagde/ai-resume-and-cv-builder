<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;

final class SettingService
{
    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /** @return array<string, mixed> */
    private static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $rows = Database::query('SELECT `key`, value_json FROM settings')->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[$row['key']] = json_decode((string)$row['value_json'], true);
        }
        return self::$cache = $out;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        if (array_key_exists($key, $all)) {
            return $all[$key];
        }
        // Fall back to config file for untouched keys.
        return Config::get(str_replace('.', '.', $key), $default);
    }

    public static function set(string $key, mixed $value): void
    {
        Database::query(
            'INSERT INTO settings (`key`, value_json, updated_at) VALUES (?, ?, NOW())
             ON DUPLICATE KEY UPDATE value_json = VALUES(value_json), updated_at = NOW()',
            [$key, json_encode($value, JSON_UNESCAPED_UNICODE)]
        );
        self::$cache = null;
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }
}
