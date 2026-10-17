<?php

namespace App\Http\Controllers;

use App\Models\BusinessActivation;
use App\Models\Company;
use App\Models\Subscription;
use App\Services\BusinessSetup;
use Illuminate\Http\Request;

/** select_portal.php — Shop vs Company portal picker. */
class PortalController extends Controller
{
    public function __construct(private BusinessSetup $setup) {}

    public function select(Request $request)
    {
        $type = $request->query('type');

        if (in_array($type, ['shop', 'company'], true)) {
            session(['portal_type' => $type]);
            return $this->landing($request);
        }

        // Exactly one active portal subscription: no need to ask.
        $active = Subscription::where('user_id', $request->user()->id)
            ->where('expires_at', '>', now())
            ->distinct()->pluck('portal_type');

        if ($active->count() === 1) {
            session(['portal_type' => $active->first()]);
            return $this->landing($request);
        }

        return view('portal.select');
    }

    /** Land on the dashboard of the business the user is currently in. */
    private function landing(Request $request)
    {
        $businessType = $this->resolveBusinessType($request);
        return redirect()->away($businessType
            ? $this->setup->dashboardUrl($request, $businessType)
            : route('dashboard'));
    }

    /**
     * Based on the CURRENT company (not on activation history) — an account with several
     * businesses activated has no other way to know which one was meant.
     */
    private function resolveBusinessType(Request $request): ?string
    {
        $userId = $request->user()->id;

        if ($companyId = session('company_id')) {
            $type = Company::where('id', $companyId)->where('user_id', $userId)->value('business_type');
            if ($type) {
                return strtolower($type);
            }
        }

        $activated = BusinessActivation::where('user_id', $userId)->pluck('business_type');
        return $activated->count() === 1 ? strtolower($activated->first()) : null;
    }
}
