<?php
declare(strict_types=1);

use App\Core\Flash;
use App\Services\SettingService;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        $base = rtrim((string)\App\Core\Config::get('app.base_url', ''), '/');
        $path = '/' . ltrim($path, '/');
        return $base . $path;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url('/assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(\App\Core\Csrf::token()) . '">';
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        static $old = null;
        if ($old === null) {
            $old = Flash::pullOld();
        }
        return $old[$key] ?? $default;
    }
}

if (!function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return SettingService::get($key, $default);
    }
}

if (!function_exists('app_name')) {
    function app_name(): string
    {
        return (string)setting('app.name', \App\Core\Config::get('app.name', 'ResumeForge'));
    }
}

if (!function_exists('flash_messages')) {
    /** @return array<string, string> */
    function flash_messages(): array
    {
        return Flash::pullAll();
    }
}

if (!function_exists('format_money')) {
    function format_money(string $amount, ?string $currency = null): string
    {
        $currency ??= (string)\App\Core\Config::get('app.currency', 'INR');
        $symbol = match ($currency) {
            'EUR' => '€',
            'GBP' => '£',
            'INR' => '₹',
            default => '$',
        };
        return $symbol . number_format((float)$amount, 2);
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $iso, string $format = 'M Y'): string
    {
        if (!$iso) {
            return '';
        }
        $ts = strtotime($iso);
        return $ts ? date($format, $ts) : '';
    }
}

if (!function_exists('truncate_text')) {
    function truncate_text(string $text, int $length = 160): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        return mb_substr($text, 0, $length - 1) . '…';
    }
}
