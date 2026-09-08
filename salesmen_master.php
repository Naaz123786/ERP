<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    header("Location: login.php");
    exit();
}

$company_id = (int)$_SESSION['company_id'];
$activePage = 'sale'; 

// 🚀 HANDLE DELETE ACTION
if (isset($_GET['action']) && $_GET['action'] === 'delete' && !empty($_GET['id'])) {
    $delId = (int)$_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM salesmen WHERE id = ? AND company_id = ?");
    $stmt->execute([$delId, $company_id]);
    header("Location: salesmen_master.php");
    exit();
}

// 🚀 HANDLE ADD / EDIT SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = !empty($_POST['salesman_id']) ? (int)$_POST['salesman_id'] : null;
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pin = trim($_POST['pin'] ?? '');

    if ($name && $phone && $pin) {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE salesmen SET name = ?, phone = ?, pin_code = ? WHERE id = ? AND company_id = ?");
            $stmt->execute([$name, $phone, $pin, $id, $company_id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO salesmen (company_id, name, phone, pin_code) VALUES (?, ?, ?, ?)");
            $stmt->execute([$company_id, $name, $phone, $pin]);
        }
    }
    header("Location: salesmen_master.php");
    exit();
}

// Fetch all Salesmen
$stmt = $pdo->prepare("SELECT * FROM salesmen WHERE company_id = ? ORDER BY id DESC");
$stmt->execute([$company_id]);
$salesmen = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Salesmen</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">
<style>
    .form-card { background: #fff; padding: 22px 24px; border-radius: 12px; border: 1px solid var(--border); margin-bottom: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.03); }
    .form-grid { display: grid; grid-template-columns: 1.5fr 1fr 1fr auto; gap: 16px; align-items: end; }
    
    .form-group { margin-bottom: 0; }
    .form-group label { display: block; font-size: 12px; font-weight: 700; color: var(--muted); margin-bottom: 6px; }
    .form-group input { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13.5px; box-sizing: border-box; outline: none; transition: border-color 0.2s; background: #fff; }
    .form-group input:focus { border-color: var(--blue); }
    
    .btn-submit { background: var(--blue); color: #fff; border: none; padding: 10px 22px; border-radius: 8px; font-weight: 700; cursor: pointer; transition: all 0.2s; font-size: 13.5px; height: 42px; white-space: nowrap; display: inline-flex; align-items: center; justify-content: center; gap: 6px; }
    .btn-submit:hover { background: #1d4ed8; transform: translateY(-1px); }

    .table-container { background: #fff; border-radius: 12px; border: 1px solid var(--border); overflow: visible; box-shadow: 0 2px 8px rgba(0,0,0,0.03); }
    table.tbl { width: 100%; border-collapse: collapse; margin: 0; }
    table.tbl th, table.tbl td { padding: 14px 20px; text-align: left; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; vertical-align: middle; }
    table.tbl th { background: #f8fafc; font-size: 11px; color: var(--muted); text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; }
    table.tbl tr:last-child td { border-bottom: none; }
    
    .dot-btn { background: none; border: none; font-size: 20px; font-weight: 800; color: #64748b; cursor: pointer; padding: 4px 12px; border-radius: 6px; transition: background 0.15s; line-height: 1; display: inline-block; }
    .dot-btn:hover { background: #f1f5f9; color: #0f172a; }
    
    .action-menu { display: none; position: absolute; right: 45px; top: 10px; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); z-index: 9999; min-width: 190px; text-align: left; overflow: hidden; }
    .action-menu a { display: block; padding: 12px 16px; font-size: 13px; font-weight: 600; color: #1e293b; text-decoration: none; border-bottom: 1px solid #f1f5f9; transition: background 0.15s; }
    .action-menu a:hover { background: #f8fafc; color: var(--blue); }
    .action-menu a.del-link { color: #ef4444; border-bottom: none; }
    .action-menu a.del-link:hover { background: #fef2f2; color: #dc2626; }

    .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 999999; align-items: center; justify-content: center; backdrop-filter: blur(2px); }
    .modal-overlay.open { display: flex !important; }
    .modal-box { background: #fff; border-radius: 12px; width: 100%; max-width: 440px; padding: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.2); box-sizing: border-box; }

    @media (max-width: 768px) {
        .form-grid { grid-template-columns: 1fr; gap: 14px; }
        .btn-submit { width: 100%; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Manage Salesmen</div>
            <div class="topbar-actions">
                <a href="salesmen_tracking.php" class="btn btn-outline" style="border-color: #10b981; color: #10b981; font-weight: 800;">🗺️ Go to Live Map</a>
            </div>
        </div>
        
        <div class="content">
            <div class="form-card">
                <h3 style="margin-top: 0; margin-bottom: 16px; font-size: 16px; color: #0f172a; font-weight: 800;">Add New Salesman</h3>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Salesman Name *</label>
                            <input type="text" name="name" required placeholder="e.g. Rahul Sharma">
                        </div>
                        <div class="form-group">
                            <label>Phone Number (Login) *</label>
                            <input type="tel" name="phone" required placeholder="e.g. 9876543210">
                        </div>
                        <div class="form-group">
                            <label>4-Digit PIN Code *</label>
                            <input type="text" name="pin" required placeholder="****" maxlength="10">
                        </div>
                        <button type="submit" class="btn-submit">➕ Save Salesman</button>
                    </div>
                </form>
            </div>

            <div class="table-container">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Phone Number</th>
                            <th>Login PIN</th>
                            <th>Status</th>
                            <th style="text-align: center; width: 60px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($salesmen as $s): ?>
                        <tr>
                            <td><b style="color: #0f172a;"><?php echo htmlspecialchars($s['name']); ?></b></td>
                            <td style="color: #475569; font-weight: 600;"><?php echo htmlspecialchars($s['phone']); ?></td>
                            <td style="color: #475569; font-weight: 600;"><?php echo htmlspecialchars($s['pin_code']); ?></td>
                            <td><span style="background: #dcfce7; color: #16a34a; padding: 4px 10px; border-radius: 6px; font-size: 11.5px; font-weight: 800;">Active</span></td>
                            <td style="text-align: center; position: relative;">
                                <button type="button" class="dot-btn" onclick="toggleMenu(event, <?php echo $s['id']; ?>)">⋮</button>
                                
                                <div class="action-menu" id="menu_<?php echo $s['id']; ?>">
                                    <a href="#" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($s)); ?>); return false;">✏️ Edit Details</a>
                                    
                                    <a href="salesmen_tracking.php?salesman_id=<?php echo $s['id']; ?>">🗺️ View Map Route</a>
                                    
                                    <?php 
                                        // 🚀 THE FIX: Chrome Intent Link bypasses the APK entirely
                                        $phoneForWa = $s['phone'];
                                        if (strlen($phoneForWa) == 10 && ctype_digit($phoneForWa)) {
                                            $phoneForWa = '91' . $phoneForWa; 
                                        }
                                        
                                        $intentLink = "intent://app.successworks.in/salesman_device.php#Intent;scheme=https;package=com.android.chrome;end;";
                                        $iosLink = "https://app.successworks.in/salesman_device.php";
                                        
                                        $waText = "Hello *" . $s['name'] . "*,\n\nHere is your Sales Tracker access:\n\n🌐 *For Android (Click Here):*\n" . $intentLink . "\n\n🍏 *For iPhone (Click Here):*\n" . $iosLink . "\n\n📱 *Phone:* " . $s['phone'] . "\n🔑 *PIN:* " . $s['pin_code'] . "\n\nPlease login and press Start Work.";
                                        
                                        $waLink = "https://wa.me/" . $phoneForWa . "?text=" . rawurlencode($waText);
                                    ?>
                                    <a href="<?php echo $waLink; ?>" target="_blank" style="color: #16a34a;">📱 Share to WhatsApp</a>
                                    
                                    <a href="salesmen_master.php?action=delete&id=<?php echo $s['id']; ?>" class="del-link" onclick="return confirm('Delete this salesman?');">🗑️ Delete</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($salesmen)): ?>
                        <tr><td colspan="5" style="text-align:center; padding: 40px 20px; color: var(--muted); font-size: 14px;">No salesmen added yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="editSalesmanModal">
    <div class="modal-box">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
            <h3 style="margin:0; font-size:17px; color:#0f172a; font-weight:800;">Edit Salesman</h3>
            <button type="button" onclick="closeEditModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:#94a3b8;">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="salesman_id" id="editId">
            <div class="form-group" style="margin-bottom:14px;">
                <label>Salesman Name *</label>
                <input type="text" name="name" id="editName" required>
            </div>
            <div class="form-group" style="margin-bottom:14px;">
                <label>Phone Number *</label>
                <input type="tel" name="phone" id="editPhone" required>
            </div>
            <div class="form-group" style="margin-bottom:20px;">
                <label>4-Digit PIN Code *</label>
                <input type="text" name="pin" id="editPin" required maxlength="10">
            </div>
            <div style="display:flex; gap:10px;">
                <button type="button" onclick="closeEditModal()" style="flex:1; padding:11px; background:#f1f5f9; border:1px solid #cbd5e1; border-radius:8px; font-weight:700; color:#475569; cursor:pointer;">Cancel</button>
                <button type="submit" class="btn-submit" style="flex:1;">Update Salesman</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleMenu(event, id) {
    event.stopPropagation();
    const allMenus = document.querySelectorAll('.action-menu');
    const targetMenu = document.getElementById('menu_' + id);
    let isCurrentlyOpen = targetMenu.style.display === 'block';
    allMenus.forEach(m => m.style.display = 'none');
    if (!isCurrentlyOpen) targetMenu.style.display = 'block';
}

document.addEventListener('click', function(e) {
    if (!e.target.classList.contains('dot-btn')) {
        document.querySelectorAll('.action-menu').forEach(m => m.style.display = 'none');
    }
});

function openEditModal(salesman) {
    document.getElementById('editId').value = salesman.id;
    document.getElementById('editName').value = salesman.name;
    document.getElementById('editPhone').value = salesman.phone;
    document.getElementById('editPin').value = salesman.pin_code;
    document.getElementById('editSalesmanModal').classList.add('open');
}

function closeEditModal() {
    document.getElementById('editSalesmanModal').classList.remove('open');
}
</script>
</body>
</html>