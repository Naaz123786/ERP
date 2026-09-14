<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$company_id = (int)$_SESSION['company_id'];
$activePage = 'settings';

$message = '';
$messageType = '';

if (isset($_GET['saved']) && $_GET['saved'] == 1) {
    $message = "Company settings updated successfully!";
    $messageType = "success";
}

// ── SAVE SETTINGS POST HANDLER ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name  = trim($_POST['company_name'] ?? '');
    $business_type = trim($_POST['business_type'] ?? '');
    $phone_number  = trim($_POST['phone_number'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $gstin         = trim($_POST['gstin'] ?? '');
    $state         = trim($_POST['state'] ?? '');
    $address       = trim($_POST['address'] ?? '');
    $signatory_name= trim($_POST['signatory_name'] ?? '');

    if (empty($company_name)) {
        $message = "Company Name cannot be empty.";
        $messageType = "danger";
    } else {
        // Logo Upload Handling
        $logoPath = null;
        if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['company_logo']['tmp_name'];
            $fileName = $_FILES['company_logo']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
            
            if (in_array($fileExtension, $allowedExtensions)) {
                $uploadFileDir = 'uploads/company_logo/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                $newFileName = 'logo_comp_' . $company_id . '_' . time() . '.' . $fileExtension;
                $dest_path = $uploadFileDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $logoPath = $dest_path;
                }
            }
        }

        try {
            if ($logoPath) {
                $stmt = $pdo->prepare("UPDATE companies SET company_name = ?, business_type = ?, phone_number = ?, email = ?, gstin = ?, state = ?, address = ?, signatory_name = ?, logo_path = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$company_name, $business_type, $phone_number, $email, $gstin, $state, $address, $signatory_name, $logoPath, $company_id, $user_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE companies SET company_name = ?, business_type = ?, phone_number = ?, email = ?, gstin = ?, state = ?, address = ?, signatory_name = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$company_name, $business_type, $phone_number, $email, $gstin, $state, $address, $signatory_name, $company_id, $user_id]);
            }

            $_SESSION['company_name'] = $company_name;
            $message = "Settings updated successfully!";
            $messageType = "success";
        } catch (PDOException $e) {
            $message = "Error updating settings: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Fetch current company record
$stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ? AND user_id = ?");
$stmt->execute([$company_id, $user_id]);
$comp = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$comp) {
    die("Company details not found.");
}

$indianStates = [
    'Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat',
    'Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh',
    'Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab',
    'Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh',
    'Uttarakhand','West Bengal',
    'Andaman and Nicobar Islands','Chandigarh','Dadra and Nagar Haveli and Daman and Diu',
    'Delhi','Jammu and Kashmir','Ladakh','Lakshadweep','Puducherry'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Company & System Settings — ERP SOFTWARE v4.0 PRO</title>
    <link href="theme.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo time(); ?>" rel="stylesheet">
    <style>
        .modal-overlay { display: none !important; }
        .modal-overlay.open { display: flex !important; }

        .settings-wrapper {
            max-width: 960px;
            margin: 0 auto;
            padding: 24px;
        }
        .settings-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.04);
            padding: 24px;
            margin-bottom: 24px;
        }
        .settings-card-title {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .form-group-full {
            grid-column: span 2;
        }
        .form-label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 6px;
        }
        .form-control-input {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13.5px;
            color: #1e293b;
            background: #fff;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s;
            font-family: inherit;
        }
        .form-control-input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
        }
        .logo-upload-wrap {
            display: flex;
            align-items: center;
            gap: 20px;
            background: #f8fafc;
            padding: 16px;
            border-radius: 10px;
            border: 1px dashed #cbd5e1;
        }
        .logo-preview-img {
            width: 120px;
            height: 80px;
            object-fit: contain;
            background: #fff;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            padding: 4px;
        }
        .ai-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .ai-box {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 10px;
            padding: 14px;
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }
        .alert-banner {
            padding: 12px 18px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .alert-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

        .btn-save-submit {
            background: #2563eb;
            color: #fff;
            font-weight: 700;
            border: none;
            border-radius: 8px;
            padding: 12px 28px;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(37,99,235,0.3);
            transition: all 0.2s;
        }
        .btn-save-submit:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }

        @media (max-width: 768px) {
            .form-grid, .ai-grid { grid-template-columns: 1fr; }
            .form-group-full { grid-column: span 1; }
        }
    </style>
</head>
<body>

<div class="app">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Settings &gt; Company & System Settings</div>
            <div class="topbar-actions">
                <a href="dashboard.php" class="btn btn-outline" style="text-decoration:none; display:inline-flex; align-items:center; gap:6px;">← Back to Dashboard</a>
            </div>
        </div>

        <div class="content" style="padding:0;">
            <div class="settings-wrapper">

                <?php if (!empty($message)): ?>
                    <div class="alert-banner alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <form action="settings.php" method="POST" enctype="multipart/form-data">
                    
                    <!-- 🏢 BUSINESS PROFILE CARD -->
                    <div class="settings-card">
                        <div class="settings-card-title">
                            <span>🏢 Business Profile & Contact Details</span>
                            <span style="font-size:12px; font-weight:600; color:#64748b;">Company ID: #<?php echo $company_id; ?></span>
                        </div>

                        <div class="form-grid">
                            <div>
                                <label class="form-label">Company / Business Name <span style="color:#ef4444;">*</span></label>
                                <input type="text" name="company_name" class="form-control-input" value="<?php echo htmlspecialchars($comp['company_name'] ?? ''); ?>" required>
                            </div>

                            <div>
                                <label class="form-label">Business Category / Type</label>
                                <input type="text" name="business_type" class="form-control-input" placeholder="e.g. Manufacturing, Retail, Wholesale" value="<?php echo htmlspecialchars($comp['business_type'] ?? ''); ?>">
                            </div>

                            <div>
                                <label class="form-label">Phone Number</label>
                                <input type="text" name="phone_number" class="form-control-input" value="<?php echo htmlspecialchars($comp['phone_number'] ?? ''); ?>">
                            </div>

                            <div>
                                <label class="form-label">Official Email Address</label>
                                <input type="email" name="email" class="form-control-input" placeholder="support@yourcompany.com" value="<?php echo htmlspecialchars($comp['email'] ?? ''); ?>">
                            </div>

                            <div>
                                <label class="form-label">GSTIN (GST Number)</label>
                                <input type="text" name="gstin" class="form-control-input" style="text-transform:uppercase;" placeholder="22AAAAA0000A1Z5" value="<?php echo htmlspecialchars($comp['gstin'] ?? ''); ?>">
                            </div>

                            <div>
                                <label class="form-label">State of Supply</label>
                                <select name="state" class="form-control-input">
                                    <option value="">-- Select State --</option>
                                    <?php foreach ($indianStates as $st): ?>
                                        <option value="<?php echo $st; ?>" <?php echo (isset($comp['state']) && $comp['state'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="form-label">Authorized Signatory Name</label>
                                <input type="text" name="signatory_name" class="form-control-input" placeholder="Owner / Director Name for Bills" value="<?php echo htmlspecialchars($comp['signatory_name'] ?? ''); ?>">
                            </div>

                            <div class="form-group-full">
                                <label class="form-label">Business Address</label>
                                <textarea name="address" class="form-control-input" rows="2" placeholder="Full street address, city, and pincode"><?php echo htmlspecialchars($comp['address'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- 🖼️ BRANDING & LOGO CARD -->
                    <div class="settings-card">
                        <div class="settings-card-title">
                            <span>🖼️ Invoice Logo & Branding</span>
                            <span style="font-size:12px; font-weight:600; color:#64748b;">Supported: JPG, PNG, WEBP, SVG</span>
                        </div>

                        <div class="logo-upload-wrap">
                            <div>
                                <?php if (!empty($comp['logo_path']) && file_exists($comp['logo_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($comp['logo_path']); ?>" alt="Company Logo" class="logo-preview-img">
                                <?php else: ?>
                                    <div class="logo-preview-img" style="display:flex; align-items:center; justify-content:center; color:#94a3b8; font-size:11px; font-weight:700; text-align:center;">No Logo</div>
                                <?php endif; ?>
                            </div>

                            <div style="flex:1;">
                                <label class="form-label">Upload New Company Logo</label>
                                <input type="file" name="company_logo" class="form-control-input" accept="image/*">
                                <span style="font-size:11.5px; color:#64748b; margin-top:4px; display:block;">Your logo will automatically be printed on all invoices, proformas, quotations, and receipts.</span>
                            </div>
                        </div>
                    </div>

                    <!-- 🤖 NEXT-GEN AI FEATURES -->
                    <div class="settings-card">
                        <div class="settings-card-title">
                            <span>🤖 Next-Gen AI & Security Safeguards</span>
                            <span style="background:#dcfce7; color:#15803d; font-size:11px; font-weight:700; padding:2px 8px; border-radius:10px;">ALL ENGINES ACTIVE</span>
                        </div>

                        <div class="ai-grid">
                            <div class="ai-box">
                                <span style="font-size:24px;">🎙️</span>
                                <div>
                                    <strong style="display:block; font-size:13.5px; color:#0369a1;">AI Voice POS Assistant</strong>
                                    <span style="font-size:12px; color:#0284c7;">Natural Hindi & English hands-free voice-to-invoice parser.</span>
                                </div>
                            </div>

                            <div class="ai-box">
                                <span style="font-size:24px;">🛡️</span>
                                <div>
                                    <strong style="display:block; font-size:13.5px; color:#0369a1;">AI Fraud & Anomaly Guard</strong>
                                    <span style="font-size:12px; color:#0284c7;">Pre-save scanner for discount abuse and GPS spoofing.</span>
                                </div>
                            </div>

                            <div class="ai-box">
                                <span style="font-size:24px;">🔐</span>
                                <div>
                                    <strong style="display:block; font-size:13.5px; color:#0369a1;">SHA-256 Crypto Audit Ledger</strong>
                                    <span style="font-size:12px; color:#0284c7;">Zero-Trust blockchain chain for audit-proof verification.</span>
                                </div>
                            </div>

                            <div class="ai-box">
                                <span style="font-size:24px;">🌿</span>
                                <div>
                                    <strong style="display:block; font-size:13.5px; color:#0369a1;">ESG Carbon Footprint Meter</strong>
                                    <span style="font-size:12px; color:#0284c7;">Calculates itemized CO2 footprint and eco offset metrics.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:12px;">
                        <a href="dashboard.php" class="btn btn-outline" style="text-decoration:none; padding:12px 24px; font-weight:600;">Cancel</a>
                        <button type="submit" class="btn-save-submit">💾 Save Company Settings</button>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

</body>
</html>
