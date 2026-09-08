<?php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login_id = trim($_POST['login_id']);
    $password = trim($_POST['password']);

    $stmt = $pdo->prepare("SELECT id, username, email, password FROM users WHERE email = ? OR mobile_number = ?");
    $stmt->execute([$login_id, $login_id]);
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
        // Smart routing: app.successworks.in is the single login entry
        // point for all three business types. A user who owns exactly
        // ONE activated business type should land straight on that
        // business's own subdomain/dashboard — not always on app's own
        // select_company.php, which only ever shows Manufacturing's
        // companies and has no way to reach Garage/Hotel.
        //
        // Users who own MULTIPLE business types still fall through to
        // the normal select_company.php flow for now (a dedicated
        // multi-business picker is planned separately).
        // ══════════════════════════════════════════════════════════
        $stmt = $pdo->prepare("SELECT business_type FROM business_activations WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $activatedTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (count($activatedTypes) === 1) {
            $businessType = $activatedTypes[0];

            $companyStmt = $pdo->prepare("SELECT id, company_name FROM companies WHERE user_id = ? AND business_type = ? ORDER BY created_at DESC LIMIT 1");
            $companyStmt->execute([$user['id'], $businessType]);
            $company = $companyStmt->fetch(PDO::FETCH_ASSOC);

            if ($company) {
                $_SESSION['company_id']   = $company['id'];
                $_SESSION['company_name'] = $company['company_name'];
                // Manufacturing still needs an explicit Shop-vs-Company
                // choice (left null here, picked on select_portal.php).
                // Garage's working dashboard uses portal_type 'company'.
                // Hotel's working dashboard (Tables, Live View, Online
                // Orders, real sales data) is gated on portal_type
                // 'shop' in includes/sidebar.php — NOT 'company'.
                if ($businessType === 'manufacturing') {
                    $_SESSION['portal_type'] = null;
                } elseif ($businessType === 'hotel') {
                    $_SESSION['portal_type'] = 'shop';
                } else {
                    $_SESSION['portal_type'] = 'company';
                }

                $redirectDomains = [
                    'manufacturing' => 'app.successworks.in',
                    'garage'        => 'garage.successworks.in',
                    'hotel'         => 'hotel.successworks.in',
                ];

                // Manufacturing still needs a Shop-vs-Company choice on
                // this same domain, since portal_type isn't set for it
                // above — send it to select_portal.php instead of the
                // dashboard directly.
                $targetPath = ($businessType === 'manufacturing') ? 'select_portal.php' : 'dashboard.php';

                session_write_close();
                header("Location: https://" . $redirectDomains[$businessType] . "/" . $targetPath);
                exit();
            }
        }

        session_write_close();
        header("Location: select_company.php");
        exit();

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