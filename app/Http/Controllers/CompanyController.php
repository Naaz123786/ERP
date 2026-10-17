<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Subscription;
use App\Services\BusinessSetup;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

/** select_company.php + add_company.php */
class CompanyController extends Controller
{
    private const MAX_FIRMS_PER_ACCOUNT = 5;

    public function __construct(private BusinessSetup $setup, private SubscriptionService $subscriptions) {}

    /** Picker. Skips itself whenever the choice is obvious (legacy behaviour). */
    public function select(Request $request)
    {
        $user = $request->user();
        $isFreeAdmin = in_array($user->email, config('erp.free_access_admins'), true);
        $isMultiAdmin = in_array($user->email, config('erp.multi_company_admins'), true);

        $companies = Company::where('user_id', $user->id)->orderByDesc('created_at')->get();

        if ($companies->isEmpty() && !$isFreeAdmin) {
            return redirect()->route('register.business');
        }

        // One firm per client account: skip the picker entirely.
        if ($companies->count() === 1 && !$isMultiAdmin) {
            return $this->enter($request, $companies->first(), $isFreeAdmin);
        }

        return view('company.select', ['companies' => $companies, 'username' => $user->username]);
    }

    /** GET /company/{id}/enter — ownership is verified (legacy did this in the SQL WHERE). */
    public function choose(Request $request, int $id)
    {
        $company = Company::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();
        $isFreeAdmin = in_array($request->user()->email, config('erp.free_access_admins'), true);

        return $this->enter($request, $company, $isFreeAdmin);
    }

    /** Create or edit a firm (add_company.php). */
    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'company_id'    => ['nullable', 'integer'],
            'company_name'  => ['required', 'string', 'max:190'],
            'business_type' => ['nullable', 'string', 'max:100'],
            'email'         => ['nullable', 'string', 'max:190'],
            'gstin'         => ['nullable', 'string', 'max:20'],
            'phone_number'  => ['nullable', 'string', 'max:30'],
            'address'       => ['nullable', 'string'],
        ], ['company_name.required' => 'Company Name is required.']);

        $fromSettings = $request->input('return_to') === 'settings' 
            || str_contains((string)$request->headers->get('referer'), 'settings');

        // ---- edit ----
        if (!empty($data['company_id'])) {
            $company = Company::where('id', $data['company_id'])->where('user_id', $user->id)->firstOrFail();

            $update = [
                'company_name' => $data['company_name'],
                'email'        => $data['email'] ?? $company->email,
                'gstin'        => $data['gstin'] ?? '',
                'phone_number' => $data['phone_number'] ?? '',
                'address'      => $data['address'] ?? '',
            ];
            // Only touch business_type if the form sent one — the post-activation popup does not,
            // and blanking it would break sub-domain routing on every future login.
            if ($request->has('business_type')) {
                $update['business_type'] = $data['business_type'];
            }
            $company->update($update);

            if ((int) session('company_id') === (int) $company->id) {
                session(['company_name' => $company->company_name]);
            }
            return redirect()->route('settings', ['saved' => 1])->with('success', 'Firm updated successfully!');
        }

        // ---- create ----
        $isAdmin = in_array($user->email, config('erp.multi_company_admins'), true)
                || in_array($user->email, config('erp.free_access_admins'), true);

        if (!$isAdmin) {
            $hasActive = Subscription::where('user_id', $user->id)->where('expires_at', '>', now())->exists();
            $limit = $hasActive ? self::MAX_FIRMS_PER_ACCOUNT : 1;

            if (Company::where('user_id', $user->id)->count() >= $limit) {
                $errMsg = $hasActive
                    ? "You've reached the maximum of " . self::MAX_FIRMS_PER_ACCOUNT . ' firms for your account.'
                    : 'Start your trial or subscribe to a plan to add more than one firm.';
                return $fromSettings 
                    ? redirect()->route('settings')->with('error', $errMsg)
                    : redirect()->route('dashboard')->with('error', $errMsg);
            }
        }

        $company = Company::create([
            'user_id'       => $user->id,
            'company_name'  => $data['company_name'],
            'business_type' => $data['business_type'] ?? '',
            'email'         => $data['email'] ?? '',
            'gstin'         => $data['gstin'] ?? '',
            'phone_number'  => $data['phone_number'] ?? '',
            'address'       => $data['address'] ?? '',
        ]);

        session(['company_id' => (int) $company->id, 'company_name' => $company->company_name]);

        if ($fromSettings) {
            return redirect()->route('settings', ['saved' => 1])->with('success', 'New firm created successfully!');
        }

        return redirect()->route('dashboard');
    }

    private function enter(Request $request, Company $company, bool $isFreeAdmin)
    {
        session(['company_id' => (int) $company->id, 'company_name' => $company->company_name]);

        if ($isFreeAdmin) {
            return redirect()->route('register.business');
        }

        if (!session('portal_type')) {
            session(['portal_type' => $this->subscriptions->portalFromHistory($request->user()->id) ?? 'company']);
        }

        return redirect()->away($this->setup->dashboardUrl($request, $this->setup->normaliseBusinessType($company->business_type)));
    }
}
