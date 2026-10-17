<?php

namespace App\Http\Controllers;

use App\Models\AutoPayMandate;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PricingController extends Controller
{
    public function __construct(private SubscriptionService $subscriptionService) {}

    public function index(Request $request)
    {
        $isLoggedIn = auth()->check();
        $sessionPortalType = session('portal_type', 'company');
        $portalType = 'company';

        $activeSub = null;
        $hasActivePaidPlan = false;
        $isRenewingTrial = false;
        $activePlanExpiryFormatted = null;
        $canUpgradeToPlatinum = false;
        $activePlanDaysLeft = null;

        if ($isLoggedIn) {
            $user = auth()->user();
            $activeSub = Subscription::where('user_id', $user->id)
                ->where('portal_type', $sessionPortalType)
                ->where('expires_at', '>', now())
                ->orderByDesc('expires_at')
                ->first();

            if ($activeSub) {
                $hasActivePaidPlan = trim(strtolower($activeSub->billing_period)) !== 'trial';
                $isRenewingTrial = trim(strtolower($activeSub->billing_period)) === 'trial';
                $activePlanExpiryFormatted = Carbon::parse($activeSub->expires_at)->format('d M Y');
                $canUpgradeToPlatinum = $hasActivePaidPlan
                    && $sessionPortalType === 'company'
                    && trim(strtolower($activeSub->device_type ?? '')) !== 'platinum';
                $activePlanDaysLeft = max(0, (int) ceil(now()->diffInSeconds(Carbon::parse($activeSub->expires_at), false) / 86400));
            }
        }

        $pricingConfig = config('pricing.plans');
        $planPricing = $pricingConfig[$portalType] ?? [];
        $gstRate = config('pricing.gst_rate', 0.18);

        $planLabel = 'Company';
        $planFeatures = [
            'Full billing suite — Sale, Purchase, Estimates & more',
            'Parties, Items & Inventory tracking',
            'Purchase Orders & Purchase Returns',
            'Expenses, Salary & Attendance',
            'Cash & Bank live balance',
            'Full reporting & dashboard insights',
        ];

        return view('subscription.plans', compact(
            'isLoggedIn', 'sessionPortalType', 'portalType',
            'activeSub', 'hasActivePaidPlan', 'isRenewingTrial',
            'activePlanExpiryFormatted', 'canUpgradeToPlatinum', 'activePlanDaysLeft',
            'planPricing', 'gstRate', 'planLabel', 'planFeatures'
        ));
    }

    public function createOrder(Request $request)
    {
        if (!auth()->check()) {
            return response()->json(['error' => 'Not authenticated'], 401);
        }

        $user = auth()->user();
        $portalType = session('portal_type', 'company');
        $deviceType = $request->input('device_type');
        $billingPeriod = $request->input('billing_period');

        if (!in_array($portalType, ['shop', 'company'], true)) {
            return response()->json(['error' => 'No portal selected'], 422);
        }
        if (!in_array($deviceType, ['desktop_mobile', 'mobile_only', 'platinum'], true)) {
            return response()->json(['error' => 'Invalid device type'], 422);
        }
        if (!in_array($billingPeriod, ['monthly', 'yearly', '2 year', '3 year'], true)) {
            return response()->json(['error' => 'Invalid billing period'], 422);
        }

        $plansConfig = config('pricing.plans');
        $planData = $plansConfig[$portalType][$billingPeriod][$deviceType] ?? null;

        if (!$planData) {
            return response()->json(['error' => 'Invalid plan configuration'], 422);
        }

        $keyId = config('erp.razorpay.key_id') ?: env('RAZORPAY_KEY_ID');
        $keySecret = config('erp.razorpay.key_secret') ?: env('RAZORPAY_KEY_SECRET');
        $planId = $planData['plan_id'] ?? null;

        // If Razorpay API credentials are configured, create/verify subscription
        if ($keyId && $keySecret) {
            try {
                $periodMap = [
                    'monthly' => ['period' => 'monthly', 'interval' => 1],
                    'yearly'  => ['period' => 'yearly',  'interval' => 1],
                    '2 year'  => ['period' => 'yearly',  'interval' => 2],
                    '3 year'  => ['period' => 'yearly',  'interval' => 3],
                ];
                $periodInfo = $periodMap[$billingPeriod] ?? ['period' => 'yearly', 'interval' => 1];
                $gstRate = config('pricing.gst_rate', 0.18);
                $basePrice = $planData['price'];
                $totalPrice = round($basePrice * (1 + $gstRate), 2);

                // Create subscription on Razorpay
                $response = Http::withBasicAuth($keyId, $keySecret)
                    ->post('https://api.razorpay.com/v1/subscriptions', [
                        'plan_id' => $planId,
                        'total_count' => $billingPeriod === 'monthly' ? 120 : 10,
                        'quantity' => 1,
                        'customer_notify' => 1,
                        'notes' => [
                            'user_id' => $user->id,
                            'portal_type' => $portalType,
                            'billing_period' => $billingPeriod,
                            'device_type' => $deviceType,
                        ],
                    ]);

                if ($response->successful()) {
                    $subData = $response->json();
                    $subscriptionId = $subData['id'];

                    AutoPayMandate::create([
                        'user_id' => $user->id,
                        'portal_type' => $portalType,
                        'billing_period' => $billingPeriod,
                        'razorpay_plan_id' => $planId,
                        'razorpay_subscription_id' => $subscriptionId,
                        'status' => 'created',
                    ]);

                    return response()->json([
                        'key_id' => $keyId,
                        'subscription_id' => $subscriptionId,
                    ]);
                } else {
                    Log::warning('Razorpay subscription creation error', ['res' => $response->body()]);
                }
            } catch (\Exception $e) {
                Log::error('Razorpay API error', ['msg' => $e->getMessage()]);
            }
        }

        // Mock/Fallback for local or test environments
        $mockSubId = 'sub_' . bin2hex(random_bytes(8));
        AutoPayMandate::create([
            'user_id' => $user->id,
            'portal_type' => $portalType,
            'billing_period' => $billingPeriod,
            'razorpay_plan_id' => $planId ?? 'plan_default',
            'razorpay_subscription_id' => $mockSubId,
            'status' => 'created',
        ]);

        return response()->json([
            'key_id' => $keyId ?: 'rzp_test_placeholder',
            'subscription_id' => $mockSubId,
        ]);
    }

    public function verifyPayment(Request $request)
    {
        if (!auth()->check()) {
            return response()->json(['success' => false, 'error' => 'Not authenticated'], 401);
        }

        $user = auth()->user();
        $portalType = session('portal_type', 'company');
        $subId = $request->input('razorpay_subscription_id');
        $paymentId = $request->input('razorpay_payment_id');
        $signature = $request->input('razorpay_signature');

        if (!$subId || !$paymentId) {
            return response()->json(['success' => false, 'error' => 'Missing payment details'], 422);
        }

        $mandate = AutoPayMandate::where('user_id', $user->id)
            ->where('portal_type', $portalType)
            ->where('razorpay_subscription_id', $subId)
            ->first();

        if (!$mandate) {
            return response()->json(['success' => false, 'error' => 'Subscription mismatch'], 422);
        }

        $keySecret = config('erp.razorpay.key_secret') ?: env('RAZORPAY_KEY_SECRET');
        if ($keySecret && $signature) {
            $expectedSignature = hash_hmac('sha256', $paymentId . '|' . $subId, $keySecret);
            if (!hash_equals($expectedSignature, $signature)) {
                return response()->json(['success' => false, 'error' => 'Payment verification failed'], 422);
            }
        }

        $billingPeriod = $mandate->billing_period;
        $deviceType = 'desktop_mobile';

        $pricingConfig = config('pricing.plans');
        foreach ($pricingConfig[$portalType][$billingPeriod] ?? [] as $dt => $info) {
            if (($info['plan_id'] ?? '') === $mandate->razorpay_plan_id) {
                $deviceType = $dt;
                break;
            }
        }

        $basePrice = $pricingConfig[$portalType][$billingPeriod][$deviceType]['price'] ?? 0;
        $gstRate = config('pricing.gst_rate', 0.18);
        $amountPaid = round($basePrice * (1 + $gstRate), 2);

        $daysToAdd = match ($billingPeriod) {
            'monthly' => 30,
            'yearly'  => 365,
            '2 year'  => 730,
            '3 year'  => 1095,
            default   => 365,
        };

        // Prevent duplicate insertions
        $existing = Subscription::where('razorpay_payment_id', $paymentId)->first();
        if (!$existing) {
            Subscription::create([
                'user_id' => $user->id,
                'portal_type' => $portalType,
                'device_type' => $deviceType,
                'billing_period' => $billingPeriod,
                'amount_paid' => $amountPaid,
                'razorpay_payment_id' => $paymentId,
                'starts_at' => now(),
                'expires_at' => now()->addDays($daysToAdd),
            ]);

            $mandate->update(['status' => 'active']);
        }

        return response()->json(['success' => true]);
    }

    /** refer_and_earn.php — Refer & Earn Rewards */
    public function referAndEarn(Request $request)
    {
        $user = auth()->user();
        $refCode = 'SW-REF-' . str_pad((string)$user->id, 5, '0', STR_PAD_LEFT);
        $shareUrl = url('/register?ref=' . $refCode);

        // Fetch referral stats safely
        $referredCount = \Illuminate\Support\Facades\Schema::hasColumn('users', 'referred_by')
            ? \App\Models\User::where('referred_by', $user->id)->count()
            : 0;
        $conversionsCount = 0;
        $totalEarnedDays = $referredCount * 30;

        return view('subscription.refer-and-earn', compact(
            'user', 'refCode', 'shareUrl', 'referredCount', 'conversionsCount', 'totalEarnedDays'
        ));
    }
}

