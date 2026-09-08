<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('cash_bank');
require_once 'db.php';

function actionMenu(int $id, string $currentStatus): string
{
    $ddId = "am-dd-cheque-{$id}";
    $statusItems = '';
    if ($currentStatus === 'Pending') {
        $statusItems = "<button type='button' class='am-item' style='color:#1fa971;' onclick=\"event.stopPropagation();updateChequeStatus({$id},'Cleared')\"><i class='ph ph-check-circle' style='color:#1fa971;font-size:16px;'></i> Mark Cleared</button>
            <button type='button' class='am-item' style='color:#e5484d;' onclick=\"event.stopPropagation();updateChequeStatus({$id},'Bounced')\"><i class='ph ph-x-circle' style='color:#e5484d;font-size:16px;'></i> Mark Bounced</button>";
    }
    return <<<HTML
<div style="display:flex;align-items:center;justify-content:flex-end;gap:2px;white-space:nowrap;" onclick="event.stopPropagation()">
    <div class="am-wrap" onclick="event.stopPropagation()">
        <button type="button" class="am-trigger" data-target="{$ddId}"
                onclick="event.stopPropagation();toggleMenu(this)" title="More actions">⋮</button>
        <div class="am-dropdown" id="{$ddId}" onclick="event.stopPropagation()">
            {$statusItems}
            <button type="button" class="am-item am-delete"
                    onclick="event.stopPropagation();confirmDelete({$id},'cheque')">
                <i class="ph ph-trash am-icon-del"></i> Delete</button>
        </div>
    </div>
</div>
HTML;
}

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$activePage = 'cash_bank';

$stmt = $pdo->prepare("SELECT c.*, p.party_name FROM cheques c LEFT JOIN parties p ON p.id = c.party_id
                        WHERE c.company_id = ? ORDER BY c.cheque_date DESC, c.id DESC");
$stmt->execute([$company_id]);
$cheques = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT id, party_name FROM parties WHERE company_id = ? ORDER BY party_name ASC");
$stmt->execute([$company_id]);
$parties = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Cheques — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<style>
    .empty-hero{text-align:center;padding:70px 20px;}
    .empty-hero .icon{font-size:4rem;margin-bottom:16px;}
    .empty-hero h2{font-size:16px;font-weight:800;color:#001a40;margin-bottom:4px;}
    .empty-hero p{color:var(--muted);font-size:12.5px;}
    .chip-pending{background:rgba(224,160,32,.15);color:#8a6100;}
    .chip-cleared{background:rgba(31,169,113,.12);color:#1fa971;}
    .chip-bounced{background:rgba(229,72,77,.12);color:#e5484d;}

    .modal-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;}
    .modal-backdrop.open{display:flex;}
    .modal-box{background:#fff;border-radius:12px;width:100%;max-width:440px;overflow:hidden;}
    .modal-hdr{padding:16px 20px;border-bottom:1px solid #edf2f7;display:flex;justify-content:space-between;align-items:center;}
    .modal-hdr h3{margin:0;font-size:16px;font-weight:700;}
    .modal-hdr button{background:none;border:none;font-size:20px;color:#a0aec0;cursor:pointer;}
    .modal-bdy{padding:20px;}
    .modal-bdy label{font-size:11px;color:var(--muted);font-weight:600;display:block;margin-bottom:5px;}
    .modal-bdy input, .modal-bdy select{width:100%;border:1px solid var(--border);border-radius:6px;padding:9px 10px;font-size:13px;margin-bottom:14px;box-sizing:border-box;}
    .modal-ftr{padding:14px 20px;background:#f7fafc;border-top:1px solid #edf2f7;display:flex;justify-content:flex-end;gap:12px;}
    .radio-row{display:flex;gap:20px;margin-bottom:14px;}
    .radio-row label{display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;font-weight:400;}

    .am-wrap { position:relative; display:inline-block; }
    .am-trigger { background:none; border:none; font-size:22px; font-weight:700; cursor:pointer; color:#9ca3af; padding:2px 8px; border-radius:6px; }
    .am-trigger:hover { background:#f3f4f6; color:#111; }
    .am-dropdown { display:none; position:fixed; min-width:170px; background:#fff; border:1px solid #e5e7eb; border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,.18); z-index:99999; overflow:hidden; }
    .am-dropdown.am-open { display:block; }
    .am-item { display:flex; align-items:center; gap:10px; width:100%; padding:10px 16px; font-size:13px; font-weight:500; color:#374151; background:none; border:none; text-decoration:none; cursor:pointer; text-align:left; font-family:inherit; box-sizing:border-box; }
    .am-item:hover { background:#f9fafb; }
    .am-delete{color:#dc2626 !important;border-top:1px solid #f3f4f6 !important;}
    .am-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:999999; align-items:center; justify-content:center; }
    .am-overlay.am-show { display:flex; }
    .am-confirm-box { background:#fff; border-radius:14px; padding:32px 28px 24px; max-width:380px; width:90%; text-align:center; }
    .am-confirm-actions { display:flex; gap:12px; justify-content:center; margin-top:20px; }
    .am-btn-cancel { padding:10px 24px; border:1px solid #d1d5db; background:#fff; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px; }
    .am-btn-delete { padding:10px 24px; border:none; background:#dc2626; color:#fff; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px; }
</style>
<script src="export-toolbar.js"></script>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Cheque Details</div>
            <div class="topbar-actions">
                <?php if (!empty($cheques)): ?>
                <div class="export-toolbar">
                    <button type="button" class="export-btn export-btn-excel" onclick="exportTableToExcel('chequesTable','Cheques')"><i class="ph ph-file-csv ic"></i><span>Excel</span></button>
                    <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic"></i><span>Print</span></button>
                </div>
                <?php endif; ?>
                <button type="button" class="btn btn-blue" onclick="openAddModal()">+ Add Cheque</button>
            </div>
        </div>
        <div class="content">
            <?php if (empty($cheques)): ?>
                <div class="empty-hero">
                    <div class="icon">🧾</div>
                    <h2>No Cheques to Show</h2>
                    <p>You haven't added any Cheque transactions yet.</p>
                </div>
            <?php else: ?>
                <div class="card" style="padding:0;overflow:hidden;">
                    <table class="tbl" id="chequesTable">
                        <thead><tr>
                            <th>Type</th><th>Party</th><th>Cheque No.</th><th>Bank</th>
                            <th>Date</th><th>Amount</th><th>Status</th><th class="no-export" style="width:44px"></th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($cheques as $c):
                                $chipClass = $c['status']==='Cleared' ? 'chip-cleared' : ($c['status']==='Bounced' ? 'chip-bounced' : 'chip-pending');
                            ?>
                            <tr data-id="<?php echo $c['id']; ?>">
                                <td><?php echo $c['cheque_type']==='received' ? 'Received' : 'Issued'; ?></td>
                                <td><b><?php echo htmlspecialchars($c['party_name'] ?? '—'); ?></b></td>
                                <td><?php echo htmlspecialchars($c['cheque_number'] ?: '—'); ?></td>
                                <td><?php echo htmlspecialchars($c['bank_name'] ?: '—'); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($c['cheque_date'])); ?></td>
                                <td class="num">₹ <?php echo number_format($c['amount'], 2); ?></td>
                                <td><span class="chip <?php echo $chipClass; ?>"><?php echo htmlspecialchars($c['status']); ?></span></td>
                                <td class="no-export"><?php echo actionMenu($c['id'], $c['status']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="addModal">
    <div class="modal-box">
        <div class="modal-hdr">
            <h3>Add Cheque</h3>
            <button type="button" onclick="closeAddModal()">&times;</button>
        </div>
        <div class="modal-bdy">
            <div class="radio-row">
                <label><input type="radio" name="chequeType" value="received" checked> Received</label>
                <label><input type="radio" name="chequeType" value="issued"> Issued</label>
            </div>
            <label>Party</label>
            <select id="partyId">
                <option value="">Select party (optional)</option>
                <?php foreach ($parties as $p): ?>
                    <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['party_name']); ?></option>
                <?php endforeach; ?>
            </select>
            <label>Cheque Number</label>
            <input type="text" id="chequeNumber" placeholder="e.g. 123456">
            <label>Bank Name</label>
            <input type="text" id="bankName" placeholder="e.g. HDFC Bank">
            <label>Amount *</label>
            <input type="number" step="0.01" id="amount" placeholder="0.00">
            <label>Cheque Date</label>
            <input type="date" id="chequeDate" value="<?php echo date('Y-m-d'); ?>">
            <label>Description</label>
            <input type="text" id="description" placeholder="Optional note">
        </div>
        <div class="modal-ftr">
            <button type="button" class="btn btn-outline" onclick="closeAddModal()">Cancel</button>
            <button type="button" class="btn btn-blue" onclick="saveCheque()">Save</button>
        </div>
    </div>
</div>

<?php include __DIR__ . '/action_menu_ui.php'; ?>

<!-- 🚀 THE MISSING JAVASCRIPT ENGINE -->
<script>
    // Handles Opening the Popup Window
    function openAddModal() {
        document.getElementById('addModal').classList.add('open');
        document.getElementById('chequeDate').valueAsDate = new Date();
    }

    // Handles Closing the Window and Clearing Old Data
    function closeAddModal() {
        document.getElementById('addModal').classList.remove('open');
        document.getElementById('partyId').value = '';
        document.getElementById('chequeNumber').value = '';
        document.getElementById('bankName').value = '';
        document.getElementById('amount').value = '';
        document.getElementById('description').value = '';
    }

    // Handles Sending the Form Data to the Database
    function saveCheque() {
        const amount = document.getElementById('amount').value;
        if (!amount || amount <= 0) {
            alert('Please enter a valid amount greater than 0.');
            return;
        }

        const typeEle = document.querySelector('input[name="chequeType"]:checked');
        const chequeType = typeEle ? typeEle.value : 'received';

        // Bundle data exactly as save_cheque.php expects it
        const fd = new FormData();
        fd.append('cheque_type', chequeType);
        fd.append('party_id', document.getElementById('partyId').value);
        fd.append('cheque_number', document.getElementById('chequeNumber').value);
        fd.append('bank_name', document.getElementById('bankName').value);
        fd.append('amount', amount);
        fd.append('cheque_date', document.getElementById('chequeDate').value);
        fd.append('description', document.getElementById('description').value);

        // Send to backend
        fetch('save_cheque.php', {
            method: 'POST',
            body: fd
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload(); // Refresh the page to show the new cheque!
            } else {
                alert('Error saving cheque: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(err => {
            alert('A network error occurred while trying to save.');
        });
    }

    // Handles Marking the Cheque as Cleared or Bounced from the 3-dot Menu
    function updateChequeStatus(id, newStatus) {
        if (!confirm('Are you sure you want to mark this cheque as ' + newStatus + '?')) return;
        
        const fd = new FormData();
        fd.append('id', id);
        fd.append('status', newStatus);

        fetch('update_cheque_status.php', {
            method: 'POST',
            body: fd
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload(); 
            } else {
                alert('Error updating status: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(err => {
            alert('A network error occurred while updating the status.');
        });
    }
</script>

<script>
// ══════════════════════════════════════════════════════════
// Keyboard row navigation (Up/Down to move, Enter to open).
// Works across every list module regardless of which table class
// is used (.tbl or .vy-table) or the bank-accounts card grid —
// it looks for the first matching pattern it finds on the page.
// Ignored while focus is inside a text input/search box so typing
// still works normally.
// ══════════════════════════════════════════════════════════
(function () {
    function getRows() {
        var rows = document.querySelectorAll(
            'table.tbl tbody tr[data-id], table.vy-table tbody tr[data-id], ' +
            'table.tbl tbody tr.trans-row, table.tbl tbody tr.clickable, ' +
            '.acct-card'
        );
        return Array.prototype.filter.call(rows, function (r) {
            return r.offsetParent !== null; // only visible rows (respects search/filter hiding)
        });
    }

    var activeIndex = -1;

    function clearHighlight(rows) {
        rows.forEach(function (r) { r.classList.remove('kb-row-active'); });
    }

    function highlight(rows, index) {
        clearHighlight(rows);
        var row = rows[index];
        if (!row) return;
        row.classList.add('kb-row-active');
        row.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    document.addEventListener('keydown', function (e) {
        var tag = (document.activeElement && document.activeElement.tagName) || '';
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;

        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp' && e.key !== 'Enter') return;

        var rows = getRows();
        if (!rows.length) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex = Math.min(activeIndex + 1, rows.length - 1);
            highlight(rows, activeIndex);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex = Math.max(activeIndex - 1, 0);
            highlight(rows, activeIndex);
        } else if (e.key === 'Enter') {
            if (activeIndex < 0 || !rows[activeIndex]) return;
            e.preventDefault();
            rows[activeIndex].click();
        }
    });
})();
</script>
<style>
.kb-row-active { outline: 2px solid #001a40; outline-offset: -2px; background-color: #eef2ff !important; }
</style>

</body>
</html>