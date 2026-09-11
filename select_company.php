<?php
$currentHost = $_SERVER['HTTP_HOST'] ?? '';
if (!preg_match('/successworks\.in$/i', $currentHost)) {
    ini_set('session.cookie_domain', '');
}
session_start();
require_once 'db.php';

// Security check: Verify user is logged in
if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// NOTE: the ₹1 trial / subscription gate intentionally does NOT run here.
// Users pick a company and a portal (Shop/Company) freely; the gate is
// enforced starting on dashboard.php, once portal_type is known — see
// includes/trial_check.php for the full flow.

$user_id = $_SESSION['user_id'];

// ══════════════════════════════════════════════════════════
// Wherever this file would normally send someone to
// select_portal.php, send them here instead — it decides
// whether they need the new business-type picker (brand-new
// users, zero activations ever) or can go straight to
// select_portal.php exactly like before (existing users).
// ══════════════════════════════════════════════════════════
// ══════════════════════════════════════════════════════════
// Free-access admin accounts always see the business-type
// picker (Manufacturing/Garage/Hotel) on every login, regardless
// of activation history — they never pay the ₹1 charge (see the
// matching bypass in select_business_type.php).
// ══════════════════════════════════════════════════════════
$freeAccessAdmins = ['tailormanya2@gmail.com'];
$isFreeAccessAdmin = isset($_SESSION['email']) && in_array($_SESSION['email'], $freeAccessAdmins, true);

function redirectToNextStep(PDO $pdo, int $user_id, bool $isFreeAccessAdmin = false): void {
    if ($isFreeAccessAdmin) {
        header("Location: select_business_type.php");
        exit();
    }
    if (!isset($_SESSION['portal_type']) || empty($_SESSION['portal_type'])) {
        $subStmt = $pdo->prepare("SELECT portal_type FROM subscriptions WHERE user_id = ? ORDER BY (expires_at > NOW()) DESC, expires_at DESC LIMIT 1");
        $subStmt->execute([$user_id]);
        $portalType = $subStmt->fetchColumn();
        $_SESSION['portal_type'] = ($portalType && in_array($portalType, ['shop', 'company'], true)) ? $portalType : 'company';
    }
    header("Location: dashboard.php");
    exit();
}

// If a company was just selected from this page
if (isset($_GET['select']) && (int)$_GET['select'] > 0) {
    $stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ? AND user_id = ?");
    $stmt->execute([(int)$_GET['select'], $user_id]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($company) {
        $_SESSION['company_id']   = $company['id'];
        $_SESSION['company_name'] = $company['company_name'];
        redirectToNextStep($pdo, $user_id, $isFreeAccessAdmin);
    }
}

// Fetch all companies belonging to this user
$stmt = $pdo->prepare("SELECT * FROM companies WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ══════════════════════════════════════════════════════════
// Brand-new user, zero companies ever created: skip this page
// entirely and go straight to the business-type picker. A
// company gets created automatically once they pick a type and
// pay — see verify_business_activation_payment.php. This page
// is only for choosing among EXISTING companies now.
// ══════════════════════════════════════════════════════════
if (empty($companies) && !$isFreeAccessAdmin) {
    header("Location: select_business_type.php");
    exit();
}

// Each client account is limited to ONE company. If they already have exactly one, 
// skip straight to their dashboard — they should never need to see this picker again.
$isAdmin = isset($_SESSION['email']) && $_SESSION['email'] === 'virutailor@gmail.com';

if (count($companies) === 1 && !$isAdmin) {
    $_SESSION['company_id']   = $companies[0]['id'];
    $_SESSION['company_name'] = $companies[0]['company_name'];
    redirectToNextStep($pdo, $user_id, $isFreeAccessAdmin);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Select Company — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<style>
    body{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:100vh;font-family:-apple-system,'Segoe UI',Roboto,sans-serif;}
    .wrap{max-width:820px;width:100%;padding:20px;}
    .hd{text-align:center;margin-bottom:30px;}
    .hd h1{font-size:1.8rem;font-weight:800;color:#001a40;margin-bottom:6px;}
    .hd p{color:#5a6478;font-size:13.5px;}
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;}
    .co-card{background:#fff;border:2px solid #e3e7ee;border-radius:14px;padding:24px 20px;text-align:center;cursor:pointer;transition:all .2s;text-decoration:none;color:inherit;}
    .co-card:hover{border-color:#001a40;box-shadow:0 10px 24px rgba(0,26,64,.12);transform:translateY(-4px);}
    .co-icon{width:56px;height:56px;background:#eef2fa;color:#001a40;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:24px;margin:0 auto 14px;}
    .co-name{font-weight:700;font-size:14.5px;color:#1a1a2e;margin-bottom:4px;}
    .co-type{font-size:11.5px;color:#8792a2;}
    .add-card{border-style:dashed;color:#001a40;}
    .add-card .co-icon{background:#001a40;color:#fff;}
    .logout-link{text-align:center;margin-top:24px;}
    .logout-link a{color:#8792a2;font-size:12.5px;text-decoration:none;}
</style>
</head>
<body>
<div class="wrap">
    <div class="hd">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?> 👋</h1>
        <p><?php echo empty($companies) ? 'Let\'s add your first company to get started' : 'Select a company to continue, or add a new one'; ?></p>
    </div>

    <div class="grid">
        <?php foreach ($companies as $c): ?>
        <a href="select_company.php?select=<?php echo $c['id']; ?>" class="co-card">
            <div class="co-icon">🏢</div>
            <div class="co-name"><?php echo htmlspecialchars($c['company_name']); ?></div>
            <div class="co-type"><?php echo htmlspecialchars($c['business_type'] ?: 'Business'); ?></div>
        </a>
        <?php endforeach; ?>

        <div class="co-card add-card" onclick="document.getElementById('addCoModal').classList.add('open')">
            <div class="co-icon">+</div>
            <div class="co-name">Add Company</div>
            <div class="co-type">Create a new business</div>
        </div>
    </div>

    <div class="logout-link"><a href="logout.php">← Logout</a></div>
</div>

<!-- ADD COMPANY MODAL -->
<div class="modal-overlay" id="addCoModal" style="display:none;position:fixed;inset:0;background:rgba(20,27,45,.5);align-items:center;justify-content:center;z-index:200;">
    <div style="background:#fff;border-radius:14px;width:480px;max-width:95vw;padding:24px;">
        <h5 style="font-weight:700;margin-bottom:16px;">Add New Company</h5>
        <form action="add_company.php" method="POST">
            <div style="display:flex;flex-direction:column;gap:12px;">
                <div>
                    <label style="font-size:11px;color:#8792a2;font-weight:600;">Company Name *</label>
                    <input type="text" name="company_name" required style="width:100%;border:1px solid #e3e7ee;border-radius:6px;padding:9px 12px;font-size:13px;margin-top:4px;">
                </div>
                <div>
                    <label style="font-size:11px;color:#8792a2;font-weight:600;">Business Type</label>
                    <select name="business_type" style="width:100%;border:1px solid #e3e7ee;border-radius:6px;padding:9px 12px;font-size:13px;margin-top:4px;">
                        <option>Retail Shop</option>
                        <option>Textile / Manufacturing</option>
                        <option>Wholesale / Distributor</option>
                        <option>Services</option>
                        <option>Other</option>
                    </select>
                </div>
                <div style="display:flex;gap:10px;">
                    <div style="flex:1;">
                        <label style="font-size:11px;color:#8792a2;font-weight:600;">GSTIN</label>
                        <input type="text" name="gstin" style="width:100%;border:1px solid #e3e7ee;border-radius:6px;padding:9px 12px;font-size:13px;margin-top:4px;">
                    </div>
                    <div style="flex:1;">
                        <label style="font-size:11px;color:#8792a2;font-weight:600;">Phone Number</label>
                        <input type="text" name="phone_number" style="width:100%;border:1px solid #e3e7ee;border-radius:6px;padding:9px 12px;font-size:13px;margin-top:4px;">
                    </div>
                </div>
                <div>
                    <label style="font-size:11px;color:#8792a2;font-weight:600;">Address</label>
                    <textarea name="address" rows="2" style="width:100%;border:1px solid #e3e7ee;border-radius:6px;padding:9px 12px;font-size:13px;margin-top:4px;"></textarea>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:20px;">
                <button type="button" onclick="document.getElementById('addCoModal').classList.remove('open')" style="background:#f0f2f6;border:none;padding:9px 20px;border-radius:6px;font-size:12.5px;font-weight:600;cursor:pointer;">Cancel</button>
                <button type="submit" style="background:#001a40;color:#fff;border:none;padding:9px 24px;border-radius:6px;font-size:12.5px;font-weight:600;cursor:pointer;">Create Company</button>
            </div>
        </form>
    </div>
</div>
<style>.modal-overlay.open{display:flex !important;}</style>
</body>
</html>