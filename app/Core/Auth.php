<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\PlanService;

final class Auth
{
    private static ?array $user = null;

    public static function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function guest(): bool
    {
        return !self::check();
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user ?: null;
        }
        if (self::guest()) {
            return null;
        }
        $stmt = Database::query(
            'SELECT u.*, r.name AS role_name
               FROM users u
               INNER JOIN roles r ON r.id = u.role_id
              WHERE u.id = ? AND u.status = "active"',
            [self::id()]
        );
        $row = $stmt->fetch() ?: null;
        return self::$user = $row;
    }

    public static function attempt(string $email, string $password, Request $request): bool
    {
        $email = mb_strtolower(trim($email));
        $stmt = Database::query('SELECT * FROM users WHERE email = ?', [$email]);
        $row = $stmt->fetch() ?: null;

        if (!$row || !password_verify($password, (string)$row['password_hash'])) {
            return false;
        }
        if ($row['status'] !== 'active') {
            return false;
        }

        self::login($row, $request);
        return true;
    }

    /** @param array<string, mixed> $row */
    public static function login(array $row, Request $request): void
    {
        Session::regenerate();
        self::$user = $row;
        $_SESSION['user_id'] = (int)$row['id'];

        $token = bin2hex(random_bytes(32));
        Database::query(
            'INSERT INTO auth_sessions (user_id, token_hash, ip_hash, user_agent, last_active_at, created_at)
             VALUES (?, ?, ?, ?, NOW(), NOW())',
            [
                (int)$row['id'],
                hash('sha256', $token),
                hash('sha256', $request->ip()),
                substr($request->userAgent(), 0, 255),
            ]
        );
        $_SESSION['auth_session_id'] = Database::lastInsertId();
        Database::query('UPDATE users SET last_login_at = NOW() WHERE id = ?', [(int)$row['id']]);
    }

    public static function logout(Request $request): void
    {
        if (!empty($_SESSION['auth_session_id'])) {
            Database::query(
                'UPDATE auth_sessions SET revoked_at = NOW() WHERE id = ? AND user_id = ?',
                [(int)$_SESSION['auth_session_id'], (int)($_SESSION['user_id'] ?? 0)]
            );
        }
        Session::destroy();
        self::$user = null;
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        if (($user['role_name'] ?? '') === 'admin') {
            return true;
        }
        $stmt = Database::query(
            'SELECT 1
               FROM role_permissions rp
               INNER JOIN permissions p ON p.id = rp.permission_id
              WHERE rp.role_id = ? AND p.key = ?
              LIMIT 1',
            [(int)$user['role_id'], $permission]
        );
        return (bool)$stmt->fetch();
    }

    /** @return array<string, mixed> */
    public static function planLimits(): array
    {
        $user = self::user();
        $planKey = ($user['plan_key'] ?? 'free') ?: 'free';
        return PlanService::limits($planKey);
    }

    /** Guest draft kept in the session so anonymous users can experiment before registering.
     * @return array<string, mixed>
     */
    public static function guestDraft(): array
    {
        return $_SESSION['guest_draft'] ??= [
            'full_name' => '', 'job_title' => '', 'email' => '', 'phone' => '', 'location' => '',
            'summary' => '', 'skills' => [], 'experience' => [], 'education' => [],
        ];
    }

    public static function clearGuestDraft(): void
    {
        unset($_SESSION['guest_draft']);
    }
}
