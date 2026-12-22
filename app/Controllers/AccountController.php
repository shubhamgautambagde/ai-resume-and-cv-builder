<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\UserRepository;
use App\Services\AuditService;
use App\Services\ExportService;
use App\Services\RateLimiter;

final class AccountController extends BaseController
{
    public function profile(Request $request): Response
    {
        return $this->view('app/account-profile', [
            'pageTitle' => 'Profile',
            'user'      => Auth::user(),
        ], 'app');
    }

    public function updateProfile(Request $request): Response
    {
        $validator = Validator::make($request->body, [
            'full_name' => 'required|min:2|max:120',
            'headline'  => 'max:160',
        ]);
        if (!$validator->passes()) {
            foreach ($validator->errors() as $error) {
                Flash::set('error', $error);
            }
            return $this->redirect('/account/profile');
        }
        UserRepository::updateProfile((int)Auth::id(), $validator->validated());
        AuditService::log('account.profile.update', 'user', Auth::id());
        Flash::set('success', 'Profile saved.');
        return $this->redirect('/account/profile');
    }

    public function security(Request $request): Response
    {
        return $this->view('app/account-security', [
            'pageTitle' => 'Security',
            'user'      => Auth::user(),
        ], 'app');
    }

    public function updatePassword(Request $request): Response
    {
        $user = Auth::user();
        $validator = Validator::make($request->body, [
            'current_password'        => 'required',
            'password'                => 'required|strong:10',
            'password_confirmation'    => 'required|same:password',
        ]);
        if (!$validator->passes()) {
            foreach ($validator->errors() as $error) {
                Flash::set('error', $error);
            }
            return $this->redirect('/account/security');
        }
        if (!password_verify((string)$request->input('current_password'), (string)$user['password_hash'])) {
            Flash::set('error', 'Your current password is incorrect.');
            return $this->redirect('/account/security');
        }

        UserRepository::updatePassword((int)$user['id'], password_hash((string)$request->input('password'), PASSWORD_DEFAULT));
        // Revoke all other sessions; keep the current row alive.
        Database::query(
            'UPDATE auth_sessions SET revoked_at = NOW() WHERE user_id = ? AND id <> ?',
            [(int)$user['id'], (int)($_SESSION['auth_session_id'] ?? 0)]
        );
        AuditService::log('account.password.change', 'user', (int)$user['id']);
        Flash::set('success', 'Password updated. Other devices were signed out.');
        return $this->redirect('/account/security');
    }

    public function sessions(Request $request): Response
    {
        $rows = Database::query(
            'SELECT * FROM auth_sessions WHERE user_id = ? ORDER BY last_active_at DESC',
            [(int)Auth::id()]
        )->fetchAll();
        return $this->view('app/account-sessions', [
            'pageTitle' => 'Active sessions',
            'rows'      => $rows,
            'currentId' => (int)($_SESSION['auth_session_id'] ?? 0),
        ], 'app');
    }

    public function revokeSession(Request $request, array $params): Response
    {
        $sessionId = (int)$params['id'];
        if ($sessionId === (int)($_SESSION['auth_session_id'] ?? 0)) {
            Flash::set('error', 'Use "Sign out" to end this current session.');
            return $this->redirect('/account/sessions');
        }
        Database::query(
            'UPDATE auth_sessions SET revoked_at = NOW() WHERE id = ? AND user_id = ?',
            [$sessionId, (int)Auth::id()]
        );
        AuditService::log('account.session.revoke', 'user', Auth::id(), ['session_id' => $sessionId]);
        Flash::set('success', 'Session revoked.');
        return $this->redirect('/account/sessions');
    }

    public function exportAccount(Request $request): Response
    {
        $payload = ExportService::account((int)Auth::id());
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        return new Response($body, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="account-export.json"',
        ]);
    }

    public function showDelete(Request $request): Response
    {
        return $this->view('app/account-delete', ['pageTitle' => 'Delete account'], 'app');
    }

    public function destroyAccount(Request $request): Response
    {
        $user = Auth::user();
        if (!password_verify((string)$request->input('password', ''), (string)$user['password_hash'])) {
            Flash::set('error', 'Enter your current password to confirm account deletion.');
            return $this->redirect('/account/delete');
        }
        RateLimiter::check('account-delete', (string)Auth::id(), 5, 600);

        UserRepository::softDelete((int)$user['id']);
        Database::query('UPDATE auth_sessions SET revoked_at = NOW() WHERE user_id = ?', [(int)$user['id']]);
        AuditService::log('account.delete', 'user', (int)$user['id']);
        Auth::logout($request);
        Flash::set('success', 'Your account was deactivated. Your content is marked for removal per the retention policy.');
        return $this->redirect('/');
    }
}
