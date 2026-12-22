<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Core\SecurityHeaders;
use App\Models\ResumeRepository;
use App\Services\ShareService;

final class ShareController extends BaseController
{
    public function show(Request $request, array $params): Response
    {
        $token = (string)($params['token'] ?? '');
        $row = ShareService::lookup($token);
        if (!$row) {
            throw new NotFoundException('This shared resume is unavailable (it may have been revoked, expired, or made private).');
        }

        $resume = ResumeRepository::assemble((int)$row['resume_id']);
        if (!$resume || ($resume['status'] ?? '') === 'archived') {
            throw new NotFoundException('This shared resume is unavailable.');
        }

        ShareService::recordView((int)$row['id']);
        SecurityHeaders::noindex();

        return $this->view('share/view', [
            'pageTitle' => $resume['title'],
            'resume'    => $resume,
            'share'     => $row,
        ], 'share');
    }
}
