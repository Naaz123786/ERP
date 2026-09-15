<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) { session_start(); }
if (!isset($activePage)) $activePage = '';
$portalType = $_SESSION['portal_type'] ?? 'company';
$isCompanyPortal = ($portalType === 'company');
$currentPage = basename($_SERVER['PHP_SELF']); 
$showCompanyModules = true;

// 🚀 FIX: Prevent Salesman Tracking pages from accidentally triggering the "Sale" dropdown
if (in_array($currentPage, ['salesmen_master.php', 'salesmen_tracking.php', 'salesman_live_map.php'])) {
    $activePage = 'salesmen';
}

// ══════════════════════════════════════════════════════════════════════════
// 🚀 GLOBAL REFRESH DETECTION (LOCK ALL PAGES ON REFRESH)
// ══════════════════════════════════════════════════════════════════════════
if (!defined('REFRESH_CHECKED')) {
    define('REFRESH_CHECKED', true);
    $current_url = $_SERVER['REQUEST_URI'] ?? '';
    $last_url = $_SESSION['global_last_url'] ?? '';
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    
    if (!$is_ajax && $_SERVER['REQUEST_METHOD'] === 'GET' && !empty($last_url) && $current_url === $last_url) {
        $_SESSION['page_unlocked'] = []; // Lock all pages on refresh
    }
    
    if (!$is_ajax && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $_SESSION['global_last_url'] = $current_url;
    }
}
// ══════════════════════════════════════════════════════════════════════════
// 🚀 FAIL-SAFE PLAN / TRIAL COUNTDOWN ENGINE
// ══════════════════════════════════════════════════════════════════════════
$showTrialBanner = false;
$showPlanBanner = false;
$trialDaysLeft = 0;
$trialExpiryDate = '';
$planBillingPeriod = '';
$planDaysLeft = 0;
$planExpiryDate = '';

if (isset($_SESSION['user_id']) && isset($pdo)) {
    try {
        $stmt = $pdo->prepare("SELECT billing_period, expires_at FROM subscriptions WHERE user_id = ? AND expires_at > NOW() ORDER BY expires_at DESC LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $sub = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($sub) {
            $billingPeriod = trim(strtolower($sub['billing_period']));
            $expiresAtTimestamp = strtotime($sub['expires_at']);
            $secondsLeft = $expiresAtTimestamp - time();
            $daysLeft = max(0, (int)ceil($secondsLeft / 86400));
            $expiryFormatted = date('d M Y', $expiresAtTimestamp);

            if ($billingPeriod === 'trial') {
                $showTrialBanner = true;
                $trialDaysLeft = $daysLeft;
                $trialExpiryDate = $expiryFormatted;
            } else {
                $showPlanBanner = true;
                $planBillingPeriod = $sub['billing_period'];
                $planDaysLeft = $daysLeft;
                $planExpiryDate = $expiryFormatted;
            }
        }
    } catch (Exception $e) {
    }
}

// ── Fetch Page Locks & AUTO-CREATE TABLES ──
$sidebarLockedPages = [];
if (isset($_SESSION['company_id']) && isset($pdo)) {
    
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `salesmen` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `company_id` INT NOT NULL,
          `name` VARCHAR(100) NOT NULL,
          `phone` VARCHAR(20) NOT NULL,
          `pin_code` VARCHAR(10) NOT NULL,
          `status` ENUM('active','inactive') DEFAULT 'active'
        )");
    } catch (Exception $e) {}

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `salesman_locations` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `company_id` INT NOT NULL,
          `salesman_id` INT NOT NULL,
          `salesman_name` VARCHAR(100) NOT NULL,
          `lat` DECIMAL(10, 8) NOT NULL,
          `lng` DECIMAL(11, 8) NOT NULL,
          `status` VARCHAR(50) DEFAULT 'moving',
          `tracked_at` DATETIME NOT NULL,
          `date_only` DATE NOT NULL
        )");
    } catch (Exception $e) {}

    try {
        $stmt = $pdo->prepare("SELECT page_key FROM page_locks WHERE company_id = ?");
        $stmt->execute([$_SESSION['company_id']]);
        $sidebarLockedPages = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    } catch (Exception $e) {}
}

if (session_status() === PHP_SESSION_NONE && !headers_sent()) { session_start(); }
if (isset($_SESSION)) {
    $_SESSION['page_lock_history']['last_url'] = $_SERVER['REQUEST_URI'] ?? '';
}

function isSidebarPageLocked($key) {
    global $sidebarLockedPages;
    if (isset($sidebarLockedPages[$key])) {
        if (isset($_SESSION['page_unlocked'][$key]) && $_SESSION['page_unlocked'][$key] === true) {
            return false;
        }
        return true;
    }
    return false;
}

// ══════════════════════════════════════════════════════════════════════════
// 🚀 DARK MODE — read saved preference (zero page edits required)
// Runs inside sidebar.php, which is already included on every page, so
// this works everywhere with no changes to dashboard.php or any other
// page file. Trade-off: since sidebar.php loads mid-page (after <head>
// has already started), there can be a brief flash of light mode before
// the JS below (right before </body> equivalent, where sidebar renders)
// switches it to dark. This is the accepted trade-off for a zero-file
// rollout across the whole app.
// ══════════════════════════════════════════════════════════════════════════
$__themePref = 'system';
if (isset($_SESSION['user_id']) && isset($pdo)) {
    if (isset($_COOKIE['theme_pref']) && in_array($_COOKIE['theme_pref'], ['light','dark','system'], true)) {
        $__themePref = $_COOKIE['theme_pref'];
    } else {
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS theme_preference VARCHAR(10) NOT NULL DEFAULT 'system'");
        } catch (Exception $e) {
            try {
                $colCheck = $pdo->query("SHOW COLUMNS FROM users LIKE 'theme_preference'");
                if ($colCheck && $colCheck->rowCount() === 0) {
                    $pdo->exec("ALTER TABLE users ADD COLUMN theme_preference VARCHAR(10) NOT NULL DEFAULT 'system'");
                }
            } catch (Exception $e2) {}
        }
        try {
            $stmt = $pdo->prepare("SELECT theme_preference FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$_SESSION['user_id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && in_array($row['theme_preference'], ['light','dark','system'], true)) {
                $__themePref = $row['theme_preference'];
            }
        } catch (Exception $e) {}
        if (!headers_sent()) {
            setcookie('theme_pref', $__themePref, time() + 31536000, '/', '', false, false);
        }
    }
}
?>

<style>
@media (min-width: 769px) {
    html body .app .main .topbar { display: flex !important; align-items: center !important; justify-content: flex-start !important; padding: 16px 28px !important; gap: clamp(20px, 4vw, 60px) !important; }
    html body .app .main .topbar .topbar-title { flex: 0 0 auto !important; margin: 0 !important; font-size: 19px !important; }
    html body .app .main .topbar .topbar-actions { display: flex !important; align-items: center !important; justify-content: flex-start !important; flex: 1 1 auto !important; margin: 0 !important; gap: 16px !important; }
    html body .app .main .topbar .topbar-actions a.btn, html body .app .main .topbar .topbar-actions button.btn, html body .app .main .topbar .topbar-actions .btn-blue, html body .app .main .topbar .topbar-actions .btn-red { order: 1 !important; margin-right: auto !important; padding: 11px 26px !important; font-size: 14.5px !important; font-weight: 800 !important; border-radius: 8px !important; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2) !important; transition: all 0.2s ease !important; white-space: nowrap !important; }
    html body .app .main .topbar .topbar-actions a.btn:hover, html body .app .main .topbar .topbar-actions button.btn:hover { transform: translateY(-2px) !important; box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35) !important; }
    html body .app .main .topbar .topbar-actions .export-toolbar { order: 2 !important; margin-left: 0 !important; }
}

html body .app .main .am-dropdown a, html body .app .main .am-dropdown button, html body .app .main .action-dropdown-menu a, html body .app .main .action-dropdown-menu button, html body .app .main .am-safe-item { display: flex !important; align-items: center !important; justify-content: flex-start !important; gap: 0 !important; padding: 10px 16px !important; width: 100% !important; box-sizing: border-box !important; background: transparent !important; border: none !important; color: #374151 !important; font-size: 13.5px !important; font-weight: 600 !important; text-decoration: none !important; cursor: pointer !important; transition: background 0.15s, color 0.15s !important; text-align: left !important; }
html body .app .main .am-fixed-icon { display: inline-flex !important; align-items: center !important; justify-content: center !important; width: 24px !important; min-width: 24px !important; max-width: 24px !important; height: 24px !important; font-size: 16px !important; margin: 0 10px 0 0 !important; flex-shrink: 0 !important; font-style: normal !important; }
html body .app .main .am-safe-item > span:not(.am-fixed-icon), html body .app .main .action-dropdown-menu a > span:not(.am-fixed-icon), html body .app .main .action-dropdown-menu button > span:not(.am-fixed-icon) { flex: 1 !important; text-align: left !important; margin: 0 !important; white-space: nowrap !important; }
html body .app .main .am-dropdown a:hover, html body .app .main .am-dropdown button:hover, html body .app .main .action-dropdown-menu a:hover, html body .app .main .action-dropdown-menu button:hover, html body .app .main .am-safe-item:hover { background-color: #f8fafc !important; color: #2563eb !important; }
html body .app .main .am-delete, html body .app .main .delete-action, html body .app .main [onclick*="Delete"], html body .app .main [onclick*="delete"] { color: #ef4444 !important; }
html body .app .main .am-delete:hover, html body .app .main .delete-action:hover, html body .app .main [onclick*="Delete"]:hover, html body .app .main [onclick*="delete"]:hover { background-color: #fef2f2 !important; color: #dc2626 !important; }

#appSidebar .sb-sub { transition: none !important; animation: none !important; }

.sidebar-toggle-btn, .co-icon-collapsed { display: none; }

@media (max-width: 768px) {
    #appSidebar .sb-search { display: none !important; }
    #appSidebar { position: fixed !important; top: 0 !important; left: 0 !important; width: 280px !important; max-width: 85vw !important; height: 100% !important; height: 100dvh !important; z-index: 99999 !important; display: flex !important; flex-direction: column !important; overflow: hidden !important; background: #0f172a !important; transform: translateX(-100%) !important; transition: transform 0.22s cubic-bezier(0.4, 0, 0.2, 1) !important; will-change: auto !important; box-shadow: 4px 0 20px rgba(0,0,0,0.3) !important; }
    #appSidebar.open { transform: translateX(0) !important; }
    .mobile-overlay { display: block !important; position: fixed !important; inset: 0 !important; background: rgba(15, 23, 42, 0.5) !important; z-index: 99998 !important; opacity: 0 !important; visibility: hidden !important; transition: opacity 0.2s linear, visibility 0.2s linear !important; will-change: opacity !important; pointer-events: none !important; }
    .mobile-overlay.open { opacity: 1 !important; visibility: visible !important; pointer-events: auto !important; }
    #appSidebar .sb-nav { flex: 1 1 0% !important; height: 0 !important; min-height: 0 !important; overflow-y: auto !important; overflow-x: hidden !important; -webkit-overflow-scrolling: touch !important; touch-action: pan-y !important; padding-bottom: 24px !important; scrollbar-width: none !important; }
    #appSidebar .sb-nav::-webkit-scrollbar { display: none !important; }
    html body #appSidebar .sb-item { margin-bottom: 2px !important; }
    html body #appSidebar .sb-sub { background: transparent !important; margin: 0 0 8px 0 !important; padding: 0 !important; border: none !important; box-shadow: none !important; border-radius: 0 !important; }
    html body #appSidebar .sb-sub .sb-sub-item, html body #appSidebar .sb-sub a.sb-sub-item { background: transparent !important; margin: 0 !important; padding: 12px 16px 12px 52px !important; border-radius: 0 !important; border: none !important; box-shadow: none !important; min-height: auto !important; color: #94a3b8 !important; }
    html body #appSidebar .sb-sub .sb-sub-item.active, html body #appSidebar .sb-sub a.sb-sub-item.active { color: #60a5fa !important; font-weight: 700 !important; border-left: 3px solid #3b82f6 !important; padding-left: 49px !important; }
}

@media (min-width: 769px) {
    body .app #appSidebar { overflow: visible !important; display: flex !important; flex-direction: column !important; height: 100vh !important; }
    #appSidebar .sb-nav { flex: 1 !important; overflow-y: auto !important; overflow-x: hidden !important; padding-bottom: 40px !important; scrollbar-width: none; }
    #appSidebar .sb-nav::-webkit-scrollbar { display: none; }
    #appSidebar { transition: width 0.25s ease, min-width 0.25s ease, max-width 0.25s ease; position: relative; z-index: 100; flex-shrink: 0; }
    body.sidebar-is-collapsed .app { grid-template-columns: 76px 1fr !important; }
    body.sidebar-is-collapsed #appSidebar, body #appSidebar.collapsed { width: 76px !important; min-width: 76px !important; max-width: 76px !important; flex: 0 0 76px !important; padding-left: 0 !important; padding-right: 0 !important; }
    body.sidebar-is-collapsed #appSidebar .sb-txt, body.sidebar-is-collapsed #appSidebar .chev, body.sidebar-is-collapsed #appSidebar .sb-search, body.sidebar-is-collapsed #appSidebar .trial-banner-wrap, body.sidebar-is-collapsed #appSidebar .sb-add-btn { display: none !important; }
    body.sidebar-is-collapsed #appSidebar .sb-nav { padding: 10px 8px !important; }
    body.sidebar-is-collapsed #appSidebar .sb-item { padding: 14px 0 !important; justify-content: center !important; margin-bottom: 6px !important; border-radius: 12px !important; }
    body.sidebar-is-collapsed #appSidebar .sb-item .ic { margin: 0 !important; font-size: 24px !important; }
    body.sidebar-is-collapsed #appSidebar .sb-item > div { flex: unset !important; justify-content: center !important; gap: 0 !important; }
    .sidebar-toggle-btn { display: flex; position: absolute; right: -18px; top: 26px; width: 18px; height: 42px; background: #2563eb; color: #fff; border-radius: 0 42px 42px 0; align-items: center; justify-content: flex-start; cursor: pointer; z-index: 101; box-shadow: 4px 0 12px rgba(0,0,0,0.15); transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1); font-size: 13px; padding-left: 2px; }
    .sidebar-toggle-btn:hover { background: #1d4ed8; width: 22px; right: -22px; padding-left: 4px; }
    .sidebar-toggle-btn i { transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1); }
    body.sidebar-is-collapsed #appSidebar .sidebar-toggle-btn i { transform: rotate(180deg); }
    .co-icon-collapsed { display: none; font-size: 20px; color: #fff; text-align: center; margin: 10px auto 24px; font-weight: 900; background: linear-gradient(135deg, #2563eb, #1d4ed8); border-radius: 12px; width: 44px; height: 44px; line-height: 44px; box-shadow: 0 4px 10px rgba(37,99,235,0.3); cursor: pointer; }
    body.sidebar-is-collapsed #appSidebar .co-icon-collapsed { display: block; }
    body.sidebar-is-collapsed #appSidebar .co-full-header { display: none !important; }
    body.sidebar-is-collapsed #appSidebar .sb-sub { position: fixed !important; left: 76px !important; width: 230px !important; background: #0f172a !important; border-radius: 0 12px 12px 0 !important; box-shadow: 8px 8px 30px rgba(0,0,0,0.35) !important; border: 1px solid rgba(255,255,255,0.06) !important; border-left: none !important; padding: 8px 0 !important; z-index: 999999 !important; }
    body.sidebar-is-collapsed #appSidebar .sb-sub::before { content: ''; position: absolute; left: -6px; top: 18px; width: 0; height: 0; border-top: 6px solid transparent; border-bottom: 6px solid transparent; border-right: 6px solid #0f172a; }
}

.sb-lock-btn { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 6px; background: #ef4444; color: #ffffff; border: none; cursor: pointer; flex-shrink: 0; margin-left: 4px; transition: background 0.2s, color 0.2s; font-size: 16px; }
.sb-lock-btn:hover { background: #dc2626; color: #ffffff; }
body.sidebar-is-collapsed #appSidebar .sb-lock-btn { display: none !important; }
</style>

<div class="mobile-hamburger" onclick="openMobileSidebarAndSync()" style="cursor: pointer; touch-action: manipulation !important;">
    <i class="ph ph-list"></i>
</div>
<div class="mobile-overlay" id="mobileOverlay" onclick="closeMobileSidebar()" style="touch-action: manipulation !important;"></div>

<div class="sidebar" id="appSidebar">
    <div class="sidebar-toggle-btn" onclick="toggleDesktopSidebar()"><i class="ph ph-caret-left"></i></div>
    <div class="sidebar-close-btn" onclick="closeMobileSidebar()" style="cursor: pointer; touch-action: manipulation !important;"><i class="ph ph-x"></i></div>
    
    <div style="padding: 20px 16px 16px; border-bottom: 1px solid rgba(255,255,255,0.06); flex-shrink: 0;">
        <div class="co-icon-collapsed" onclick="window.location.href='settings.php'" title="<?php echo htmlspecialchars($_SESSION['company_name'] ?? 'Company'); ?>">
            <?php echo strtoupper(substr($_SESSION['company_name'] ?? 'C', 0, 1)); ?>
        </div>

        <div class="co-full-header" style="padding-left: 10px;">
            <div style="display: inline-block; font-size: 10.5px; color: #cbd5e1; letter-spacing: 0.5px; text-transform: uppercase; background: rgba(255,255,255,0.1); padding: 4px 10px; border-radius: 100px; font-weight: 700; margin-bottom: 10px;">
                <i class="<?php echo $isCompanyPortal ? 'ph ph-buildings' : 'ph ph-storefront'; ?>" style="vertical-align: middle; margin-right: 4px;"></i>
                <?php echo $isCompanyPortal ? 'Company User' : 'Shop User'; ?>
            </div>
            <a href="settings.php" style="display: flex; align-items: center; justify-content: space-between; text-decoration: none; cursor: pointer; background: rgba(255,255,255,0.05); padding: 8px 12px; border-radius: 8px; margin-left: -12px; margin-right: -12px; transition: background 0.2s; touch-action: manipulation !important;" title="Edit Company Settings">
                <div style="font-size: 16px; font-weight: 800; color: #ffffff; letter-spacing: 0.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    <?php echo htmlspecialchars($_SESSION['company_name'] ?? 'Success Works'); ?>
                </div>
                <i class="ph ph-pencil-simple" style="color: #93c5fd; font-size: 16px; flex-shrink: 0; margin-left: 8px;" title="Edit Company"></i>
            </a>
        </div>
    </div>
    
    <nav class="sb-nav" aria-label="Main Navigation" style="padding-top: 10px;">
        <a href="dashboard.php" class="sb-item <?php echo ($activePage=='home' && $currentPage=='dashboard.php')?'active':''; ?>" style="touch-action: manipulation !important;" title="Dashboard">
            <span class="ic"><i class="ph ph-squares-four"></i></span> <span class="sb-txt">Home</span>
        </a>
        <a href="ceo_dashboard.php" class="sb-item <?php echo ($currentPage=='ceo_dashboard.php')?'active':''; ?>" style="touch-action: manipulation !important;" title="CEO Command Center">
            <span class="ic"><i class="ph ph-chart-donut"></i></span> <span class="sb-txt">CEO Command Center</span>
            <span class="badge" style="background:#6366f1; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px; margin-left:auto;">Live</span>
        </a>
        <a href="business_health_score.php" class="sb-item <?php echo ($currentPage=='business_health_score.php')?'active':''; ?>" style="touch-action: manipulation !important;" title="AI Health Score">
            <span class="ic"><i class="ph ph-sparkle"></i></span> <span class="sb-txt">AI Health Score</span>
            <span class="badge" style="background:#10b981; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px; margin-left:auto;">AI</span>
        </a>

        <?php
        // ══════════════════════════════════════════════════════════
        // 🚀 TRIAL-EXPIRED SIDEBAR LOCKOUT
        // When the trial (or a paid plan) has fully expired with no
        // active subscription row left, every business module below
        // (Parties through Reports) is hidden — only Dashboard, Backup
        // & Restore, Settings, Plans & Pricing, Contact Us, and Logout
        // remain visible, so the user can still reach Plans & Pricing
        // to pay, or Contact Us for help, or export their data first.
        // Premium/VIP accounts (is_premium) are never blocked.
        // $showTrialBanner / $showPlanBanner are already computed above
        // (the FAIL-SAFE PLAN / TRIAL COUNTDOWN ENGINE block) — if
        // NEITHER is true, there is no active subscription row at all.
        // ══════════════════════════════════════════════════════════
        $sidebarAccessBlocked = false;
        if (isset($_SESSION['user_id']) && isset($pdo)) {
            try {
                $premStmt = $pdo->prepare("SELECT is_premium FROM users WHERE id = ?");
                $premStmt->execute([$_SESSION['user_id']]);
                $isPremiumUser = (bool)$premStmt->fetchColumn();
            } catch (Exception $e) {
                $isPremiumUser = false;
            }

            if (!$isPremiumUser && !$showTrialBanner && !$showPlanBanner) {
                $sidebarAccessBlocked = true;
            }
        }
        ?>

        <?php if (!$sidebarAccessBlocked): ?>
        <?php if ($showCompanyModules): ?>
        <div class="sb-item <?php echo $activePage=='partydetails' ? 'active' : ''; ?>" style="display:flex; justify-content:space-between; align-items:center; cursor:pointer; padding-right:14px; touch-action: manipulation !important;" 
        <?php if(isSidebarPageLocked('parties')): ?>
            onclick="openSidebarLockPopup('parties', null)"
        <?php else: ?>
            onclick="togglePartiesDropdown(event)"
        <?php endif; ?>
        title="Parties">
            <div style="display:flex;align-items:center;gap:12px;flex:1;min-width:0;color:inherit;">
                <span class="ic"><i class="ph ph-users"></i></span> <span class="sb-txt">Parties</span>
                <?php if(isSidebarPageLocked('parties')): ?>
                <button type="button" class="sb-lock-btn" title="Page is protected - click to unlock"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 18px; height: 18px; display: inline-block; vertical-align: middle;"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg></button>
                <?php endif; ?>
            </div>
            <i class="ph ph-caret-right chev" id="partiesChevron" style="<?php echo ($activePage=='partydetails')?'transform:rotate(90deg);':''; ?>"></i>
        </div>
        <div class="sb-sub" id="partiesSub" style="<?php echo ($activePage=='partydetails' || $currentPage=='party_ledger.php' || $currentPage=='customer_credit_score.php') ? 'display:block;' : 'display:none;'; ?>">
            <div class="sb-sub-item <?php echo $currentPage=='parties.php' ? 'active' : ''; ?>" onclick="window.location.href='parties.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Party Details</div>
                <a href="parties.php?action=add" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='party_ledger.php') ? 'active' : ''; ?>" onclick="window.location.href='party_ledger.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">📒 Party Ledger Statement</div>
                <span class="badge" style="background:#6366f1; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">Ledger</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='customer_credit_score.php') ? 'active' : ''; ?>" onclick="window.location.href='customer_credit_score.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">🛡️ Customer Credit Rating</div>
                <span class="badge" style="background:#3b82f6; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">Risk</span>
            </div>
        </div>
        
        <a href="whatsapp.php" class="sb-item <?php echo ($activePage=='whatsapp' || strpos($currentPage, 'whatsapp') !== false) ? 'active' : ''; ?>" style="touch-action: manipulation !important;" title="WhatsApp Connect">
            <span class="ic" style="display: flex; align-items: center; justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="22" height="22" fill="currentColor">
                    <path d="M187.58,144.84l-32-16a8,8,0,0,0-8,.5l-14.69,9.8a40.55,40.55,0,0,1-16-16l9.8-14.69a8,8,0,0,0,.5-8l-16-32A8,8,0,0,0,104,64a40,40,0,0,0-40,40,88.1,88.1,0,0,0,88,88,40,40,0,0,0,40-40A8,8,0,0,0,187.58,144.84ZM152,176a72.08,72.08,0,0,1-72-72A24,24,0,0,1,99.29,80.46l11.48,23-9.7,14.57a8,8,0,0,0-.72,7.25,56.6,56.6,0,0,0,26.4,26.4,8,8,0,0,0,7.25-.72l14.57-9.7,23,11.48A24,24,0,0,1,152,176ZM128,24A104,104,0,0,0,36.18,176.88L24.83,210.93a16,16,0,0,0,20.24,20.24l34.05-11.35A104,104,0,1,0,128,24Zm0,192a87.87,87.87,0,0,1-44.06-11.81,8,8,0,0,0-6.54-.67L40,216,52.47,178.6a8,8,0,0,0-.66-6.54A88,88,0,1,1,128,216Z"></path>
                </svg>
            </span> 
            <span class="sb-txt">WhatsApp Connect</span>
        </a>
        <?php endif; ?>

        <div class="sb-item <?php echo ($activePage=='items' || $currentPage=='items.php' || $currentPage=='ai_demand_forecasting.php' || $currentPage=='godown_transfer.php' || $currentPage=='stock_ledger.php') ? 'active' : ''; ?>" style="display:flex; justify-content:space-between; align-items:center; cursor:pointer; padding-right:14px; touch-action: manipulation !important;" 
        <?php if(isSidebarPageLocked('items')): ?>
            onclick="openSidebarLockPopup('items', null)"
        <?php else: ?>
            onclick="toggleItemsDropdown(event)"
        <?php endif; ?>
        title="Items & Inventory">
            <div style="display:flex; align-items:center; gap:12px; flex:1;">
                <span class="ic"><i class="ph ph-package"></i></span> <span class="sb-txt">Items &amp; Inventory</span> 
                <?php if(isSidebarPageLocked('items')): ?>
                <button type="button" class="sb-lock-btn" title="Page is protected - click to unlock"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 18px; height: 18px; display: inline-block; vertical-align: middle;"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg></button>
                <?php endif; ?>
            </div>
            <i class="ph ph-caret-right chev" id="itemsChevron" style="<?php echo ($activePage=='items' || $currentPage=='items.php' || $currentPage=='ai_demand_forecasting.php' || $currentPage=='godown_transfer.php' || $currentPage=='stock_ledger.php') ? 'transform:rotate(90deg);' : ''; ?>"></i>
        </div>
        <div class="sb-sub" id="itemsSub" style="<?php echo ($activePage=='items' || $currentPage=='items.php' || $currentPage=='ai_demand_forecasting.php' || $currentPage=='godown_transfer.php' || $currentPage=='stock_ledger.php') ? 'display:block;' : 'display:none;'; ?>">
            <div class="sb-sub-item <?php echo ($currentPage=='items.php') ? 'active' : ''; ?>" onclick="window.location.href='items.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">📦 Inventory Items Master</div>
                <a href="items.php?action=add" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='ai_demand_forecasting.php') ? 'active' : ''; ?>" onclick="window.location.href='ai_demand_forecasting.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">📊 AI Demand Forecasting</div>
                <span class="badge" style="background:#6366f1; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">AI</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='godown_transfer.php') ? 'active' : ''; ?>" onclick="window.location.href='godown_transfer.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer;">
                <div style="color:inherit;flex:1;">🏬 Godown Stock Transfer</div>
                <span class="badge" style="background:#3b82f6; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">ERP</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='stock_ledger.php') ? 'active' : ''; ?>" onclick="window.location.href='stock_ledger.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">📑 Stock Movement Ledger</div>
                <span class="badge" style="background:#10b981; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">Audit</span>
            </div>
        </div>
        
        <div class="sb-item <?php echo $activePage=='sale'?'active':''; ?>" style="display:flex; justify-content:space-between; align-items:center; cursor:pointer; padding-right:14px; touch-action: manipulation !important;" 
        <?php if(isSidebarPageLocked('sale')): ?>
            onclick="openSidebarLockPopup('sale', null)"
        <?php else: ?>
            onclick="toggleSaleDropdown(event)"
        <?php endif; ?>
        title="Sale">
            <div style="display:flex; align-items:center; gap:12px; flex:1;">
                <span class="ic"><i class="ph ph-receipt"></i></span> <span class="sb-txt">Sale</span> 
                <?php if(isSidebarPageLocked('sale')): ?>
                <button type="button" class="sb-lock-btn" title="Page is protected - click to unlock"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 18px; height: 18px; display: inline-block; vertical-align: middle;"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg></button>
                <?php endif; ?>
            </div>
            <i class="ph ph-caret-right chev" id="saleChevron" style="<?php echo $activePage=='sale'?'transform:rotate(90deg);':''; ?>"></i>
        </div>
        <div class="sb-sub" id="saleSub" style="<?php echo $activePage=='sale' ? 'display:block;' : 'display:none;'; ?>">
            <div class="sb-sub-item <?php echo ($currentPage=='ai_voice_billing.php') ? 'active' : ''; ?>" onclick="window.location.href='ai_voice_billing.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">🎙️ AI Voice POS Assistant</div>
                <span class="badge" style="background:#6366f1; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">AI</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='ai_smart_pricing.php') ? 'active' : ''; ?>" onclick="window.location.href='ai_smart_pricing.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">🧠 Smart Pricing Optimizer</div>
                <span class="badge" style="background:#10b981; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">AI</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='recurring_billing.php') ? 'active' : ''; ?>" onclick="window.location.href='recurring_billing.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">🔄 Recurring Invoices</div>
                <span class="badge" style="background:#8b5cf6; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">Auto</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='multi_currency.php') ? 'active' : ''; ?>" onclick="window.location.href='multi_currency.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">🌐 Multi-Currency FX</div>
                <span class="badge" style="background:#06b6d4; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">FX</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='tally_voucher_entry.php') ? 'active' : ''; ?>" onclick="window.location.href='tally_voucher_entry.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">⌨️ Tally Voucher Entry Studio</div>
                <span class="badge" style="background:#f59e0b; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">F4-F9</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='sales_list.php' || $currentPage=='sale_invoice_new.php') ? 'active' : ''; ?>" onclick="window.location.href='sales_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Sale Invoices</div>
                <a href="sale_invoice_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='estimates_list.php' || $currentPage=='estimate_new.php') ? 'active' : ''; ?>" onclick="window.location.href='estimates_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Estimate/ Quotation</div>
                <a href="estimate_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='proformas_list.php' || $currentPage=='proforma_new.php') ? 'active' : ''; ?>" onclick="window.location.href='proformas_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Proforma Invoice</div>
                <a href="proforma_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='sale_orders_list.php' || $currentPage=='sale_order_new.php') ? 'active' : ''; ?>" onclick="window.location.href='sale_orders_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Sale Order</div>
                <a href="sale_order_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='delivery_challans_list.php' || $currentPage=='delivery_challan_new.php') ? 'active' : ''; ?>" onclick="window.location.href='delivery_challans_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Delivery Challan</div>
                <a href="delivery_challan_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='credit_notes_list.php' || $currentPage=='credit_note_new.php') ? 'active' : ''; ?>" onclick="window.location.href='credit_notes_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Sale Return/ Credit Note</div>
                <a href="credit_note_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>

        </div>

        <?php if ($showCompanyModules): ?>
        <div class="sb-item <?php echo $activePage=='purchase'?'active':''; ?>" style="display:flex; justify-content:space-between; align-items:center; cursor:pointer; padding-right:14px; touch-action: manipulation !important;" 
        <?php if(isSidebarPageLocked('purchase')): ?>
            onclick="openSidebarLockPopup('purchase', null)"
        <?php else: ?>
            onclick="togglePurchaseDropdown(event)"
        <?php endif; ?>
        title="Purchase & Expense">
            <div style="display:flex; align-items:center; gap:12px; flex:1;">
                <span class="ic"><i class="ph ph-shopping-cart"></i></span> <span class="sb-txt">Purchase &amp; Expense</span> 
                <?php if(isSidebarPageLocked('purchase')): ?>
                <button type="button" class="sb-lock-btn" title="Page is protected - click to unlock"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 18px; height: 18px; display: inline-block; vertical-align: middle;"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg></button>
                <?php endif; ?>
            </div>
            <i class="ph ph-caret-right chev" id="purchaseChevron" style="<?php echo $activePage=='purchase'?'transform:rotate(90deg);':''; ?>"></i>
        </div>
        <div class="sb-sub" id="purchaseSub" style="<?php echo $activePage=='purchase' ? 'display:block;' : 'display:none;'; ?>">
            <div class="sb-sub-item <?php echo ($currentPage=='purchase_bills_list.php' || $currentPage=='purchase_new.php') ? 'active' : ''; ?>" onclick="window.location.href='purchase_bills_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Purchase Bills</div>
                <a href="purchase_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='payment_out_list.php' || $currentPage=='payment_out_new.php') ? 'active' : ''; ?>" onclick="window.location.href='payment_out_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Payment-Out</div>
                <a href="payment_out_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='payments_in_list.php' || $currentPage=='payment_in_new.php') ? 'active' : ''; ?>" onclick="window.location.href='payments_in_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Payment-In</div>
                <a href="payment_in_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='expenses_list.php' || $currentPage=='expense_new.php') ? 'active' : ''; ?>" onclick="window.location.href='expenses_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Expenses</div>
                <a href="expense_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='purchase_orders_list.php' || $currentPage=='purchase_order_new.php') ? 'active' : ''; ?>" onclick="window.location.href='purchase_orders_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Purchase Order</div>
                <a href="purchase_order_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='debit_notes_list.php' || $currentPage=='debit_note_new.php') ? 'active' : ''; ?>" onclick="window.location.href='debit_notes_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Purchase Return/ Debit Note</div>
                <a href="debit_note_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
        </div>
        <?php endif; ?>

        <div class="sb-item <?php echo ($activePage=='cash_bank' || $currentPage=='bank_reconciliation.php') ? 'active' : ''; ?>" style="display:flex; justify-content:space-between; align-items:center; cursor:pointer; padding-right:14px; touch-action: manipulation !important;" 
        <?php if(isSidebarPageLocked('cash_bank')): ?>
            onclick="openSidebarLockPopup('cash_bank', null)"
        <?php else: ?>
            onclick="toggleCashBankDropdown(event)"
        <?php endif; ?>
        title="Cash & Bank">
            <div style="display:flex; align-items:center; gap:12px; flex:1;">
                <span class="ic"><i class="ph ph-bank"></i></span> <span class="sb-txt">Cash &amp; Bank</span> 
                <?php if(isSidebarPageLocked('cash_bank')): ?>
                <button type="button" class="sb-lock-btn" title="Page is protected - click to unlock"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 18px; height: 18px; display: inline-block; vertical-align: middle;"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg></button>
                <?php endif; ?>
            </div>
            <i class="ph ph-caret-right chev" id="cashBankChevron" style="<?php echo ($activePage=='cash_bank' || $currentPage=='bank_reconciliation.php') ? 'transform:rotate(90deg);' : ''; ?>"></i>
        </div>
        <div class="sb-sub" id="cashBankSub" style="<?php echo ($activePage=='cash_bank' || $currentPage=='bank_reconciliation.php') ? 'display:block;' : 'display:none;'; ?>">
            <div class="sb-sub-item <?php echo $currentPage=='bank_accounts_list.php' ? 'active' : ''; ?>" onclick="window.location.href='bank_accounts_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Bank Accounts</div>
                <a href="bank_accounts_list.php?add=1" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='bank_reconciliation.php') ? 'active' : ''; ?>" onclick="window.location.href='bank_reconciliation.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">🏦 AI Bank Reconciliation</div>
                <span class="badge" style="background:#10b981; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">AI</span>
            </div>
            <a href="cash_in_hand.php" class="sb-sub-item <?php echo $currentPage=='cash_in_hand.php' ? 'active' : ''; ?>" style="display:block; text-decoration:none; color:inherit; touch-action: manipulation !important;">Cash In Hand</a>
            <a href="cheques_list.php" class="sb-sub-item <?php echo $currentPage=='cheques_list.php' ? 'active' : ''; ?>" style="display:block; text-decoration:none; color:inherit; touch-action: manipulation !important;">Cheques</a>
            <div class="sb-sub-item <?php echo $currentPage=='loan_accounts_list.php' ? 'active' : ''; ?>" onclick="window.location.href='loan_accounts_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Loan Accounts</div>
                <a href="loan_accounts_list.php?add=1" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
        </div>

        <!-- PRODUCT COSTING MAIN MENU -->
        <div class="sb-item <?php echo ($activePage=='product_costing' || $activePage=='product_list' || basename($_SERVER['PHP_SELF'])=='product_list.php' || basename($_SERVER['PHP_SELF'])=='product_costing.php' || basename($_SERVER['PHP_SELF'])=='production_new.php')?'active':''; ?>" 
        <?php if(isSidebarPageLocked('product_costing')): ?>
            onclick="openSidebarLockPopup('product_costing', null)"
        <?php else: ?>
            onclick="toggleCostingDropdown(event)"
        <?php endif; ?>
        style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;" title="Product Costing">
            <div style="color:inherit;flex:1;display:flex;align-items:center;gap:12px;">
                <span class="ic"><i class="ph ph-chart-line-up"></i></span> <span class="sb-txt">Product Costing</span>
                <?php if(isSidebarPageLocked('product_costing')): ?>
                <button type="button" class="sb-lock-btn" title="Page is protected - click to unlock"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 18px; height: 18px; display: inline-block; vertical-align: middle;"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg></button>
                <?php endif; ?>
            </div>
            <i class="ph ph-caret-right chev" id="costingChevron" style="<?php echo ($activePage=='product_costing' || $activePage=='product_list' || basename($_SERVER['PHP_SELF'])=='product_list.php' || basename($_SERVER['PHP_SELF'])=='product_costing.php' || basename($_SERVER['PHP_SELF'])=='production_new.php')?'transform:rotate(90deg);':''; ?>"></i>
        </div>
        <div class="sb-sub" id="costingSub" style="<?php echo ($activePage=='product_costing' || $activePage=='product_list' || basename($_SERVER['PHP_SELF'])=='product_list.php' || basename($_SERVER['PHP_SELF'])=='product_costing.php' || basename($_SERVER['PHP_SELF'])=='production_new.php') ? 'display:block;' : 'display:none;'; ?>">
            <div class="sb-sub-item <?php echo (basename($_SERVER['PHP_SELF'])=='product_list.php' || basename($_SERVER['PHP_SELF'])=='product_costing.php') ? 'active' : ''; ?>" onclick="window.location.href='product_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Add Costing</div>
                <a href="product_list.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <?php
            // Load manufacturing departments (saved via Product Costing)
            $sidebarCostingItems = [];
            try {
                $stmt = $pdo->prepare("SELECT id, department_name AS item_name FROM departments WHERE company_id = ? AND dept_type = 'manufacturing' ORDER BY department_name ASC");
                $stmt->execute([$_SESSION['company_id'] ?? 0]);
                $sidebarCostingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {}
            $isMfgOpen = basename($_SERVER['PHP_SELF']) === 'production_new.php';
            ?>
            <!-- Product Manufacturing nested sub-dropdown -->
            <div class="sb-sub-item" onclick="toggleMfgDropdown(event)" style="display:flex;justify-content:space-between;align-items:center;padding-right:10px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Product Manufacturing</div>
                <i class="ph ph-caret-right chev" id="mfgChevron" style="<?php echo $isMfgOpen ? 'transform:rotate(90deg);' : ''; ?> font-size:13px; color:var(--muted); transition:transform 0.2s;"></i>
            </div>
            <div id="mfgSub" style="<?php echo $isMfgOpen ? 'display:block;' : 'display:none;'; ?> padding-left: 10px; border-left: 2px solid rgba(255,255,255,0.1); margin-left: 18px; margin-top: 2px; margin-bottom: 4px;">

                <?php if (empty($sidebarCostingItems)): ?>
                    <div style="font-size:11.5px; color:var(--muted); padding: 6px 10px;">No costing items yet</div>
                <?php else: ?>
                    <?php foreach ($sidebarCostingItems as $ci):
                        $isActive = $isMfgOpen && isset($_GET['item_id']) && (int)$_GET['item_id'] === (int)$ci['id'];
                    ?>
                    <div class="sb-sub-item <?php echo $isActive ? 'active' : ''; ?>" onclick="event.stopPropagation(); window.location.href='production_new.php?item_id=<?php echo (int)$ci['id']; ?>'" style="display:flex; align-items:center; justify-content:space-between; padding-right:4px; font-size:12px; padding-top:6px; padding-bottom:6px; padding-left:10px; cursor:pointer; touch-action: manipulation !important;">
                        <div style="flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php echo htmlspecialchars($ci['item_name']); ?></div>
                        <button type="button"
                            class="mfg-item-dots"
                            data-id="<?php echo (int)$ci['id']; ?>"
                            data-name="<?php echo htmlspecialchars($ci['item_name'], ENT_QUOTES); ?>"
                            onclick="event.stopPropagation(); toggleMfgItemMenu(this)"
                            style="background:none; border:none; font-size:15px; color:var(--muted); cursor:pointer; padding:4px 8px; flex-shrink:0; display:inline-flex; align-items:center; outline:none;">⋮</button>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- PRODUCTION MAIN MENU -->
        <div class="sb-item <?php echo ($activePage=='production' || basename($_SERVER['PHP_SELF'])=='production_list.php')?'active':''; ?>" style="display:flex; justify-content:space-between; align-items:center; cursor:pointer; padding-right:14px; touch-action: manipulation !important;" 
        <?php if(isSidebarPageLocked('production')): ?>
            onclick="openSidebarLockPopup('production', null)"
        <?php else: ?>
            onclick="toggleProductionDropdown(event)"
        <?php endif; ?>
        title="Production">
            <div style="display:flex; align-items:center; gap:12px; flex:1;">
                <span class="ic"><i class="ph ph-factory"></i></span> <span class="sb-txt">Production</span> 
                <?php if(isSidebarPageLocked('production')): ?>
                <button type="button" class="sb-lock-btn" title="Page is protected - click to unlock"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 18px; height: 18px; display: inline-block; vertical-align: middle;"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg></button>
                <?php endif; ?>
            </div>
            <i class="ph ph-caret-right chev" id="productionChevron" style="<?php echo ($activePage=='production' || basename($_SERVER['PHP_SELF'])=='production_list.php')?'transform:rotate(90deg);':''; ?>"></i>
        </div>
        <div class="sb-sub" id="productionSub" style="<?php echo ($activePage=='production' || basename($_SERVER['PHP_SELF'])=='production_list.php') ? 'display:block;' : 'display:none;'; ?>">
            <div class="sb-sub-item" style="cursor:pointer; touch-action: manipulation !important;" onclick="window.openQuickAddDeptModal();">
                <div style="color:var(--blue-d);font-weight:700;">+ Add Department</div>
            </div>
            <?php
            $sidebarDepartments = [];
            try {
                $stmt = $pdo->prepare("SELECT id, department_name FROM departments WHERE company_id = ? AND (dept_type IS NULL OR dept_type != 'manufacturing') ORDER BY department_name ASC");
                $stmt->execute([$_SESSION['company_id'] ?? 0]);
                $sidebarDepartments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) { }
            $currentDeptId = (int)($_GET['department_id'] ?? 0);
            foreach ($sidebarDepartments as $dept):
            ?>
            <div class="sb-sub-item <?php echo (basename($_SERVER['PHP_SELF'])=='production_list.php' && $currentDeptId==$dept['id'])?'active':''; ?>" onclick="window.location.href='production_list.php?department_id=<?php echo $dept['id']; ?>'" style="display: flex !important; justify-content: space-between !important; align-items: center !important; padding-right: 10px !important; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;font-size:12.5px;"><?php echo htmlspecialchars($dept['department_name']); ?></div>
                <button type="button" class="dept-sb-dots" data-id="<?php echo $dept['id']; ?>" data-name="<?php echo htmlspecialchars($dept['department_name']); ?>" onclick="event.stopPropagation(); toggleSidebarDeptMenu(this)" style="background: none; border: none; font-size: 16px; color: var(--muted); cursor: pointer; padding: 6px 10px; display: inline-flex; align-items: center; justify-content: center; outline: none; transition: color 0.15s;">⋮</button>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($showCompanyModules): ?>
        <div class="sb-item <?php echo $activePage=='salary_labor'?'active':''; ?>" style="display:flex; justify-content:space-between; align-items:center; cursor:pointer; padding-right:14px; touch-action: manipulation !important;" 
        <?php if(isSidebarPageLocked('salary_labor')): ?>
            onclick="openSidebarLockPopup('salary_labor', null)"
        <?php else: ?>
            onclick="toggleSalaryDropdown(event)"
        <?php endif; ?>
        title="Staff & Salary">
            <div style="display:flex; align-items:center; gap:12px; flex:1;">
                <span class="ic"><i class="ph ph-address-book"></i></span> <span class="sb-txt">Staff &amp; Salary</span> 
                <?php if(isSidebarPageLocked('salary_labor')): ?>
                <button type="button" class="sb-lock-btn" title="Page is protected - click to unlock"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 18px; height: 18px; display: inline-block; vertical-align: middle;"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg></button>
                <?php endif; ?>
            </div>
            <i class="ph ph-caret-right chev" id="salaryChevron" style="<?php echo $activePage=='salary_labor'?'transform:rotate(90deg);':''; ?>"></i>
        </div>
        <div class="sb-sub" id="salarySub" style="<?php echo $activePage=='salary_labor' ? 'display:block;' : 'display:none;'; ?>">
            <div class="sb-sub-item <?php echo basename($_SERVER['PHP_SELF'])=='employees_list.php' || basename($_SERVER['PHP_SELF'])=='employee_new.php' ?'active':''; ?>" onclick="window.location.href='employees_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Employees</div>
                <a href="employee_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
            <a href="attendance.php" class="sb-sub-item <?php echo $currentPage=='attendance.php' ? 'active' : ''; ?>" style="display:block; text-decoration:none; color:inherit; touch-action: manipulation !important;">Attendance</a>
            <a href="salary_list.php" class="sb-sub-item <?php echo $currentPage=='salary_list.php' ? 'active' : ''; ?>" style="display:block; text-decoration:none; color:inherit; touch-action: manipulation !important;">Salary / Payroll</a>
            <div class="sb-sub-item <?php echo ($currentPage=='advances_list.php' || $currentPage=='advance_new.php') ? 'active' : ''; ?>" onclick="window.location.href='advances_list.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">Employee Advance</div>
                <a href="advance_new.php" onclick="event.stopPropagation();" class="sb-add-btn" style="color:#7a8497;font-size:18px;text-decoration:none;font-weight:700; padding:6px;"><i class="ph ph-plus-circle"></i></a>
            </div>
        </div>

        <!-- 🚀 FIX: Salesman Tracking Anchor and Icon updated to SVG to guarantee it always renders -->
        <a href="salesmen_master.php" class="sb-item <?php echo ($activePage=='salesmen') ? 'active' : ''; ?>" style="touch-action: manipulation !important;" title="Salesman Tracking">
            <span class="ic">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                    <circle cx="12" cy="10" r="3"></circle>
                </svg>
            </span> 
            <span class="sb-txt">Salesman Tracking</span>
        </a>

        <div class="sb-item <?php echo ($activePage=='reports' || $currentPage=='reports.php' || $currentPage=='trial_balance_pl.php' || $currentPage=='gst_return_summary.php' || $currentPage=='aging_report.php' || $currentPage=='day_book.php' || $currentPage=='item_profit_report.php' || $currentPage=='kpi_scorecard.php') ? 'active' : ''; ?>" style="touch-action: manipulation !important; cursor:pointer; display:flex; align-items:center; justify-content:space-between; padding-right:14px;" 
        <?php if(isSidebarPageLocked('reports')): ?>
            onclick="openSidebarLockPopup('reports', null)"
        <?php else: ?>
            onclick="toggleReportsDropdown(event)"
        <?php endif; ?>
        title="Reports & Accounting">
            <div style="display:flex; align-items:center; gap:12px; flex:1;">
                <span class="ic"><i class="ph ph-chart-line-up"></i></span> <span class="sb-txt">Reports &amp; Accounting</span>
                <?php if(isSidebarPageLocked('reports')): ?>
                <button type="button" class="sb-lock-btn" title="Page is protected - click to unlock"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 18px; height: 18px; display: inline-block; vertical-align: middle;"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg></button>
                <?php endif; ?>
            </div>
            <i class="ph ph-caret-right chev" id="reportsChevron" style="<?php echo ($activePage=='reports' || $currentPage=='reports.php' || $currentPage=='trial_balance_pl.php' || $currentPage=='gst_return_summary.php' || $currentPage=='aging_report.php' || $currentPage=='day_book.php' || $currentPage=='item_profit_report.php' || $currentPage=='kpi_scorecard.php') ? 'transform:rotate(90deg);' : ''; ?>"></i>
        </div>
        <div class="sb-sub" id="reportsSub" style="<?php echo ($activePage=='reports' || $currentPage=='reports.php' || $currentPage=='trial_balance_pl.php' || $currentPage=='gst_return_summary.php' || $currentPage=='aging_report.php' || $currentPage=='day_book.php' || $currentPage=='item_profit_report.php' || $currentPage=='kpi_scorecard.php') ? 'display:block;' : 'display:none;'; ?>">
            <a href="reports.php" class="sb-sub-item <?php echo $currentPage=='reports.php' ? 'active' : ''; ?>" style="display:block; text-decoration:none; color:inherit; touch-action: manipulation !important;">📈 All Reports Hub</a>
            <div class="sb-sub-item <?php echo ($currentPage=='trial_balance_pl.php') ? 'active' : ''; ?>" onclick="window.location.href='trial_balance_pl.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">⚖️ Trial Balance &amp; P&amp;L</div>
                <span class="badge" style="background:#3b82f6; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">Live</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='gst_return_summary.php') ? 'active' : ''; ?>" onclick="window.location.href='gst_return_summary.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">🧾 GSTR-1 &amp; GSTR-3B Summary</div>
                <span class="badge" style="background:#eab308; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">GST</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='aging_report.php') ? 'active' : ''; ?>" onclick="window.location.href='aging_report.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">📅 Customer &amp; Vendor Aging</div>
                <span class="badge" style="background:#ef4444; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">Dues</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='day_book.php') ? 'active' : ''; ?>" onclick="window.location.href='day_book.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">📖 Day Book &amp; Cash Flow</div>
                <span class="badge" style="background:#8b5cf6; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">Daily</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='item_profit_report.php') ? 'active' : ''; ?>" onclick="window.location.href='item_profit_report.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">🎯 Item-wise Profit &amp; Margins</div>
                <span class="badge" style="background:#10b981; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">Margin</span>
            </div>
            <div class="sb-sub-item <?php echo ($currentPage=='kpi_scorecard.php') ? 'active' : ''; ?>" onclick="window.location.href='kpi_scorecard.php'" style="display:flex;justify-content:space-between;align-items:center;padding-right:14px; cursor:pointer; touch-action: manipulation !important;">
                <div style="color:inherit;flex:1;">🎯 Monthly KPI Scorecard</div>
                <span class="badge" style="background:#06b6d4; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px;">Goals</span>
            </div>
        </div>

        <?php endif; // end !$sidebarAccessBlocked ?>

        <a href="backup_restore.php" class="sb-item <?php echo ($activePage=='backup_restore' || $currentPage=='backup_restore.php') ? 'active' : ''; ?>" style="touch-action: manipulation !important;" title="Backup & Restore">
            <span class="ic"><i class="ph ph-database"></i></span> <span class="sb-txt">Backup &amp; Restore</span>
        </a>
        <?php endif; ?>
        
        <a href="settings.php" class="sb-item <?php echo ($activePage=='settings' || $currentPage=='settings.php') ? 'active' : ''; ?>" style="touch-action: manipulation !important;" title="Settings">
            <span class="ic"><i class="ph ph-gear"></i></span> <span class="sb-txt">Settings</span>
        </a>
        <a href="plans_pricing.php" class="sb-item <?php echo ($activePage=='plans_pricing' || $currentPage=='plans_pricing.php') ? 'active' : ''; ?>" style="touch-action: manipulation !important;" title="Plans & Pricing">
            <span class="ic"><i class="ph ph-credit-card"></i></span> <span class="sb-txt">Plans &amp; Pricing</span>
        </a>
        
        <a href="contact.php" class="sb-item <?php echo ($activePage=='contact' || $currentPage=='contact.php') ? 'active' : ''; ?>" style="touch-action: manipulation !important;" title="Contact Us">
            <span class="ic"><i class="ph ph-phone-call"></i></span> <span class="sb-txt">Contact Us</span>
        </a>
        
        <div onclick="window.openTechSupportModal();" class="sb-item" style="cursor:pointer; touch-action: manipulation !important;" title="Technical Support">
            <span class="ic">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 18v-6a9 9 0 0 1 18 0v6"></path>
                    <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path>
                </svg>
            </span>
            <span class="sb-txt">Technical Support</span>
        </div>

        <a href="logout.php" class="sb-item" style="touch-action: manipulation !important;" title="Logout">
            <span class="ic"><i class="ph ph-sign-out"></i></span> <span class="sb-txt">Logout</span>
        </a>

        <!-- 🚀 15 DAY TRIAL COUNTDOWN BANNER LOGIC -->
        <?php if ($showTrialBanner): ?>
        <style>
            @keyframes trialBannerIn {
                from { opacity: 0; transform: translateY(8px); }
                to   { opacity: 1; transform: translateY(0); }
            }
            .trial-banner-wrap {
                animation: trialBannerIn 0.45s ease-out;
            }
        </style>
        <div class="trial-banner-wrap" style="margin-top: auto; padding: 16px 16px 12px; border-top: 1px solid rgba(255,255,255,0.06);">
            <a href="plans_pricing.php" style="display: block; text-decoration: none; color: #93c5fd; text-align: left; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                
                <?php if ($trialDaysLeft > 0): ?>
                    <!-- When Trial is Active -->
                    <div style="font-size: 13px; font-weight: 700; color: <?php echo ($trialDaysLeft <= 3) ? '#ef4444' : '#60a5fa'; ?>;">
                        ⏳ <?php echo $trialDaysLeft; ?> days left in trial
                    </div>
                    <?php if ($trialExpiryDate): ?>
                    <div style="font-size: 11px; color: #94a3b8; margin-top: 2px; font-weight: 500;">
                        Expires on <?php echo $trialExpiryDate; ?> — <span style="color: #93c5fd; text-decoration: underline;">Upgrade</span>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- When Trial has Expired (0 Days) -->
                    <div style="font-size: 13px; font-weight: 700; color: #ef4444;">
                        ⚠️ Trial Finished!
                    </div>
                    <?php if ($trialExpiryDate): ?>
                    <div style="font-size: 11px; color: #94a3b8; margin-top: 2px; font-weight: 500;">
                        Expired on <?php echo $trialExpiryDate; ?> — <span style="color: #ef4444; text-decoration: underline;">Renew Now</span>
                    </div>
                    <?php else: ?>
                    <div style="font-size: 11px; color: #94a3b8; margin-top: 2px; font-weight: 500;">
                        <span style="color: #ef4444; text-decoration: underline;">Renew Now</span>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>

            </a>
        </div>
        <?php endif; ?>

        <!-- 🚀 ACTIVE PAID PLAN EXPIRY (1 year / 2 year / manually-set 3 year, etc.) -->
        <?php if ($showPlanBanner): ?>
        <style>
            @keyframes planBannerIn {
                from { opacity: 0; transform: translateY(8px); }
                to   { opacity: 1; transform: translateY(0); }
            }
            .plan-banner-wrap {
                animation: planBannerIn 0.45s ease-out;
            }
        </style>
        <div class="plan-banner-wrap" style="margin-top: auto; padding: 16px 16px 12px; border-top: 1px solid rgba(255,255,255,0.06);">
            <a href="plans_pricing.php" style="display: block; text-decoration: none; color: #93c5fd; text-align: left; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                <div style="font-size: 13px; font-weight: 700; color: <?php echo ($planDaysLeft <= 7) ? '#f59e0b' : '#34d399'; ?>; text-transform: capitalize;">
                    &#10003; <?php echo htmlspecialchars($planBillingPeriod); ?> Plan &mdash; Active
                </div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px; font-weight: 500;">
                    Expires on <?php echo $planExpiryDate; ?> (<?php echo $planDaysLeft; ?> days left)
                </div>
            </a>
        </div>
        <?php endif; ?>

    </nav>
</div>

<!-- TECHNICAL SUPPORT MODAL -->
<style>
    .ts-modal-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px; }
    @media (max-width: 640px) { .ts-modal-grid { grid-template-columns: 1fr; } }
</style>
<div class="modal-backdrop" id="techSupportModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999999;align-items:center;justify-content:center;backdrop-filter:blur(3px);">
    <div class="modal-box" style="background:#fff;border-radius:16px;width:100%;max-width:650px;overflow:hidden; box-sizing: border-box; text-align: left; box-shadow: 0 24px 50px rgba(0,0,0,0.25); margin: 16px;">
        <div style="padding:24px 30px;border-bottom:1px solid #edf2f7;display:flex;justify-content:space-between;align-items:center;background:#f8fafc;">
            <h3 style="margin:0;font-size:18px;font-weight:800;color:#0f172a;display:flex;align-items:center;gap:12px;">
                <div style="background:#eef4ff;color:#2563eb;width:36px;height:36px;border-radius:8px;display:flex;align-items:center;justify-content:center;">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 18v-6a9 9 0 0 1 18 0v6"></path>
                        <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path>
                    </svg>
                </div> 
                Technical Support
            </h3>
            <button type="button" onclick="window.closeTechSupportModal()" style="background:none;border:none;font-size:28px;color:#a0aec0;cursor:pointer;padding:0;line-height:1;transition:color 0.2s; touch-action: manipulation !important;" onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='#a0aec0'">&times;</button>
        </div>
        <div style="padding:30px;">
            <div style="display:flex;align-items:center;gap:20px;margin-bottom:30px;padding-bottom:30px;border-bottom:1px dashed #e2e8f0;">
                <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg, #eef4ff, #dbeafe);display:flex;align-items:center;justify-content:center;color:#2563eb;flex-shrink:0;box-shadow:inset 0 2px 4px rgba(255,255,255,0.8), 0 4px 10px rgba(37,99,235,0.15);">
                    <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </div>
                <div>
                    <div style="font-size:20px;font-weight:800;color:#0f172a;letter-spacing:-0.3px;">Viral Tailor</div>
                    <div style="font-size:14px;font-weight:600;color:#64748b;margin-top:4px;">Senior Software Developer</div>
                </div>
            </div>
            
            <div class="ts-modal-grid">
                <a href="https://wa.me/919157723190" target="_blank" style="display:flex;align-items:center;gap:16px;text-decoration:none;background:#f0fdf4;padding:16px 20px;border-radius:12px;border:1px solid #bbf7d0;transition:transform 0.2s, box-shadow 0.2s; touch-action: manipulation !important;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(22,163,74,0.1)'" onmouseout="this.style.transform='none'; this.style.boxShadow='none'">
                    <div style="color:#16a34a;font-size:28px;display:flex;align-items:center;justify-content:center;">
                        <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/>
                        </svg>
                    </div>
                    <div>
                        <div style="font-size:12px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:0.5px;">WhatsApp / Phone</div>
                        <div style="font-size:16px;font-weight:800;color:#065f46;margin-top:2px;">+91 9157723190</div>
                    </div>
                </a>
                <a href="mailto:viral@successworks.in" style="display:flex;align-items:center;gap:16px;text-decoration:none;background:#fef2f2;padding:16px 20px;border-radius:12px;border:1px solid #fecaca;transition:transform 0.2s, box-shadow 0.2s; touch-action: manipulation !important;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(220,38,38,0.1)'" onmouseout="this.style.transform='none'; this.style.boxShadow='none'">
                    <div style="color:#dc2626;font-size:28px;display:flex;align-items:center;justify-content:center;"><i class="ph ph-envelope-simple"></i></div>
                    <div>
                        <div style="font-size:12px;font-weight:800;color:#dc2626;text-transform:uppercase;letter-spacing:0.5px;">Email Support</div>
                        <div style="font-size:15px;font-weight:800;color:#991b1b;margin-top:2px;">viral@successworks.in</div>
                    </div>
                </a>
            </div>
            
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:24px;">
                <div style="font-size:13px;font-weight:800;color:#334155;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:12px;display:flex;align-items:center;gap:8px;">
                    <i class="ph ph-desktop" style="font-size:18px;color:#475569;"></i> Remote Assistance
                </div>
                <p style="font-size:14px;color:#64748b;margin:0 0 20px 0;line-height:1.6;">For direct system troubleshooting, please download a remote desktop tool on your computer:</p>
                <div style="display:flex;gap:16px;">
                    <a href="https://anydesk.com/en/downloads" target="_blank" style="flex: 1;background:#fff;border:1px solid #ef4444;padding:12px;border-radius:8px;text-align:center;font-size:14px;font-weight:800;color:#ef4444;text-decoration:none;transition:all 0.2s; touch-action: manipulation !important;" onmouseover="this.style.background='#ef4444'; this.style.color='#fff'" onmouseout="this.style.background='#fff'; this.style.color='#ef4444'">AnyDesk</a>
                    <a href="https://www.teamviewer.com/en/download/" target="_blank" style="flex:1;background:#fff;border:1px solid #2563eb;padding:12px;border-radius:8px;text-align:center;font-size:14px;font-weight:800;color:#2563eb;text-decoration:none;transition:all 0.2s; touch-action: manipulation !important;" onmouseover="this.style.background='#2563eb'; this.style.color='#fff'" onmouseout="this.style.background='#fff'; this.style.color='#2563eb'">TeamViewer</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="quickAddDeptModal">
    <div class="modal-box" style="width:420px;">
        <div class="modal-hd">
            <div class="modal-title">Add Department</div>
            <button type="button" class="modal-close" onclick="window.closeQuickAddDeptModal()" style="touch-action: manipulation !important;">&times;</button>
        </div>
        <div class="modal-body">
            <div class="mfg"><label class="req">Department Name</label><input type="text" id="quickDeptName" onkeydown="if(event.key==='Enter'){event.preventDefault();window.saveQuickAddDept();}"></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="window.closeQuickAddDeptModal()" style="touch-action: manipulation !important;">Cancel</button>
            <button type="button" class="btn-save2" id="quickDeptSaveBtn" onclick="window.saveQuickAddDept()" style="touch-action: manipulation !important;">Save</button>
        </div>
    </div>
</div>

<!-- Global Modals for Sidebar Context Menu -->
<div class="modal-backdrop" id="sidebarRenameModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:99999;align-items:center;justify-content:center;">
    <div class="modal-box" style="background:#fff;border-radius:12px;width:100%;max-width:400px;overflow:hidden; box-sizing: border-box; text-align: left;">
        <div style="padding:16px 20px;border-bottom:1px solid #edf2f7;display:flex;justify-content:space-between;align-items:center;">
            <h3 style="margin:0;font-size:15px;font-weight:700;">Rename Department</h3>
            <button type="button" onclick="closeSidebarRenameModal()" style="background:none;border:none;font-size:20px;color:#a0aec0;cursor:pointer; touch-action: manipulation !important;">&times;</button>
        </div>
        <div style="padding:20px;">
            <label style="font-size:11px;color:var(--muted);font-weight:600;display:block;margin-bottom:5px;text-transform:uppercase;">Department Name *</label>
            <input type="text" id="sidebarRenameInput" style="width:100%;border:1px solid var(--border);border-radius:6px;padding:9px 10px;font-size:13px;box-sizing:border-box;" onkeydown="if(event.key==='Enter'){event.preventDefault();document.getElementById('sidebarSaveRenameBtn').click();}">
        </div>
        <div style="padding:14px 20px;background:#f7fafc;border-top:1px solid #edf2f7;display:flex;justify-content:flex-end;gap:12px;">
            <button type="button" class="btn-cancel" onclick="closeSidebarRenameModal()" style="touch-action: manipulation !important;">Cancel</button>
            <button type="button" class="btn-save2" id="sidebarSaveRenameBtn" style="touch-action: manipulation !important;">Save</button>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="sidebarDeleteModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:99999;align-items:center;justify-content:center;">
    <div class="modal-box" style="background:#fff;border-radius:12px;width:100%;max-width:380px;overflow:hidden;text-align:center;padding:26px 20px; box-sizing: border-box;">
        <h3 style="margin:0 0 10px 0; font-size: 16px;">🗑️  Delete Department?</h3>
        <p id="sidebarDeleteModalText" style="color:var(--muted);font-size:13px;margin: 0 0 20px 0; line-height: 1.4;">This will permanently delete the department and all its production entries.</p>
        <div style="display:flex;justify-content:center;gap:12px;">
            <button type="button" class="btn-cancel" onclick="closeSidebarDeleteModal()" style="touch-action: manipulation !important;">Cancel</button>
            <button type="button" id="sidebarConfirmDeleteBtn" style="padding:10px 24px; border:none; background:#dc2626; color:#fff; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px; touch-action: manipulation !important;">Yes, Delete</button>
        </div>
    </div>
</div>

<div id="sidebarDeptActionDropdown" style="display: none; position: fixed; width: 130px; background: #fff; border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 999999; overflow: hidden; text-align: left;">
    <button type="button" onclick="event.stopPropagation(); triggerSidebarRename()" style="display: flex; align-items: center; width: 100%; padding: 8px 12px; font-size: 12.5px; font-weight: 600; color: var(--text); border: none; background: none; cursor: pointer; text-align: left; font-family: inherit; transition: background 0.1s; touch-action: manipulation !important;" onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">✏️  Rename</button>
    <button type="button" onclick="event.stopPropagation(); triggerSidebarDelete()" style="display: flex; align-items: center; width: 100%; padding: 8px 12px; font-size: 12.5px; font-weight: 600; color: #dc2626; border: none; background: none; cursor: pointer; text-align: left; border-top: 1px solid #f3f4f6; font-family: inherit; transition: background 0.1s; touch-action: manipulation !important;" onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">🗑️  Delete</button>
</div>

<!-- Mfg Item 3-dot floating menu -->
<div id="mfgItemActionDropdown" style="display: none; position: fixed; width: 130px; background: #fff; border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 999999; overflow: hidden; text-align: left;">
    <button type="button" onclick="event.stopPropagation(); triggerMfgItemEdit()" style="display: flex; align-items: center; width: 100%; padding: 8px 12px; font-size: 12.5px; font-weight: 600; color: var(--text); border: none; background: none; cursor: pointer; text-align: left; font-family: inherit; touch-action: manipulation !important;" onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">✏️  Edit</button>
    <button type="button" onclick="event.stopPropagation(); triggerMfgItemDelete()" style="display: flex; align-items: center; width: 100%; padding: 8px 12px; font-size: 12.5px; font-weight: 600; color: #dc2626; border: none; background: none; cursor: pointer; text-align: left; border-top: 1px solid #f3f4f6; font-family: inherit; touch-action: manipulation !important;" onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'">🗑️  Delete</button>
</div>

<!-- Mfg Item Delete Confirmation Modal -->
<div id="mfgItemDeleteModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999999; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; width:100%; max-width:360px; padding:26px 20px; box-sizing:border-box; text-align:center; margin: 20px;">
        <div style="font-size:2rem; margin-bottom:10px;">🗑️ </div>
        <h3 style="margin:0 0 8px 0; font-size:15px; font-weight:700;">Delete Item?</h3>
        <p id="mfgItemDeleteText" style="color:#64748b; font-size:13px; margin:0 0 20px 0; line-height:1.4;"></p>
        <div style="display:flex; justify-content:center; gap:12px;">
            <button type="button" onclick="document.getElementById('mfgItemDeleteModal').style.display='none'" style="padding:8px 20px; border:1px solid var(--border); border-radius:7px; background:#fff; font-size:13px; font-weight:600; cursor:pointer; font-family:inherit;">Cancel</button>
            <button type="button" id="mfgItemConfirmDeleteBtn" style="padding:8px 20px; border:none; border-radius:7px; background:#dc2626; color:#fff; font-size:13px; font-weight:600; cursor:pointer; font-family:inherit;">Yes, Delete</button>
        </div>
    </div>
</div>

<!-- Add Department Modal (Product Manufacturing) -->
<div id="mfgAddDeptModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:9999999; align-items:center; justify-content:center;" onclick="if(event.target===this) closeMfgAddDeptModal()">
    <div style="background:#fff; border-radius:14px; width:100%; max-width:380px; overflow:hidden; box-shadow:0 20px 60px rgba(0,0,0,0.25); margin:20px;">
        <div style="padding:18px 20px 14px; border-bottom:1px solid #edf2f7; display:flex; justify-content:space-between; align-items:center;">
            <h3 style="margin:0; font-size:15px; font-weight:700; color:#1e293b;">Add Department</h3>
            <button type="button" onclick="closeMfgAddDeptModal()" style="background:none; border:none; font-size:22px; color:#a0aec0; cursor:pointer; padding:0; line-height:1;">&#x2715;</button>
        </div>
        <div style="padding:20px;">
            <label style="font-size:11px; color:#64748b; font-weight:700; display:block; margin-bottom:6px; text-transform:uppercase; letter-spacing:.5px;">Department Name *</label>
            <input type="text" id="mfgAddDeptNameInput" placeholder="e.g. Cutting, Stitching, Packing..." autocomplete="off"
                style="width:100%; border:1.5px solid #e2e8f0; border-radius:8px; padding:10px 12px; font-size:13.5px; box-sizing:border-box; font-family:inherit; outline:none;"
                onfocus="this.style.borderColor='#3b82f6'" onblur="this.style.borderColor='#e2e8f0'"
                onkeydown="if(event.key==='Enter') saveMfgAddDept()">
            <div id="mfgAddDeptError" style="display:none; color:#dc2626; font-size:12px; margin-top:8px; font-weight:600;"></div>
        </div>
        <div style="padding:14px 20px 18px; background:#f8fafc; border-top:1px solid #edf2f7; display:flex; justify-content:flex-end; gap:10px;">
            <button type="button" onclick="closeMfgAddDeptModal()" style="padding:8px 18px; border:1px solid #e2e8f0; border-radius:8px; background:#fff; font-size:13px; font-weight:600; cursor:pointer; font-family:inherit; color:#374151;">Cancel</button>
            <button type="button" id="mfgAddDeptSaveBtn" onclick="saveMfgAddDept()" style="padding:8px 22px; border:none; border-radius:8px; background:#3b82f6; color:#fff; font-size:13px; font-weight:600; cursor:pointer; font-family:inherit;">Create</button>
        </div>
    </div>
</div>
<script>
window.openMfgAddDeptModal = function() {
    var m = document.getElementById('mfgAddDeptModal');
    var i = document.getElementById('mfgAddDeptNameInput');
    var e = document.getElementById('mfgAddDeptError');
    var b = document.getElementById('mfgAddDeptSaveBtn');
    if (i) i.value = '';
    if (e) { e.style.display = 'none'; e.textContent = ''; }
    if (b) { b.disabled = false; b.textContent = 'Create'; }
    if (m) { m.style.display = 'flex'; setTimeout(function() { if (i) i.focus(); }, 80); }
};
window.closeMfgAddDeptModal = function() {
    var m = document.getElementById('mfgAddDeptModal');
    if (m) m.style.display = 'none';
};
window.saveMfgAddDept = function() {
    var i = document.getElementById('mfgAddDeptNameInput');
    var e = document.getElementById('mfgAddDeptError');
    var b = document.getElementById('mfgAddDeptSaveBtn');
    var n = i ? i.value.trim() : '';
    if (!n) {
        if (e) { e.textContent = 'Please enter a department name.'; e.style.display = 'block'; }
        if (i) i.focus();
        return;
    }
    if (b) { b.disabled = true; b.textContent = 'Creating...'; }
    if (e) e.style.display = 'none';
    var fd = new FormData();
    fd.append('name', n);
    fetch('ajax_create_mfg_dept.php', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (d.success) {
                window.closeMfgAddDeptModal();
                window.location.href = 'product_costing.php?item_id=' + d.id;
            } else {
                if (e) { e.textContent = d.error || 'Could not create department.'; e.style.display = 'block'; }
                if (b) { b.disabled = false; b.textContent = 'Create'; }
            }
        })
        .catch(function() {
            if (e) { e.textContent = 'Network error. Please try again.'; e.style.display = 'block'; }
            if (b) { b.disabled = false; b.textContent = 'Create'; }
        });
};
</script>

<script>
/* 🚀 GLOBAL ANIMATED CHIP BUTTONS ENGINE 🚀 */
document.addEventListener('DOMContentLoaded', function() {
    const actionElements = document.querySelectorAll('button, a.btn, a.btn-outline, button.btn, button.btn-outline, input[type="submit"]');
    let footersToAlign = new Set();
    
    actionElements.forEach(el => {
        // 🚀 FIX: Ignore topbar, export toolbar, report headers, AND WhatsApp Connect Header
        if (el.closest('.export-toolbar') || el.closest('.topbar-actions') || el.closest('.vy-top-filter-bar') || el.closest('.rep-export-btns') || el.closest('.wa-app-header') || el.classList.contains('wa-btn-danger')) return;

        const text = (el.textContent || '').replace(/[^a-zA-Z]/g, '').toLowerCase(); 
        const val = (el.value || '').toLowerCase();
        const onclick = (el.getAttribute('onclick') || '').toLowerCase();
        
        // 🚀 FIX: Explicitly ignore any disconnect / logout buttons
        if (onclick.includes('disconnect') || onclick.includes('logout')) return;

        const isShare = (text === 'share' || onclick.includes('shareviawhatsapp') || (onclick.includes('share') && !onclick.includes('report')));
        const isPrint = (text === 'print' || val === 'print' || (onclick.includes('print') && !onclick.includes('report')));
        
        if (isShare && !el.classList.contains('btn-expand')) {
            el.className = 'btn-expand btn-share';
            el.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" /></svg><span>Share</span>';
            if(el.parentElement) footersToAlign.add(el.parentElement);
        } else if (isPrint && !el.classList.contains('btn-expand')) {
            if (el.tagName === 'INPUT') {
                const newBtn = document.createElement('button');
                newBtn.type = 'submit';
                newBtn.name = el.name;
                newBtn.value = el.value;
                newBtn.className = 'btn-expand btn-print';
                newBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg><span>Print</span>';
                el.parentNode.replaceChild(newBtn, el);
                if(newBtn.parentElement) footersToAlign.add(newBtn.parentElement);
            } else {
                el.className = 'btn-expand btn-print';
                el.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg><span>Print</span>';
                if(el.parentElement) footersToAlign.add(el.parentElement);
            }
        }
    });

    footersToAlign.forEach(parent => {
        parent.style.display = 'flex';
        parent.style.alignItems = 'center';
        parent.style.justifyContent = 'flex-end';
        parent.style.gap = '12px';
        parent.style.flexWrap = 'wrap'; 
        if (!parent.style.marginTop) parent.style.marginTop = '15px'; 
        
        const saveBtn = parent.querySelector('button.btn-red, input[type="submit"]:not(.btn-print), button[type="submit"]:not(.btn-print), button.btn-save2, button[onclick*="save"]');
        if (saveBtn && (saveBtn.textContent || saveBtn.value || '').toLowerCase().includes('save')) {
            saveBtn.style.height = '42px';
            saveBtn.style.borderRadius = '100px'; 
            saveBtn.style.padding = '0 28px';
            saveBtn.style.display = 'flex';
            saveBtn.style.alignItems = 'center';
            saveBtn.style.margin = '0'; 
            saveBtn.style.fontSize = '13.5px';
        }
    });
});
</script>

<style>
/* 🚀 IRONCLAD CSS OVERRIDE TO DEFEAT APP-LAYOUT.CSS */
html body .app .main .content button.btn-expand[onclick],
html body .app .main .content button.btn-expand[name],
html body .app .main .content a.btn-expand[href],
html body .app .main .content button[type="submit"].btn-expand,
html body .app .main .content .btn-expand {
    display: inline-flex !important;
    flex-direction: row !important; 
    align-items: center !important;
    justify-content: flex-start !important;
    height: 42px !important;
    width: 42px !important; 
    border-radius: 100px !important;
    border: none !important;
    color: #fff !important;
    cursor: pointer !important;
    overflow: hidden !important;
    transition: width 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s, background 0.2s, transform 0.2s !important;
    box-shadow: 0 4px 10px rgba(0,0,0,0.12) !important;
    padding: 0 !important;
    white-space: nowrap !important;
    text-decoration: none !important;
    box-sizing: border-box !important;
    transform: scale(1) !important; 
    font-family: inherit !important;
    margin: 0 !important;
}

html body .app .main .content button.btn-expand[onclick] svg,
html body .app .main .content button.btn-expand[name] svg,
html body .app .main .content a.btn-expand[href] svg,
html body .app .main .content button[type="submit"].btn-expand svg,
html body .app .main .content .btn-expand svg,
html body .app .main .content button.btn-expand[onclick] i,
html body .app .main .content button.btn-expand[name] i,
html body .app .main .content a.btn-expand[href] i,
html body .app .main .content button[type="submit"].btn-expand i,
html body .app .main .content .btn-expand i {
    width: 42px !important;
    min-width: 42px !important;
    height: 18px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    flex-shrink: 0 !important;
    margin: 0 !important;
    color: #fff !important; 
}

html body .app .main .content button.btn-expand[onclick] span,
html body .app .main .content button.btn-expand[name] span,
html body .app .main .content a.btn-expand[href] span,
html body .app .main .content button[type="submit"].btn-expand span,
html body .app .main .content .btn-expand span {
    font-size: 13.5px !important;
    font-weight: 700 !important;
    opacity: 0 !important;
    transform: translateX(-10px) !important;
    transition: opacity 0.2s ease, transform 0.3s ease !important;
    pointer-events: none !important;
    color: #fff !important;
    margin: 0 !important;
    padding: 0 !important;
    line-height: 1 !important;
}

/* Hover expansion */
html body .app .main .content button.btn-expand[onclick]:hover,
html body .app .main .content button.btn-expand[name]:hover,
html body .app .main .content a.btn-expand[href]:hover,
html body .app .main .content button[type="submit"].btn-expand:hover,
html body .app .main .content .btn-expand:hover {
    width: 110px !important;
    box-shadow: 0 6px 14px rgba(0,0,0,0.18) !important;
    transform: translateY(-2px) !important;
}

html body .app .main .content button.btn-expand[onclick]:hover span,
html body .app .main .content button.btn-expand[name]:hover span,
html body .app .main .content a.btn-expand[href]:hover span,
html body .app .main .content button[type="submit"].btn-expand:hover span,
html body .app .main .content .btn-expand:hover span {
    opacity: 1 !important;
    transform: translateX(0) !important;
    padding-right: 16px !important;
}

/* Color Classes */
html body .app .main .content button.btn-share,
html body .app .main .content a.btn-share,
html body .app .main .content .btn-share { background: #10b981 !important; }

html body .app .main .content button.btn-share:hover,
html body .app .main .content a.btn-share:hover,
html body .app .main .content .btn-share:hover { background: #059669 !important; }

html body .app .main .content button.btn-print,
html body .app .main .content a.btn-print,
html body .app .main .content .btn-print { background: #3b82f6 !important; }

html body .app .main .content button.btn-print:hover,
html body .app .main .content a.btn-print:hover,
html body .app .main .content .btn-print:hover { background: #2563eb !important; }

/* 🚀 Dashboard back button — injected into every page's .topbar-actions */
#sidebarDashboardBtn { 
    background: #ffffff !important; 
    color: #0f172a !important; 
    border: 1px solid #cbd5e1 !important; 
    box-shadow: 0 1px 2px rgba(0,0,0,0.05) !important; 
    margin: 0 auto 0 0 !important; 
    font-weight: 700 !important; 
    padding: 8px 16px !important; 
    border-radius: 8px !important; 
    transition: all 0.2s !important; 
    display: inline-flex !important; 
    align-items: center !important; 
    font-size: 13.5px !important;
    text-decoration: none !important;
}
#sidebarDashboardBtn:hover { 
    background: #f8fafc !important; 
    border-color: #94a3b8 !important; 
}

@media screen and (max-width: 768px) {
    html body .app .main .topbar { flex-wrap: wrap !important; height: auto !important; padding: 12px !important; gap: 10px !important; }
    html body .app .main .topbar .topbar-title { width: 100% !important; }
    html body .app .main .topbar .topbar-actions { flex-wrap: wrap !important; width: 100% !important; gap: 8px !important; }
    html body .app .main .topbar .topbar-actions > * { flex: 1 1 auto !important; }
    #sidebarDashboardBtn {
        margin: 0 !important;
        width: 100% !important;
        justify-content: center !important;
    }
}
</style>

<script>
(function () {
    var currentFile = window.location.pathname.split('/').pop();
    if (currentFile === 'dashboard.php' || currentFile === '') return;

    document.addEventListener('DOMContentLoaded', function () {
        var topbar = document.querySelector('.topbar');
        if (!topbar || document.getElementById('sidebarDashboardBtn')) return;

        var actionsBar = document.querySelector('.topbar-actions');
        if (!actionsBar) {
            actionsBar = document.createElement('div');
            actionsBar.className = 'topbar-actions';
            topbar.appendChild(actionsBar);
        }

        var btn = document.createElement('button');
        btn.id = 'sidebarDashboardBtn';
        btn.type = 'button';
        btn.className = 'btn';
        btn.innerHTML = '<span style="margin-right:4px;">&larr;</span> Dashboard';
        btn.onclick = function () { window.location.href = 'dashboard.php'; };

        actionsBar.insertBefore(btn, actionsBar.firstChild);
    });
})();
</script>

<script>
function fixActionMenuIcons() {
    const items = document.querySelectorAll('.am-dropdown a, .am-dropdown button, .action-dropdown-menu a, .action-dropdown-menu button, .am-safe-item');
    
    items.forEach(el => {
        if (el.dataset.iconFixed) return; 
        el.dataset.iconFixed = "true";

        let first = el.firstChild;
        if (!first) return;

        if (first.nodeType === Node.TEXT_NODE) {
            let text = first.nodeValue.trim();
            if (text !== '') {
                let span = document.createElement('span');
                span.className = 'am-fixed-icon';
                span.textContent = text;
                el.replaceChild(span, first);
            } else if (el.childNodes.length > 1) {
                let second = el.childNodes[1];
                if (second.nodeType === Node.ELEMENT_NODE && (second.tagName === 'I' || second.tagName === 'SVG')) {
                    second.classList.add('am-fixed-icon');
                }
            }
        } 
        else if (first.nodeType === Node.ELEMENT_NODE && (first.tagName === 'I' || first.tagName === 'SVG')) {
            first.classList.add('am-fixed-icon');
        }
    });
}

document.addEventListener('DOMContentLoaded', fixActionMenuIcons);
document.addEventListener('click', function() { setTimeout(fixActionMenuIcons, 10); });

function toggleDesktopSidebar() {
    if (window.innerWidth <= 768) return; 
    
    const sb = document.getElementById('appSidebar');
    const isCollapsing = !document.body.classList.contains('sidebar-is-collapsed');
    const appContainer = document.querySelector('.app');
    
    if (isCollapsing) {
        document.body.classList.add('sidebar-is-collapsed');
        if (appContainer) appContainer.classList.add('is-collapsed');
        sb.classList.add('collapsed');
        
        document.querySelectorAll('.sb-sub').forEach(sub => sub.style.display = 'none');
        document.querySelectorAll('.chev').forEach(c => c.style.transform = 'rotate(0deg)');
    } else {
        document.body.classList.remove('sidebar-is-collapsed');
        if (appContainer) appContainer.classList.remove('is-collapsed');
        sb.classList.remove('collapsed');
        
        window.sanitizeAccordionState();
    }
    
    localStorage.setItem('sidebar_collapsed', isCollapsing);
}

window.toggleAccordion = function(subId, chevId, event) {
    window.__sidebarSyncedOnce = true;
    const s = document.getElementById(subId);
    const c = document.getElementById(chevId);
    const isOpening = s && s.style.display !== 'block';
    
    const isCollapsed = window.innerWidth > 768 && document.body.classList.contains('sidebar-is-collapsed');
    
    const allSubs = ['partiesSub', 'itemsSub', 'saleSub', 'purchaseSub', 'cashBankSub', 'costingSub', 'productionSub', 'salarySub', 'reportsSub'];
    const allChevs = ['partiesChevron', 'itemsChevron', 'saleChevron', 'purchaseChevron', 'cashBankChevron', 'costingChevron', 'productionChevron', 'salaryChevron', 'reportsChevron'];
    
    for (let i = 0; i < allSubs.length; i++) {
        if (allSubs[i] !== subId) {
            const elS = document.getElementById(allSubs[i]);
            const elC = document.getElementById(allChevs[i]);
            if (elS) elS.style.display = 'none';
            if (elC) elC.style.transform = 'rotate(0deg)';
        }
    }
    
    if (s) {
        if (isOpening) {
            s.style.display = 'block';
            
            if (isCollapsed && event && event.currentTarget) {
                const item = event.currentTarget;
                const rect = item.getBoundingClientRect();
                let top = rect.top;
                const subHeight = s.offsetHeight || 250;
                const winHeight = window.innerHeight;
                
                if (top + subHeight > winHeight - 20) top = winHeight - subHeight - 20;
                if (top < 20) top = 20;
                
                s.style.top = top + 'px';
            }
        } else {
            s.style.display = 'none';
        }
    }
    
    if (c) c.style.transform = isOpening ? 'rotate(90deg)' : 'rotate(0deg)';
};

window.togglePartiesDropdown = function(e) { window.toggleAccordion('partiesSub', 'partiesChevron', e); };
window.toggleItemsDropdown = function(e) { window.toggleAccordion('itemsSub', 'itemsChevron', e); };
window.toggleSaleDropdown = function(e) { window.toggleAccordion('saleSub', 'saleChevron', e); };
window.togglePurchaseDropdown = function(e) { window.toggleAccordion('purchaseSub', 'purchaseChevron', e); };
window.toggleSalaryDropdown = function(e) { window.toggleAccordion('salarySub', 'salaryChevron', e); };
window.toggleCashBankDropdown = function(e) { window.toggleAccordion('cashBankSub', 'cashBankChevron', e); };
window.toggleCostingDropdown = function(e) { window.toggleAccordion('costingSub', 'costingChevron', e); };
window.toggleProductionDropdown = function(e) { window.toggleAccordion('productionSub', 'productionChevron', e); };
window.toggleReportsDropdown = function(e) { window.toggleAccordion('reportsSub', 'reportsChevron', e); };
window.toggleMfgDropdown = function(e) {
    if (e) { e.stopPropagation(); e.preventDefault(); }
    var sub = document.getElementById('mfgSub');
    var chev = document.getElementById('mfgChevron');
    if (!sub) return;
    var isOpen = sub.style.display === 'block';
    sub.style.display = isOpen ? 'none' : 'block';
    if (chev) chev.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(90deg)';
};

document.addEventListener('click', function(e) {
    const isMobile = window.innerWidth <= 768;
    const isCollapsed = !isMobile && document.body.classList.contains('sidebar-is-collapsed');

    if (isMobile) {
        const sidebar = document.getElementById('appSidebar');
        if (!sidebar) return;

        if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && !e.target.closest('.mobile-hamburger')) {
            window.closeMobileSidebar();
        }

        const clickedSubItem = e.target.closest('.sb-sub-item') || e.target.closest('.sb-add-btn') || e.target.closest('a.sb-item:not([onclick*="toggle"])');
        
        if (clickedSubItem && sidebar.contains(clickedSubItem)) {
            sidebar.style.setProperty('transition', 'transform 0.1s linear', 'important');
            window.closeMobileSidebar();
            setTimeout(() => sidebar.style.removeProperty('transition'), 200);
        }
        return; 
    }

    if (isCollapsed) {
        const clickedSubItem = e.target.closest('.sb-sub-item') || e.target.closest('.sb-add-btn') || e.target.closest('a.sb-item:not([onclick*="toggle"])');
        
        if (clickedSubItem && clickedSubItem.closest('#appSidebar')) {
            document.querySelectorAll('.sb-sub').forEach(sub => sub.style.display = 'none');
            document.querySelectorAll('.chev').forEach(c => c.style.transform = 'rotate(0deg)');
            return;
        }

        const item = e.target.closest('.sb-item');
        if (!item && !e.target.closest('.sb-sub')) {
            document.querySelectorAll('.sb-sub').forEach(sub => sub.style.display = 'none');
            document.querySelectorAll('.chev').forEach(c => c.style.transform = 'rotate(0deg)');
        }
    }
}, true);

window.openMobileSidebarAndSync = function () {
    const sb = document.getElementById('appSidebar');
    const ov = document.getElementById('mobileOverlay');
    if (sb) sb.classList.add('open');
    if (ov) ov.classList.add('open');
    
    if (!window.__sidebarSyncedOnce) {
        window.__sidebarSyncedOnce = true;
        window.sanitizeAccordionState(); 
    }
};

window.closeMobileSidebar = function() {
    const sb = document.getElementById('appSidebar');
    const ov = document.getElementById('mobileOverlay');
    if (sb) sb.classList.remove('open');
    if (ov) ov.classList.remove('open');
};

window.sanitizeAccordionState = function() {
    if (window.innerWidth > 768 && document.body.classList.contains('sidebar-is-collapsed')) {
        return;
    }

    const allSubs = ['partiesSub', 'itemsSub', 'saleSub', 'purchaseSub', 'cashBankSub', 'costingSub', 'productionSub', 'salarySub', 'reportsSub'];
    const allChevs = ['partiesChevron', 'itemsChevron', 'saleChevron', 'purchaseChevron', 'cashBankChevron', 'costingChevron', 'productionChevron', 'salaryChevron', 'reportsChevron'];
    
    let activeSubId = null;
    for (let i = 0; i < allSubs.length; i++) {
        const sub = document.getElementById(allSubs[i]);
        if (sub) {
            const hasActiveChild = sub.querySelector('.active') !== null;
            const isPHPExpanded = sub.style.display === 'block';
            if (hasActiveChild || isPHPExpanded) {
                activeSubId = allSubs[i];
                break;
            }
        }
    }
    
    if (!activeSubId) return; 
    
    for (let i = 0; i < allSubs.length; i++) {
        const s = document.getElementById(allSubs[i]);
        const c = document.getElementById(allChevs[i]);
        const shouldBeOpen = (allSubs[i] === activeSubId);
        
        if (s) s.style.display = shouldBeOpen ? 'block' : 'none';
        if (c) c.style.transform = shouldBeOpen ? 'rotate(90deg)' : 'rotate(0deg)';
    }
};

(function() {
    if (localStorage.getItem('sidebar_collapsed') === 'true' && window.innerWidth > 768) {
        document.body.classList.add('sidebar-is-collapsed');
        const appContainer = document.querySelector('.app');
        if (appContainer) appContainer.classList.add('is-collapsed');
        
        const sb = document.getElementById('appSidebar');
        if (sb) {
            sb.classList.add('collapsed');
            const subs = sb.querySelectorAll('.sb-sub');
            for (let i = 0; i < subs.length; i++) {
                subs[i].style.display = 'none';
            }
        }
    }

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
            return;
        }
    });

    window.addEventListener('pageshow', sanitizeAccordionState);
    
    window.openTechSupportModal = function() {
        document.getElementById('techSupportModal').style.display = 'flex';
        if (window.innerWidth <= 768) closeMobileSidebar();
    };
    
    window.closeTechSupportModal = function() {
        document.getElementById('techSupportModal').style.display = 'none';
    };
    
    window.addEventListener('click', function(e) { 
        document.querySelectorAll('.action-dropdown-menu').forEach(m => { if(m) m.style.display = 'none'; }); 
        if (e.target.id === 'techSupportModal') closeTechSupportModal();
    });

    window.openQuickAddDeptModal = function(){ 
        const n = document.getElementById('quickDeptName'); if(n) n.value = ''; 
        const m = document.getElementById('quickAddDeptModal'); if(m) m.classList.add('open'); 
        setTimeout(() => { if(n) n.focus(); }, 50); 
    };
    
    window.closeQuickAddDeptModal = function(){ 
        const m = document.getElementById('quickAddDeptModal'); if(m) m.classList.remove('open'); 
    };
    
    window.saveQuickAddDept = function(){
        const n = document.getElementById('quickDeptName');
        if (!n || !n.value.trim()) return;
        const fd = new FormData(); fd.append('department_name', n.value.trim());
        fetch('save_department.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    const deptSelect = document.getElementById('productionDeptId');
                    if (deptSelect) {
                        const opt = document.createElement('option');
                        opt.value = d.id;
                        opt.textContent = d.name;
                        opt.selected = true;
                        deptSelect.appendChild(opt);
                        window.closeQuickAddDeptModal();
                    } else {
                        location.reload();
                    }
                } else {
                    alert(d.error || "Error adding department");
                }
            })
            .catch(e => {
                alert("Network error occurred.");
            });
    };

    let selectedSidebarDeptId = null;
    let selectedSidebarDeptName = "";

    window.toggleSidebarDeptMenu = function(btn) {
        const menu = document.getElementById('sidebarDeptActionDropdown');
        const isCurrentlyOpen = menu.style.display === 'block' && menu.dataset.triggerId === btn.dataset.id;
        
        if (isCurrentlyOpen) {
            menu.style.display = 'none';
            menu.removeAttribute('data-trigger-id');
            return;
        }
        
        const rect = btn.getBoundingClientRect();
        menu.style.display = 'block';
        menu.style.position = 'fixed';
        menu.style.left = (rect.right - 130) + 'px';
        menu.style.top = (rect.bottom + 4) + 'px';
        menu.style.zIndex = '999999';
        
        menu.dataset.triggerId = btn.dataset.id;
        menu.dataset.id = btn.dataset.id;
        menu.dataset.name = btn.dataset.name;
    };

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dept-sb-dots')) {
            const menu = document.getElementById('sidebarDeptActionDropdown');
            if (menu) {
                menu.style.display = 'none';
                menu.removeAttribute('data-trigger-id');
            }
        }
    });

    window.triggerSidebarRename = function() {
        const menu = document.getElementById('sidebarDeptActionDropdown');
        const id = menu.dataset.id;
        const name = menu.dataset.name;
        if (!id) return;
        
        selectedSidebarDeptId = id;
        selectedSidebarDeptName = name;
        
        const input = document.getElementById('sidebarRenameInput');
        if (input) input.value = name;
        document.getElementById('sidebarRenameModal').style.display = 'flex';
        menu.style.display = 'none';
        menu.removeAttribute('data-trigger-id');
        setTimeout(() => { if(input) input.focus(); }, 50);
    };

    window.closeSidebarRenameModal = function() {
        document.getElementById('sidebarRenameModal').style.display = 'none';
    };

    window.triggerSidebarDelete = function() {
        const menu = document.getElementById('sidebarDeptActionDropdown');
        const id = menu.dataset.id;
        const name = menu.dataset.name;
        if (!id) return;
        
        selectedSidebarDeptId = id;
        selectedSidebarDeptName = name;
        
        const text = document.getElementById('sidebarDeleteModalText');
        if (text) text.innerHTML = 'This will permanently delete the department <strong>' + name + '</strong> and all its production entries.';
        document.getElementById('sidebarDeleteModal').style.display = 'flex';
        menu.style.display = 'none';
        menu.removeAttribute('data-trigger-id');
    };

    window.closeSidebarDeleteModal = function() {
        document.getElementById('sidebarDeleteModal').style.display = 'none';
    };

    document.addEventListener('DOMContentLoaded', function() {
        const sidebarSaveRenameBtn = document.getElementById('sidebarSaveRenameBtn');
        if (sidebarSaveRenameBtn) {
            sidebarSaveRenameBtn.addEventListener('click', function() {
                const input = document.getElementById('sidebarRenameInput');
                if (!input) return;
                const name = input.value.trim();
                if (!name) { alert('Please enter a department name.'); return; }
                const fd = new FormData();
                fd.append('id', selectedSidebarDeptId);
                fd.append('department_name', name);
                fetch('update_department.php', { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(data => { if (data.success) location.reload(); else alert('Could not rename: ' + (data.error || 'Unknown error')); });
            });
        }

        const sidebarConfirmDeleteBtn = document.getElementById('sidebarConfirmDeleteBtn');
        if (sidebarConfirmDeleteBtn) {
            sidebarConfirmDeleteBtn.addEventListener('click', function() {
                if (!selectedSidebarDeptId) return;
                const fd = new FormData();
                fd.append('id', selectedSidebarDeptId);
                fd.append('module', 'department');
                fetch('delete_record.php', { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(data => { if (data.success) window.location.href = 'production_list.php'; else alert('Could not delete department.'); });
            });
        }
    });

    window.exportTableToCSV = function(filename) {
        const table = document.querySelector('table:not([style*="display: none"])');
        if (!table) return alert('No table data layout context detected on this screen.');
        let csvContent = "";
        const rows = table.querySelectorAll('tr');
        for (let i = 0; i < rows.length; i++) {
            let rowData = [];
            const cols = rows[i].querySelectorAll('td, th');
            for (let j = 0; j < cols.length; j++) {
                if (cols[j].innerText.trim().toLowerCase() === "action" || cols[j].classList.contains('am-wrap') || cols[j].querySelector('.am-trigger') || cols[j].querySelector('button')) continue;
                rowData.push('"' + cols[j].innerText.trim().replace(/"/g, '""') + '"');
            }
            if (rowData.length > 0) csvContent += rowData.join(",") + "\n";
        }
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement("a"); link.href = URL.createObjectURL(blob); link.download = filename || "export_summary.csv";
        document.body.appendChild(link); link.click(); document.body.removeChild(link);
    };

    document.addEventListener("DOMContentLoaded", function() {
        try {
            if (localStorage.getItem('sw_auto_backup') === 'true') {
                const today = new Date().toISOString().split('T')[0];
                if (localStorage.getItem('sw_last_backup') !== today) {
                    localStorage.setItem('sw_last_backup', today);
                    const iframe = document.createElement('iframe'); 
                    iframe.style.display = 'none'; 
                    iframe.title = 'Database Backup Runner'; 
                    iframe.src = 'backup_export.php'; 
                    document.body.appendChild(iframe);
                }
            }
        } catch(e) {}
    });

    let swHeavyLoaded = false;
    
    function loadHeavyTasks() {
        if (swHeavyLoaded) return;
        swHeavyLoaded = true;

        setTimeout(function() {
            try {
                const regex = /\(\s*(BAG|BAGS|BOX|BTL|BDL|KG|PCS|MTR|LTR|NONE)\s*\)/gi;
                const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, null, false);
                let node;
                while ((node = walker.nextNode())) {
                    if (regex.test(node.nodeValue)) {
                        node.nodeValue = node.nodeValue.replace(regex, '').trim();
                    }
                }
            } catch(e) {}

        }, 100);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', loadHeavyTasks);
    } else {
        loadHeavyTasks();
    }
})(); 
</script>
<script src="table_filter.js?v=1.2" defer></script>

<script>
(function () {
    function isMobile() {
        return window.matchMedia('(max-width: 768px)').matches;
    }

    function syncHamburgerVisibility() {
        const hamburger = document.querySelector('.mobile-hamburger');
        if (!hamburger) return;

        if (!isMobile()) {
            hamburger.style.removeProperty('display');
            return;
        }

        const anyModalOpen = !!document.querySelector(
            '.modal-backdrop.open, .modal-overlay.open, .am-overlay.open'
        );
        const sidebarOpen = document.getElementById('appSidebar')?.classList.contains('open');

        if (anyModalOpen || sidebarOpen) {
            hamburger.style.display = 'none';
        } else {
            hamburger.style.removeProperty('display');
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', syncHamburgerVisibility);
    } else {
        syncHamburgerVisibility();
    }

    if (window.MutationObserver) {
        const observer = new MutationObserver(syncHamburgerVisibility);
        observer.observe(document.body, {
            attributes: true,
            attributeFilter: ['class'],
            subtree: true,
        });
    }

    window.addEventListener('resize', syncHamburgerVisibility, { passive: true });
})();
</script>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" id="fpAutoCss">
<script src="https://cdn.jsdelivr.net/npm/flatpickr" id="fpAutoJs"></script>
<script>
(function () {
    if (window.flatpickr && !window.__flatpickrWrapperInstalled) {
        window.__flatpickrWrapperInstalled = true;
        var originalFlatpickr = window.flatpickr;
        window.flatpickr = function(selector, config) {
            if (!selector) return originalFlatpickr(selector, config);
            var elements = [];
            if (selector instanceof HTMLElement) {
                elements = [selector];
            } else if (typeof selector === 'string') {
                try {
                    elements = Array.prototype.slice.call(document.querySelectorAll(selector));
                } catch(e) {
                    return originalFlatpickr(selector, config);
                }
            } else if (selector.length !== undefined) {
                elements = Array.prototype.slice.call(selector);
            } else {
                return originalFlatpickr(selector, config);
            }
            var uninitialized = [];
            var instances = [];
            elements.forEach(function(el) {
                if (el && el._flatpickr) {
                    if (config) {
                        var hooks = ['onChange', 'onOpen', 'onClose', 'onMonthChange', 'onYearChange', 'onReady'];
                        hooks.forEach(function(hook) {
                            if (config[hook]) {
                                if (!el._flatpickr.config[hook]) {
                                    el._flatpickr.config[hook] = [];
                                }
                                var newHook = config[hook];
                                if (typeof newHook === 'function') {
                                    el._flatpickr.config[hook].push(newHook);
                                } else if (Array.isArray(newHook)) {
                                    el._flatpickr.config[hook] = el._flatpickr.config[hook].concat(newHook);
                                }
                            }
                        });
                    }
                    instances.push(el._flatpickr);
                } else if (el) {
                    uninitialized.push(el);
                }
            });
            if (uninitialized.length > 0) {
                var newInstances = originalFlatpickr(uninitialized, config);
                if (Array.isArray(newInstances)) {
                    instances = instances.concat(newInstances);
                } else if (newInstances) {
                    instances.push(newInstances);
                }
            }
            if (selector instanceof HTMLElement || (typeof selector === 'string' && elements.length === 1)) {
                return instances[0];
            }
            return instances;
        };
        for (var prop in originalFlatpickr) {
            if (Object.prototype.hasOwnProperty.call(originalFlatpickr, prop)) {
                window.flatpickr[prop] = originalFlatpickr[prop];
            }
        }
    }

    function syncYearDropdown(inst) {
        if (!inst || !inst.calendarContainer) return;
        var container = inst.calendarContainer;
        var monthElem = container.querySelector('.flatpickr-current-month');
        if (!monthElem) return;

        var monthSelect = monthElem.querySelector('.flatpickr-monthDropdown-months');
        var curMonthSpan = monthElem.querySelector('span.cur-month');
        if (!monthSelect) {
            monthSelect = document.createElement('select');
            monthSelect.className = 'flatpickr-monthDropdown-months';
            monthSelect.setAttribute('aria-label', 'Month');
            var months = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
            months.forEach(function(m, idx) {
                var opt = document.createElement('option');
                opt.value = idx;
                opt.textContent = m;
                monthSelect.appendChild(opt);
            });
            monthSelect.addEventListener('change', function(e) {
                e.stopPropagation();
                var chosenMonth = parseInt(this.value, 10);
                if (!isNaN(chosenMonth)) {
                    inst.changeMonth(chosenMonth - inst.currentMonth);
                }
            });
            monthSelect.addEventListener('click', function(e) { e.stopPropagation(); });
            monthSelect.addEventListener('touchstart', function(e) { e.stopPropagation(); }, { passive: true });
            
            if (curMonthSpan) curMonthSpan.style.setProperty('display', 'none', 'important');
            monthElem.insertBefore(monthSelect, monthElem.firstChild);
        }
        if (monthSelect && inst.currentMonth !== undefined) {
            monthSelect.value = inst.currentMonth;
        }

        var numInputWrap = monthElem.querySelector('.numInputWrapper');
        var yearSelect = monthElem.querySelector('.flatpickr-yearDropdown-select');
        
        if (!yearSelect) {
            yearSelect = document.createElement('select');
            yearSelect.className = 'flatpickr-yearDropdown-select';
            yearSelect.setAttribute('aria-label', 'Year');
            
            var currentYr = new Date().getFullYear();
            var startYr = Math.min(currentYr - 15, 2014);
            var endYr = Math.max(currentYr + 15, 2038);
            
            for (var y = startYr; y <= endYr; y++) {
                var opt = document.createElement('option');
                opt.value = y;
                opt.textContent = y;
                yearSelect.appendChild(opt);
            }
            
            yearSelect.addEventListener('change', function(e) {
                e.stopPropagation();
                var chosenYear = parseInt(this.value, 10);
                if (!isNaN(chosenYear)) {
                    inst.changeYear(chosenYear);
                }
            });
            
            yearSelect.addEventListener('click', function(e) {
                e.stopPropagation();
            });

            yearSelect.addEventListener('touchstart', function(e) {
                e.stopPropagation();
            }, { passive: true });

            if (numInputWrap) {
                numInputWrap.style.setProperty('display', 'none', 'important');
                monthElem.insertBefore(yearSelect, numInputWrap);
            } else {
                monthElem.appendChild(yearSelect);
            }
        }
        
        if (numInputWrap) {
            numInputWrap.style.setProperty('display', 'none', 'important');
        }

        if (yearSelect && inst.currentYear) {
            yearSelect.value = inst.currentYear;
        }
    }

    function initAutoDatePickers() {
        if (typeof flatpickr === 'undefined') return;

        var inputs = document.querySelectorAll('input[type="date"]:not(.fp-auto-done), input[data-original-type="date"]:not(.fp-auto-done), .date:not(.fp-auto-done), .datepicker:not(.fp-auto-done), #invoiceDate:not(.fp-auto-done), #invoice_date:not(.fp-auto-done), input[name="invoice_date"]:not(.fp-auto-done), #orderDate:not(.fp-auto-done), #estimateDate:not(.fp-auto-done), #proformaDate:not(.fp-auto-done), #fromDate:not(.fp-auto-done), #toDate:not(.fp-auto-done)');
        
        inputs.forEach(function (el) {
            if (!el.value && (el.id === 'invoiceDate' || el.id === 'orderDate' || el.id === 'estimateDate' || el.id === 'proformaDate')) {
                el.value = new Date().toISOString().split('T')[0];
            }

            el.classList.add('fp-auto-done');
            el.setAttribute('data-original-type', 'date');
            el.setAttribute('type', 'text');
            el.setAttribute('autocomplete', 'off');

            var isMobileViewport = window.matchMedia('(max-width: 900px)').matches;

            var fpInstance = flatpickr(el, {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                disableMobile: true, 
                allowInput: !isMobileViewport, 
                monthSelectorType: 'dropdown',
                appendTo: document.body,
                onReady: function(sd, ds, inst) { 
                    syncYearDropdown(inst); 
                    if (isMobileViewport && inst.altInput) {
                        inst.altInput.setAttribute('inputmode', 'none'); 
                    }
                },
                onOpen: function(sd, ds, inst) { 
                    syncYearDropdown(inst); 
                },
                onMonthChange: function(sd, ds, inst) { syncYearDropdown(inst); },
                onYearChange: function(sd, ds, inst) { syncYearDropdown(inst); },
                onChange: function(sd, ds, inst) {
                    try {
                        var event = new Event('change', { bubbles: true });
                        inst.input.dispatchEvent(event);
                    } catch (e) {
                        var ev = document.createEvent('HTMLEvents');
                        ev.initEvent('change', true, false);
                        inst.input.dispatchEvent(ev);
                    }
                }
            });

            var nativeDescriptor = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
            var settingInternally = false;
            Object.defineProperty(el, 'value', {
                get: function () {
                    return nativeDescriptor.get.call(el);
                },
                set: function (v) {
                    nativeDescriptor.set.call(el, v);
                    if (fpInstance && fpInstance.config && v && !settingInternally) {
                        settingInternally = true;
                        try {
                            fpInstance.setDate(v, false);
                        } catch (err) {}
                        settingInternally = false;
                    }
                },
                configurable: true
            });
        });
    }

    document.addEventListener('focusin', function(e) {
        setTimeout(function() {
            var openCalendars = document.querySelectorAll('.flatpickr-calendar.open');
            openCalendars.forEach(function(cal) {
                if (cal._flatpickr) {
                    syncYearDropdown(cal._flatpickr);
                } else {
                    var monthElem = cal.querySelector('.flatpickr-current-month');
                    if (monthElem) {
                        var monthSelect = monthElem.querySelector('.flatpickr-monthDropdown-months');
                        var curMonthSpan = monthElem.querySelector('span.cur-month');
                        if (!monthSelect) {
                            monthSelect = document.createElement('select');
                            monthSelect.className = 'flatpickr-monthDropdown-months';
                            monthSelect.setAttribute('aria-label', 'Month');
                            var months = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
                            months.forEach(function(m, idx) {
                                var opt = document.createElement('option');
                                opt.value = idx;
                                opt.textContent = m;
                                monthSelect.appendChild(opt);
                            });
                            if (curMonthSpan) curMonthSpan.style.setProperty('display', 'none', 'important');
                            monthElem.insertBefore(monthSelect, monthElem.firstChild);
                        }

                        var numInputWrap = monthElem.querySelector('.numInputWrapper');
                        var yearSelect = monthElem.querySelector('.flatpickr-yearDropdown-select');
                        if (!yearSelect) {
                            yearSelect = document.createElement('select');
                            yearSelect.className = 'flatpickr-yearDropdown-select';
                            yearSelect.setAttribute('aria-label', 'Year');
                            var currentYr = new Date().getFullYear();
                            for (var y = Math.min(currentYr - 15, 2014); y <= Math.max(currentYr + 15, 2038); y++) {
                                var opt = document.createElement('option');
                                opt.value = y;
                                opt.textContent = y;
                                yearSelect.appendChild(opt);
                            }
                            var curYearInput = monthElem.querySelector('input.cur-year');
                            if (curYearInput && curYearInput.value) {
                                yearSelect.value = curYearInput.value;
                            }
                            yearSelect.addEventListener('change', function(ev) {
                                ev.stopPropagation();
                                var chosenYr = this.value;
                                if (curYearInput) {
                                    curYearInput.value = chosenYr;
                                    curYearInput.dispatchEvent(new Event('input', { bubbles: true }));
                                    curYearInput.dispatchEvent(new Event('change', { bubbles: true }));
                                }
                            });
                            if (numInputWrap) {
                                numInputWrap.style.setProperty('display', 'none', 'important');
                                monthElem.insertBefore(yearSelect, numInputWrap);
                            }
                        }
                    }
                }
            });
        }, 50);
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAutoDatePickers);
    } else {
        initAutoDatePickers();
    }
})();
</script>
<style>
@media (max-width: 900px) {
    input[readonly].flatpickr-input,
    input[readonly].form-control,
    input.fp-auto-done,
    .flatpickr-alt-input {
        pointer-events: auto !important;
        cursor: pointer !important;
        background-color: #fff !important;
        opacity: 1 !important; 
        z-index: 10 !important;
        position: relative !important;
        touch-action: manipulation !important;
    }
    
    .flatpickr-calendar {
        z-index: 9999999 !important;
    }
}

input[data-original-type="date"].fp-auto-done + input.form-control {
    border: 1px solid var(--border, #e2e8f0) !important;
    border-radius: 6px !important;
    padding: 8px 10px !important;
    font-size: 12.5px !important;
    background: #fff !important;
    color: var(--text, #0f172a) !important;
}
</style>

<script>
// ======================================================================
// 🚀 UNIVERSAL SMART KEYBOARD ENGINE FOR ALL DROPDOWNS
// ======================================================================
(function() {
    let globalKbIndex = -1;

    document.addEventListener('keydown', function(e) {
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp' && e.key !== 'Enter') return;
        if (document.activeElement.tagName !== 'INPUT') return;

        const openDropdown = document.querySelector('.party-dropdown.open, .item-dropdown.open');
        if (!openDropdown) return;

        const rows = Array.from(openDropdown.querySelectorAll('.party-dd-row, .item-dd-row'));
        if (rows.length === 0) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault(); 
            globalKbIndex = Math.min(globalKbIndex + 1, rows.length - 1);
            applyUniversalHighlight(rows, globalKbIndex);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            globalKbIndex = Math.max(globalKbIndex - 1, 0);
            applyUniversalHighlight(rows, globalKbIndex);
        } else if (e.key === 'Enter') {
            e.preventDefault(); 
            if (globalKbIndex >= 0 && globalKbIndex < rows.length) {
                rows[globalKbIndex].click(); 
                globalKbIndex = -1; 
            }
        }
    }, true); 

    document.addEventListener('input', function(e) {
        if (document.activeElement.tagName === 'INPUT') {
            globalKbIndex = -1; 
        }
    }, true);

    document.addEventListener('click', function() {
        globalKbIndex = -1;
    }, true);

    function applyUniversalHighlight(rows, index) {
        rows.forEach(r => {
            r.classList.remove('kb-highlight');
            r.style.backgroundColor = ''; 
        });
        
        if (index >= 0 && rows[index]) {
            const activeRow = rows[index];
            activeRow.classList.add('kb-highlight');
            activeRow.style.backgroundColor = '#eef2ff'; 
            activeRow.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
    }
    
    const style = document.createElement('style');
    style.textContent = `
        .party-dd-row.kb-highlight, .item-dd-row.kb-highlight {
            background-color: #eef2ff !important;
            outline: 1.5px solid #a5b4fc !important;
            border-radius: 4px;
            transition: all 0.1s ease;
        }
    `;
    document.head.appendChild(style);
})();
</script>

<script>
document.addEventListener('DOMContentLoaded', async () => {
});

let deferredPrompt;
const installBtn = document.getElementById('installAppBtn');

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    if (installBtn) installBtn.style.display = 'flex';
});

if (installBtn) {
    installBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        if (deferredPrompt) {
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            if (outcome === 'accepted') {
                installBtn.style.display = 'none';
            }
            deferredPrompt = null;
        }
    });
}

if (window.matchMedia('(display-mode: standalone)').matches) {
    if (installBtn) installBtn.style.display = 'none';
}
</script>

<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.getRegistrations().then(function (registrations) {
        registrations.forEach(function (reg) {
            const scriptUrl = reg.active ? reg.active.scriptURL : (reg.installing ? reg.installing.scriptURL : '');
            if (scriptUrl && scriptUrl.endsWith('/sw.js')) {
                reg.unregister();
                if ('caches' in window) {
                    caches.keys().then(function (names) {
                        names.forEach(function (name) {
                            if (name.indexOf('successworks-offline') === 0) {
                                caches.delete(name);
                            }
                        });
                    });
                }
            }
        });
    }).catch(function () {  });
}
</script>

<script>
// 🚀 ULTRA-FORCEFUL GLOBAL ESCAPE KEY LISTENER (Works everywhere)
window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' || e.key === 'Esc' || e.keyCode === 27) {
        if (typeof closeQuickAddParty === 'function') closeQuickAddParty();
        if (typeof closeQuickAddItem === 'function') closeQuickAddItem();
        if (typeof window.closeTechSupportModal === 'function') window.closeTechSupportModal();
        if (typeof window.closeQuickAddDeptModal === 'function') window.closeQuickAddDeptModal();
        if (typeof window.closeSidebarRenameModal === 'function') window.closeSidebarRenameModal();
        if (typeof window.closeSidebarDeleteModal === 'function') window.closeSidebarDeleteModal();
        if (typeof window.closeMobileSidebar === 'function') window.closeMobileSidebar();
        if (typeof hideAllDropdowns === 'function') hideAllDropdowns();

        document.querySelectorAll('.modal-overlay.open, .am-overlay.open').forEach(function(el) {
            el.classList.remove('open');
        });
        
        document.querySelectorAll('.modal-backdrop').forEach(function(el) {
            el.style.display = 'none';
        });

        const deptMenu = document.getElementById('sidebarDeptActionDropdown');
        if (deptMenu) deptMenu.style.display = 'none';

        if (document.activeElement && document.activeElement.tagName !== 'BODY') {
            document.activeElement.blur();
        }
    }
}, true); 
</script>

<script>
(function () {
    function isAnyOverlayOpen() {
        const candidates = document.querySelectorAll(
            '.modal-overlay, .am-overlay, .modal-backdrop, #sidebarDeptActionDropdown, .party-dropdown, .item-dropdown'
        );
        for (const el of candidates) {
            if (el.classList.contains('open')) return true;
            const cs = window.getComputedStyle(el);
            if (cs.display !== 'none' && cs.visibility !== 'hidden') return true;
        }
        const mobileSidebar = document.getElementById('appSidebar');
        if (mobileSidebar && mobileSidebar.classList.contains('open')) return true;

        return false;
    }

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' && e.key !== 'Esc' && e.keyCode !== 27) return;

        setTimeout(function () {
            if (isAnyOverlayOpen()) return; 
            if (window.history.length > 1) {
                window.history.back();
            }
        }, 0);
    });
})();
</script>

<!-- PAGE LOCK MODAL (Sidebar) -->
<div class="am-overlay" id="sidebarPageLockModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999999; align-items:center; justify-content:center;" onclick="if(event.target===this) closeSidebarPageLock()">
    <div class="am-box" style="max-width: 400px; width: 90%; background: #fff; border-radius: 14px; box-shadow: 0 20px 60px rgba(0,0,0,0.2); display: flex; flex-direction: column; padding: 32px 28px 24px;">
        <div class="am-header" style="display:flex; align-items:center; margin-bottom: 12px;">
            <h3 style="margin: 0; font-size: 17px; color: #111; display:flex; align-items:center; gap:8px;"><i class="ph ph-lock-key" style="color:var(--blue);"></i> Authentication Required</h3>
        </div>
        <div class="am-body">
            <p style="font-size:13px; color:#6b7280; line-height:1.6; margin:0 0 24px;">This page is protected. Please enter the password to continue.</p>
            <input type="hidden" id="sbLockKey" value="">
            <input type="hidden" id="sbLockTargetUrl" value="">
            
            <div style="margin-bottom: 20px; text-align: left;">
                <label style="display:block; font-size:11px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:.5px; margin-bottom:8px;">Password</label>
                <div style="position:relative;">
                    <input type="password" id="sbLockPassword" style="width:100%; border: 1px solid var(--border); border-radius: 6px; padding: 10px 12px; font-size: 14px; outline: none; box-sizing: border-box;" placeholder="Enter password">
                    <button type="button" class="pw-toggle-btn" data-target="sbLockPassword" style="position:absolute;right:0;top:0;height:100%;width:38px;border:none;background:transparent;cursor:pointer;display:flex;align-items:center;justify-content:center;color:var(--muted);padding:0;"></button>
                </div>
                <div style="text-align:right; margin-top: 8px;">
                    <button type="button" onclick="toggleForgotSection()" style="background:none; border:none; color:var(--blue); font-size:12px; font-weight:600; cursor:pointer; padding:0; outline:none; text-decoration:underline;">Forgot Password?</button>
                </div>
            </div>
            
            <div id="sbForgotSection" style="display:none; text-align: left; margin-bottom: 20px; border-top: 1px dashed var(--border); padding-top: 16px;">
                <p style="font-size:12px; color:#4b5563; margin:0 0 12px; line-height:1.5;">Forgot your lock password? Enter your <strong>Account Login Password</strong> to reset and disable all page locks.</p>
                <div style="margin-bottom: 12px;">
                    <label style="display:block; font-size:11px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:.5px; margin-bottom:8px;">Account Login Password</label>
                    <div style="position:relative;">
                        <input type="password" id="sbLoginPassword" style="width:100%; border: 1px solid var(--border); border-radius: 6px; padding: 10px 12px; font-size: 14px; outline: none; box-sizing: border-box;" placeholder="Enter login password">
                        <button type="button" class="pw-toggle-btn" data-target="sbLoginPassword" style="position:absolute;right:0;top:0;height:100%;width:38px;border:none;background:transparent;cursor:pointer;display:flex;align-items:center;justify-content:center;color:var(--muted);padding:0;"></button>
                    </div>
                </div>
                <button type="button" onclick="submitResetPageLocks()" style="width:100%; padding:10px 12px; border:none; background:#ef4444; color:#fff; border-radius:8px; font-weight:600; font-size:13px; cursor:pointer; transition:background .2s;" onmouseover="this.style.background='#dc2626'" onmouseout="this.style.background='#ef4444'">Reset and Disable All Locks</button>
            </div>
            
            <div id="sbLockMessage" style="display:none;font-size:12px;padding:10px 12px;border-radius:6px;margin-bottom:16px;background:#fef2f2;color:#dc2626; text-align:left;"></div>
        </div>
        <div class="am-footer" style="display:flex; gap:12px; justify-content:flex-end;">
            <button class="btn btn-outline" style="padding:10px 24px; border:1px solid #d1d5db; background:#fff; color:#374151; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px;" onclick="closeSidebarPageLock()">Cancel</button>
            <button class="btn btn-blue" style="padding:10px 24px; border:none; background:var(--blue); color:#fff; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px;" onclick="submitSidebarPageLock()">Unlock</button>
        </div>
    </div>
</div>

<script>
// Sidebar Page Lock JS logic
let sidebarPendingAction = null;

// Eye toggle password visibility handler
(function() {
    const eyeSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOffSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.62 21.62 0 0 1 5.06-6.06M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a21.6 21.6 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

    document.querySelectorAll('#sidebarPageLockModal .pw-toggle-btn').forEach(btn => {
        btn.innerHTML = eyeSvg;
    });

    document.addEventListener('click', function(e) {
        const btn = e.target.closest ? e.target.closest('#sidebarPageLockModal .pw-toggle-btn') : null;
        if (!btn) return;
        const input = document.getElementById(btn.getAttribute('data-target'));
        if (!input) return;
        const nowShowing = input.type === 'password';
        input.type = nowShowing ? 'text' : 'password';
        btn.innerHTML = nowShowing ? eyeOffSvg : eyeSvg;
    });
})();

function openSidebarLockPopup(key, url) {
    document.getElementById('sbLockKey').value = key;
    document.getElementById('sbLockTargetUrl').value = url || '';
    
    // Reset forgot panel
    document.getElementById('sbForgotSection').style.display = 'none';
    document.getElementById('sbLoginPassword').value = '';
    document.getElementById('sbLockPassword').value = '';
    document.getElementById('sbLockMessage').style.display = 'none';
    
    // Update the DOM upon successful unlock so the lock icon disappears
    sidebarPendingAction = function() {
        const lockBtns = document.querySelectorAll('.sb-lock-btn');
        lockBtns.forEach(btn => {
            const item = btn.closest('.sb-item') || btn.closest('.sb-sub-item');
            if (item && item.getAttribute('onclick') && item.getAttribute('onclick').includes("openSidebarLockPopup('" + key + "'")) {
                // Remove the lock icon
                btn.remove();
                
                // Immediately navigate to the primary page for the unlocked module
                if (key === 'sale') {
                    window.location.href = 'sales_list.php';
                } else if (key === 'purchase') {
                    window.location.href = 'purchase_bills_list.php';
                } else if (key === 'cash_bank') {
                    window.location.href = 'cash_in_hand.php';
                } else if (key === 'product_costing') {
                    window.location.href = 'product_list.php';
                } else if (key === 'production') {
                    window.location.href = 'production_list.php';
                } else if (key === 'salary_labor') {
                    window.location.href = 'employees_list.php';
                } else if (key === 'parties') {
                    window.location.href = 'parties.php';
                } else if (key === 'items') {
                    window.location.href = 'items.php';
                } else if (key === 'reports') {
                    window.location.href = 'reports.php';
                } else {
                    location.reload();
                }
            }
        });
    };
    
    document.querySelectorAll('#sidebarPageLockModal .pw-toggle-btn').forEach(btn => {
        const input = document.getElementById(btn.getAttribute('data-target'));
        if (input) {
            input.type = 'password';
            btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
        }
    });
    
    document.getElementById('sidebarPageLockModal').style.display = 'flex';
    setTimeout(() => document.getElementById('sbLockPassword').focus(), 100);
}

function toggleForgotSection() {
    const fs = document.getElementById('sbForgotSection');
    const isHidden = fs.style.display === 'none';
    fs.style.display = isHidden ? 'block' : 'none';
    if (isHidden) {
        setTimeout(() => document.getElementById('sbLoginPassword').focus(), 100);
    }
}

function submitResetPageLocks() {
    const loginPwd = document.getElementById('sbLoginPassword').value;
    const msgBox = document.getElementById('sbLockMessage');
    
    if (!loginPwd) {
        msgBox.textContent = 'Please enter your login password.';
        msgBox.style.display = 'block';
        return;
    }
    
    const fd = new FormData();
    fd.append('action', 'reset');
    fd.append('login_password', loginPwd);
    
    fetch('page_lock_check.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            msgBox.style.display = 'block';
            msgBox.style.background = '#f0fdf4';
            msgBox.style.color = '#15803d';
            msgBox.textContent = res.message || 'All page locks have been successfully removed.';
            setTimeout(() => {
                closeSidebarPageLock();
                window.location.reload();
            }, 1200);
        } else {
            msgBox.style.display = 'block';
            msgBox.style.background = '#fef2f2';
            msgBox.style.color = '#dc2626';
            msgBox.textContent = res.message || 'Incorrect login password.';
        }
    })
    .catch(() => {
        msgBox.style.display = 'block';
        msgBox.style.background = '#fef2f2';
        msgBox.style.color = '#dc2626';
        msgBox.textContent = 'Network error. Please try again.';
    });
}

function handleSidebarClick(event, key, actionFn, url) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    
    // Check if locked
    const fd = new FormData();
    fd.append('action', 'check');
    fd.append('page_key', key);
    
    fetch('page_lock_check.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        if (res.locked) {
            // Need password
            document.getElementById('sbLockKey').value = key;
            document.getElementById('sbLockTargetUrl').value = url || '';
            sidebarPendingAction = actionFn;
            
            document.getElementById('sbLockPassword').value = '';
            document.getElementById('sbLockMessage').style.display = 'none';
            document.getElementById('sbForgotSection').style.display = 'none';
            document.getElementById('sbLoginPassword').value = '';
            
            // Initial eye icon setup
            document.querySelectorAll('#sidebarPageLockModal .pw-toggle-btn').forEach(btn => {
                const input = document.getElementById(btn.getAttribute('data-target'));
                if (input) {
                    input.type = 'password';
                    btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
                }
            });
            
            document.getElementById('sidebarPageLockModal').style.display = 'flex';
            setTimeout(() => document.getElementById('sbLockPassword').focus(), 100);
        } else {
            // Unlocked, proceed directly
            if (url) window.location.href = url;
            else if (actionFn) actionFn();
        }
    })
    .catch(() => {
        alert("Error checking page security.");
    });
}

function closeSidebarPageLock() {
    document.getElementById('sidebarPageLockModal').style.display = 'none';
    sidebarPendingAction = null;
}

function submitSidebarPageLock() {
    const key = document.getElementById('sbLockKey').value;
    const pwd = document.getElementById('sbLockPassword').value;
    const url = document.getElementById('sbLockTargetUrl').value;
    const msgBox = document.getElementById('sbLockMessage');
    
    if (!pwd) {
        msgBox.textContent = 'Please enter password.';
        msgBox.style.display = 'block';
        return;
    }
    
    const fd = new FormData();
    fd.append('action', 'verify');
    fd.append('page_key', key);
    fd.append('password', pwd);
    
    fetch('page_lock_check.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            const pending = sidebarPendingAction;
            closeSidebarPageLock();
            if (url) window.location.href = url;
            else if (pending) pending();
        } else {
            msgBox.textContent = res.message || 'Incorrect password.';
            msgBox.style.display = 'block';
        }
    });
}

// Enter to submit
document.getElementById('sbLockPassword')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') submitSidebarPageLock();
});
document.getElementById('sbLoginPassword')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') submitResetPageLocks();
});
</script>

<script>
// 🚀 UNIVERSAL ENTER-TO-SAVE SHORTCUT (FIXED: ONLY SAVES ON FINAL FIELDS)
document.addEventListener('keydown', function(event) {
    if (event.key === 'Enter' || event.keyCode === 13) {
        let activeEl = document.activeElement;
        
        if (activeEl && activeEl.tagName === 'INPUT') {
            
            // 1. Check if the user is focused on a Final Billing Field
            let id = (activeEl.id || '').toLowerCase();
            let name = (activeEl.name || '').toLowerCase();
            
            let isFinalField = id.includes('total') || name.includes('total') || 
                               id.includes('received') || name.includes('received') ||
                               id.includes('round') || name.includes('round') ||
                               id.includes('paid') || name.includes('paid') ||
                               id.includes('balance') || name.includes('balance') ||
                               id.includes('discount') || name.includes('discount');
            
            // 2. If it is NOT a final field, DO NOTHING! 
            if (!isFinalField) {
                return; 
            }
            
            // 3. If it IS a final field, intercept the Enter key and click Save.
            event.preventDefault();
            event.stopPropagation();
            
            let saveBtn = null;
            let allButtons = document.querySelectorAll('button, input[type="submit"], a.btn');
            
            for (let i = 0; i < allButtons.length; i++) {
                let btn = allButtons[i];
                if (btn.offsetParent === null) continue; // IGNORE HIDDEN BUTTONS
                let text = (btn.innerText || btn.value || '').toLowerCase().trim();
                
                if (text === 'save' || text.includes('save') || btn.getAttribute('type') === 'submit') {
                    saveBtn = btn;
                    if (text.includes('save')) break; 
                }
            }
            
            if (saveBtn) {
                saveBtn.style.opacity = '0.5'; 
                saveBtn.click();
                setTimeout(() => saveBtn.style.opacity = '1', 200);
            }
        }
    }
}, true);
</script>

<?php if (isset($_GET['lock']) && !empty($_GET['lock'])): ?>
<script>
document.addEventListener("DOMContentLoaded", function() {
    var returnUrl = '<?php echo isset($_GET["return"]) ? htmlspecialchars($_GET["return"], ENT_QUOTES, "UTF-8") : ""; ?>';
    openSidebarLockPopup('<?php echo htmlspecialchars($_GET['lock'], ENT_QUOTES, 'UTF-8'); ?>', returnUrl);
});
</script>
<?php endif; ?>