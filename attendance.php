<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('salary_labor');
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

$company_id = $_SESSION['company_id'];
$activePage = 'salary_labor';

$date = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');

$stmt = $pdo->prepare("SELECT * FROM employees WHERE company_id = ? AND status = 'Active' ORDER BY employee_name ASC");
$stmt->execute([$company_id]);
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Existing attendance marks for this date ──
$stmt = $pdo->prepare("SELECT employee_id, status FROM attendance WHERE company_id = ? AND attendance_date = ?");
$stmt->execute([$company_id, $date]);
$marks = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $m) { $marks[$m['employee_id']] = $m['status']; }

$prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
$nextDate = date('Y-m-d', strtotime($date . ' +1 day'));
$isToday = $date === date('Y-m-d');

$statusOptions = ['Present' => '#1fa971', 'Absent' => '#e5484d', 'Half Day' => '#e0a020', 'Paid Leave' => '#3f7fe0', 'Holiday' => '#8b5cf6'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Attendance — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<link rel="stylesheet" href="flatpickr.min.css">
<script src="flatpickr.min.js"></script>
<style>
    .att-datebar{display:flex;align-items:center;gap:14px;background:#fff;border:1px solid var(--border);border-radius:10px;padding:14px 20px;margin-bottom:16px;}
    .att-nav-btn{background:#f7f9fc;border:1px solid var(--border);border-radius:6px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;cursor:pointer;font-weight:700;color:var(--muted);text-decoration:none;}
    .att-nav-btn:hover{border-color:var(--blue);color:var(--blue);}
    .att-date-input{border:1px solid var(--border);border-radius:6px;padding:8px 12px;font-size:13px;font-weight:600;}
    .att-today-badge{background:rgba(63,127,224,.1);color:var(--blue);font-size:11px;font-weight:700;padding:3px 10px;border-radius:100px;}
    .att-mark-all{margin-left:auto;background:#1fa971;color:#fff;border:none;padding:8px 16px;border-radius:6px;font-size:12.5px;font-weight:700;cursor:pointer;}

    .att-summary-strip{display:flex;gap:14px;margin-bottom:16px;flex-wrap:wrap;}
    .att-summary-chip{background:#fff;border:1px solid var(--border);border-radius:8px;padding:10px 16px;font-size:12.5px;font-weight:600;display:flex;align-items:center;gap:8px;}
    .att-dot{width:8px;height:8px;border-radius:50%;}

    .att-row{display:flex;align-items:center;justify-content:space-between;padding:14px 20px;border-bottom:1px solid #f0f2f6;}
    .att-row:last-child{border-bottom:none;}
    .att-emp-name{font-weight:700;font-size:13.5px;}
    .att-emp-desig{font-size:11px;color:var(--muted);}
    .att-btn-group{display:flex;gap:6px;flex-wrap:wrap;}
    .att-status-btn{border:1.5px solid var(--border);background:#fff;border-radius:100px;padding:6px 14px;font-size:11.5px;font-weight:600;cursor:pointer;color:var(--muted);transition:all .12s;}
    .att-status-btn.selected{color:#fff;border-color:transparent;}
    .empty-big{text-align:center;padding:60px 20px;}
    .empty-big .icon{font-size:3rem;margin-bottom:14px;}
    .att-dropdown-item{transition: background 0.15s ease, color 0.15s ease;}
    .att-dropdown-item:hover{background:#f1f5f9;color:var(--blue) !important;}
    
    /* 3-Dot Row Menu Styling */
    .att-row-menu{border:1px solid var(--border);background:#fff;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,0.1);padding:4px 0;}
    .att-menu-item{padding:8px 16px;font-size:12.5px;font-weight:600;color:var(--text);cursor:pointer;text-align:left;transition:all 0.1s;}
    .att-menu-item:hover{background:#f1f5f9;color:var(--blue);}
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Attendance</div>
            <div class="topbar-actions">
                <a href="employees_list.php" class="btn btn-outline">👷 Manage Employees</a>
                <a href="salary_list.php" class="btn btn-blue">💰 Salary / Payroll</a>
            </div>
        </div>
        <div class="content">
            <div class="att-datebar" style="display: flex !important; flex-direction: row !important; align-items: center !important; gap: 10px !important; flex-wrap: wrap !important; width: 100% !important; background: #fff !important; padding: 14px 20px !important; border: 1px solid var(--border) !important; border-radius: 10px !important; box-sizing: border-box !important; margin-bottom: 16px !important;">
                <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
                    <a href="attendance.php?date=<?php echo $prevDate; ?>" class="att-nav-btn">‹</a>
                    <input type="text" id="datePicker" class="att-date-input" value="<?php echo $date; ?>" style="width: 150px !important; height: 38px !important; box-sizing: border-box !important; padding: 8px 10px !important; font-size: 13px !important; font-weight: 600 !important; border: 1px solid var(--border) !important; border-radius: 6px !important; background: #fff !important; cursor: pointer !important;">
                    <a href="attendance.php?date=<?php echo $nextDate; ?>" class="att-nav-btn">›</a>
                    <?php if ($isToday): ?><span class="att-today-badge">TODAY</span><?php endif; ?>
                </div>

                <?php
                $counts = ['Present'=>0,'Absent'=>0,'Half Day'=>0,'Paid Leave'=>0,'Holiday'=>0];
                foreach ($marks as $st) { if (isset($counts[$st])) $counts[$st]++; }
                $unmarked = count($employees) - count($marks);
                ?>

                <!-- Custom Dropdown Menu for stats placed to the right of the date selector in the same line -->
                <div class="att-dropdown-wrap" style="position: relative; display: inline-block;">
                    <button type="button" class="att-nav-btn" onclick="toggleAttDropdown()" style="width: auto !important; padding: 0 14px !important; height: 38px !important; display: inline-flex !important; align-items: center !important; gap: 8px !important; font-size: 13px !important; font-weight: 600 !important; background: #fff !important; color: var(--text) !important; border: 1px solid var(--border) !important; border-radius: 6px !important; cursor: pointer !important;">
                        📊 Stats Summary <span style="font-size: 9px; margin-left: 2px;">▼</span>
                    </button>
                    <div id="attDropdownMenu" style="display: none; position: absolute; left: 0; top: 44px; background: #fff; border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 4px 16px rgba(0,0,0,0.1); padding: 6px; z-index: 100; min-width: 180px; flex-direction: column; gap: 4px; box-sizing: border-box;">
                        <?php foreach ($statusOptions as $label => $color): ?>
                            <div class="att-dropdown-item" style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--text); white-space: nowrap; cursor: pointer; padding: 8px 12px; border-radius: 6px;" onclick="filterEmployeesByStatus('<?php echo $label; ?>')">
                                <span class="att-dot" style="background:<?php echo $color; ?>; width: 8px; height: 8px; border-radius: 50%;"></span>
                                <span><?php echo $label; ?>:</span>
                                <span id="count-<?php echo str_replace(' ','',$label); ?>"><?php echo $counts[$label]; ?></span>
                            </div>
                        <?php endforeach; ?>
                        <div class="att-dropdown-item" style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--text); border-top: 1px solid #f0f2f6; padding: 8px 12px; margin-top: 2px; white-space: nowrap; cursor: pointer; border-radius: 6px;" onclick="filterEmployeesByStatus('Not Marked')">
                            <span class="att-dot" style="background:#c9ccd3; width: 8px; height: 8px; border-radius: 50%;"></span>
                            <span>Not Marked:</span>
                            <span id="count-unmarked"><?php echo max(0,$unmarked); ?></span>
                        </div>
                    </div>
                </div>

                <?php if (!empty($employees)): ?>
                <button type="button" class="att-mark-all" onclick="markAllPresent()" style="margin-left: auto !important; height: 38px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important;">✓ Mark All Present</button>
                <?php endif; ?>
            </div>

            <div class="card" style="padding:0;overflow:hidden;">
                <?php if (empty($employees)): ?>
                    <div class="empty-big">
                        <div class="icon">👷</div>
                        <div style="font-weight:600;margin-bottom:4px;">No active employees</div>
                        <div style="color:var(--muted);font-size:12.5px;margin-bottom:18px;">Add employees first to start marking attendance.</div>
                        <a href="employee_new.php" class="btn btn-blue" style="display:inline-flex;">+ Add Employee</a>
                    </div>
                <?php else: foreach ($employees as $emp):
                    $current = $marks[$emp['id']] ?? null;
                    $hasStatus = $current !== null;
                ?>
                <div class="att-row" data-emp="<?php echo $emp['id']; ?>" data-current-status="<?php echo htmlspecialchars($current ?: ''); ?>">
                    <div>
                        <div class="att-emp-name"><?php echo htmlspecialchars($emp['employee_name']); ?></div>
                        <div class="att-emp-desig"><?php echo htmlspecialchars($emp['designation'] ?: ''); ?></div>
                    </div>
                    
                    <!-- Right side wrapper containing both views -->
                    <div class="att-view-container" style="display: flex; align-items: center; gap: 12px; margin-left: auto;">
                        
                        <!-- 1. Badge View (visible if already saved/marked) -->
                        <div class="att-badge-view" style="display: <?php echo $hasStatus ? 'flex' : 'none'; ?>; align-items: center; gap: 12px;">
                            <?php
                            $badgeColor = $statusOptions[$current] ?? '#c9ccd3';
                            ?>
                            <span class="att-status-badge" style="background: <?php echo $badgeColor; ?>; color: #fff; padding: 6px 14px; border-radius: 100px; font-size: 11.5px; font-weight: 700; display: inline-block;">
                                <?php echo htmlspecialchars($current ?: ''); ?>
                            </span>
                            
                            <!-- 3-Dot Action Menu -->
                            <div class="att-action-wrap" style="position: relative; display: inline-block;">
                                <button type="button" class="att-action-dot-btn" onclick="toggleRowMenu(this)" style="background: none; border: none; font-size: 18px; color: var(--muted); cursor: pointer; padding: 4px 8px; font-weight: 700;">⋮</button>
                                <div class="att-row-menu" style="display: none; position: absolute; right: 0; top: 28px; z-index: 50; min-width: 100px; box-sizing: border-box;">
                                    <div class="att-menu-item" onclick="enableEditMode(this)">Edit</div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Edit View (visible if not marked, or when editing) -->
                        <div class="att-edit-view" style="display: <?php echo !$hasStatus ? 'flex' : 'none'; ?>; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <div class="att-btn-group" style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <?php foreach ($statusOptions as $label => $color):
                                    $isSel = $current === $label;
                                ?>
                                <button type="button" class="att-status-btn <?php echo $isSel ? 'selected' : ''; ?>"
                                        style="<?php echo $isSel ? 'background:'.$color.'; border-color: transparent; color: #fff;' : ''; ?>"
                                        data-color="<?php echo $color; ?>"
                                        onclick="selectStatus(this, '<?php echo $label; ?>')">
                                    <?php echo $label; ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Floating Save Button in bottom right corner -->
<div id="globalSaveContainer" style="position: fixed; bottom: 30px; right: 30px; z-index: 999; display: none;">
    <button type="button" onclick="saveAllAttendance()" style="box-shadow: 0 4px 16px rgba(25,118,210,0.35); padding: 12px 24px; font-size: 13.5px; font-weight: 700; border-radius: 100px; display: inline-flex; align-items: center; gap: 8px; border: none; background: #1976d2; color: #fff; cursor: pointer; transition: background 0.15s, transform 0.1s; outline: none;" onmouseover="this.style.background='#1565c0'" onmouseout="this.style.background='#1976d2'">
        💾 Save Attendance
    </button>
</div>

<script>
const ATT_DATE = <?php echo json_encode($date); ?>;
const PREV_STATUSES = <?php echo json_encode($marks); ?>;

function selectStatus(btn, status) {
    const group = btn.closest('.att-btn-group');
    const row = btn.closest('.att-row');
    
    // Unselect other buttons in the group
    group.querySelectorAll('.att-status-btn').forEach(b => {
        b.classList.remove('selected');
        b.style.background = '';
        b.style.borderColor = 'var(--border)';
        b.style.color = 'var(--muted)';
    });
    
    // Select this button
    btn.classList.add('selected');
    btn.style.background = btn.dataset.color;
    btn.style.borderColor = 'transparent';
    btn.style.color = '#fff';
    
    // Save selected status in row dataset temporarily
    row.dataset.selectedStatus = status;
    
    // Check and update visibility of the global save button
    checkGlobalSaveButton();
}

function checkGlobalSaveButton() {
    let hasChanges = false;
    document.querySelectorAll('.att-row').forEach(row => {
        const isEditMode = row.querySelector('.att-edit-view').style.display === 'flex';
        if (isEditMode && row.dataset.selectedStatus) {
            hasChanges = true;
        }
    });
    
    const container = document.getElementById('globalSaveContainer');
    if (hasChanges) {
        container.style.display = 'block';
    } else {
        container.style.display = 'none';
    }
}

function saveAllAttendance() {
    const rowsToSave = [];
    document.querySelectorAll('.att-row').forEach(row => {
        const isEditMode = row.querySelector('.att-edit-view').style.display === 'flex';
        if (isEditMode && row.dataset.selectedStatus) {
            rowsToSave.push({
                empId: row.dataset.emp,
                status: row.dataset.selectedStatus,
                row: row
            });
        }
    });
    
    if (rowsToSave.length === 0) return;
    
    const saveBtn = document.querySelector('#globalSaveContainer button');
    saveBtn.disabled = true;
    saveBtn.innerHTML = '💾 Saving...';
    
    const promises = rowsToSave.map(item => {
        const fd = new FormData();
        fd.append('employee_id', item.empId);
        fd.append('attendance_date', ATT_DATE);
        fd.append('status', item.status);
        
        return fetch('save_attendance.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const prevStatus = item.row.dataset.currentStatus || PREV_STATUSES[item.empId] || null;
                    
                    // Update dataset status
                    item.row.dataset.currentStatus = item.status;
                    
                    // Update live counters
                    updateCounts(prevStatus, item.status);
                    
                    // Update badge view UI
                    const badge = item.row.querySelector('.att-status-badge');
                    badge.textContent = item.status;
                    
                    // Get the color for this status
                    const statusColors = <?php echo json_encode($statusOptions); ?>;
                    badge.style.background = statusColors[item.status] || '#c9ccd3';
                    
                    // Transition UI back to Badge View
                    item.row.querySelector('.att-edit-view').style.display = 'none';
                    item.row.querySelector('.att-badge-view').style.display = 'flex';
                    
                    // Remove temporary selected status
                    delete item.row.dataset.selectedStatus;
                } else {
                    console.error('Error saving attendance for employee ' + item.empId + ': ' + data.error);
                }
            });
    });
    
    Promise.all(promises)
        .then(() => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '💾 Save Attendance';
            document.getElementById('globalSaveContainer').style.display = 'none';
            
            // Auto-update filter visibility if filter is active
            if (typeof activeFilter !== 'undefined' && activeFilter) {
                applyFilterOnly();
            }
        })
        .catch(err => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '💾 Save Attendance';
            alert('Some attendance records could not be saved due to a network error. Please try again.');
        });
}

function updateCounts(prevStatus, newStatus){
    const ids = { 'Present':'count-Present','Absent':'count-Absent','Half Day':'count-HalfDay','Paid Leave':'count-PaidLeave','Holiday':'count-Holiday' };
    if (prevStatus && ids[prevStatus]) {
        const el = document.getElementById(ids[prevStatus]);
        el.textContent = Math.max(0, parseInt(el.textContent) - 1);
    } else {
        const el = document.getElementById('count-unmarked');
        el.textContent = Math.max(0, parseInt(el.textContent) - 1);
    }
    if (ids[newStatus]) {
        const el = document.getElementById(ids[newStatus]);
        el.textContent = parseInt(el.textContent) + 1;
    }
}

function markAllPresent(){
    if (!confirm('Mark all employees as Present for ' + ATT_DATE + '?')) return;
    document.querySelectorAll('.att-row').forEach(row => {
        if (row.querySelector('.att-edit-view').style.display === 'flex') {
            const btns = row.querySelectorAll('.att-status-btn');
            btns.forEach(b => { 
                if (b.textContent.trim() === 'Present') {
                    selectStatus(b, 'Present');
                } 
            });
        }
    });
}

function toggleAttDropdown() {
    const menu = document.getElementById('attDropdownMenu');
    menu.style.display = menu.style.display === 'flex' ? 'none' : 'flex';
}

function toggleRowMenu(btn) {
    document.querySelectorAll('.att-row-menu').forEach(menu => {
        if (menu !== btn.nextElementSibling) {
            menu.style.display = 'none';
        }
    });
    const menu = btn.nextElementSibling;
    menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
}

function enableEditMode(menuItem) {
    const row = menuItem.closest('.att-row');
    const badgeView = row.querySelector('.att-badge-view');
    const editView = row.querySelector('.att-edit-view');
    
    badgeView.style.display = 'none';
    editView.style.display = 'flex';
    
    // Automatically trigger visibility of global save button if changes are present
    checkGlobalSaveButton();
}

document.addEventListener('click', function(e) {
    const wrap = document.querySelector('.att-dropdown-wrap');
    if (wrap && !wrap.contains(e.target)) {
        document.getElementById('attDropdownMenu').style.display = 'none';
    }
    if (!e.target.classList.contains('att-action-dot-btn')) {
        document.querySelectorAll('.att-row-menu').forEach(menu => {
            menu.style.display = 'none';
        });
    }
});

let activeFilter = null;

function filterEmployeesByStatus(status) {
    const dropdownMenu = document.getElementById('attDropdownMenu');
    dropdownMenu.style.display = 'none';
    
    if (activeFilter === status) {
        activeFilter = null;
    } else {
        activeFilter = status;
    }
    
    const filterBtn = document.querySelector('.att-dropdown-wrap button');
    if (activeFilter) {
        filterBtn.innerHTML = `📊 Filter: ${activeFilter} <span style="font-size: 9px; margin-left: 2px;">▼</span>`;
        filterBtn.style.borderColor = '#1976d2';
        filterBtn.style.color = '#1976d2';
    } else {
        filterBtn.innerHTML = `📊 Stats Summary <span style="font-size: 9px; margin-left: 2px;">▼</span>`;
        filterBtn.style.borderColor = 'var(--border)';
        filterBtn.style.color = 'var(--text)';
    }

    applyFilterOnly();
}

function applyFilterOnly() {
    document.querySelectorAll('.att-row').forEach(row => {
        if (!activeFilter) {
            row.style.display = 'flex';
            return;
        }

        const selectedBtn = row.querySelector('.att-status-btn.selected');
        let currentStatus = selectedBtn ? selectedBtn.textContent.trim() : 'Not Marked';
        
        if (activeFilter === 'Not Marked') {
            if (!selectedBtn) {
                row.style.display = 'flex';
            } else {
                row.style.display = 'none';
            }
        } else {
            if (currentStatus === activeFilter) {
                row.style.display = 'flex';
            } else {
                row.style.display = 'none';
            }
        }
    });
}

document.addEventListener("DOMContentLoaded", function() {
    flatpickr("#datePicker", {
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "d/m/Y",
        defaultDate: "<?php echo $date; ?>",
        onChange: function(selectedDates, dateStr) {
            location.href = 'attendance.php?date=' + dateStr;
        }
    });
});
</script>
</body>
</html>
