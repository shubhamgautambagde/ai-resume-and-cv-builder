<?php
declare(strict_types=1);

namespace App\Core;

final class Flash
{
    public static function set(string $type, string $message): void
    {
        $_SESSION['flash'][$type] = $message;
    }

    /** @return array<string, string> */
    public static function pullAll(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }

    public static function setOld(array $input): void
    {
        // Drop password-like fields from repopulated old input.
        $dirty = ['password', 'password_confirmation', 'current_password', '_csrf'];
        foreach ($dirty as $key) {
            unset($input[$key]);
        }
        $_SESSION['_old'] = $input;
    }

    public static function pullOld(): array
    {
        $old = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
        return $old;
    }
}
