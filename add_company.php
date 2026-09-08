<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

define('ADMIN_EMAILS', ['virutailor@gmail.com', 'tailormanya2@gmail.com']);
define('MAX_FIRMS_PER_ACCOUNT', 5);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id       = $_SESSION['user_id'];
    $isAdmin       = isset($_SESSION['email']) && in_array($_SESSION['email'], ADMIN_EMAILS, true);

    // ðŸš€ Check if we are Editing an existing firm, or creating a new one
    $edit_company_id = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : null;

    $company_name  = trim($_POST['company_name']);
    $business_type = trim($_POST['business_type'] ?? '');
    $gstin         = trim($_POST['gstin'] ?? '');
    $phone_number  = trim($_POST['phone_number'] ?? '');
    $address       = trim($_POST['address'] ?? '');

    if (empty($company_name)) {
        echo "<script>alert('Company Name is required.'); window.location.href='settings.php';</script>";
        exit();
    }

    if ($edit_company_id) {
        // ðŸš€ EDIT MODE LOGIC
        // Only touch business_type when the submitting form actually
        // included one â€” the "Add Your Company Details" popup shown
        // right after â‚¹1 business-type activation does NOT include a
        // business_type field, and without this check, saving that
        // popup would silently blank out the business_type set during
        // activation, breaking which subdomain this company routes to
        // on every future login.
        if (array_key_exists('business_type', $_POST)) {
            $stmt = $pdo->prepare("UPDATE companies SET company_name = ?, business_type = ?, gstin = ?, phone_number = ?, address = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$company_name, $business_type, $gstin, $phone_number, $address, $edit_company_id, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE companies SET company_name = ?, gstin = ?, phone_number = ?, address = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$company_name, $gstin, $phone_number, $address, $edit_company_id, $user_id]);
        }
        
        // Update session name if they just edited the currently active company
        if (isset($_SESSION['company_id']) && $_SESSION['company_id'] == $edit_company_id) {
            $_SESSION['company_name'] = $company_name;
        }

        header("Location: settings.php?saved=1");
        exit();
    } else {
        // ðŸš€ CREATE NEW FIRM LOGIC
        if (!$isAdmin) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE user_id = ? AND expires_at > NOW()");
            $stmt->execute([$user_id]);
            $hasActiveSubscription = $stmt->fetchColumn() > 0;
            $firmLimit = $hasActiveSubscription ? MAX_FIRMS_PER_ACCOUNT : 1;

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM companies WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $currentFirmCount = $stmt->fetchColumn();

            if ($currentFirmCount >= $firmLimit) {
                $message = $hasActiveSubscription
                    ? "You've reached the maximum of " . MAX_FIRMS_PER_ACCOUNT . " firms for your account."
                    : "Start your trial or subscribe to a plan to add more than one firm.";
                echo "<script>alert(" . json_encode($message) . "); window.location.href='dashboard.php';</script>";
                exit();
            }
        }

        $stmt = $pdo->prepare("INSERT INTO companies (user_id, company_name, business_type, gstin, phone_number, address)
                                VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $company_name, $business_type, $gstin, $phone_number, $address]);

        $newCompanyId = $pdo->lastInsertId();

        // Automatically switch into the newly created company
        $_SESSION['company_id']   = $newCompanyId;
        $_SESSION['company_name'] = $company_name;

        header("Location: dashboard.php");
        exit();
    }

} else {
    header("Location: select_company.php");
    exit();
}
?>