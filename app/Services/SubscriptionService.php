<?php

namespace App\Services;

use App\Models\AutoPayMandate;
use App\Models\Subscription;
use Illuminate\Support\Carbon;

/**
 * All subscription / trial questions in one place.
 * Ported from includes/trial_check.php, includes/access_check.php and
 * the auto-heal blocks in authenticate.php.
 */
class SubscriptionService
{
    /** Latest non-expired subscription (trial or paid) for a portal. */
    public function activeFor(int $userId, string $portal): ?Subscription
    {
        return Subscription::where('user_id', $userId)
            ->where('portal_type', $portal)
            ->where('expires_at', '>', now())
            ->orderByDesc('expires_at')
            ->first();
    }

    public function hasEverHadTrial(int $userId, string $portal): bool
    {
        return Subscription::where('user_id', $userId)
            ->where('portal_type', $portal)
            ->where('billing_period', 'trial')
            ->exists();
    }

    public function hasActiveMandate(int $userId, string $portal): bool
    {
        return AutoPayMandate::where('user_id', $userId)
            ->where('portal_type', $portal)
            ->where('status', 'active')
            ->exists();
    }

    /** Whole days left (floor, like the legacy code — never rounds a fresh 15-day trial up to 16). */
    public function daysLeft(Subscription $sub): int
    {
        $expires = Carbon::parse($sub->expires_at);
        return max(0, (int) floor(now()->diffInSeconds($expires, false) / 86400));
    }

    public function startTrial(int $userId, string $portal, int $days): Subscription
    {
        return Subscription::create([
            'user_id'        => $userId,
            'portal_type'    => $portal,
            'device_type'    => 'desktop_mobile',
            'billing_period' => 'trial',
            'amount_paid'    => 0,
            'starts_at'      => now(),
            'expires_at'     => now()->addDays($days),
        ]);
    }

    /** Portal to use for a user who already has subscriptions (authenticate.php step 5). */
    public function portalFromHistory(int $userId): ?string
    {
        // Prefer a currently-valid subscription, then the most recently expired one.
        $sub = Subscription::where('user_id', $userId)
            ->where('expires_at', '>', now())
            ->orderByDesc('expires_at')
            ->first()
            ?? Subscription::where('user_id', $userId)
                ->orderByDesc('expires_at')
                ->first();

        return $sub && in_array($sub->portal_type, ['shop', 'company'], true) ? $sub->portal_type : null;
    }
}
