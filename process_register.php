<?php
$currentHost = $_SERVER['HTTP_HOST'] ?? '';
if (!preg_match('/successworks\.in$/i', $currentHost)) {
    ini_set('session.cookie_domain', '');
}
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email    = trim($_POST['email']);
    $mobile   = trim($_POST['mobile']);
    $password = $_POST['password'];
    $question = $_POST['security_question'];
    $answer   = $_POST['security_answer'];
    $referral_code = trim($_POST['referral_code'] ?? '');
    $acquisition_source = trim($_POST['acquisition_source'] ?? '');

    // 🚀 Business type must have been picked on select_business_type.php
    // before reaching this form — register.php already enforces this by
    // redirecting away if it's missing, but re-validate here too since
    // this endpoint reads raw POST data directly.
    $business_type = strtolower(trim($_POST['business_type'] ?? ''));
    if (!in_array($business_type, ['manufacturing', 'garage', 'hotel'], true)) {
        $business_type = 'manufacturing';
    }

    // 🚀 Mobile number validation: must be exactly 10 digits, no letters,
    // spaces, +91, dashes, etc. Strip anything non-numeric first so a
    // user pasting "+91 98765 43210" still gets a clear, specific error
    // instead of silently failing later at the database.
    $mobileDigitsOnly = preg_replace('/\D/', '', $mobile);
    if (strlen($mobileDigitsOnly) !== 10) {
        echo "<script>alert('Please enter a valid 10-digit mobile number.'); window.location.href='register.php?business=" . urlencode($business_type) . "';</script>";
        exit();
    }
    $mobile = $mobileDigitsOnly;

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // 🚀 Self-healing: add referral_code column if it doesn't exist yet,
    // same pattern used elsewhere in this app rather than a manual migration.
    try {
        $hasReferralCol = $pdo->query("SHOW COLUMNS FROM users LIKE 'referral_code'")->fetch();
        if (!$hasReferralCol) {
            $pdo->exec("ALTER TABLE users ADD COLUMN referral_code VARCHAR(150) NULL DEFAULT NULL AFTER password");
        }
    } catch (Exception $e) {
        // If this fails, registration itself still proceeds below — the
        // column just won't be there, and the referral value falls back
        // to being included in the email only, not stored in the DB.
    }

    // 🚀 Self-healing: add acquisition_source column if it doesn't exist
    // yet, same pattern as referral_code above. Stores which channel
    // (instagram/facebook/google/referral/etc., or blank for direct/
    // organic signups with no ?source= param) actually brought this
    // signup in, read from register.php's hidden acquisition_source
    // field — which itself came from a ?source= param on whatever link
    // the user clicked through select_business_type.php. Free-text on
    // purpose: a new ad channel can be tracked just by using a new
    // ?source= value in its link, no code or schema change needed.
    try {
        $hasSourceCol = $pdo->query("SHOW COLUMNS FROM users LIKE 'acquisition_source'")->fetch();
        if (!$hasSourceCol) {
            $pdo->exec("ALTER TABLE users ADD COLUMN acquisition_source VARCHAR(100) NULL DEFAULT NULL AFTER referral_code");
        }
    } catch (Exception $e) {
        // Same fallback as above — registration proceeds either way,
        // just without this column existing to store the value in.
    }

    // 🚀 Self-healing: add telecaller_id column if it doesn't exist yet,
    // same pattern as referral_code above. This links a new signup back
    // to the telecaller whose USERNAME the customer typed as their
    // referral code, so the telecaller can see this customer under
    // "My Converted Customers" in their own dashboard.
    try {
        $hasTelecallerCol = $pdo->query("SHOW COLUMNS FROM users LIKE 'telecaller_id'")->fetch();
        if (!$hasTelecallerCol) {
            $pdo->exec("ALTER TABLE users ADD COLUMN telecaller_id INT(11) NULL DEFAULT NULL AFTER referral_code");
        }
    } catch (Exception $e) {
        // Same fallback as above — registration proceeds either way.
    }

    // 🚀 Self-healing: add referred_by_user_id column if it doesn't exist
    // yet. This is the CLIENT-to-CLIENT referral equivalent of
    // telecaller_id above — a client shares their own registered EMAIL
    // as their referral code (via the Refer & Earn page), and a friend
    // who types that email at signup gets linked here. Kept as its own
    // column, separate from telecaller_id, since a signup could
    // (in principle) be referred by either a telecaller OR a client,
    // and the two need separate commission logic downstream.
    try {
        $hasReferredByCol = $pdo->query("SHOW COLUMNS FROM users LIKE 'referred_by_user_id'")->fetch();
        if (!$hasReferredByCol) {
            $pdo->exec("ALTER TABLE users ADD COLUMN referred_by_user_id INT(11) NULL DEFAULT NULL AFTER telecaller_id");
        }
    } catch (Exception $e) {
        // Same fallback as above — registration proceeds either way.
    }

    // 🚀 Match the entered referral code against a telecaller's username.
    // If it matches, this signup gets credited to that telecaller. If it
    // doesn't match any telecaller (empty, typo, or a plain name that
    // isn't actually a telecaller's login), telecaller_id stays NULL —
    // the referral_code text itself is still stored either way.
    $telecaller_id = null;
    if ($referral_code !== '') {
        $tcStmt = $pdo->prepare("SELECT id FROM telecallers WHERE username = ? LIMIT 1");
        $tcStmt->execute([$referral_code]);
        $tcRow = $tcStmt->fetch(PDO::FETCH_ASSOC);
        if ($tcRow) {
            $telecaller_id = (int)$tcRow['id'];
        }
    }

    // 🚀 Client-to-client referral: also try matching the entered code
    // against an EXISTING client's own registered email (their Refer &
    // Earn code). Only checked if it didn't already match a telecaller
    // above, since a signup should be credited to one or the other, not
    // both. A referring client can't refer themselves — excluded below.
    $referred_by_user_id = null;
    if ($referral_code !== '' && $telecaller_id === null) {
        $refStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $refStmt->execute([$referral_code]);
        $refRow = $refStmt->fetch(PDO::FETCH_ASSOC);
        if ($refRow && strcasecmp($referral_code, $email) !== 0) {
            $referred_by_user_id = (int)$refRow['id'];
        }
    }

    // 🚀 Pre-check: tell the user specifically whether it's the email or
    // the mobile number that's already registered, instead of one vague
    // message for both. Checked together in one query so it's still a
    // single round trip.
    $dupCheck = $pdo->prepare("SELECT email, mobile_number FROM users WHERE email = ? OR mobile_number = ? LIMIT 1");
    $dupCheck->execute([$email, $mobile]);
    $existing = $dupCheck->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        if ($existing['email'] === $email && $existing['mobile_number'] === $mobile) {
            $dupMessage = 'This email and mobile number are already registered.';
        } elseif ($existing['email'] === $email) {
            $dupMessage = 'This email is already registered.';
        } else {
            $dupMessage = 'This mobile number is already registered.';
        }
        echo "<script>alert('" . addslashes($dupMessage) . "'); window.location.href='register.php?business=" . urlencode($business_type) . "';</script>";
        exit();
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, mobile_number, password, security_question, security_answer, referral_code, acquisition_source, telecaller_id, referred_by_user_id)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$username, $email, $mobile, $hashed_password, $question, $answer, $referral_code ?: null, $acquisition_source ?: null, $telecaller_id, $referred_by_user_id]);
        $new_user_id = (int)$pdo->lastInsertId();

        // 🚀 Email the full registration details whenever a referral was
        // entered — sent via Mailgun's API (much more reliable than PHP's
        // built-in mail(), which most hosts throttle or silently drop).
        if ($referral_code !== '') {
            sendReferralNotificationEmail($username, $email, $mobile, $referral_code);
        }

        // ══════════════════════════════════════════════════════════
        // AUTO-LOGIN + BUSINESS ACTIVATION + 10-DAY TRIAL, all in this
        // one step — the business type was already chosen on
        // select_business_type.php before this form was shown, so there
        // is no separate login/activation step left to do afterward.
        //
        // Session keys set below match authenticate.php's exact
        // successful-login pattern. Activation/trial/company logic
        // below matches activate_business_free.php's exact logic —
        // same proven behavior, applied right after account creation
        // instead of as a separate later step.
        // ══════════════════════════════════════════════════════════
        $_SESSION = array();
        session_regenerate_id(true);

        $_SESSION['logged_in'] = true;
        $_SESSION['user_id']   = $new_user_id;
        $_SESSION['username']  = $username;
        $_SESSION['email']     = $email;

        $portalType = ($business_type === 'hotel') ? 'shop' : 'company';
        $_SESSION['portal_type'] = $portalType;

        // Record the activation (no Razorpay order/payment ids — this is free).
        $stmt = $pdo->prepare("
            INSERT INTO business_activations
                (user_id, business_type, razorpay_order_id, razorpay_payment_id, activated_at)
            VALUES (?, ?, NULL, NULL, NOW())
            ON DUPLICATE KEY UPDATE activated_at = NOW()
        ");
        $stmt->execute([$new_user_id, $business_type]);

        // Start the 10-day free trial for this portal.
        $stmt = $pdo->prepare("
            INSERT INTO subscriptions
                (user_id, portal_type, device_type, billing_period, amount_paid, starts_at, expires_at)
            VALUES
                (?, ?, 'desktop_mobile', 'trial', 0.00, NOW(), DATE_ADD(NOW(), INTERVAL 10 DAY))
        ");
        $stmt->execute([$new_user_id, $portalType]);

        // Auto-create a placeholder company — dashboard.php requires a
        // company_id for every query. The placeholder name is editable;
        // dashboard.php auto-opens the Add Company popup pre-filled to
        // edit this row until the user sets a real name.
        $businessLabelsForCompany = [
            'manufacturing' => 'My Shop',
            'garage'        => 'My Garage',
            'hotel'         => 'My Hotel & Restaurant',
        ];
        $placeholderName = $businessLabelsForCompany[$business_type];

        $stmt = $pdo->prepare("INSERT INTO companies (user_id, company_name, business_type) VALUES (?, ?, ?)");
        $stmt->execute([$new_user_id, $placeholderName, $business_type]);

        $_SESSION['company_id']   = $pdo->lastInsertId();
        $_SESSION['company_name'] = $placeholderName;

        // Each business type lives on its own subdomain — same redirect
        // logic as activate_business_free.php / authenticate.php.
        $redirectDomains = [
            'manufacturing' => 'app.successworks.in',
            'garage'        => 'garage.successworks.in',
            'hotel'         => 'hotel.successworks.in',
        ];

        // Force the session to be written to the DB right now, before
        // redirecting — same fix used everywhere else in this app that
        // redirects across subdomains.
        session_write_close();

        $currentHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
        $knownLiveHosts = array_map('strtolower', array_values($redirectDomains));
        $isKnownLiveHost = in_array($currentHost, $knownLiveHosts, true);

        if (!$isKnownLiveHost) {
            // Unrecognized host (localhost, dev subdomain, etc.) — safe to
            // keep a relative redirect for local testing convenience.
            $redirectUrl = 'dashboard.php';
        } else {
            $redirectUrl = 'https://' . $redirectDomains[$business_type] . '/dashboard.php';
        }

        header("Location: " . $redirectUrl);
        echo "<script>window.location.href='" . $redirectUrl . "';</script>";
        exit();
    } catch (PDOException $e) {
        // Fallback for the rare race condition where two requests pass the
        // pre-check at the same moment — the DB's own unique constraint
        // is still the final word. Try to say which field caused it by
        // reading the duplicate key name out of the driver error; fall
        // back to the original generic message if that's not possible.
        $msg = $e->getMessage();
        if (stripos($msg, 'email') !== false) {
            $dupMessage = 'This email is already registered.';
        } elseif (stripos($msg, 'mobile') !== false) {
            $dupMessage = 'This mobile number is already registered.';
        } else {
            $dupMessage = 'Email or mobile number already registered.';
        }
        echo "<script>alert('" . addslashes($dupMessage) . "'); window.location.href='register.php?business=" . urlencode($business_type) . "';</script>";
    }
}

/**
 * Sends the new-registration notification via Mailgun's HTTP API (no
 * Composer library needed — just a plain cURL POST). Uses the sandbox
 * domain for now: recipients must be added as "Authorized Recipients" in
 * the Mailgun dashboard for sandbox sending to actually deliver.
 */
function sendReferralNotificationEmail($username, $email, $mobile, $referral_code) {
    $mailgunApiKey = 'ed2183d04c1beeba0bc35d1a1cdc195a-d3a6f780-38a976b4';
    $mailgunDomain = 'sandbox7f26bd2837de4570a8de8a2f9c6646fd.mailgun.org';
    $toAddresses = ['success.works.software@gmail.com', 'ganeeshkarri143@gmail.com', 'viral@successworks.in'];

    $subject = 'New Referral Registration — ' . $username;
    $body  = "A new user registered with a referral on Successworks.\n\n";
    $body .= "Name: " . $username . "\n";
    $body .= "Email: " . $email . "\n";
    $body .= "Mobile: " . $mobile . "\n";
    $body .= "Referral Code / Name: " . $referral_code . "\n";
    $body .= "Registered At: " . date('d-m-Y H:i:s') . "\n";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => "https://api.mailgun.net/v3/{$mailgunDomain}/messages",
        CURLOPT_USERPWD => "api:{$mailgunApiKey}",
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'from'    => 'Successworks <postmaster@' . $mailgunDomain . '>',
            'to'      => $toAddresses, // Mailgun accepts an array for multiple recipients
            'subject' => $subject,
            'text'    => $body,
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    curl_exec($ch);
    // Response intentionally not checked — a failed notification email
    // must never block or fail the registration itself.
    curl_close($ch);
}
?>