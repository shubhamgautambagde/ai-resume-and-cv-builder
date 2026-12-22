<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\AccountController;
use App\Controllers\BillingController;
use App\Controllers\DashboardController;
use App\Controllers\PublicController;
use App\Controllers\ResumeController;
use App\Controllers\ShareController;

/**
 * Route table: [METHOD, path, [Controller, action], options]
 * options: auth=true (must be signed in), guest=true (only guests),
 *          perm='permission.key' (RBAC check), layout overridden in controller.
 * Reads (GET) never mutate state; all state-changing routes require CSRF.
 */
return [
    // ---------- Public site ----------
    ['GET',  '/',                [PublicController::class, 'home'],        ['name' => 'home']],
    ['GET',  '/features',        [PublicController::class, 'features'],  ['name' => 'features']],
    ['GET',  '/pricing',         [PublicController::class, 'pricing'],     ['name' => 'pricing']],
    ['GET',  '/faq',             [PublicController::class, 'faq'],         ['name' => 'faq']],
    ['GET',  '/contact',         [PublicController::class, 'contact'],     ['name' => 'contact']],
    ['POST', '/contact',         [PublicController::class, 'contactSend']],
    ['GET',  '/privacy',         [PublicController::class, 'privacy'],    ['name' => 'privacy']],
    ['GET',  '/terms',            [PublicController::class, 'terms'],      ['name' => 'terms']],
    ['GET',  '/sitemap.xml',      [PublicController::class, 'sitemap']],
    ['GET',  '/robots.txt',       [PublicController::class, 'robots']],

    // ---------- Auth (guest only) ----------
    ['GET',  '/register',  [AuthController::class, 'showRegister'], ['guest' => true, 'name' => 'register']],
    ['POST', '/register',  [AuthController::class, 'register'],      ['guest' => true]],
    ['GET',  '/login',     [AuthController::class, 'showLogin'],    ['guest' => true, 'name' => 'login']],
    ['POST', '/login',     [AuthController::class, 'login'],         ['guest' => true]],
    ['POST', '/logout',    [AuthController::class, 'logout'],        ['auth' => true]],
    ['GET',  '/forgot',    [AuthController::class, 'showForgot'],    ['guest' => true, 'name' => 'forgot']],
    ['POST', '/forgot',    [AuthController::class, 'forgot'],         ['guest' => true]],
    ['GET',  '/reset/{token}', [AuthController::class, 'showReset'], ['guest' => true]],
    ['POST', '/reset',     [AuthController::class, 'reset'],          ['guest' => true]],

    // ---------- App shell (auth) ----------
    ['GET', '/dashboard', [DashboardController::class, 'show'], ['auth' => true, 'name' => 'dashboard']],

    // Resume wizard (guests may experiment; persistence requires an account)
    ['GET',  '/wizard',           [ResumeController::class, 'wizard'],         ['name' => 'wizard']],
    ['GET',  '/wizard/preview',   [ResumeController::class, 'wizardPreview']],
    ['POST', '/api/wizard/draft', [ResumeController::class, 'saveGuestDraft']],

    // Resume collection & item pages
    ['GET',  '/resumes',            [ResumeController::class, 'index'],      ['auth' => true, 'name' => 'resumes']],
    ['GET',  '/resume/{id}',         [ResumeController::class, 'edit'],       ['auth' => true]],
    ['GET',  '/resume/{id}/preview', [ResumeController::class, 'preview'],    ['auth' => true]],
    ['GET',  '/resume/{id}/print',   [ResumeController::class, 'printView'], ['auth' => true]],
    ['GET',  '/resume/{id}/versions',[ResumeController::class, 'versionsPage'], ['auth' => true]],
    ['GET',  '/resume/{id}/cover-letter', [ResumeController::class, 'coverLetterPage'], ['auth' => true]],

    // JSON API: resumes
    ['POST',   '/api/resumes',           [ResumeController::class, 'store'],        ['auth' => true]],
    ['PATCH',  '/api/resumes/{id}',      [ResumeController::class, 'update'],      ['auth' => true]],
    ['DELETE', '/api/resumes/{id}',      [ResumeController::class, 'destroy'],     ['auth' => true]],
    ['GET',    '/api/resumes/{id}/export', [ResumeController::class, 'exportJson'], ['auth' => true]],

    // JSON API: experience / education / skills / sections
    ['POST',   '/api/resumes/{id}/experience',  [ResumeController::class, 'addExperience'],  ['auth' => true]],
    ['PATCH',  '/api/experience/{id}',          [ResumeController::class, 'updateExperience'], ['auth' => true]],
    ['DELETE', '/api/experience/{id}',          [ResumeController::class, 'deleteExperience'], ['auth' => true]],
    ['POST',   '/api/resumes/{id}/education',   [ResumeController::class, 'addEducation'],  ['auth' => true]],
    ['PATCH',  '/api/education/{id}',          [ResumeController::class, 'updateEducation'], ['auth' => true]],
    ['DELETE', '/api/education/{id}',           [ResumeController::class, 'deleteEducation'], ['auth' => true]],
    ['POST',   '/api/resumes/{id}/skills',      [ResumeController::class, 'addSkill'],      ['auth' => true]],
    ['DELETE', '/api/skill/{id}',                [ResumeController::class, 'deleteSkill'],   ['auth' => true]],
    ['POST',   '/api/resumes/{id}/sections',    [ResumeController::class, 'addSection'],     ['auth' => true]],
    ['DELETE', '/api/section/{id}',             [ResumeController::class, 'deleteSection'], ['auth' => true]],

    // JSON API: suggestions, job matching, versions, shares
    ['POST',  '/api/resumes/{id}/suggestions',     [ResumeController::class, 'suggest'],          ['auth' => true]],
    ['POST',  '/api/suggestions/{id}/accept',       [ResumeController::class, 'acceptSuggestion'], ['auth' => true]],
    ['POST',  '/api/suggestions/{id}/reject',       [ResumeController::class, 'rejectSuggestion'], ['auth' => true]],
    ['POST',  '/api/resumes/{id}/targets',          [ResumeController::class, 'matchJob'],        ['auth' => true]],
    ['DELETE','/api/targets/{id}',                  [ResumeController::class, 'deleteTarget'],     ['auth' => true]],
    ['POST',  '/api/resumes/{id}/versions',         [ResumeController::class, 'saveVersion'],      ['auth' => true]],
    ['POST',  '/api/versions/{id}/restore',          [ResumeController::class, 'restoreVersion'],  ['auth' => true]],
    ['POST',  '/api/resumes/{id}/shares',           [ResumeController::class, 'createShare'],     ['auth' => true]],
    ['POST',  '/api/shares/{id}/revoke',             [ResumeController::class, 'revokeShare'],     ['auth' => true]],
    ['POST',  '/api/resumes/{id}/cover-letters',   [ResumeController::class, 'generateCoverLetter'], ['auth' => true]],

    // Public share view (no auth; unguessable token; server-side validation)
    ['GET', '/share/{token}', [ShareController::class, 'show'], ['name' => 'share']],

    // ---------- Account (auth) ----------
    ['GET',  '/account/profile',   [AccountController::class, 'profile'],    ['auth' => true]],
    ['POST', '/account/profile',   [AccountController::class, 'updateProfile'], ['auth' => true]],
    ['GET',  '/account/security',  [AccountController::class, 'security'],   ['auth' => true]],
    ['POST', '/account/password',  [AccountController::class, 'updatePassword'], ['auth' => true]],
    ['GET',  '/account/sessions',  [AccountController::class, 'sessions'],  ['auth' => true]],
    ['POST', '/account/sessions/{id}/revoke', [AccountController::class, 'revokeSession'], ['auth' => true]],
    ['GET',  '/account/export',    [AccountController::class, 'exportAccount'], ['auth' => true]],
    ['GET',  '/account/delete',    [AccountController::class, 'showDelete'], ['auth' => true]],
    ['POST', '/account/delete',   [AccountController::class, 'destroyAccount'], ['auth' => true]],

    // ---------- Billing / plans (auth) ----------
    ['GET',  '/billing',           [BillingController::class, 'plans'],    ['auth' => true, 'name' => 'billing']],
    ['POST', '/billing/checkout',  [BillingController::class, 'checkout'],  ['auth' => true]],

    // ---------- Admin (RBAC) ----------
    ['GET',  '/admin',              [AdminController::class, 'dashboard'], ['auth' => true, 'perm' => 'admin.view']],
    ['GET',  '/admin/users',        [AdminController::class, 'users'],     ['auth' => true, 'perm' => 'admin.users.view']],
    ['POST', '/admin/users/{id}/role',    [AdminController::class, 'setUserRole'],    ['auth' => true, 'perm' => 'admin.users.manage']],
    ['POST', '/admin/users/{id}/status', [AdminController::class, 'setUserStatus'], ['auth' => true, 'perm' => 'admin.users.manage']],
    ['GET',  '/admin/audits',       [AdminController::class, 'audits'],    ['auth' => true, 'perm' => 'admin.audit.view']],
    ['GET',  '/admin/settings',      [AdminController::class, 'settings'], ['auth' => true, 'perm' => 'admin.settings.view']],
    ['POST', '/admin/settings',      [AdminController::class, 'saveSettings'], ['auth' => true, 'perm' => 'admin.settings.manage']],
    ['GET',  '/admin/resumes',      [AdminController::class, 'resumes'],   ['auth' => true, 'perm' => 'admin.view']],
];
