<?php

namespace App\Services;

use App\Models\BusinessActivation;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Session bootstrapping + account provisioning that the legacy app scattered across
 * authenticate.php, process_register.php, activate_business_free.php and select_company.php.
 */
class BusinessSetup
{
    public function __construct(private SubscriptionService $subscriptions) {}

    public function normaliseBusinessType(?string $type): string
    {
        $type = strtolower(trim((string) $type));
        return in_array($type, config('erp.business_types'), true) ? $type : 'manufacturing';
    }

    public function portalFor(string $businessType): string
    {
        return config('erp.portal_for_business.' . $businessType, 'company');
    }

    /**
     * Login: works out business type, heals missing rows, and fills the session
     * (company_id, company_name, portal_type). Port of authenticate.php steps 1-5.
     */
    public function prepareSessionForLogin(User $user): string
    {
        $activated = BusinessActivation::where('user_id', $user->id)->pluck('business_type')->all();

        // withoutGlobalScopes: companies has no company_id, but be explicit — we are pre-tenant here.
        $companies = Company::where('user_id', $user->id)->orderByDesc('created_at')->get();

        if (!empty($activated)) {
            $businessType = strtolower($activated[0]);
        } elseif ($companies->isNotEmpty()
            && in_array(strtolower((string) $companies[0]->business_type), config('erp.business_types'), true)) {
            $businessType = strtolower($companies[0]->business_type);
        } else {
            $businessType = 'manufacturing';
        }

        if (empty($activated)) {
            BusinessActivation::updateOrCreate(
                ['user_id' => $user->id, 'business_type' => $businessType],
                ['activated_at' => now()]
            );
        }

        if ($companies->isEmpty()) {
            $companies = collect([Company::create([
                'user_id'       => $user->id,
                'company_name'  => config("erp.placeholder_company_names.$businessType"),
                'business_type' => $businessType,
            ])]);
        }

        session([
            'company_id'   => (int) $companies[0]->id,
            'company_name' => $companies[0]->company_name,
        ]);

        $portal = $this->subscriptions->portalFromHistory($user->id)
            ?? ($businessType === 'hotel' ? 'shop' : 'company');
        session(['portal_type' => $portal]);

        // Auto-heal: an account with no subscription row at all gets a free trial.
        if (!\App\Models\Subscription::where('user_id', $user->id)->exists()) {
            $this->subscriptions->startTrial($user->id, $portal, config('erp.trial_days.heal'));
        }

        return $businessType;
    }

    /**
     * Registration / free activation: activation row + trial + placeholder company + session.
     * Port of the tail of process_register.php and activate_business_free.php.
     */
    public function provisionNewAccount(User $user, string $businessType): void
    {
        $portal = $this->portalFor($businessType);

        BusinessActivation::updateOrCreate(
            ['user_id' => $user->id, 'business_type' => $businessType],
            ['activated_at' => now()]
        );

        $this->subscriptions->startTrial($user->id, $portal, config('erp.trial_days.register'));

        $company = Company::create([
            'user_id'       => $user->id,
            'company_name'  => config("erp.placeholder_company_names.$businessType"),
            'business_type' => $businessType,
        ]);

        session([
            'portal_type'  => $portal,
            'company_id'   => (int) $company->id,
            'company_name' => $company->company_name,
        ]);
    }

    /**
     * Host-aware landing URL: on a known live sub-domain send the user to the sub-domain of
     * their business type; on localhost / any unknown host stay where we are.
     */
    public function dashboardUrl(Request $request, string $businessType): string
    {
        $domains = array_filter(config('erp.business_domains'));
        $host    = strtolower($request->getHost());

        if (!in_array($host, array_map('strtolower', $domains), true)) {
            return route('dashboard');
        }

        $target = $domains[$businessType] ?? reset($domains);
        return strtolower($target) === $host
            ? route('dashboard')
            : $request->getScheme() . '://' . $target . route('dashboard', [], false);
    }
}
