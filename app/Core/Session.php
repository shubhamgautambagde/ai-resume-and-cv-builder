<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    /** @param array<string, mixed> $cfg */
    public static function start(array $cfg): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sec = $cfg;
        session_name((string)($sec['name'] ?? 'PHPSESSID'));
        session_set_cookie_params([
            'lifetime' => (int)($sec['lifetime'] ?? 1800),
            'path'     => '/',
            'domain'   => '',
            'secure'   => (bool)($sec['secure'] ?? false),
            'httponly' => (bool)($sec['httponly'] ?? true),
            'samesite' => (string)($sec['samesite'] ?? 'Lax'),
        ]);
        session_start();

        if (empty($_SESSION['csrf'])) {
            Csrf::generate();
        }

        // Idle expiry.
        $lifetime = (int)($sec['lifetime'] ?? 1800);
        if (!empty($_SESSION['user_id']) && !empty($_SESSION['last_activity'])
            && time() - (int)$_SESSION['last_activity'] > $lifetime) {
            self::destroy();
            Flash::set('warning', 'Your session expired. Please sign in again.');
            return;
        }
        $_SESSION['last_activity'] = time();
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 3600,
            'path'     => $params['path'] ?? '/',
            'domain'   => $params['domain'] ?? '',
            'secure'   => $params['secure'] ?? false,
            'httponly' => $params['httponly'] ?? true,
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
        session_destroy();
    }
}
