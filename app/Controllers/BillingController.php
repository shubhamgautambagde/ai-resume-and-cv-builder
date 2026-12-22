<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Models\PlanRepository;
use App\Services\AuditService;
use App\Services\PlanService;
use App\Services\SettingService;

final class BillingController extends BaseController
{
    public function plans(Request $request): Response
    {
        $user = Auth::user();
        $plans = PlanRepository::all();
        $currentPlanKey = $user['plan_key'] ?? 'free';
        $sub = Database::query(
            'SELECT s.*, p.`key` AS plan_key FROM subscriptions s
               LEFT JOIN plans p ON p.id = s.plan_id
              WHERE s.user_id = ? ORDER BY s.id DESC LIMIT 1',
            [(int)$user['id']]
        )->fetch() ?: null;

        return $this->view('app/billing', [
            'pageTitle' => 'Plans & billing',
            'plans'     => $plans,
            'currentPlanKey' => $currentPlanKey,
            'limits'    => PlanService::currentLimits(),
            'usage'     => PlanService::usageSummary((int)$user['id']),
            'sub'       => $sub,
            'gateway'   => (string)SettingService::get('billing.gateway', 'none'),
        ], 'app');
    }

    /**
     * Checkout entry point. No gateway is configured by default, so this
     * endpoint must never pretend a payment succeeded. With an authorized
     * gateway configured, this method would redirect to hosted checkout and
     * activate the plan only after a verified webhook (see README billing note).
     */
    public function checkout(Request $request): Response
    {
        $planKey = (string)$request->input('plan', 'pro');
        if (!in_array($planKey, ['free', 'pro'], true)) {
            Flash::set('error', 'Unknown plan selected.');
            return $this->redirect('/billing');
        }

        $gateway = (string)SettingService::get('billing.gateway', 'none');
        if ($gateway === 'none' || $gateway === '') {
            Flash::set('error', 'Online checkout is not configured on this instance. No payment was processed; prices and activation are managed by the administrator.');
            AuditService::log('billing.checkout.unavailable', 'user', Auth::id(), ['plan' => $planKey]);
            return $this->redirect('/billing');
        }

        // Gateway integration point: create a hosted checkout session server-side,
        // store subscription row with status=pending, verify provider webhook before
        // marking succeeded. Deliberately not implemented for the default local build.
        Flash::set('warning', 'Payment gateway is pending configuration; no transaction was created.');
        return $this->redirect('/billing');
    }
}
