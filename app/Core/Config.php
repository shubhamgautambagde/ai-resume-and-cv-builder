<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static ?array $cache = null;

    public static function load(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $example = require APP_ROOT . '/config/config.example.php';
        $liveFile = APP_ROOT . '/config/config.php';

        if (is_file($liveFile)) {
            $live = require $liveFile;
            $merged = array_replace_recursive($example, $live);
        } else {
            $merged = $example;
        }

        return self::$cache = $merged;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $cfg = self::load();
        $parts = explode('.', $key);
        $cursor = $cfg;
        foreach ($parts as $p) {
            if (!is_array($cursor) || !array_key_exists($p, $cursor)) {
                return $default;
            }
            $cursor = $cursor[$p];
        }
        return $cursor;
    }
}
