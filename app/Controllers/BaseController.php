<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

abstract class BaseController
{
    /**
     * @param array<string, mixed> $data
     */
    protected function view(string $template, array $data = [], ?string $layout = null): Response
    {
        return View::make($template, $data, $layout);
    }

    /** @param array<mixed> $data */
    protected function json(array $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function redirect(string $path): Response
    {
        return Response::redirect(url($path));
    }

    protected function currentUser(): ?array
    {
        return Auth::user();
    }

    protected function db(): \PDO
    {
        return Database::pdo();
    }

    /** Enforce ownership of a resume row and return it; otherwise throw 403/404.
     * @return array<string, mixed>
     */
    protected function ownedResume(int $resumeId, ?int $userId = null): array
    {
        $userId ??= Auth::id();
        if ($userId === null) {
            throw new \App\Core\ForbiddenException();
        }
        $stmt = Database::query('SELECT * FROM resumes WHERE id = ? AND user_id = ?', [$resumeId, $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new \App\Core\NotFoundException('Resume not found or not yours.');
        }
        return $row;
    }
}
