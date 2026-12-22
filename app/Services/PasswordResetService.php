<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Models\UserRepository;
use App\Services\Mailer;

final class PasswordResetService
{
    public static function issue(string $email): bool
    {
        $user = UserRepository::findByEmail($email);
        if (!$user || $user['status'] !== 'active') {
            return true; // Generic success: do not reveal whether the email exists.
        }

        $ttl = (int)Config::get('security.reset_token_ttl', 3600);
        $token = bin2hex(random_bytes(24));
        $expiresAt = date('Y-m-d H:i:s', time() + $ttl);
        Database::query(
            'INSERT INTO password_reset_tokens (user_id, selector, token_hash, expires_at, created_at)
             VALUES (?, ?, ?, ?, NOW())',
            [
                (int)$user['id'],
                bin2hex(random_bytes(6)),
                hash('sha256', $token),
                $expiresAt,
            ]
        );

        $link = url('/reset/' . $token);
        $minutes = (int)round($ttl / 60);
        $body = "Hello {$user['full_name']},\n\n"
            . "Use the link below to reset your password (valid for {$minutes} minutes):\n"
            . $link . "\n\n"
            . "If you did not request this password reset, simply ignore this message; your password stays unchanged.\n";

        return Mailer::send((string)$user['email'], 'Reset your ' . app_name() . ' password', $body, (string)$user['email']);
    }

    public static function findValid(string $token): ?array
    {
        $stmt = Database::query(
            'SELECT t.*, u.email, u.full_name, u.id AS user_id
               FROM password_reset_tokens t
               INNER JOIN users u ON u.id = t.user_id
              WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > NOW()',
            [hash('sha256', $token)]
        );
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function consume(int $tokenId, int $userId, string $newPasswordHash): void
    {
        Database::beginTransaction();
        try {
            Database::query('UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ? AND used_at IS NULL', [$tokenId]);
            UserRepository::updatePassword($userId, $newPasswordHash);
            Database::query('UPDATE auth_sessions SET revoked_at = NOW() WHERE user_id = ?', [$userId]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }
}
