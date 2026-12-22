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
use App\Services\Mailer;
use App\Services\PasswordResetService;
use App\Services\PlanService;
use App\Services\RateLimiter;

final class AuthController extends BaseController
{
    public function showLogin(Request $request): Response
    {
        return $this->view('auth/login', ['pageTitle' => 'Sign in', 'layout' => 'auth'], 'auth');
    }

    public function login(Request $request): Response
    {
        $email = (string)$request->input('email', '');
        $password = (string)$request->input('password', '');

        $allowed = RateLimiter::check('login', mb_strtolower(trim($email)) . '|' . $request->ip(), 8, 300);
        if (!$allowed) {
            Flash::set('error', 'Too many sign-in attempts. Please wait a few minutes and try again.');
            return $this->redirect('/login');
        }

        $validator = Validator::make($request->body, [
            'email'    => 'required|email',
            'password' => 'required',
        ]);
        if (!$validator->passes()) {
            Flash::setOld($request->body);
            Flash::set('error', 'Enter your email address and password.');
            return $this->redirect('/login');
        }

        if (!Auth::attempt($email, $password, $request)) {
            AuditService::log('auth.login.failed', 'user', null, ['email' => mb_strtolower(trim($email))]);
            Flash::set('error', 'These credentials do not match our records.');
            return $this->redirect('/login');
        }

        AuditService::log('auth.login', 'user', Auth::id());
        Flash::set('success', 'Welcome back to ' . app_name() . '.');
        return $this->redirect('/dashboard');
    }

    public function showRegister(Request $request): Response
    {
        return $this->view('auth/register', ['pageTitle' => 'Create your account'], 'auth');
    }

    public function register(Request $request): Response
    {
        $validator = Validator::make($request->body, [
            'full_name'            => 'required|min:2|max:120',
            'email'                => 'required|email|max:190',
            'password'             => 'required|strong:10',
            'password_confirmation' => 'required|same:password',
        ]);

        if (!$validator->passes()) {
            Flash::setOld($request->body);
            foreach ($validator->errors() as $error) {
                Flash::set('error', $error);
            }
            return $this->redirect('/register');
        }

        $email = mb_strtolower(trim((string)$request->input('email')));
        if (UserRepository::findByEmail($email)) {
            Flash::setOld($request->body);
            Flash::set('error', 'An account with this email already exists. Try signing in instead.');
            return $this->redirect('/register');
        }

        $passwordHash = password_hash((string)$request->input('password'), PASSWORD_DEFAULT);
        $userId = UserRepository::create([
            'email'        => $email,
            'password_hash' => $passwordHash,
            'full_name'    => (string)$request->input('full_name'),
            'headline'     => (string)$request->input('headline', ''),
        ]);
        UserRepository::markEmailVerified($userId);
        UserRepository::setPlan($userId, 1); // Free plan

        $user = UserRepository::findById($userId);
        Auth::login($user, $request);
        PlanService::recordUsage($userId, 'account.created');
        AuditService::log('auth.register', 'user', $userId);

        // Convert any anonymous wizard draft into the first resume when present.
        $draft = Auth::guestDraft();
        if (!empty(array_filter($draft, static fn($v) => is_array($v) ? count($v) > 0 : $v !== ''))) {
            Flash::set('success', 'Account created. Your draft was saved below — finish it in the wizard.');
        } else {
            Flash::set('success', 'Account created. Let’s build your first resume.');
        }
        return $this->redirect('/wizard');
    }

    public function logout(Request $request): Response
    {
        AuditService::log('auth.logout', 'user', Auth::id());
        Auth::logout($request);
        Flash::set('success', 'You have been signed out.');
        return $this->redirect('/');
    }

    public function showForgot(Request $request): Response
    {
        return $this->view('auth/forgot', ['pageTitle' => 'Reset password'], 'auth');
    }

    public function forgot(Request $request): Response
    {
        $email = (string)$request->input('email', '');
        $allowed = RateLimiter::check('reset', $email . '|' . $request->ip(), 5, 600);
        if (!$allowed) {
            Flash::set('error', 'Too many reset requests. Please try again later.');
            return $this->redirect('/forgot');
        }

        $validator = Validator::make($request->body, ['email' => 'required|email']);
        if (!$validator->passes()) {
            Flash::setOld($request->body);
            Flash::set('error', 'Enter a valid email address.');
            return $this->redirect('/forgot');
        }

        PasswordResetService::issue($email);
        Flash::set('success', 'If that email exists, a reset link has been sent. Check your inbox (and spam folder).');
        return $this->redirect('/login');
    }

    public function showReset(Request $request, array $params): Response
    {
        $token = (string)($params['token'] ?? '');
        $valid = PasswordResetService::findValid($token);
        return $this->view('auth/reset', [
            'pageTitle' => 'Choose a new password',
            'token'     => $token,
            'validToken' => (bool)$valid,
        ], 'auth');
    }

    public function reset(Request $request): Response
    {
        $token = (string)$request->input('token', '');
        $record = PasswordResetService::findValid($token);
        if (!$record) {
            Flash::set('error', 'This reset link is invalid or has expired. Request a new one.');
            return $this->redirect('/forgot');
        }

        $validator = Validator::make($request->body, [
            'password'              => 'required|strong:10',
            'password_confirmation'  => 'required|same:password',
        ]);
        if (!$validator->passes()) {
            foreach ($validator->errors() as $error) {
                Flash::set('error', $error);
            }
            return $this->redirect('/reset/' . $token);
        }

        $hash = password_hash((string)$request->input('password'), PASSWORD_DEFAULT);
        PasswordResetService::consume((int)$record['id'], (int)$record['user_id'], $hash);
        AuditService::log('auth.password.reset', 'user', (int)$record['user_id']);

        Flash::set('success', 'Password updated. Sign in with your new password.');
        return $this->redirect('/login');
    }
}
