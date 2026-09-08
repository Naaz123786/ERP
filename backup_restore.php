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

$company_id = $_SESSION['company_id'];
$activePage = 'backup_restore';

$stmt = $pdo->prepare("SELECT company_name FROM companies WHERE id = ?");
$stmt->execute([$company_id]);
$currentCompany = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Backup &amp; Restore — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<style>
    .br-card { background:#fff; border:1px solid var(--border); border-radius:12px; padding:26px; margin-bottom:20px; box-shadow:0 2px 10px rgba(20,40,80,.04); }
    .br-card h2 { font-size:15px; font-weight:800; margin-bottom:6px; }
    .br-card p { font-size:13px; color:var(--muted); line-height:1.6; margin-bottom:18px; }
    .br-row { display:flex; align-items:center; gap:16px; flex-wrap:wrap; }
    .br-icon { width:44px; height:44px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
    .br-icon.blue { background:#eaf1ff; }
    .br-icon.green { background:#e8f9ee; }
    .br-file-input { display:none; }
    .br-file-label { display:inline-flex; align-items:center; gap:8px; background:#f7f9fc; border:1px dashed var(--border); border-radius:8px; padding:12px 18px; font-size:13px; font-weight:600; cursor:pointer; color:var(--text); }
    .br-file-label:hover { border-color:var(--blue); }
    .br-selected-file { font-size:12.5px; color:var(--muted); margin-top:8px; }
    .br-warning { background:#fff7e6; border:1px solid #f5d99a; border-radius:8px; padding:12px 16px; font-size:12.5px; color:#7a4d00; margin-top:14px; line-height:1.6; }
    .br-status { margin-top:14px; font-size:13px; font-weight:600; }
    .br-status.success { color:#16a34a; }
    .br-status.error { color:#dc2626; }
    @media screen and (max-width: 992px) {
        .br-row { flex-direction: column; align-items: flex-start; }
        .br-card { padding: 18px; }
    }

    /* ═══ Auto-Backup panel ═══ */
    .ab-toggle-row { display:flex; align-items:center; gap:12px; }
    .ab-switch { position:relative; display:inline-block; width:42px; height:24px; flex-shrink:0; }
    .ab-switch input { opacity:0; width:0; height:0; }
    .ab-slider { position:absolute; cursor:pointer; inset:0; background:#cbd5e1; border-radius:100px; transition:0.2s; }
    .ab-slider:before { content:""; position:absolute; width:18px; height:18px; left:3px; top:3px; background:#fff; border-radius:50%; transition:0.2s; }
    .ab-switch input:checked + .ab-slider { background:var(--blue); }
    .ab-switch input:checked + .ab-slider:before { transform:translateX(18px); }

    .ab-history-row { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 14px; font-size:12.5px; border-bottom:1px solid var(--border); }
    .ab-history-row:last-child { border-bottom:none; }
    .ab-history-row .ab-hist-date { font-weight:600; color:var(--text); }
    .ab-history-row .ab-hist-size { color:var(--muted); }
    .ab-history-row .ab-hist-failed { color:#dc2626; font-weight:600; }
    .ab-history-empty { padding:16px; text-align:center; color:var(--muted); font-size:12.5px; }
    .ab-hist-download { color:var(--blue); font-weight:600; text-decoration:none; font-size:12px; }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Backup &amp; Restore</div>
        </div>
        <div class="content">

            <div class="br-card">
                <div class="br-row" style="align-items:flex-start;">
                    <div class="br-icon blue" style="background:#eafbf1;">🔁</div>
                    <div style="flex:1;min-width:200px;">
                        <h2>Automatic Backup</h2>
                        <p>Successworks can automatically save a backup of <strong><?php echo htmlspecialchars($currentCompany['company_name'] ?? 'this company'); ?></strong>'s data on its own — no need to remember to click "Download Backup." The last 14 automatic backups are always kept, so you can go back to an earlier point if needed.</p>

                        <div id="autoBackupLoading" style="font-size:12.5px;color:var(--muted);">Loading status…</div>

                        <div id="autoBackupPanel" style="display:none;">
                            <div class="ab-toggle-row">
                                <label class="ab-switch">
                                    <input type="checkbox" id="abEnabledToggle" onchange="abSaveSettings()">
                                    <span class="ab-slider"></span>
                                </label>
                                <span id="abEnabledLabel" style="font-weight:600;font-size:13px;">Auto-backup is on</span>
                            </div>

                            <div style="margin-top:14px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                <span style="font-size:12.5px;color:var(--muted);">Frequency:</span>
                                <select id="abFrequencySelect" onchange="abSaveSettings()" style="max-width:160px;">
                                    <option value="daily">Daily</option>
                                    <option value="weekly">Weekly</option>
                                </select>
                                <button type="button" class="btn btn-outline" id="abRunNowBtn" onclick="abRunNow()">Run Backup Now</button>
                            </div>

                            <div id="abLastRun" style="font-size:12.5px;color:var(--muted);margin-top:12px;"></div>
                            <div id="abRunStatus" style="font-size:12.5px;font-weight:600;margin-top:8px;"></div>

                            <div style="margin-top:18px;">
                                <div style="font-size:12.5px;font-weight:700;color:var(--text);margin-bottom:8px;">Recent Automatic Backups</div>
                                <div id="abHistoryList" style="border:1px solid var(--border);border-radius:8px;overflow:hidden;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="br-card">
                <div class="br-row">
                    <div class="br-icon blue">📥</div>
                    <div style="flex:1;min-width:200px;">
                        <h2>Download Backup</h2>
                        <p>Downloads a complete copy of <strong><?php echo htmlspecialchars($currentCompany['company_name'] ?? 'this company'); ?></strong>'s data — parties, items, sales, purchases, production, staff, and everything else — as a single file you keep on your own computer.</p>
                        <button type="button" class="btn btn-blue" onclick="window.location.href='backup_export.php'">⬇️ Download Backup Now</button>
                    </div>
                </div>
            </div>

            <div class="br-card">
                <div class="br-row" style="align-items:flex-start;">
                    <div class="br-icon green">📤</div>
                    <div style="flex:1;min-width:200px;">
                        <h2>Restore from Backup</h2>
                        <p>Restoring a backup file creates a <strong>brand new company</strong> filled with that data — it never changes or deletes any of your existing companies. You can pick which one to work in afterward from the company switcher.</p>

                        <label class="br-file-label" for="backupFileInput">
                            📁 <span id="fileLabel">Choose backup file (.json)</span>
                        </label>
                        <input type="file" id="backupFileInput" class="br-file-input" accept=".json">

                        <div>
                            <button type="button" class="btn btn-outline" style="margin-top:14px;" id="restoreBtn" onclick="restoreBackup()" disabled>Restore as New Company</button>
                        </div>

                        <div class="br-warning">⚠️ Only restore backup files you trust — ideally ones downloaded from this same Successworks account.</div>
                        <div id="restoreStatus" class="br-status"></div>
                    </div>
                </div>
            </div>

            <div class="br-card">
                <div class="br-row" style="align-items:flex-start;">
                    <div class="br-icon" style="background:#fff4e6;">🔄</div>
                    <div style="flex:1;min-width:200px;">
                        <h2>Import from Vyapar</h2>
                        <p>Bringing data over from Vyapar? Upload your Vyapar backup file (<code>.vyb</code>) below. We'll show you exactly what's inside — how many parties, items, and transactions — before anything is imported. This also always creates a <strong>brand new company</strong>, and never touches your existing data.</p>

                        <label class="br-file-label" for="vyaparFileInput">
                            📁 <span id="vyaparFileLabel">Choose Vyapar backup file (.vyb)</span>
                        </label>
                        <input type="file" id="vyaparFileInput" class="br-file-input" accept=".vyb,.vyp">

                        <div>
                            <button type="button" class="btn btn-outline" style="margin-top:14px;" id="vyaparPreviewBtn" onclick="previewVyaparBackup()" disabled>Preview This Backup</button>
                        </div>

                        <div id="vyaparPreviewStatus" class="br-status"></div>
                        <div id="vyaparPreviewResult" style="display:none;margin-top:16px;"></div>
                    </div>
                </div>
            </div>

            <div class="br-card">
                <div class="br-row" style="align-items:flex-start;">
                    <div class="br-icon" style="background:#e6f9ee;"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#16a34a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="m8 13 2.5 6L13 13m3 0-2.5 6L16 13"></path></svg></div>
                    <div style="flex:1;min-width:200px;">
                        <h2>Import Items from Excel</h2>
                        <p>Have an Items backup Excel file from your old billing app? Upload it below — we'll show you exactly what's inside before anything is added. This adds items to your <strong>current company</strong> (unlike the options above, it does not create a new one), and skips items that already exist by name.</p>

                        <label class="br-file-label" for="itemsExcelInput">
                            📁 <span id="itemsExcelLabel">Choose Items Excel file (.xlsx)</span>
                        </label>
                        <input type="file" id="itemsExcelInput" class="br-file-input" accept=".xlsx,.xls">

                        <div>
                            <button type="button" class="btn btn-outline" style="margin-top:14px;" id="itemsExcelPreviewBtn" onclick="previewItemsExcel()" disabled>Preview This File</button>
                        </div>

                        <div id="itemsExcelStatus" class="br-status"></div>
                        <div id="itemsExcelResult" style="display:none;margin-top:16px;"></div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
const itemsExcelInput = document.getElementById('itemsExcelInput');
const itemsExcelLabel = document.getElementById('itemsExcelLabel');
const itemsExcelPreviewBtn = document.getElementById('itemsExcelPreviewBtn');
const itemsExcelStatus = document.getElementById('itemsExcelStatus');
const itemsExcelResult = document.getElementById('itemsExcelResult');

itemsExcelInput.addEventListener('change', function(){
    if (itemsExcelInput.files.length > 0) {
        itemsExcelLabel.textContent = itemsExcelInput.files[0].name;
        itemsExcelPreviewBtn.disabled = false;
    } else {
        itemsExcelLabel.textContent = 'Choose Items Excel file (.xlsx)';
        itemsExcelPreviewBtn.disabled = true;
    }
});

let itemsExcelParsedRows = []; // 🚀 stash the previewed rows so Confirm can send them back directly

function previewItemsExcel(){
    if (!itemsExcelInput.files.length) return;

    itemsExcelPreviewBtn.disabled = true;
    itemsExcelPreviewBtn.textContent = 'Reading file…';
    itemsExcelStatus.textContent = '';
    itemsExcelStatus.className = 'br-status';
    itemsExcelResult.style.display = 'none';

    const fd = new FormData();
    fd.append('ajax_preview_items', '1');
    fd.append('excel_file', itemsExcelInput.files[0]);

    fetch('import_items.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            itemsExcelPreviewBtn.disabled = false;
            itemsExcelPreviewBtn.textContent = 'Preview This File';

            if (!data.success) {
                itemsExcelStatus.textContent = '❌ ' + (data.error || 'Could not read this file.');
                itemsExcelStatus.className = 'br-status error';
                return;
            }
            if (data.count === 0) {
                itemsExcelStatus.textContent = 'No items found in this file.';
                itemsExcelStatus.className = 'br-status';
                return;
            }

            itemsExcelParsedRows = data.rows; // keep the full parsed list for Confirm

            let html = `<div style="font-size:13px;margin-bottom:12px;"><strong>${data.count}</strong> item(s) found. Review a few below, then confirm to add them.</div>`;
            html += `<div style="max-height:260px;overflow-y:auto;border:1px solid var(--border);border-radius:8px;margin-bottom:14px;">`;
            html += `<table style="width:100%;border-collapse:collapse;font-size:12.5px;">`;
            html += `<thead><tr style="background:#f8fafc;"><th style="text-align:left;padding:8px 10px;">Item Name</th><th style="text-align:left;padding:8px 10px;">HSN</th><th style="text-align:left;padding:8px 10px;">Unit</th><th style="text-align:left;padding:8px 10px;">Tax</th><th style="text-align:left;padding:8px 10px;">Sale Price</th></tr></thead><tbody>`;
            data.rows.slice(0, 20).forEach(row => {
                html += `<tr style="border-top:1px solid var(--border);"><td style="padding:8px 10px;">${escapeHtmlIE(row.item_name)}</td><td style="padding:8px 10px;">${escapeHtmlIE(row.hsn_code)}</td><td style="padding:8px 10px;">${escapeHtmlIE(row.unit)}</td><td style="padding:8px 10px;">${escapeHtmlIE(row.tax_rate)}</td><td style="padding:8px 10px;">${row.sale_price}</td></tr>`;
            });
            html += `</tbody></table></div>`;
            if (data.count > 20) {
                html += `<div style="font-size:12px;color:var(--muted);margin-bottom:10px;">…and ${data.count - 20} more.</div>`;
            }

            html += `<label style="display:flex;align-items:center;gap:8px;font-size:13px;margin-bottom:14px;"><input type="checkbox" id="itemsSkipExisting" checked> Skip items that already exist (matched by name)</label>`;
            html += `<button type="button" class="btn btn-blue" id="itemsExcelConfirmBtn" onclick="confirmItemsImport()">Confirm Import — Add ${data.count} Items</button>`;
            html += `<div id="itemsExcelConfirmStatus" class="br-status" style="margin-top:10px;"></div>`;

            itemsExcelResult.innerHTML = html;
            itemsExcelResult.style.display = 'block';
        })
        .catch(() => {
            itemsExcelPreviewBtn.disabled = false;
            itemsExcelPreviewBtn.textContent = 'Preview This File';
            itemsExcelStatus.textContent = '❌ Network error — please try again.';
            itemsExcelStatus.className = 'br-status error';
        });
}

function confirmItemsImport(){
    const skipExisting = document.getElementById('itemsSkipExisting').checked;
    const confirmBtn = document.getElementById('itemsExcelConfirmBtn');
    const confirmStatus = document.getElementById('itemsExcelConfirmStatus');

    confirmBtn.disabled = true;
    confirmBtn.textContent = 'Importing…';
    confirmStatus.textContent = '';
    confirmStatus.className = 'br-status';

    const fd = new FormData();
    fd.append('ajax_confirm_items', '1');
    // 🚀 Send the parsed rows back directly instead of relying on the
    // server session remembering them from the earlier Preview call —
    // that dependency was why imports silently added 0 items.
    fd.append('rows_json', JSON.stringify(itemsExcelParsedRows));
    if (skipExisting) fd.append('skip_existing', '1');

    fetch('import_items.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Confirm Import';
                confirmStatus.textContent = '❌ Import failed.';
                confirmStatus.className = 'br-status error';
                return;
            }
            let msg = `✅ ${data.inserted} item(s) added.`;
            if (data.skipped > 0) msg += ` ${data.skipped} skipped (already existed).`;
            if (data.failed > 0) msg += ` ${data.failed} failed.`;
            confirmStatus.textContent = msg;
            confirmStatus.className = 'br-status success';
            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Imported';
        })
        .catch(() => {
            confirmBtn.disabled = false;
            confirmBtn.textContent = 'Confirm Import';
            confirmStatus.textContent = '❌ Network error — please try again.';
            confirmStatus.className = 'br-status error';
        });
}

function escapeHtmlIE(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}
</script>

<script>
const fileInput = document.getElementById('backupFileInput');
const fileLabel = document.getElementById('fileLabel');
const restoreBtn = document.getElementById('restoreBtn');
const statusEl = document.getElementById('restoreStatus');

fileInput.addEventListener('change', function(){
    if (fileInput.files.length > 0) {
        fileLabel.textContent = fileInput.files[0].name;
        restoreBtn.disabled = false;
    } else {
        fileLabel.textContent = 'Choose backup file (.json)';
        restoreBtn.disabled = true;
    }
});

function restoreBackup(){
    if (!fileInput.files.length) return;
    if (!confirm('This will create a new company from this backup file. Continue?')) return;

    restoreBtn.disabled = true;
    restoreBtn.textContent = 'Restoring…';
    statusEl.textContent = '';
    statusEl.className = 'br-status';

    const fd = new FormData();
    fd.append('backup_file', fileInput.files[0]);

    fetch('backup_import.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            restoreBtn.textContent = 'Restore as New Company';
            if (data.success) {
                statusEl.textContent = '✅ Restored successfully as "' + data.company_name + '". Switch companies to view it.';
                statusEl.className = 'br-status success';
                restoreBtn.disabled = true;
                fileInput.value = '';
                fileLabel.textContent = 'Choose backup file (.json)';
            } else {
                statusEl.textContent = '❌ ' + (data.error || 'Restore failed.');
                statusEl.className = 'br-status error';
                restoreBtn.disabled = false;
            }
        })
        .catch(() => {
            restoreBtn.textContent = 'Restore as New Company';
            restoreBtn.disabled = false;
            statusEl.textContent = '❌ Network error — please try again.';
            statusEl.className = 'br-status error';
        });
}

// ══════════════════════════════════════════════
// VYAPAR IMPORT — PREVIEW STEP ONLY (step 1 of 2).
// This calls vyapar_preview.php, which ONLY reads the uploaded file and
// reports what's inside — it never writes anything to the database. The
// actual import (step 2) is a separate, later piece so nothing happens to
// real data until this preview has been reviewed.
// ══════════════════════════════════════════════
const vyaparFileInput = document.getElementById('vyaparFileInput');
const vyaparFileLabel = document.getElementById('vyaparFileLabel');
const vyaparPreviewBtn = document.getElementById('vyaparPreviewBtn');
const vyaparPreviewStatus = document.getElementById('vyaparPreviewStatus');
const vyaparPreviewResult = document.getElementById('vyaparPreviewResult');

vyaparFileInput.addEventListener('change', function(){
    if (vyaparFileInput.files.length > 0) {
        vyaparFileLabel.textContent = vyaparFileInput.files[0].name;
        vyaparPreviewBtn.disabled = false;
    } else {
        vyaparFileLabel.textContent = 'Choose Vyapar backup file (.vyb)';
        vyaparPreviewBtn.disabled = true;
    }
    vyaparPreviewResult.style.display = 'none';
    vyaparPreviewStatus.textContent = '';
});

function previewVyaparBackup(){
    if (!vyaparFileInput.files.length) return;

    vyaparPreviewBtn.disabled = true;
    vyaparPreviewBtn.textContent = 'Reading file…';
    vyaparPreviewStatus.textContent = '';
    vyaparPreviewStatus.className = 'br-status';
    vyaparPreviewResult.style.display = 'none';

    const fd = new FormData();
    fd.append('vyapar_file', vyaparFileInput.files[0]);

    fetch('vyapar_preview.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            vyaparPreviewBtn.disabled = false;
            vyaparPreviewBtn.textContent = 'Preview This Backup';

            if (!data.success) {
                vyaparPreviewStatus.textContent = '❌ ' + (data.error || 'Could not read this file.');
                vyaparPreviewStatus.className = 'br-status error';
                return;
            }

            vyaparPreviewStatus.textContent = '';

            let html = `<div style="background:#f7f9fc;border:1px solid var(--border);border-radius:8px;padding:16px;">`;
            html += `<div style="font-size:13px;margin-bottom:12px;"><strong>${data.party_count}</strong> parties and <strong>${data.item_count}</strong> items found (shared across all companies in this file).</div>`;

            html += `<div style="font-size:12.5px;font-weight:700;color:var(--text);margin-bottom:10px;">Choose which company to import:</div>`;

            data.firms.forEach((firm, idx) => {
                html += `<label style="display:block;border:1.5px solid var(--border);border-radius:8px;padding:12px 14px;margin-bottom:8px;cursor:pointer;">`;
                html += `<input type="radio" name="vyaparFirmChoice" value="${firm.firm_id}" data-firm-name="${firm.firm_name.replace(/"/g,'&quot;')}" ${idx===0 ? 'checked' : ''} style="margin-right:8px;">`;
                html += `<strong style="font-size:13.5px;">🏢 ${firm.firm_name}</strong> <span style="font-size:12px;color:var(--muted);">— ${firm.total_txns} transactions</span>`;
                html += `<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;margin-left:24px;">`;
                firm.breakdown.forEach(b => {
                    html += `<span style="background:#fff;border:1px solid var(--border);border-radius:6px;padding:4px 10px;font-size:11.5px;color:var(--text);">${b.label}: <strong>${b.count}</strong></span>`;
                });
                html += `</div></label>`;
            });

            html += `</div>`;
            html += `<div style="margin-top:14px;">`;
            html += `<label style="font-size:12.5px;font-weight:600;display:block;margin-bottom:6px;">New company name (optional)</label>`;
            html += `<input type="text" id="vyaparCompanyNameInput" placeholder="Leave blank to use the Vyapar firm name" style="width:100%;max-width:340px;padding:9px 12px;border:1px solid var(--border);border-radius:6px;font-size:13px;">`;
            html += `</div>`;
            html += `<button type="button" class="btn btn-blue" style="margin-top:14px;" id="vyaparImportBtn" onclick="runVyaparImport()">Import Selected Company</button>`;
            html += `<div class="br-warning" style="margin-top:12px;">⚠️ Currently imports Parties, Items, Sales, and Purchases. Payments, Expenses, Orders, Estimates, and Purchase Returns are not included yet — a follow-up update will add these. This always creates a brand-new company and never touches your existing data.</div>`;
            html += `<div id="vyaparImportStatus" class="br-status" style="margin-top:10px;"></div>`;

            vyaparPreviewResult.innerHTML = html;
            vyaparPreviewResult.style.display = 'block';
        })
        .catch(() => {
            vyaparPreviewBtn.disabled = false;
            vyaparPreviewBtn.textContent = 'Preview This Backup';
            vyaparPreviewStatus.textContent = '❌ Network error — please try again.';
            vyaparPreviewStatus.className = 'br-status error';
        });
}

// ══════════════════════════════════════════════
// VYAPAR IMPORT — STEP 2: the actual write, only runs after the person has
// reviewed the preview above and picked a firm. Same explicit confirmation
// pattern as the existing "Restore from Backup" card.
// ══════════════════════════════════════════════
function runVyaparImport(){
    const selectedRadio = document.querySelector('input[name="vyaparFirmChoice"]:checked');
    if (!selectedRadio) {
        alert('Please select a company to import.');
        return;
    }
    const firmId = selectedRadio.value;
    const firmName = selectedRadio.getAttribute('data-firm-name');
    const companyNameInput = document.getElementById('vyaparCompanyNameInput');
    const customName = companyNameInput ? companyNameInput.value.trim() : '';

    if (!confirm(`This will create a NEW company from "${firmName}" — Parties, Items, Sales, and Purchases will be imported. Your existing companies are never changed. Continue?`)) {
        return;
    }

    const importBtn = document.getElementById('vyaparImportBtn');
    const importStatus = document.getElementById('vyaparImportStatus');
    importBtn.disabled = true;
    importBtn.textContent = 'Importing… this may take a moment';
    importStatus.textContent = '';
    importStatus.className = 'br-status';

    const fd = new FormData();
    fd.append('vyapar_file', vyaparFileInput.files[0]);
    fd.append('firm_id', firmId);
    if (customName) fd.append('company_name', customName);

    fetch('vyapar_import.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            importBtn.disabled = false;
            importBtn.textContent = 'Import Selected Company';

            if (!data.success) {
                importStatus.textContent = '❌ ' + (data.error || 'Import failed.');
                importStatus.className = 'br-status error';
                return;
            }

            const imp = data.imported;
            importStatus.innerHTML = `✅ Imported as "<strong>${data.company_name}</strong>": ${imp.parties} parties, ${imp.items} items, ${imp.sales} sales, ${imp.purchases} purchases. Switch companies to view it.`;
            importStatus.className = 'br-status success';
            importBtn.disabled = true;
        })
        .catch(() => {
            importBtn.disabled = false;
            importBtn.textContent = 'Import Selected Company';
            importStatus.textContent = '❌ Network error — please try again. If the file is large, this can take a little while; please be patient before retrying.';
            importStatus.className = 'br-status error';
        });
}

// ══════════════════════════════════════════════
// AUTO-BACKUP PANEL
// ══════════════════════════════════════════════
function abFormatDate(iso){
    if (!iso) return null;
    const d = new Date(iso.replace(' ', 'T'));
    if (isNaN(d.getTime())) return null;
    return d.toLocaleString('en-IN', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' });
}

function abRenderHistory(history){
    const wrap = document.getElementById('abHistoryList');
    if (!history || history.length === 0) {
        wrap.innerHTML = '<div class="ab-history-empty">No automatic backups yet.</div>';
        return;
    }
    wrap.innerHTML = history.map(h => {
        const dateStr = abFormatDate(h.created_at) || h.created_at;
        if (h.status === 'failed') {
            return `<div class="ab-history-row"><span class="ab-hist-date">${dateStr}</span><span class="ab-hist-failed">Failed</span></div>`;
        }
        const sizeKb = (h.file_size / 1024).toFixed(1);
        return `<div class="ab-history-row">
            <span class="ab-hist-date">${dateStr}</span>
            <span class="ab-hist-size">${sizeKb} KB</span>
            <a class="ab-hist-download" href="auto_backup_download.php?id=${h.id}">Download</a>
        </div>`;
    }).join('');
}

function abLoadStatus(){
    fetch('auto_backup_status.php')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            document.getElementById('autoBackupLoading').style.display = 'none';
            document.getElementById('autoBackupPanel').style.display = 'block';

            document.getElementById('abEnabledToggle').checked = data.settings.enabled;
            document.getElementById('abEnabledLabel').textContent = data.settings.enabled ? 'Auto-backup is on' : 'Auto-backup is off';
            document.getElementById('abFrequencySelect').value = data.settings.frequency;

            const lastRunStr = abFormatDate(data.settings.last_run_at);
            document.getElementById('abLastRun').textContent = lastRunStr
                ? ('Last automatic backup: ' + lastRunStr)
                : 'No automatic backup has run yet.';

            abRenderHistory(data.history);
        })
        .catch(() => {
            document.getElementById('autoBackupLoading').textContent = 'Could not load auto-backup status.';
        });
}

function abSaveSettings(){
    const enabled = document.getElementById('abEnabledToggle').checked;
    const frequency = document.getElementById('abFrequencySelect').value;
    document.getElementById('abEnabledLabel').textContent = enabled ? 'Auto-backup is on' : 'Auto-backup is off';

    const fd = new FormData();
    fd.append('enabled', enabled ? '1' : '');
    fd.append('frequency', frequency);

    fetch('auto_backup_toggle.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) alert('Could not save settings: ' + (data.error || 'Unknown error'));
        })
        .catch(() => alert('Network error while saving settings.'));
}

function abRunNow(){
    const btn = document.getElementById('abRunNowBtn');
    const statusEl = document.getElementById('abRunStatus');
    btn.disabled = true;
    btn.textContent = 'Running…';
    statusEl.textContent = '';

    fetch('auto_backup_run_now.php', { method: 'POST' })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.textContent = 'Run Backup Now';
            if (data.success) {
                statusEl.textContent = '✅ Backup completed just now.';
                statusEl.style.color = '#16a34a';
                abLoadStatus();
            } else {
                statusEl.textContent = '❌ ' + (data.error || 'Backup failed.');
                statusEl.style.color = '#dc2626';
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.textContent = 'Run Backup Now';
            statusEl.textContent = '❌ Network error — please try again.';
            statusEl.style.color = '#dc2626';
        });
}

abLoadStatus();
</script>
</body>
</html>