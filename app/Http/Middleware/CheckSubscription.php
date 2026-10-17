<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Port of includes/trial_check.php (the "strict portal access check").
 *
 *  - premium users bypass everything
 *  - exempt routes are always allowed (so an unpaid user can reach the payment pages)
 *  - otherwise the user needs a non-expired subscription for their portal
 *  - no access: trial already used -> plans page, never trialled -> start-trial page
 *  - "mobile_only" plans are screened once per session via the device-check page
 *
 * Trial info is exposed to views as $trialDaysLeft / $trialExpiresAt / $trialIsPaidPlan
 * (they were $_SESSION['trial_*'] in the legacy sidebar).
 */
class CheckSubscription
{
    public function __construct(private SubscriptionService $subscriptions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        $shared = ['trialDaysLeft' => null, 'trialExpiresAt' => null, 'trialIsPaidPlan' => null];

        if ((int) ($user->is_premium ?? 0) === 1) {
            View::share($shared);
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        $exempt    = in_array($routeName, config('erp.subscription_exempt_routes'), true);

        if (!$exempt) {
            $portal = session('portal_type');
            if (!$portal) {
                return redirect()->route('portal.select');
            }

            $active = $this->subscriptions->activeFor($user->id, $portal);

            if (!$active) {
                if (config('app.env') === 'local' || env('DISABLE_SUBSCRIPTION_CHECK', false)) {
                    $active = $this->subscriptions->startTrial($user->id, $portal, 30);
                } else {
                    return $this->subscriptions->hasEverHadTrial($user->id, $portal)
                        ? redirect()->route('plans')
                        : redirect()->route('trial.start');
                }
            }

            // Renewal banner: trials, and paid plans that will NOT auto-renew.
            if ($active->billing_period === 'trial' || !$this->subscriptions->hasActiveMandate($user->id, $portal)) {
                $shared = [
                    'trialDaysLeft'   => $this->subscriptions->daysLeft($active),
                    'trialExpiresAt'  => $active->expires_at,
                    'trialIsPaidPlan' => $active->billing_period !== 'trial',
                ];
            }

            // Best-effort "mobile only" enforcement.
            if ($active->device_type === 'mobile_only' && session('device_check_passed') !== $portal) {
                return redirect()->route('device.check', ['return' => $request->getRequestUri()]);
            }
        }

        View::share($shared);
        return $next($request);
    }
}
