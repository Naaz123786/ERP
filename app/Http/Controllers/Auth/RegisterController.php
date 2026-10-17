<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Telecaller;
use App\Models\User;
use App\Services\BusinessSetup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** select_business_type.php (picker) + register.php + process_register.php */
class RegisterController extends Controller
{
    public function selectBusiness(Request $request)
    {
        $ref    = trim((string) $request->query('ref', ''));
        $source = trim((string) $request->query('source', ''));

        // Not logged in + a business already picked: straight to the account form,
        // carrying the referral code and ad-source through (they used to be dropped here).
        $business = $request->query('business');
        if (!$request->user() && in_array($business, config('erp.business_types'), true)) {
            return redirect()->route('register', array_filter([
                'business' => $business, 'ref' => $ref, 'source' => $source,
            ]));
        }

        return view('auth.select-business-type', [
            'types'  => config('erp.business_types'),
            'carry'  => array_filter(['ref' => $ref, 'source' => $source]),
            'loggedIn' => (bool) $request->user(),
        ]);
    }

    public function show(Request $request, BusinessSetup $setup)
    {
        return view('auth.register', [
            'business' => $setup->normaliseBusinessType($request->query('business')),
            'ref'      => trim((string) $request->query('ref', '')),
            'source'   => trim((string) $request->query('source', '')),
        ]);
    }

    public function store(Request $request, BusinessSetup $setup)
    {
        $businessType = $setup->normaliseBusinessType($request->input('business_type'));

        // Mobile: strip everything but digits (so "+91 98765 43210" still works), then require 10.
        $mobile = preg_replace('/\D/', '', (string) $request->input('mobile'));
        if (strlen($mobile) === 12 && str_starts_with($mobile, '91')) {
            $mobile = substr($mobile, 2);
        }
        $request->merge(['mobile' => $mobile]);

        $data = $request->validate([
            'username'          => ['required', 'string', 'max:100'],
            'email'             => ['nullable', 'email', 'max:190'],
            'mobile'            => ['required', 'digits:10'],
            'password'          => ['required', 'string', 'min:6'],
            'security_question' => ['required', 'string', 'max:255'],
            'security_answer'   => ['required', 'string', 'max:255'],
            'referral_code'     => ['nullable', 'string', 'max:150'],
            'acquisition_source'=> ['nullable', 'string', 'max:100'],
        ], [
            'mobile.digits' => 'Please enter a valid 10-digit mobile number.',
        ]);

        // Check if mobile number is already registered
        $existing = User::where('mobile_number', $data['mobile'])->first();
        if ($existing) {
            return back()->withInput($request->except('password'))->withErrors(['mobile' => 'This mobile number is already registered.']);
        }

        $referral = trim((string) ($data['referral_code'] ?? ''));
        $telecallerId = null;
        $referredBy = null;
        if ($referral !== '') {
            $telecallerId = Telecaller::where('username', $referral)->value('id');
            if (!$telecallerId) {
                $ref = User::where('mobile_number', $referral)->orWhere('username', $referral)->first();
                if ($ref) {
                    $referredBy = $ref->id;
                }
            }
        }

        $user = DB::transaction(function () use ($data, $referral, $telecallerId, $referredBy, $businessType, $setup) {
            $user = User::create([
                'username'            => $data['username'],
                'email'               => $data['email'] ?? null,
                'mobile_number'       => $data['mobile'],
                'password'            => Hash::make($data['password']),
                'security_question'   => $data['security_question'],
                // Stored hashed (legacy stored it in plain text). Compared case-insensitively on reset.
                'security_answer'     => Hash::make(mb_strtolower(trim($data['security_answer']))),
                'referral_code'       => $referral ?: null,
                'acquisition_source'  => ($data['acquisition_source'] ?? null) ?: null,
                'telecaller_id'       => $telecallerId,
                'referred_by_user_id' => $referredBy,
            ]);

            // Wipe any stale session, log in, then provision activation + trial + company.
            session()->flush();
            Auth::login($user);
            session()->regenerate();
            session(['logged_in' => true, 'user_id' => $user->id, 'username' => $user->username, 'email' => $user->email ?? '']);
            $setup->provisionNewAccount($user, $businessType);

            return $user;
        });

        if ($referral !== '') {
            $this->notifyReferral($user, $referral);
        }

        return redirect()->away($setup->dashboardUrl($request, $businessType));
    }

    /** Was sendReferralNotificationEmail() (Mailgun). Uses Laravel's mailer; set MAIL_* / MAILGUN in .env. */
    private function notifyReferral(User $user, string $referral): void
    {
        $to = env('ERP_REFERRAL_NOTIFY_EMAIL');
        if (!$to) {
            return;
        }
        try {
            Mail::raw(
                "New signup with referral code: {$referral}\nName: {$user->username}\nEmail: {$user->email}\nMobile: {$user->mobile_number}",
                fn ($m) => $m->to($to)->subject('New referral signup')
            );
        } catch (\Throwable $e) {
            Log::warning('Referral notification failed: ' . $e->getMessage());
        }
    }
}
