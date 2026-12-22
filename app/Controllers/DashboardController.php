<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\ResumeRepository;
use App\Services\PlanService;
use App\Models\ShareRepository;

final class DashboardController extends BaseController
{
    public function show(Request $request): Response
    {
        $userId = (int)Auth::id();

        $stats = [
            'total'     => ResumeRepository::countByUser($userId),
            'draft'    => ResumeRepository::countByUser($userId, 'draft'),
            'completed' => ResumeRepository::countByUser($userId, 'completed'),
            'archived' => ResumeRepository::countByUser($userId, 'archived'),
            'suggestions_pending' => (int)Database::query(
                "SELECT COUNT(*) FROM suggestions WHERE user_id = ? AND status = 'pending'",
                [$userId]
            )->fetchColumn(),
            'active_shares' => ShareRepository::countActiveForUser($userId),
        ];

        [$recent] = ResumeRepository::listFor($userId, ['status' => ''], 5, 0);

        return $this->view('app/dashboard', [
            'pageTitle' => 'Dashboard',
            'stats'     => $stats,
            'recent'    => $recent,
            'usage'     => PlanService::usageSummary($userId),
            'limits'    => PlanService::currentLimits(),
            'user'      => Auth::user(),
        ], 'app');
    }
}
