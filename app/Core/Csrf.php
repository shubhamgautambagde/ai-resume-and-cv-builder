<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            self::generate();
        }
        return (string)$_SESSION['csrf'];
    }

    public static function generate(): string
    {
        return $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    public static function check(?string $token): bool
    {
        return is_string($token) && $token !== '' && isset($_SESSION['csrf'])
            && hash_equals((string)$_SESSION['csrf'], $token);
    }

    public static function verify(Request $request): void
    {
        if (in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }
        $token = $request->headers['X-CSRF-TOKEN'] ?? $request->input('_csrf');
        if (!is_string($token) || !self::check($token)) {
            throw new CsrfException();
        }
    }
}
