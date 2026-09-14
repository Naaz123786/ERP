<?php
$currentHost = $_SERVER['HTTP_HOST'] ?? '';
if (!preg_match('/successworks\.in$/i', $currentHost)) {
    ini_set('session.cookie_domain', '');
}
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login_id = trim($_POST['login_id']);
    $password = trim($_POST['password']);

    $stmt = $pdo->prepare("SELECT id, username, email, password FROM users WHERE email = ? OR mobile_number = ? OR username = ?");
    $stmt->execute([$login_id, $login_id, $login_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {

        // ══════════════════════════════════════════════════════════
        // No more manual approval — everyone gets a 15-day free trial
        // automatically (checked separately via includes/trial_check.php
        // on protected pages).
        // ══════════════════════════════════════════════════════════

        // ══════════════════════════════════════════════════════════
        // CRITICAL FIX: Wipe out ANY old session data first.
        // Without this, stale values like company_id / portal_type
        // from a previous login could silently carry over and skip
        // the Select Company / Select Portal screens entirely.
        // ══════════════════════════════════════════════════════════
        $_SESSION = array();
        session_regenerate_id(true);

        $_SESSION['logged_in'] = true;
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['email']     = $user['email'];

        // ══════════════════════════════════════════════════════════
        // If they were trying to reach a specific page (like admin.php)
        // before being sent to login, send them back there now.
        // ══════════════════════════════════════════════════════════
        if (!empty($_SESSION['redirect_after_login'])) {
            $redirectTo = $_SESSION['redirect_after_login'];
            unset($_SESSION['redirect_after_login']);
            session_write_close();
            header("Location: " . $redirectTo);
            exit();
        }

        // ══════════════════════════════════════════════════════════
        // Smart routing: Ensure company, portal_type, and business_type
        // are properly initialized and redirect directly to dashboard.php.
        // ══════════════════════════════════════════════════════════
        $redirectDomains = [
            'manufacturing' => 'app.successworks.in',
            'garage'        => 'garage.successworks.in',
            'hotel'         => 'hotel.successworks.in',
        ];

        // 1. Fetch user's activated business types
        $stmt = $pdo->prepare("SELECT business_type FROM business_activations WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $activatedTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // 2. Fetch user's latest company
        $coStmt = $pdo->prepare("SELECT id, company_name, business_type FROM companies WHERE user_id = ? ORDER BY created_at DESC");
        $coStmt->execute([$user['id']]);
        $userCompanies = $coStmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Deduce primary business type
        if (!empty($activatedTypes)) {
            $businessType = strtolower($activatedTypes[0]);
        } elseif (!empty($userCompanies) && !empty($userCompanies[0]['business_type']) && in_array(strtolower($userCompanies[0]['business_type']), ['manufacturing', 'garage', 'hotel'], true)) {
            $businessType = strtolower($userCompanies[0]['business_type']);
        } else {
            $businessType = 'manufacturing';
        }

        // Auto-heal business activation if missing
        if (empty($activatedTypes)) {
            try {
                $actIns = $pdo->prepare("INSERT INTO business_activations (user_id, business_type, activated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE activated_at = NOW()");
                $actIns->execute([$user['id'], $businessType]);
            } catch (Exception $e) {}
        }

        // Auto-heal placeholder company if user has none
        if (empty($userCompanies)) {
            $placeholderName = ($businessType === 'hotel') ? 'My Hotel & Restaurant' : (($businessType === 'garage') ? 'My Garage' : 'My Shop');
            try {
                $coIns = $pdo->prepare("INSERT INTO companies (user_id, company_name, business_type) VALUES (?, ?, ?)");
                $coIns->execute([$user['id'], $placeholderName, $businessType]);
                $userCompanies[] = [
                    'id' => (int)$pdo->lastInsertId(),
                    'company_name' => $placeholderName,
                    'business_type' => $businessType
                ];
            } catch (Exception $e) {}
        }

        // 4. Attach company to session
        if (!empty($userCompanies)) {
            $_SESSION['company_id']   = (int)$userCompanies[0]['id'];
            $_SESSION['company_name'] = $userCompanies[0]['company_name'];
        }

        // 5. Determine portal_type for dashboard compatibility
        $subStmt = $pdo->prepare("SELECT portal_type FROM subscriptions WHERE user_id = ? ORDER BY (expires_at > NOW()) DESC, expires_at DESC LIMIT 1");
        $subStmt->execute([$user['id']]);
        $subPortal = $subStmt->fetchColumn();

        if ($subPortal && in_array($subPortal, ['shop', 'company'], true)) {
            $portalType = $subPortal;
        } elseif ($businessType === 'hotel') {
            $portalType = 'shop';
        } else {
            $portalType = 'company';
        }
        $_SESSION['portal_type'] = $portalType;

        // Auto-heal 15-day trial if user has no subscription record at all
        $subCountStmt = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE user_id = ?");
        $subCountStmt->execute([$user['id']]);
        if ((int)$subCountStmt->fetchColumn() === 0) {
            try {
                $subIns = $pdo->prepare("INSERT INTO subscriptions (user_id, portal_type, device_type, billing_period, amount_paid, starts_at, expires_at) VALUES (?, ?, 'desktop_mobile', 'trial', 0.00, NOW(), DATE_ADD(NOW(), INTERVAL 15 DAY))");
                $subIns->execute([$user['id'], $portalType]);
            } catch (Exception $e) {}
        }

        session_write_close();

        // 6. Host-aware redirect: stay on current host for local/dev, or redirect to subdomain on live
        $currentHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
        $knownLiveHosts = array_map('strtolower', array_values($redirectDomains));
        $isKnownLiveHost = in_array($currentHost, $knownLiveHosts, true);

        if (!$isKnownLiveHost) {
            header("Location: dashboard.php");
            echo "<script>window.location.href='dashboard.php';</script>";
            exit();
        } else {
            $targetDomain = $redirectDomains[$businessType] ?? 'app.successworks.in';
            if ($currentHost === strtolower($targetDomain)) {
                header("Location: dashboard.php");
                echo "<script>window.location.href='dashboard.php';</script>";
            } else {
                header("Location: https://" . $targetDomain . "/dashboard.php");
                echo "<script>window.location.href='https://" . $targetDomain . "/dashboard.php';</script>";
            }
            exit();
        }

    } else {
        echo "<script>
                alert('Invalid email/mobile or password.');
                window.location.href='login.php';
              </script>";
        exit();
    }
} else {
    header("Location: login.php");
    exit();
}
?>