<?php
$currentHost = $_SERVER['HTTP_HOST'] ?? '';
if (!preg_match('/successworks\.in$/i', $currentHost)) {
    ini_set('session.cookie_domain', '');
}
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
// NOTE: company_id is intentionally NOT required here anymore. A user
// picking a business type on select_business_type.php now lands here
// BEFORE paying — no company exists yet at this point. One is created
// automatically once the ₹1 payment (after this portal choice) succeeds
// — see verify_business_activation_payment.php.

$user_id = $_SESSION['user_id'];

// Each business type lives on its own subdomain — same mapping used in
// select_business_type.php and verify_business_activation_payment.php.
$redirectDomains = [
    'manufacturing' => 'app.successworks.in',
    'garage'        => 'garage.successworks.in',
    'hotel'         => 'hotel.successworks.in',
];

// Resolve which business type an EXISTING (already-activated) user is
// opening, so we can send them to the right subdomain instead of a
// same-origin relative redirect — a relative Location: header stays on
// whatever host the request came in on (e.g. localhost during testing),
// it does not know to jump to garage.successworks.in / hotel.successworks.in.
//
// This must be based on the company the user is CURRENTLY in
// ($_SESSION['company_id']), not a guess from their full activation
// history — an account with more than one business activated (e.g. a
// free-access admin with Garage + Hotel + Manufacturing all active)
// has no other way to know which one they actually meant.
function resolveBusinessTypeForCurrentUser(PDO $pdo, int $user_id): ?string {
    // Preferred path: the company they're currently sitting in tells us
    // exactly which business this is — no ambiguity possible.
    if (!empty($_SESSION['company_id'])) {
        $stmt = $pdo->prepare("SELECT business_type FROM companies WHERE id = ? AND user_id = ?");
        $stmt->execute([$_SESSION['company_id'], $user_id]);
        $currentBusinessType = $stmt->fetchColumn();
        if ($currentBusinessType) {
            return $currentBusinessType;
        }
    }

    // Fallback (no company_id in session yet, e.g. very first login
    // after activation): fall back to their activation history, but
    // only when it's unambiguous — a single activated business.
    $stmt = $pdo->prepare("SELECT business_type FROM business_activations WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $activated = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (count($activated) === 1) {
        return $activated[0];
    }

    // More than one business activated and no company_id to disambiguate
    // — cannot safely guess which one they meant.
    return null;
}

function redirectToBusinessDashboard(array $redirectDomains, string $businessType): void {
    session_write_close();
    $currentHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
    $knownLiveHosts = array_map('strtolower', array_values($redirectDomains));
    if (in_array($currentHost, $knownLiveHosts, true) && isset($redirectDomains[$businessType])) {
        header("Location: https://" . $redirectDomains[$businessType] . "/dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

// Handle selection
if (isset($_GET['type']) && in_array($_GET['type'], ['shop', 'company'])) {
    $_SESSION['portal_type'] = $_GET['type'];

    // Brand-new user mid-signup (picked a business type, hasn't paid
    // yet): hand off to the single ₹1 charge that covers both the
    // business type and this portal choice together. Stays on the
    // current domain deliberately — the subdomain jump only happens
    // AFTER payment, in verify_business_activation_payment.php.
    if (!empty($_SESSION['pending_business_type'])) {
        header("Location: activate_business_payment.php");
        exit();
    }

    // Existing user opening an already-activated business — no charge,
    // but must land on THAT business's own subdomain, not stay on
    // whatever host this request came in on.
    $businessType = resolveBusinessTypeForCurrentUser($pdo, $user_id);
    if ($businessType !== null) {
        redirectToBusinessDashboard($redirectDomains, $businessType);
    }
    header("Location: dashboard.php");
    exit();
}

// ── Auto-skip: if this user already has exactly one active paid
//    portal subscription, skip the picker and take them straight
//    to it — no need to choose every login once they've committed. ──
$stmt = $pdo->prepare("SELECT DISTINCT portal_type FROM subscriptions WHERE user_id = ? AND expires_at > NOW()");
$stmt->execute([$_SESSION['user_id']]);
$activePortals = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (count($activePortals) === 1) {
    $_SESSION['portal_type'] = $activePortals[0];
    $businessType = resolveBusinessTypeForCurrentUser($pdo, $user_id);
    if ($businessType !== null) {
        redirectToBusinessDashboard($redirectDomains, $businessType);
    }
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Successworks - Select Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="theme.css?v=2" rel="stylesheet">
    <style>
        .role-card {
            background-color: #ffffff;
            border: 2px solid #d1d9e6;
            border-radius: 16px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
        }
        .role-card:hover {
            border-color: #001a40;
            box-shadow: 0 15px 30px rgba(0, 26, 64, 0.2);
            transform: translateY(-10px);
        }
        .icon-dark-blue { color: #002244; transition: transform 0.3s ease; }
        .role-card:hover .icon-dark-blue { transform: scale(1.1); }
        .text-dark-blue { color: #001a40; font-weight: 800; }
    </style>
</head>
<body class="d-flex flex-column justify-content-center align-items-center vh-100">

    <div class="text-center mb-5">
        <h1 style="font-weight:800;color:#001a40;font-size:2rem;"><?php echo htmlspecialchars($_SESSION['company_name'] ?? 'SuccessWorks'); ?></h1>
        <p class="text-muted fw-semibold" style="letter-spacing: 2px; text-transform: uppercase; font-size:12px;">Choose how you want to work</p>
    </div>

    <div class="container">
        <div class="row justify-content-center g-4">
            
            <div class="col-md-5 col-lg-4">
                <a href="select_portal.php?type=shop" class="text-decoration-none">
                    <div class="card role-card text-center p-5 shadow-sm">
                        <i class="fa-solid fa-store fa-4x mb-4 icon-dark-blue"></i>
                        <h4 class="text-dark-blue m-0">Shop User</h4>
                        <p class="text-muted small mt-2 mb-0">Simple billing — Sale, Items, Cash & Bank</p>
                    </div>
                </a>
            </div>

            <div class="col-md-5 col-lg-4">
                <a href="select_portal.php?type=company" class="text-decoration-none">
                    <div class="card role-card text-center p-5 shadow-sm">
                        <i class="fa-solid fa-building fa-4x mb-4 icon-dark-blue"></i>
                        <h4 class="text-dark-blue m-0">Company User</h4>
                        <p class="text-muted small mt-2 mb-0">Full suite — Parties, Purchase, Reports & more</p>
                    </div>
                </a>
            </div>

        </div>
    </div>

</body>
</html>