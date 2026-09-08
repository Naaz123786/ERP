<?php
session_start();
require_once 'db.php';
require_once 'pricing_config.php';

// Publicly viewable page: pricing itself (cards, feature table) is the same
// for everyone and doesn't need a login. Only the "your current plan"
// personalization below needs a real logged-in user, so that part — and the
// sidebar — are skipped entirely when logged out. Nothing in this block
// changes for users who ARE logged in.
$isLoggedIn = isset($_SESSION['logged_in']) && isset($_SESSION['user_id']);

// The Shop/Company portal split has been removed from this page — it now
// always shows the full Company view (all 3 plans, incl. Platinum) for
// every visitor. $sessionPortalType keeps the visitor's REAL portal type
// (used only to look up their actual existing subscription below, so a
// Shop-portal user's current-plan banner still finds their real row).
// $portalType is what the rest of the page displays, and is always 'company'.
$sessionPortalType = $_SESSION['portal_type'] ?? 'company';
$portalType = 'company';

$activeSub = null;
$hasActivePaidPlan = false;
$isRenewingTrial = false;
$activePlanExpiryFormatted = null;
$canUpgradeToPlatinum = false;
$activePlanDaysLeft = null;

if ($isLoggedIn) {
    $user_id = $_SESSION['user_id'];

    // If already has an active PAID subscription for this portal type, show
    // their current plan details instead of silently redirecting away —
    // they may want to see their expiry date, or renew/upgrade early.
    // Trial users are also NOT redirected — the whole point of this page for
    // them is to convert to a paid plan before their trial runs out (this is
    // exactly what the sidebar's trial countdown banner links to).
    // Uses $sessionPortalType (their real portal) so this still finds their
    // actual subscription row, even though the page now always displays
    // the Company plan cards.
    $stmt = $pdo->prepare("SELECT billing_period, device_type, expires_at FROM subscriptions WHERE user_id = ? AND portal_type = ? AND expires_at > NOW() ORDER BY expires_at DESC LIMIT 1");
    $stmt->execute([$user_id, $sessionPortalType]);
    $activeSub = $stmt->fetch(PDO::FETCH_ASSOC);
    $hasActivePaidPlan = $activeSub && trim(strtolower($activeSub['billing_period'])) !== 'trial';
    $isRenewingTrial = $activeSub && trim(strtolower($activeSub['billing_period'])) === 'trial';
    $activePlanExpiryFormatted = $activeSub ? date('d M Y', strtotime($activeSub['expires_at'])) : null;
    // 🚀 Upgrade to Platinum: only offered to an existing PAID (non-trial)
    // Company-portal subscriber who isn't already on Platinum.
    $canUpgradeToPlatinum = $hasActivePaidPlan
        && $sessionPortalType === 'company'
        && trim(strtolower($activeSub['device_type'] ?? '')) !== 'platinum';
    $activePlanDaysLeft = $activeSub ? max(0, (int)ceil((strtotime($activeSub['expires_at']) - time()) / 86400)) : null;
}

$pricing = getSubscriptionPricing();
$planPricing = $pricing[$portalType];

$planLabel = 'Company';
$planIcon = '🏢';
$planFeatures = ['Full billing suite — Sale, Purchase, Estimates & more', 'Parties, Items & Inventory tracking', 'Purchase Orders & Purchase Returns', 'Expenses, Salary & Attendance', 'Cash & Bank live balance', 'Full reporting & dashboard insights'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=AW-18424216908"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'AW-18424216908');
</script>
<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '1281555550643668');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id=1281555550643668&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Plans &amp; Pricing</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

    body {
        font-family: 'Inter', sans-serif;
        background: #fafafa;
        color: #111827;
        margin: 0;
        padding: 0;
    }

    .main {
        background: #fafafa !important;
        padding-bottom: 80px;
    }
    .main .content {
        background: transparent !important;
    }

    .pricing-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 60px 20px;
        box-sizing: border-box;
    }

    .pricing-header {
        text-align: center;
        margin-bottom: 40px;
    }
    .pricing-header h1 {
        font-size: 42px;
        font-weight: 700;
        color: #111827;
        margin-bottom: 12px;
        letter-spacing: -0.02em;
    }
    .pricing-header p {
        font-size: 18px;
        color: #6b7280;
    }

    .toggle-container {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        margin-bottom: 60px;
    }
    
    .pricing-toggle {
        display: inline-flex;
        background: #f1f5f9;
        border-radius: 9999px;
        padding: 4px;
        position: relative;
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .toggle-slider {
        position: absolute;
        top: 4px;
        left: 4px;
        bottom: 4px;
        width: 0;
        background: #2563eb;
        border-radius: 9999px;
        transition: all 0.3s cubic-bezier(0.4, 0.0, 0.2, 1);
        box-shadow: 0 2px 5px rgba(37,99,235,0.3);
        z-index: 1;
    }

    .pricing-toggle button {
        position: relative;
        z-index: 2;
        border: none;
        background: transparent;
        padding: 8px 24px;
        border-radius: 9999px;
        font-size: 14px;
        font-weight: 600;
        color: #64748b;
        cursor: pointer;
        transition: color 0.3s;
    }
    .pricing-toggle button.active {
        color: white;
    }
    .pricing-toggle button:not(.active):hover {
        color: #0f172a;
    }

    /* 🚀 AUTO 3-IN-A-LINE FLEX CONTAINER */
    .cards-wrapper {
        display: flex;
        justify-content: center;
        align-items: stretch;
        gap: 20px;
        margin-bottom: 80px;
        flex-wrap: nowrap; /* Never drop to 2nd line on desktops or laptops */
        width: 100%;
        box-sizing: border-box;
    }

    /* 🚀 AUTO-RESIZING CARDS */
    .pricing-card {
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 32px 20px;
        flex: 1 1 0; /* Auto-balances width equally across all 3 cards */
        min-width: 0; /* Allows shrinking gracefully without breaking row */
        max-width: 360px; /* Prevents stretching too wide on ultrawide monitors */
        display: flex;
        flex-direction: column;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        position: relative;
        box-sizing: border-box;
    }

    .pricing-card.best-value {
        border-color: #2563eb;
        border-top-width: 8px;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    }

    .premium-badge {
        position: absolute;
        top: -20px;
        left: 50%;
        transform: translateX(-50%);
        background: #ca8a04;
        color: white;
        padding: 4px 12px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }
    .best-value-badge {
        position: absolute;
        top: -20px;
        left: 50%;
        transform: translateX(-50%);
        background: #2563eb;
        color: white;
        padding: 4px 12px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    .card-icon {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        margin-bottom: 16px;
    }
    .icon-mobile { background: #dbeafe; color: #2563eb; }
    .icon-desktop { background: #dcfce7; color: #16a34a; }
    .icon-platinum { background: #fef3c7; color: #d97706; }

    .card-title {
        font-size: 20px;
        font-weight: 700;
        margin-bottom: 8px;
    }
    .card-desc {
        font-size: 14px;
        color: #6b7280;
        margin-bottom: 24px;
        min-height: 40px;
        line-height: 1.4;
    }

    .card-price-area {
        margin-bottom: 24px;
    }
    .card-price {
        font-size: 34px;
        font-weight: 700;
        color: #111827;
        display: flex;
        align-items: flex-start;
        line-height: 1;
    }
    .price-currency {
        font-size: 20px;
        margin-top: 4px;
        margin-right: 2px;
    }
    .card-price-sub {
        font-size: 14px;
        color: #6b7280;
        margin-top: 8px;
    }

    .card-btn {
        width: 100%;
        padding: 12px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        text-align: center;
        cursor: pointer;
        border: 1px solid #e5e7eb;
        background: white;
        color: #2563eb;
        transition: all 0.2s;
    }
    .card-btn:hover {
        background: #f3f4f6;
    }
    .card-btn.primary-btn {
        background: #2563eb;
        color: white;
        border-color: #2563eb;
    }
    .card-btn.primary-btn:hover {
        background: #1d4ed8;
    }

    .card-btn.platinum-btn {
        background: #ca8a04;
        color: white;
        border-color: #ca8a04;
    }
    .card-btn.platinum-btn:hover {
        background: #a16207;
    }

    .card-summary {
        margin-top: 24px;
        font-size: 13px;
        color: #4b5563;
    }
    .card-summary ul {
        list-style: none;
        padding: 0;
        margin: 12px 0 0 0;
    }
    .card-summary li {
        margin-bottom: 8px;
        display: flex;
        align-items: flex-start;
        gap: 8px;
    }
    .card-summary li::before {
        content: "•";
        color: #9ca3af;
    }
    
    .savings-label {
        font-size: 12px;
        color: #16a34a;
        font-weight: 600;
        margin-top: 4px;
        display: block;
        min-height: 18px;
    }

    .feature-table-wrapper {
        margin-top: 60px;
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        overflow: hidden;
    }

    .feature-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }
    .feature-table th, .feature-table td {
        padding: 16px 24px;
        border-bottom: 1px solid #e5e7eb;
    }
    .feature-table th {
        background: #f9fafb;
        font-weight: 600;
        color: #374151;
        font-size: 14px;
    }
    .feature-table td {
        font-size: 14px;
        color: #4b5563;
    }
    .feature-table tr:last-child td {
        border-bottom: none;
    }
    .feature-group-header {
        background: #f3f4f6;
        font-weight: 600;
        color: #111827;
        padding: 12px 24px;
        font-size: 15px;
    }
    .check-icon {
        color: #10b981;
        width: 20px;
        height: 20px;
    }
    .dash-icon {
        color: #9ca3af;
        width: 20px;
        height: 20px;
    }
    .text-center {
        text-align: center;
    }

    .pp-err {
        color: #ef4444;
        font-size: 13px;
        margin-top: 8px;
        text-align: center;
        display: none;
    }

    /* ── LAPTOP PROPORTION ADJUSTMENTS (769px–1280px) ── */
    @media (min-width: 769px) and (max-width: 1280px) {
        .pricing-container {
            padding: 40px 14px;
        }
        .cards-wrapper {
            gap: 12px;
        }
        .pricing-card {
            padding: 24px 14px;
        }
        .card-title {
            font-size: 18px;
        }
        .card-desc {
            font-size: 12.5px;
            margin-bottom: 16px;
        }
        .card-price {
            font-size: 26px;
        }
        .price-currency {
            font-size: 16px;
        }
        .monthly-equiv {
            font-size: 0.95rem !important;
        }
        .card-summary {
            font-size: 12px;
        }
        .card-summary li {
            gap: 6px;
            margin-bottom: 6px;
        }
    }

    /* ── MOBILE SCREENS (768px & below) ── */
    @media (max-width: 768px) {
        .pricing-container {
            padding: 40px 16px;
        }
        .cards-wrapper {
            flex-direction: column;
            align-items: center;
            gap: 36px;
            flex-wrap: wrap;
        }
        .pricing-card {
            max-width: 400px;
            width: 100%;
        }
        .feature-table-wrapper {
            overflow-x: auto;
        }
    }
</style>
</head>
<body>
<div class="app">
    <?php if ($isLoggedIn): ?>
    <?php $activePage = 'plans_pricing'; include 'includes/sidebar.php'; ?>
    <?php else: ?>
    <style>
        .public-topbar { display: flex; align-items: center; justify-content: space-between; padding: 16px 28px; background: #0f172a; }
        .public-topbar .brand { color: #fff; font-weight: 800; font-size: 16px; text-decoration: none; }
        .public-topbar .login-link { color: #cbd5e1; font-weight: 600; font-size: 13.5px; text-decoration: none; background: rgba(255,255,255,0.08); padding: 8px 16px; border-radius: 8px; }
        .public-topbar .login-link:hover { background: rgba(255,255,255,0.15); }
    </style>
    <div class="public-topbar">
        <a class="brand" href="login.php">Successworks</a>
        <a class="login-link" href="login.php">Log in</a>
    </div>
    <?php endif; ?>
    <div class="main">
        <div class="content">
            <div class="pricing-container">
            
            <div class="pricing-header">
                <h1>Pricing that works</h1>
                <p>Choose your perfect plan and get started.</p>
            </div>

            <?php if ($hasActivePaidPlan): ?>
            <div style="max-width: 560px; margin: 0 auto 32px; background: linear-gradient(135deg, #ecfdf5, #f0fdf4); border: 1.5px solid #a7f3d0; border-radius: 16px; padding: 20px 24px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
                <div>
                    <div style="font-size: 12px; font-weight: 700; color: #059669; text-transform: uppercase; letter-spacing: 0.04em;">Your Current Plan</div>
                    <div style="font-size: 15px; font-weight: 700; color: #065f46; margin-top: 4px; text-transform: capitalize;">
                        <?php echo htmlspecialchars($activeSub['billing_period']); ?> Plan &mdash; Active
                    </div>
                    <div style="font-size: 13px; color: #047857; margin-top: 2px;">
                        Expires on <?php echo $activePlanExpiryFormatted; ?>
                        (<?php echo $activePlanDaysLeft; ?> days left)
                    </div>
                </div>
                <div style="font-size: 13px; color: #059669; font-weight: 600; display:flex; flex-direction:column; align-items:flex-end; gap:8px;">
                    <span>Want to extend or switch plans? Pick one below.</span>
                    <?php if ($canUpgradeToPlatinum): ?>
                    <a href="upgrade_to_platinum.php" style="display:inline-flex; align-items:center; gap:6px; background:linear-gradient(90deg,#d97706,#f59e0b); color:#fff; padding:8px 16px; border-radius:8px; font-size:12.5px; font-weight:700; text-decoration:none;">👑 Upgrade to Platinum</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="toggle-container">
                <div class="pricing-toggle" id="durationToggle">
                    <div class="toggle-slider" id="toggleSlider"></div>
                    
                    <button type="button" class="active" data-val="yearly" onclick="setDuration('yearly', this)">1 Year</button>
                    <button type="button" data-val="2 year" onclick="setDuration('2 year', this)">2 Years</button>
                    <button type="button" data-val="3 year" onclick="setDuration('3 year', this)">3 Years</button>
                </div>
            </div>

            <div class="cards-wrapper">
                
                <!-- Mobile Plan -->
                <div class="pricing-card" style="border-color: #94a3b8; border-top-width: 8px; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);">
                    <div class="card-icon icon-mobile"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg></div>
                    <div class="card-title">Mobile Only</div>
                    <div class="card-desc">For small businesses that operate purely from a smartphone.</div>
                    <div class="monthly-equiv" id="monthlyEqMobile" style="font-size: 1.1rem; color: #1e293b; margin-bottom: 0.5rem; font-weight: 700;">monthly price ₹ --</div>
                    
                    <div class="card-price-area" style="margin-top: 0;">
                        <div class="card-price" style="display: flex; align-items: baseline;">
                            <span class="price-currency">₹</span>
                            <span id="priceMobile">--</span>
                            <span id="origPriceMobile" style="text-decoration: line-through; color: #9ca3af; font-size: 20px; margin-left: 8px; font-weight: normal; display: none;"></span>
                        </div>
                        <div class="card-price-sub" id="priceSubMobile">per month</div>
                        <div class="savings-label" id="saveMobile"></div>
                    </div>

                    <button type="button" class="card-btn" id="payBtnMobile" onclick="startPayment('mobile_only', 'payBtnMobile', 'errMobile')">Buy Now</button>
                    <div class="pp-err" id="errMobile"></div>

                    <div class="card-summary">
                        <strong>Includes:</strong>
                        <ul>
                            <li>Mobile App Access</li>
                            <li>Basic Billing & Invoicing</li>
                            <li>Standard Support</li>
                        </ul>
                    </div>
                </div>

                <!-- Desktop Plan -->
                <div class="pricing-card best-value">
                    <div class="best-value-badge">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                        Best Value
                    </div>
                    <div class="card-icon icon-desktop"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="2" y1="20" x2="22" y2="20"></line></svg></div>
                    <div class="card-title">Desktop + Mobile</div>
                    <div class="card-desc">For growing businesses that need full web access.</div>
                    <div class="monthly-equiv" id="monthlyEqDesktop" style="font-size: 1.1rem; color: #1e293b; margin-bottom: 0.5rem; font-weight: 700;">monthly price ₹ --</div>
                    
                    <div class="card-price-area" style="margin-top: 0;">
                        <div class="card-price" style="display: flex; align-items: baseline;">
                            <span class="price-currency">₹</span>
                            <span id="priceDesktop">--</span>
                            <span id="origPriceDesktop" style="text-decoration: line-through; color: #9ca3af; font-size: 20px; margin-left: 8px; font-weight: normal; display: none;"></span>
                        </div>
                        <div class="card-price-sub" id="priceSubDesktop">per month</div>
                        <div class="savings-label" id="saveDesktop"></div>
                    </div>

                    <button type="button" class="card-btn primary-btn" id="payBtnDesktop" onclick="startPayment('desktop_mobile', 'payBtnDesktop', 'errDesktop')">Buy Now</button>
                    <div class="pp-err" id="errDesktop"></div>

                    <div class="card-summary">
                        <strong>Everything in Mobile +</strong>
                        <ul>
                            <li>Web Browser Access</li>
                            <li>Advanced Dashboard</li>
                            <li>Priority Support</li>
                        </ul>
                    </div>
                </div>

                <?php if ($portalType === 'company'): ?>
                <!-- Platinum Plan -->
                <div class="pricing-card" style="border-color: #ca8a04; border-top-width: 8px; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);">
                    <div class="premium-badge">Premium</div>
                    <div class="card-icon icon-platinum"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4l3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"></path></svg></div>
                    <div class="card-title">Platinum</div>
                    <div class="card-desc">For large organizations requiring premium billing features.</div>
                    <div class="monthly-equiv" id="monthlyEqPlatinum" style="font-size: 1.1rem; color: #1e293b; margin-bottom: 0.5rem; font-weight: 700;">monthly price ₹ --</div>
                    
                    <div class="card-price-area" style="margin-top: 0;">
                        <div class="card-price" style="display: flex; align-items: baseline;">
                            <span class="price-currency">₹</span>
                            <span id="pricePlatinum">--</span>
                            <span id="origPricePlatinum" style="text-decoration: line-through; color: #9ca3af; font-size: 20px; margin-left: 8px; font-weight: normal; display: none;"></span>
                        </div>
                        <div class="card-price-sub" id="priceSubPlatinum">per month</div>
                        <div class="savings-label" id="savePlatinum"></div>
                    </div>

                    <button type="button" class="card-btn platinum-btn" id="payBtnPlatinum" onclick="startPayment('platinum', 'payBtnPlatinum', 'errPlatinum')">Buy Now</button>
                    <div class="pp-err" id="errPlatinum"></div>

                    <div class="card-summary">
                        <strong>Everything in Desktop +</strong>
                        <ul>
                            <li>E-bill generation</li>
                            <li>E-invoice generation</li>
                            <li>GST Auto-Fill details</li>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>

            </div>

            <!-- Feature Comparison Table -->
            <div class="feature-table-wrapper">
                <table class="feature-table">
                    <thead>
                        <tr>
                            <th style="width: 40%">Features</th>
                            <th class="text-center">Mobile Only</th>
                            <th class="text-center">Desktop + Mobile</th>
                            <?php if ($portalType === 'company'): ?>
                            <th class="text-center">Platinum</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="<?php echo $portalType === 'company' ? '4' : '3'; ?>" class="feature-group-header">Core Features</td></tr>
                        <?php foreach ($planFeatures as $f): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($f); ?></td>
                            <td class="text-center"><svg class="check-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></td>
                            <td class="text-center"><svg class="check-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></td>
                            <?php if ($portalType === 'company'): ?>
                            <td class="text-center"><svg class="check-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                        
                        <tr><td colspan="<?php echo $portalType === 'company' ? '4' : '3'; ?>" class="feature-group-header">Access & Platforms</td></tr>
                        <tr>
                            <td>Android App Access</td>
                            <td class="text-center"><svg class="check-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></td>
                            <td class="text-center"><svg class="check-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></td>
                            <?php if ($portalType === 'company'): ?>
                            <td class="text-center"><svg class="check-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></td>
                            <?php endif; ?>
                        </tr>
                        <tr>
                            <td>Web Browser Access</td>
                            <td class="text-center"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line></svg></td>
                            <td class="text-center"><svg class="check-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></td>
                            <?php if ($portalType === 'company'): ?>
                            <td class="text-center"><svg class="check-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></td>
                            <?php endif; ?>
                        </tr>

                        <?php if ($portalType === 'company'): ?>
                        <tr><td colspan="4" class="feature-group-header">Premium Features</td></tr>
                        <tr>
                            <td>E-bill generation</td>
                            <td class="text-center"><svg class="dash-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" /></svg></td>
                            <td class="text-center"><svg class="dash-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" /></svg></td>
                            <td class="text-center"><svg class="check-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></td>
                        </tr>
                        <tr>
                            <td>E-invoice generation</td>
                            <td class="text-center"><svg class="dash-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" /></svg></td>
                            <td class="text-center"><svg class="dash-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" /></svg></td>
                            <td class="text-center"><svg class="check-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></td>
                        </tr>
                        <tr>
                            <td>GST Auto-Fill details</td>
                            <td class="text-center"><svg class="dash-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" /></svg></td>
                            <td class="text-center"><svg class="dash-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" /></svg></td>
                            <td class="text-center"><svg class="check-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            </div>
        </div>
    </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
const PRICING = <?php echo json_encode($planPricing); ?>;
const PORTAL_LABEL = <?php echo json_encode($planLabel); ?>;
const GST_RATE = <?php echo getGSTRate(); ?>;
const IS_LOGGED_IN = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
let currentDuration = 'yearly';

function updatePriceDisplay(){
    const termLabels = {
        'monthly': 'per month',
        'yearly': 'per year',
        '2 year': 'per 2 years',
        '3 year': 'per 3 years'
    };
    
    const termMonths = {
        'monthly': 1,
        'yearly': 12,
        '2 year': 24,
        '3 year': 36
    };

    // Mobile price update
    const baseM = PRICING[currentDuration]['mobile_only'].price;
    const monthsM = termMonths[currentDuration];
    const monthlyEqM = (baseM / monthsM);
    document.getElementById('priceMobile').textContent = baseM.toLocaleString('en-IN');
    if (PRICING[currentDuration]['mobile_only'].original_price) {
        document.getElementById('origPriceMobile').textContent = PRICING[currentDuration]['mobile_only'].original_price.toLocaleString('en-IN');
        document.getElementById('origPriceMobile').style.display = 'inline';
    } else {
        document.getElementById('origPriceMobile').style.display = 'none';
    }
    document.getElementById('monthlyEqMobile').textContent = `monthly price ₹ ${monthlyEqM.toLocaleString('en-IN', {maximumFractionDigits: 2})}`;
    document.getElementById('priceSubMobile').textContent = termLabels[currentDuration] + ' (plus GST)';

    const monthlyRateM = PRICING['monthly']['mobile_only'].price;
    const normalCostM = monthlyRateM * monthsM;
    const savedM = normalCostM - baseM;
    const saveElM = document.getElementById('saveMobile');
    if (savedM > 0) {
        const pctM = Math.round((savedM / normalCostM) * 100);
        saveElM.textContent = `Save ₹${savedM.toLocaleString('en-IN')} (${pctM}%)`;
    } else {
        saveElM.textContent = '';
    }

    // Desktop price update
    const baseD = PRICING[currentDuration]['desktop_mobile'].price;
    const monthsD = termMonths[currentDuration];
    const monthlyEqD = (baseD / monthsD);
    document.getElementById('priceDesktop').textContent = baseD.toLocaleString('en-IN');
    if (PRICING[currentDuration]['desktop_mobile'].original_price) {
        document.getElementById('origPriceDesktop').textContent = PRICING[currentDuration]['desktop_mobile'].original_price.toLocaleString('en-IN');
        document.getElementById('origPriceDesktop').style.display = 'inline';
    } else {
        document.getElementById('origPriceDesktop').style.display = 'none';
    }
    document.getElementById('monthlyEqDesktop').textContent = `monthly price ₹ ${monthlyEqD.toLocaleString('en-IN', {maximumFractionDigits: 2})}`;
    document.getElementById('priceSubDesktop').textContent = termLabels[currentDuration] + ' (plus GST)';

    // Desktop Savings calculation
    const monthlyRateD = PRICING['monthly']['desktop_mobile'].price;
    const normalCostD = monthlyRateD * monthsD;
    const savedD = normalCostD - baseD;
    const saveElD = document.getElementById('saveDesktop');
    if (savedD > 0) {
        const pctD = Math.round((savedD / normalCostD) * 100);
        saveElD.textContent = `Save up to ${pctD}%`;
    } else {
        saveElD.textContent = '';
    }

    <?php if ($portalType === 'company'): ?>
    // Platinum price update
    const baseP = PRICING[currentDuration]['platinum'].price;
    const monthsP = termMonths[currentDuration];
    const monthlyEqP = (baseP / monthsP);
    document.getElementById('pricePlatinum').textContent = baseP.toLocaleString('en-IN');
    if (PRICING[currentDuration]['platinum'].original_price) {
        document.getElementById('origPricePlatinum').textContent = PRICING[currentDuration]['platinum'].original_price.toLocaleString('en-IN');
        document.getElementById('origPricePlatinum').style.display = 'inline';
    } else {
        document.getElementById('origPricePlatinum').style.display = 'none';
    }
    document.getElementById('monthlyEqPlatinum').textContent = `monthly price ₹ ${monthlyEqP.toLocaleString('en-IN', {maximumFractionDigits: 2})}`;
    document.getElementById('priceSubPlatinum').textContent = termLabels[currentDuration] + ' (plus GST)';

    // Platinum Savings calculation
    const monthlyRateP = PRICING['monthly']['platinum'].price;
    const normalCostP = monthlyRateP * monthsP;
    const savedP = normalCostP - baseP;
    const saveElP = document.getElementById('savePlatinum');
    if (savedP > 0) {
        const pctP = Math.round((savedP / normalCostP) * 100);
        saveElP.textContent = `Save up to ${pctP}%`;
    } else {
        saveElP.textContent = '';
    }
    <?php endif; ?>
}

function setDuration(val, btnEl){
    if(currentDuration === val) return;
    currentDuration = val;
    
    // Fallback if btnEl is not provided (e.g. initial load)
    if (!btnEl) {
        btnEl = document.querySelector(`#durationToggle button[data-val="${val}"]`);
    }

    if (btnEl) {
        document.querySelectorAll('#durationToggle button').forEach(b => b.classList.remove('active'));
        btnEl.classList.add('active');
        
        const slider = document.getElementById('toggleSlider');
        slider.style.width = btnEl.offsetWidth + 'px';
        slider.style.left = btnEl.offsetLeft + 'px';
    }
    
    updatePriceDisplay();
}

// Initialize slider position
window.addEventListener('load', () => {
    const activeBtn = document.querySelector('#durationToggle button.active');
    if (activeBtn) {
        const slider = document.getElementById('toggleSlider');
        slider.style.width = activeBtn.offsetWidth + 'px';
        slider.style.left = activeBtn.offsetLeft + 'px';
    }
});

// Initial price display
updatePriceDisplay();

function showError(errId, msg){
    const el = document.getElementById(errId);
    el.textContent = msg;
    el.style.display = 'block';
}

function startPayment(deviceType, btnId, errId){
    if (!IS_LOGGED_IN) {
        window.location.href = 'register.php';
        return;
    }

    const btn = document.getElementById(btnId);
    const originalText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Preparing payment...';
    document.getElementById(errId).style.display = 'none';

    const fd = new FormData();
    fd.append('device_type', deviceType);
    fd.append('billing_period', currentDuration);

    fetch('create_subscription_order.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                let debugMsg = data.details || data.error;
                showError(errId, debugMsg);
                btn.disabled = false;
                btn.textContent = originalText;
                return;
            }

            const basePrice = PRICING[currentDuration][deviceType].price;
            const gstAmount = +(basePrice * GST_RATE).toFixed(2);
            const totalAmount = +(basePrice + gstAmount).toFixed(2);

            const options = {
                key: data.key_id,
                subscription_id: data.subscription_id,
                name: 'Successworks',
                description: `${PORTAL_LABEL} Plan - ${currentDuration} | ₹${basePrice} + ₹${gstAmount} GST = ₹${totalAmount} total`,
                handler: function(response){
                    btn.textContent = 'Verifying payment...';
                    const vfd = new FormData();
                    vfd.append('razorpay_subscription_id', response.razorpay_subscription_id);
                    vfd.append('razorpay_payment_id', response.razorpay_payment_id);
                    vfd.append('razorpay_signature', response.razorpay_signature);

                    fetch('verify_subscription_payment.php', { method: 'POST', body: vfd })
                        .then(r => r.json())
                        .then(result => {
                            if (result.success) {
                                window.location.href = 'dashboard.php';
                            } else {
                                showError(errId, result.error || 'Payment could not be verified.');
                                btn.disabled = false;
                                btn.textContent = originalText;
                            }
                        })
                        .catch(() => {
                            showError(errId, 'Network error while verifying payment.');
                            btn.disabled = false;
                            btn.textContent = originalText;
                        });
                },
                modal: {
                    ondismiss: function(){
                        btn.disabled = false;
                        btn.textContent = originalText;
                    }
                },
                theme: { color: '#2563eb' }
            };

            const rzp = new Razorpay(options);
            rzp.on('payment.failed', function(resp){
                showError(errId, 'Payment failed: ' + (resp.error.description || 'Please try again.'));
                btn.disabled = false;
                btn.textContent = originalText;
            });
            rzp.open();
            btn.textContent = originalText;
            btn.disabled = false;
        })
        .catch(() => {
            showError(errId, 'Could not start payment. Please check connection.');
            btn.disabled = false;
            btn.textContent = originalText;
        });
}
</script>
</body>
</html>