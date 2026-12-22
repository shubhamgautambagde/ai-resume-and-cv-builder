<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class UserRepository
{
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::query('SELECT * FROM users WHERE email = ?', [mb_strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::query('SELECT u.*, r.name AS role_name, p.`key` AS plan_key
                                   FROM users u
                                   INNER JOIN roles r ON r.id = u.role_id
                                   LEFT JOIN plans p ON p.id = u.plan_id
                                  WHERE u.id = ?', [$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @param array<string, mixed> $data */
    public static function create(array $data): int
    {
        Database::query(
            'INSERT INTO users (email, password_hash, full_name, headline, role_id, plan_id, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, 2, 1, "active", NOW(), NOW())',
            [
                mb_strtolower(trim((string)$data['email'])),
                (string)$data['password_hash'],
                (string)($data['full_name'] ?? ''),
                (string)($data['headline'] ?? ''),
            ]
        );
        return Database::lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public static function updateProfile(int $id, array $data): void
    {
        Database::query(
            'UPDATE users SET full_name = ?, headline = ?, updated_at = NOW() WHERE id = ?',
            [$data['full_name'], $data['headline'], $id]
        );
    }

    public static function updatePassword(int $id, string $hash): void
    {
        Database::query('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?', [$hash, $id]);
    }

    public static function markEmailVerified(int $id): void
    {
        Database::query('UPDATE users SET email_verified_at = NOW() WHERE id = ?', [$id]);
    }

    public static function setPlan(int $id, ?int $planId): void
    {
        Database::query('UPDATE users SET plan_id = ?, updated_at = NOW() WHERE id = ?', [$planId, $id]);
    }

    public static function setStatus(int $id, string $status): void
    {
        Database::query('UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?', [$status, $id]);
    }

    public static function setRole(int $id, int $roleId): void
    {
        Database::query('UPDATE users SET role_id = ?, updated_at = NOW() WHERE id = ?', [$roleId, $id]);
    }

    public static function softDelete(int $id): void
    {
        Database::query('UPDATE users SET status = "deleted", deleted_at = NOW(), updated_at = NOW() WHERE id = ?', [$id]);
    }

    /** @return array<int, array<string, mixed>> */
    public static function list(int $limit = 20, int $offset = 0, ?string $search = null): array
    {
        $sql = 'SELECT u.id, u.email, u.full_name, u.headline, u.status, u.created_at, u.last_login_at,
                       r.name AS role_name, p.`key` AS plan_key
                  FROM users u
                  INNER JOIN roles r ON r.id = u.role_id
                  LEFT JOIN plans p ON p.id = u.plan_id';
        $params = [];
        if ($search !== null && $search !== '') {
            $sql .= ' WHERE u.email LIKE ? OR u.full_name LIKE ?';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY u.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
        return Database::query($sql, $params)->fetchAll();
    }

    public static function count(?string $search = null): int
    {
        if ($search) {
            $stmt = Database::query(
                'SELECT COUNT(*) FROM users WHERE email LIKE ? OR full_name LIKE ?',
                ['%' . $search . '%', '%' . $search . '%']
            );
        } else {
            $stmt = Database::query('SELECT COUNT(*) FROM users');
        }
        return (int)$stmt->fetchColumn();
    }
}
