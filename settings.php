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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company & System Settings | ERP SOFTWARE v4.0 PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --bg-slate: #f8fafc;
            --card-bg: #ffffff;
            --text-dark: #0f172a;
            --border-color: #e2e8f0;
        }
        body {
            background-color: var(--bg-slate);
            color: var(--text-dark);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .main-wrapper {
            display: flex;
            min-height: 100vh;
        }
        .content-area {
            flex: 1;
            padding: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }
        .settings-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            padding: 28px;
            margin-bottom: 24px;
        }
        .settings-header {
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 16px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo-preview-box {
            width: 140px;
            height: 90px;
            border: 2px dashed #cbd5e1;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #f8fafc;
        }
        .logo-preview-box img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        .ai-feature-pill {
            background: linear-gradient(135deg, #eff6ff, #e0e7ff);
            border: 1px solid #c7d2fe;
            border-radius: 12px;
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 14px;
        }
    </style>
</head>
<body>

<div class="main-wrapper">
    <?php if (file_exists('includes/sidebar.php')) include 'includes/sidebar.php'; ?>

    <div class="content-area">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <a href="dashboard.php" class="text-decoration-none text-secondary small fw-bold"><i class="fas fa-arrow-left me-1"></i> Back to Dashboard</a>
                <h2 class="fw-bold mt-1 mb-0"><i class="fas fa-sliders-h text-primary me-2"></i> Company & System Settings</h2>
                <p class="text-muted mb-0">Manage your business profile, GST details, branding logo, and AI engine preferences</p>
            </div>
            <div>
                <span class="badge bg-primary px-3 py-2 rounded-pill"><i class="fas fa-check-circle me-1"></i> ERP SOFTWARE v4.0 PRO</span>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show fw-semibold" role="alert">
                <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form action="settings.php" method="POST" enctype="multipart/form-data">
            <!-- 🏢 COMPANY PROFILE CARD -->
            <div class="settings-card">
                <div class="settings-header">
                    <h4 class="fw-bold mb-0 text-primary"><i class="fas fa-building me-2"></i> Business Profile & Contact Details</h4>
                    <span class="text-muted small">Company ID: #<?php echo $company_id; ?></span>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Company / Business Name <span class="text-danger">*</span></label>
                        <input type="text" name="company_name" class="form-control" value="<?php echo htmlspecialchars($comp['company_name'] ?? ''); ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Business Category / Type</label>
                        <input type="text" name="business_type" class="form-control" placeholder="e.g. Retail, Wholesale, Manufacturing, Electronics" value="<?php echo htmlspecialchars($comp['business_type'] ?? ''); ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Phone Number</label>
                        <input type="text" name="phone_number" class="form-control" value="<?php echo htmlspecialchars($comp['phone_number'] ?? ''); ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Official Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="support@yourcompany.com" value="<?php echo htmlspecialchars($comp['email'] ?? ''); ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">GSTIN (GST Number)</label>
                        <input type="text" name="gstin" class="form-control text-uppercase" placeholder="22AAAAA0000A1Z5" value="<?php echo htmlspecialchars($comp['gstin'] ?? ''); ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">State of Supply</label>
                        <select name="state" class="form-select">
                            <option value="">-- Select State --</option>
                            <?php foreach ($indianStates as $st): ?>
                                <option value="<?php echo $st; ?>" <?php echo (isset($comp['state']) && $comp['state'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Authorized Signatory Name</label>
                        <input type="text" name="signatory_name" class="form-control" placeholder="Owner / Director Name for Bills" value="<?php echo htmlspecialchars($comp['signatory_name'] ?? ''); ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Business Address</label>
                        <textarea name="address" class="form-control" rows="2" placeholder="Full street address, city, and pincode"><?php echo htmlspecialchars($comp['address'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- 🖼️ BRANDING & LOGO UPLOAD CARD -->
            <div class="settings-card">
                <div class="settings-header">
                    <h4 class="fw-bold mb-0 text-primary"><i class="fas fa-image me-2"></i> Invoice Logo & Branding</h4>
                    <span class="text-muted small">JPG, PNG, WEBP, SVG</span>
                </div>

                <div class="d-flex align-items-center gap-4">
                    <div class="logo-preview-box">
                        <?php if (!empty($comp['logo_path']) && file_exists($comp['logo_path'])): ?>
                            <img src="<?php echo htmlspecialchars($comp['logo_path']); ?>" alt="Company Logo">
                        <?php else: ?>
                            <span class="text-muted small text-center"><i class="fas fa-image fa-2x mb-1 block"></i><br>No Logo</span>
                        <?php endif; ?>
                    </div>

                    <div class="flex-grow-1">
                        <label class="form-label fw-bold">Upload New Company Logo</label>
                        <input type="file" name="company_logo" class="form-control mb-1" accept="image/*">
                        <div class="form-text">Upload your business logo to automatically embed it on all printed sale invoices, proformas, and quotes.</div>
                    </div>
                </div>
            </div>

            <!-- 🤖 AI & NEXT-GEN ENGINE STATUS CARD -->
            <div class="settings-card">
                <div class="settings-header">
                    <h4 class="fw-bold mb-0 text-primary"><i class="fas fa-robot me-2"></i> Next-Gen AI & Cryptographic Features</h4>
                    <span class="badge bg-success">All Engines Active</span>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="ai-feature-pill">
                            <i class="fas fa-microphone-alt fa-2x text-primary"></i>
                            <div>
                                <h6 class="fw-bold mb-1">🎙️ AI Voice POS Assistant</h6>
                                <p class="small text-muted mb-0">Web Speech API natural Hindi & English voice-to-invoice parser.</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="ai-feature-pill">
                            <i class="fas fa-shield-alt fa-2x text-danger"></i>
                            <div>
                                <h6 class="fw-bold mb-1">🛡️ AI Fraud & Anomaly Guard</h6>
                                <p class="small text-muted mb-0">Pre-save scanner for discount abuse, price drops, and GPS spoofing.</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="ai-feature-pill">
                            <i class="fas fa-link fa-2x text-success"></i>
                            <div>
                                <h6 class="fw-bold mb-1">🔐 SHA-256 Crypto Audit Ledger</h6>
                                <p class="small text-muted mb-0">Zero-Trust blockchain chain ledger for audit-proof verification.</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="ai-feature-pill">
                            <i class="fas fa-leaf fa-2x text-warning"></i>
                            <div>
                                <h6 class="fw-bold mb-1">🌿 ESG Carbon Footprint Meter</h6>
                                <p class="small text-muted mb-0">Calculates CO2 metrics and appends eco sustainability badges.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-3 mt-4">
                <a href="dashboard.php" class="btn btn-outline-secondary px-4 fw-bold">Cancel</a>
                <button type="submit" class="btn btn-primary px-5 fw-bold"><i class="fas fa-save me-2"></i> Save Settings</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
