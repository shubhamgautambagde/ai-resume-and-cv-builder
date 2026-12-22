<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\ForbiddenException;
use App\Models\ResumeRepository;
use App\Models\UserRepository;

final class ExportService
{
    /** @return array<string, mixed> */
    public static function resume(int $resumeId, int $userId): array
    {
        $resume = ResumeRepository::findOwned($resumeId, $userId);
        if (!$resume) {
            throw new ForbiddenException('Resume not found or not yours.');
        }
        $data = ResumeRepository::assemble($resumeId);
        unset($data['user_id']);
        return [
            'exported_at' => date('c'),
            'format'      => 'application/json',
            'resume'      => $data,
        ];
    }

    /** @return array<string, mixed> */
    public static function account(int $userId): array
    {
        $user = UserRepository::findById($userId);
        if (!$user) {
            throw new ForbiddenException();
        }
        unset($user['password_hash']);

        [$resumes, $total] = ResumeRepository::listFor($userId, [], 500, 0);
        $resumeData = [];
        foreach ($resumes as $row) {
            $resumeData[] = ResumeRepository::assemble((int)$row['id']);
        }

        return [
            'exported_at' => date('c'),
            'user'        => $user,
            'resumes'     => $resumeData,
            'usage'       => PlanService::usageSummary($userId),
        ];
    }
}
