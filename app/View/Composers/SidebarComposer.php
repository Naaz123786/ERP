<?php

namespace App\View\Composers;

use App\Models\Department;
use App\Models\PageLock;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Request;
use Illuminate\View\View;

/**
 * Supplies everything the top of the legacy includes/sidebar.php computed
 * (plan/trial banner, page locks, departments, "access blocked" state, theme cookie).
 * The sidebar markup itself lives in resources/views/partials/sidebar.blade.php.
 */
class SidebarComposer
{
    public function compose(View $view): void
    {
        $portalType = session('portal_type', 'company');

        // Legacy-equivalent "current page" (e.g. sales-list -> sales_list.php) so the markup's
        // `$currentPage == 'sales_list.php'` active-state checks keep working unchanged.
        $segment     = Request::segment(1) ?: 'dashboard';
        $currentPage = str_replace('-', '_', $segment) . '.php';

        $activePage = $view->getData()['activePage'] ?? '';
        if (in_array($currentPage, ['salesmen_master.php', 'salesmen_tracking.php', 'salesman_live_map.php'], true)) {
            $activePage = 'salesmen';
        }

        // ---- plan / trial countdown (ceil() here, exactly like the legacy sidebar) ----
        $showTrialBanner = $showPlanBanner = false;
        $trialDaysLeft = $planDaysLeft = 0;
        $trialExpiryDate = $planExpiryDate = $planBillingPeriod = '';

        $user = auth()->user();
        if ($user) {
            $sub = Subscription::withoutGlobalScopes()
                ->where('user_id', $user->id)->where('expires_at', '>', now())
                ->orderByDesc('expires_at')->first();

            if (!$sub && (config('app.env') === 'local' || env('DISABLE_SUBSCRIPTION_CHECK', false))) {
                $sub = app(\App\Services\SubscriptionService::class)->startTrial($user->id, $portalType, 30);
            }

            if ($sub) {
                $expires  = \Illuminate\Support\Carbon::parse($sub->expires_at);
                $daysLeft = max(0, (int) ceil(now()->diffInSeconds($expires, false) / 86400));

                if (strtolower(trim($sub->billing_period)) === 'trial') {
                    $showTrialBanner = true;  $trialDaysLeft = $daysLeft; $trialExpiryDate = $expires->format('d M Y');
                } else {
                    $showPlanBanner  = true;  $planDaysLeft  = $daysLeft; $planExpiryDate  = $expires->format('d M Y');
                    $planBillingPeriod = $sub->billing_period;
                }
            }
        }

        // ---- expired & not premium => only Dashboard/Backup/Settings/Plans/Contact/Logout show ----
        $isPremiumUser = $user ? (bool) ($user->is_premium ?? false) : false;
        $sidebarAccessBlocked = $user && !$isPremiumUser && !$showTrialBanner && !$showPlanBanner;

        // ---- page locks (PIN-protected modules) ----
        $lockedKeys = [];
        $sidebarCostingItems = $sidebarDepartments = [];
        if (session()->has('company_id')) {
            try { $lockedKeys = PageLock::pluck('page_key')->flip()->all(); } catch (\Throwable $e) {}

            try {
                $sidebarCostingItems = Department::where('dept_type', 'manufacturing')
                    ->orderBy('department_name')->get(['id', 'department_name as item_name'])->toArray();
                $sidebarDepartments = Department::where(fn ($q) => $q->whereNull('dept_type')->orWhere('dept_type', '!=', 'manufacturing'))
                    ->orderBy('department_name')->get(['id', 'department_name'])->toArray();
            } catch (\Throwable $e) {}
        }
        $isLocked = fn (string $key) => isset($lockedKeys[$key]) && data_get(session('page_unlocked', []), $key) !== true;

        // ---- dark-mode preference (cookie first, then users.theme_preference) ----
        $themePref = Request::cookie('theme_pref');
        if (!in_array($themePref, ['light', 'dark', 'system'], true)) {
            $themePref = in_array($user?->theme_preference, ['light', 'dark', 'system'], true) ? $user->theme_preference : 'system';
            Cookie::queue(Cookie::make('theme_pref', $themePref, 525600, '/', null, false, false));
        }

        $view->with(compact(
            'activePage', 'currentPage', 'portalType', 'showTrialBanner', 'showPlanBanner',
            'trialDaysLeft', 'trialExpiryDate', 'planBillingPeriod', 'planDaysLeft', 'planExpiryDate',
            'sidebarAccessBlocked', 'sidebarCostingItems', 'sidebarDepartments', 'isLocked', 'themePref'
        ))->with([
            'isCompanyPortal'    => $portalType === 'company',
            'showCompanyModules' => true,
        ]);
    }
}
