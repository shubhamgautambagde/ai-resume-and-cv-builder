<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\ForbiddenException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\AuditRepository;
use App\Models\PlanRepository;
use App\Models\UserRepository;
use App\Services\AuditService;
use App\Services\SettingService;

final class AdminController extends BaseController
{
    public function dashboard(Request $request): Response
    {
        $counts = [
            'users'     => (int)Database::query("SELECT COUNT(*) FROM users WHERE status <> 'deleted'")->fetchColumn(),
            'resumes'  => (int)Database::query('SELECT COUNT(*) FROM resumes')->fetchColumn(),
            'suggestions_pending' => (int)Database::query("SELECT COUNT(*) FROM suggestions WHERE status = 'pending'")->fetchColumn(),
            'shares_active' => (int)Database::query('SELECT COUNT(*) FROM share_tokens WHERE revoked_at IS NULL AND (expires_at IS NULL OR expires_at > NOW())')->fetchColumn(),
            'audits'   => AuditRepository::count(),
        ];
        $recentAudits = AuditRepository::list(10, 0);
        $recentUsers = UserRepository::list(5, 0);

        return $this->view('admin/dashboard', [
            'pageTitle' => 'Admin overview',
            'counts'    => $counts,
            'audits'    => $recentAudits,
            'users'     => $recentUsers,
        ], 'admin');
    }

    public function users(Request $request): Response
    {
        $page = max(1, (int)$request->query('page', 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        $search = trim((string)$request->query('q', ''));
        $rows = UserRepository::list($perPage, $offset, $search);
        $total = UserRepository::count($search);

        return $this->view('admin/users', [
            'pageTitle' => 'User accounts',
            'rows'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'perPage'   => $perPage,
            'q'         => $search,
        ], 'admin');
    }

    public function setUserRole(Request $request, array $params): Response
    {
        $targetId = (int)$params['id'];
        if ($targetId === (int)Auth::id()) {
            Flash::set('error', 'You cannot change your own administrator role.');
            return $this->redirect('/admin/users');
        }
        $roleKey = (string)$request->input('role', 'user');
        $roleId = (int)Database::query('SELECT id FROM roles WHERE name = ?', [$roleKey])->fetchColumn();
        if (!$roleId || !in_array($roleKey, ['admin', 'user'], true)) {
            throw new ForbiddenException('Unknown role.');
        }
        UserRepository::setRole($targetId, $roleId);
        AuditService::log('admin.user.role', 'user', $targetId, ['role' => $roleKey]);
        Flash::set('success', 'Role updated.');
        return $this->redirect('/admin/users');
    }

    public function setUserStatus(Request $request, array $params): Response
    {
        $targetId = (int)$params['id'];
        if ($targetId === (int)Auth::id()) {
            Flash::set('error', 'You cannot suspend your own account.');
            return $this->redirect('/admin/users');
        }
        $status = (string)$request->input('status', 'active');
        if (!in_array($status, ['active', 'suspended'], true)) {
            throw new ForbiddenException('Unknown status.');
        }
        UserRepository::setStatus($targetId, $status);
        AuditService::log('admin.user.status', 'user', $targetId, ['status' => $status]);
        Flash::set('success', 'Account status updated.');
        return $this->redirect('/admin/users');
    }

    public function audits(Request $request): Response
    {
        $page = max(1, (int)$request->query('page', 1));
        $perPage = 30;
        $rows = AuditRepository::list($perPage, ($page - 1) * $perPage);
        return $this->view('admin/audits', [
            'pageTitle' => 'Audit log',
            'rows'      => $rows,
            'page'      => $page,
        ], 'admin');
    }

    public function settings(Request $request): Response
    {
        return $this->view('admin/settings', [
            'pageTitle' => 'Administration settings',
            'plans'     => PlanRepository::all(),
            'settings'  => [
                'app.name'        => SettingService::get('app.name', 'ResumeForge'),
                'app.brand_color' => SettingService::get('app.brand_color', '#1d4ed8'),
                'ai.provider'     => SettingService::get('ai.provider', 'local'),
                'billing.gateway' => SettingService::get('billing.gateway', 'none'),
                'maintenance.enabled' => SettingService::get('maintenance.enabled', 0),
            ],
        ], 'admin');
    }

    public function saveSettings(Request $request): Response
    {
        $validator = Validator::make($request->body, [
            'app_name'      => 'required|max:80',
            'brand_color'  => 'max:16',
            'ai_provider'  => 'in:local,openai_compatible',
            'maintenance'  => 'boolean',
        ]);
        if (!$validator->passes()) {
            foreach ($validator->errors() as $error) {
                Flash::set('error', $error);
            }
            return $this->redirect('/admin/settings');
        }

        SettingService::set('app.name', (string)$request->input('app_name'));
        SettingService::set('app.brand_color', (string)$request->input('brand_color', '#1d4ed8'));
        SettingService::set('ai.provider', (string)$request->input('ai_provider', 'local'));
        SettingService::set('maintenance.enabled', $request->input('maintenance') ? 1 : 0);
        // Secrets (AI key, SMTP password) are intentionally read-only here:
        // they belong in config/config.php / environment variables, never the DB-editable UI.
        AuditService::log('admin.settings.update', 'setting', null);
        Flash::set('success', 'Settings saved. Provider keys must be set in config/config.php (see README).');
        return $this->redirect('/admin/settings');
    }

    public function resumes(Request $request): Response
    {
        $page = max(1, (int)$request->query('page', 1));
        $perPage = 25;
        $offset = ($page - 1) * $perPage;
        $rows = Database::query(
            'SELECT r.id, r.title, r.status, r.layout_key, r.created_at, r.updated_at,
                    u.email, u.full_name
               FROM resumes r
               INNER JOIN users u ON u.id = r.user_id
              ORDER BY r.updated_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
        )->fetchAll();
        $total = (int)Database::query('SELECT COUNT(*) FROM resumes')->fetchColumn();

        return $this->view('admin/resumes', [
            'pageTitle' => 'Resume overview (metadata only)',
            'rows'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'perPage'   => $perPage,
        ], 'admin');
    }
}
