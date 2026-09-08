<?php
define('GST_RATE', 0.18);

function getGSTRate(): float {
    return GST_RATE;
}
// ══════════════════════════════════════════════════════════
// PRICING CONFIG — single source of truth for all plan prices.
// Amounts are in ₹ (rupees). create_subscription_order.php always
// looks up the price HERE server-side — it never trusts a price
// sent from the browser, so this is the only file to edit if
// prices ever change.
//
// AUTO-PAY (Razorpay Subscriptions) NOTE:
// Razorpay's recurring engine only understands period = daily / weekly /
// monthly / yearly, with an "interval" multiplier on top (e.g. period=yearly,
// interval=2 means "charge once every 2 years"). There is no native
// "every 2 years" period, so the '2 year' / '3 year' plans below are built
// as yearly-period subscriptions with interval=2 / interval=3.
//
// FIXED 25 Jul 2026 — plan_id values below were replaced with IDs
// confirmed present in the LIVE Razorpay dashboard (Subscriptions > Plans),
// because the previous IDs pointed to an earlier duplicate batch that no
// longer resolves (cause of "The ID provided is invalid or could not be
// found" on the Get Shop Plan button). setup_razorpay_plans.php and
// setup_live_plans.php were BOTH run more than once, and each run creates
// a brand-new set of 16 Plans (Razorpay Plans can't be edited/reused) —
// that's why duplicates piled up. DO NOT run either setup script again
// unless you also update the plan_id values below afterward.
//
// IMPORTANT: verify every ID below against Subscriptions > Plans in the
// live dashboard before trusting this file — these were read off shared
// screenshots, not queried live from the Razorpay API. If dashboard has
// an even newer batch not shown here, use those IDs instead.
// ══════════════════════════════════════════════════════════

function getSubscriptionPricing(): array
{
    return [
        'shop' => [
            'monthly' => [
                'desktop_mobile' => ['price' => 149, 'plan_id' => 'plan_TLzaLhDnTlYwiF'],
                'mobile_only' => ['price' => 99, 'plan_id' => 'plan_TLzaMIWD9wvChn'],
            ],
            'yearly' => [
                'desktop_mobile' => ['price' => 1699, 'plan_id' => 'plan_TLzaMtIOdSMCHU'],
                'mobile_only' => ['price' => 1099, 'plan_id' => 'plan_TLzaNROtxTHU48'],
            ],
            '2 year' => [
                'desktop_mobile' => ['price' => 3299, 'plan_id' => 'plan_TLzaO1owwqpnXX'],
                'mobile_only' => ['price' => 1999, 'plan_id' => 'plan_TLzaOegL3XY2Pf'],
            ],
            '3 year' => [
                'desktop_mobile' => ['price' => 4999, 'plan_id' => 'plan_TLzaPCiIRC87zG'],
                'mobile_only' => ['price' => 2999, 'plan_id' => 'plan_TLzaPow3byYuzl'],
            ],
        ],
        'company' => [
            'monthly' => [
                'desktop_mobile' => ['price' => 275, 'plan_id' => 'plan_TLzaQN1F1S15dU'],
                // 🚀 FIX: was 1499 — that's the YEARLY price (see below),
                // mistakenly duplicated here under 'monthly'. Confirmed
                // real monthly price is ₹124.92/mo (₹1499/year ÷ 12),
                // rounded to whole rupees like every other price in this
                // file, since Razorpay Plans need a whole-rupee amount.
                'mobile_only' => ['price' => 125, 'plan_id' => 'plan_TLzaQxGKjWI0G5'],
                'platinum' => ['price' => 499, 'plan_id' => 'plan_TMncu78RsvHLWN'],
            ],
            'yearly' => [
                'desktop_mobile' => ['price' => 2999, 'original_price' => 5999, 'plan_id' => 'plan_TLzaRVi7qMydzn'],
                'mobile_only' => ['price' => 1499, 'original_price' => 3499, 'plan_id' => 'plan_TP8ITwt1dh2WXc'],
                'platinum' => ['price' => 5382, 'original_price' => 10999, 'plan_id' => 'plan_TMndKyjmOIwiER'],
            ],
            '2 year' => [
                'desktop_mobile' => ['price' => 5399, 'original_price' => 11998, 'plan_id' => 'plan_TLzaShrEMCPT2H'],
                'mobile_only' => ['price' => 2699, 'original_price' => 6998, 'plan_id' => 'plan_TTHuVIxols2i9l'],
                'platinum' => ['price' => 9985, 'original_price' => 21998, 'plan_id' => 'plan_TMndn4IST1CD6a'],
            ],
            '3 year' => [
                'desktop_mobile' => ['price' => 6999, 'original_price' => 17997, 'plan_id' => 'plan_TLzaTussjnpuVh'],
                'mobile_only' => ['price' => 3499, 'original_price' => 10497, 'plan_id' => 'plan_TLzaXnR8eodPTi'],
                'platinum' => ['price' => 12999, 'original_price' => 32997, 'plan_id' => 'plan_TMneCma13mmwRj'],
            ],
        ],
    ];
}

/**
 * Maps a billing_period string to the Razorpay (period, interval) pair
 * needed when creating a Plan / Subscription.
 */
function getRazorpayPeriodInterval(string $billingPeriod): ?array
{
    return [
        'monthly' => ['period' => 'monthly', 'interval' => 1],
        'yearly'  => ['period' => 'yearly',  'interval' => 1],
        '2 year'  => ['period' => 'yearly',  'interval' => 2],
        '3 year'  => ['period' => 'yearly',  'interval' => 3],
    ][$billingPeriod] ?? null;
}

/**
 * Returns the base price in ₹ for a given combination, or null if invalid.
 */
function getPlanPrice(string $portalType, string $billingPeriod, string $deviceType): float|int|null
{
    $pricing = getSubscriptionPricing();
    return $pricing[$portalType][$billingPeriod][$deviceType]['price'] ?? null;
}

/**
 * Returns the price breakdown in ₹ (base, gst, total), or null if invalid.
 */
function getPlanPriceWithGST(string $portalType, string $billingPeriod, string $deviceType): ?array
{
    $base = getPlanPrice($portalType, $billingPeriod, $deviceType);
    if ($base === null) return null;
    $gst = round($base * GST_RATE, 2);
    $total = round($base + $gst, 2);
    return [
        'base' => $base,
        'gst' => $gst,
        'total' => $total
    ];
}

/**
 * Returns the Razorpay plan_id for a given combination, or null if that
 * plan hasn't been created yet.
 */
function getRazorpayPlanId(string $portalType, string $billingPeriod, string $deviceType): ?string
{
    $pricing = getSubscriptionPricing();
    return $pricing[$portalType][$billingPeriod][$deviceType]['plan_id'] ?? null;
}
?>