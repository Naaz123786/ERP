<?php
/**
 * platinum_feature_gate.php
 *
 * Shared check for features that should be available:
 *   - to EVERYONE while on the free trial (billing_period = 'trial'),
 *     so the trial genuinely showcases what Platinum offers
 *   - to Platinum subscribers after the trial ends
 *   - but NOT to Mobile Only / Desktop + Mobile subscribers once
 *     their trial is over
 *
 * Used to gate: GST autofill (lookup_gstin.php), e-Invoice generation
 * (generate_einvoice.php), e-Bill generation.
 *
 * Include this file, then call userHasPlatinumFeatureAccess($pdo, $userId).
 * Requires $pdo (PDO connection) — same as every other file in this app.
 */

/**
 * Returns true if the given user should have access to Platinum-tier
 * features right now, based on their most recent active subscription
 * for their CURRENT portal.
 *
 * Mirrors the exact same "most recent active subscription" query
 * pattern already used in trial_check.php, so this stays consistent
 * with how access is determined everywhere else in the app.
 */
function userHasPlatinumFeatureAccess(PDO $pdo, int $userId, ?string $portalType = null): bool {
    // Free-access admin accounts bypass every gate — same accounts
    // listed in select_business_type.php.
    $freeAccessAdmins = ['tailormanya2@gmail.com'];
    if (isset($_SESSION['email']) && in_array($_SESSION['email'], $freeAccessAdmins, true)) {
        return true;
    }

    $portalType = $portalType ?? ($_SESSION['portal_type'] ?? 'shop');

    $stmt = $pdo->prepare("
        SELECT billing_period, device_type
        FROM subscriptions
        WHERE user_id = ? AND portal_type = ? AND expires_at > NOW()
        ORDER BY expires_at DESC
        LIMIT 1
    ");
    $stmt->execute([$userId, $portalType]);
    $activeSub = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$activeSub) {
        // No active subscription at all — trial_check.php's normal
        // redirect-to-payment gate handles this before a request would
        // even reach a feature file, but fail closed here regardless.
        return false;
    }

    // Trial users get full access, matching every other trial feature
    // in this app — the trial is meant to show the real product.
    if (trim(strtolower($activeSub['billing_period'])) === 'trial') {
        return true;
    }

    // Past the trial: only Platinum (device_type = 'platinum') keeps
    // access to these specific features.
    return trim(strtolower($activeSub['device_type'] ?? '')) === 'platinum';
}

/**
 * Wrapper for lookup_gstin.php's response shape: {"success": false,
 * "message": "..."}. Checks access and, if denied, sends that exact
 * shape (which party_new.php's and settings.php's existing JS already
 * knows how to display via the "hint" text) and stops the script
 * before the real GST lookup happens.
 */
function requirePlatinumAccessForGstLookup(PDO $pdo): void {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not logged in.']);
        exit;
    }

    if (!userHasPlatinumFeatureAccess($pdo, (int)$_SESSION['user_id'])) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'plan_locked' => true,
            'message' => 'GST auto-fill is a Platinum plan feature. Upgrade your plan to use it.',
        ]);
        exit;
    }
}

/**
 * Wrapper for generate_einvoice.php's response shape:
 * [["govt_response" => ["Success" => "N", "ErrorDetails" => [["ErrorMessage" => "..."]]]]].
 * Checks access and, if denied, sends that exact shape (which the
 * existing frontend already knows how to read via ErrorDetails[0].ErrorMessage)
 * and stops the script before any real government/NIC API call happens.
 */
function requirePlatinumAccessForEinvoice(PDO $pdo): void {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode([["govt_response" => ["Success" => "N", "ErrorDetails" => [["ErrorMessage" => "Not logged in."]]]]]);
        exit;
    }

    if (!userHasPlatinumFeatureAccess($pdo, (int)$_SESSION['user_id'])) {
        http_response_code(403);
        echo json_encode([[
            "govt_response" => [
                "Success" => "N",
                "plan_locked" => true,
                "ErrorDetails" => [[
                    "ErrorMessage" => "E-Invoice generation is a Platinum plan feature. Upgrade your plan to use it.",
                ]],
            ],
        ]]);
        exit;
    }
}
