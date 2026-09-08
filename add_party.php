<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id          = $_SESSION['user_id'];
    $company_id       = $_SESSION['company_id'];
    $party_id         = !empty($_POST['party_id']) ? (int)$_POST['party_id'] : 0;
    
    $party_name       = trim($_POST['party_name']);
    $gstin            = trim($_POST['gstin'] ?? '');
    $phone_number     = trim($_POST['phone_number'] ?? '');
    $gst_type         = trim($_POST['gst_type'] ?? 'Unregistered/Consumer');
    $state            = trim($_POST['state'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $billing_address  = trim($_POST['billing_address'] ?? '');
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $billing_pincode  = trim($_POST['billing_pincode'] ?? '');
    $billing_city     = trim($_POST['billing_city'] ?? '');

    // Credit & Balance tab
    $opening_balance      = (float)($_POST['opening_balance'] ?? 0);
    $opening_balance_date = !empty($_POST['opening_balance_date']) ? $_POST['opening_balance_date'] : date('Y-m-d');
    $credit_limit_type    = $_POST['credit_limit_type'] ?? 'no_limit';
    $credit_limit         = $credit_limit_type === 'custom' ? (float)($_POST['credit_limit'] ?? 0) : null;

    // 🚀 DYNAMIC FIELDS: Safely Combine Checkbox, Name, and Value
    $af1_en = !empty($_POST['additional_field_1_enabled']);
    $af1_name = trim($_POST['additional_field_1_name'] ?? '');
    $af1_val  = trim($_POST['additional_field_1_value'] ?? '');
    $af1 = ($af1_en && ($af1_name !== '' || $af1_val !== '')) ? $af1_name . '|||' . $af1_val : null;

    $af2_en = !empty($_POST['additional_field_2_enabled']);
    $af2_name = trim($_POST['additional_field_2_name'] ?? '');
    $af2_val  = trim($_POST['additional_field_2_value'] ?? '');
    $af2 = ($af2_en && ($af2_name !== '' || $af2_val !== '')) ? $af2_name . '|||' . $af2_val : null;

    $af3_en = !empty($_POST['additional_field_3_enabled']);
    $af3_name = trim($_POST['additional_field_3_name'] ?? '');
    $af3_val  = trim($_POST['additional_field_3_value'] ?? '');
    $af3 = ($af3_en && ($af3_name !== '' || $af3_val !== '')) ? $af3_name . '|||' . $af3_val : null;

    $af4_en = !empty($_POST['additional_field_4_enabled']);
    $af4_name = trim($_POST['additional_field_4_name'] ?? '');
    $af4_val  = trim($_POST['additional_field_4_value'] ?? '');
    $af4 = ($af4_en && ($af4_name !== '' || $af4_val !== '')) ? $af4_name . '|||' . $af4_val : null;
    
    $af4_format = $_POST['additional_field_4_format'] ?? 'text';

    if (empty($party_name)) {
        if (!empty($_POST['ajax_request'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Party Name is required.']);
            exit();
        }
        echo "<script>alert('Party Name is required.'); window.location.href='parties.php';</script>";
        exit();
    }

    try {
        if ($party_id > 0) {
            // ── UPDATE EXISTING PARTY ──
            $stmt = $pdo->prepare("UPDATE parties SET 
                party_name=?, phone_number=?, gstin=?, gst_type=?, state=?, email=?,
                billing_address=?, shipping_address=?, billing_pincode=?, billing_city=?,
                opening_balance=?, opening_balance_date=?, credit_limit_type=?, credit_limit=?,
                additional_field_1=?, additional_field_2=?, additional_field_3=?, 
                additional_field_4=?, additional_field_4_format=?
                WHERE id = ? AND company_id = ?");
            $stmt->execute([
                $party_name, $phone_number, $gstin, $gst_type, $state, $email,
                $billing_address, $shipping_address, $billing_pincode, $billing_city,
                $opening_balance, $opening_balance_date, $credit_limit_type, $credit_limit,
                $af1, $af2, $af3, $af4, $af4_format,
                $party_id, $company_id
            ]);
            $targetPartyId = $party_id;
        } else {
            // ── INSERT NEW PARTY ──
            $stmt = $pdo->prepare("INSERT INTO parties
                (user_id, company_id, party_name, phone_number, gstin, gst_type, state, email,
                 billing_address, shipping_address, billing_pincode, billing_city,
                 opening_balance, opening_balance_date, credit_limit_type, credit_limit,
                 additional_field_1, additional_field_2, additional_field_3, 
                 additional_field_4, additional_field_4_format)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id, $company_id, $party_name, $phone_number, $gstin,
                $gst_type, $state, $email, $billing_address, $shipping_address,
                $billing_pincode, $billing_city,
                $opening_balance, $opening_balance_date, $credit_limit_type, $credit_limit,
                $af1, $af2, $af3, $af4, $af4_format
            ]);
            $targetPartyId = $pdo->lastInsertId();
        }

        // ── AJAX RESPONSE FOR MODALS ──
        if (!empty($_POST['ajax_request'])) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'party' => [
                    'id' => $targetPartyId,
                    'party_name' => $party_name,
                    'phone_number' => $phone_number,
                    'net_balance' => $opening_balance,
                ]
            ]);
            exit();
        }

        $saveAction = $_POST['save_action'] ?? 'save';
        if ($saveAction === 'save_new') {
            header("Location: party_new.php?added=1");
        } else {
            header("Location: parties.php?party_id=" . $targetPartyId . "&added=1");
        }
        exit();

    } catch (PDOException $e) {
        if (!empty($_POST['ajax_request'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit();
        }
        echo "<script>alert('Error saving party: " . addslashes($e->getMessage()) . "'); window.location.href='parties.php';</script>";
        exit();
    }
} else {
    header("Location: parties.php");
    exit();
}
?>
