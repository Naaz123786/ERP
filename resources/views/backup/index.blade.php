@extends('layouts.app')

@section('title', 'Backup & Restore — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-database" style="color: #0A0A0A;"></i> Backup &amp; Restore
    </div>
@endsection

@push('head')
<style>
    html body .app .main {
        height: 100vh;
        display: flex;
        flex-direction: column;
        overflow: hidden !important;
    }

    .backup-scroll-wrapper {
        flex: 1 1 auto;
        overflow-y: auto !important;
        overflow-x: hidden;
        padding: 0 !important;
        width: 100%;
        height: calc(100vh - 60px);
        -webkit-overflow-scrolling: touch;
    }

    .backup-container {
        padding: 20px 24px 100px;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
    }

    .br-card {
        background: #fff;
        border: 1px solid var(--border, #F7F7F1);
        border-radius: 14px;
        padding: 26px;
        margin-bottom: 22px;
        box-shadow: 0 2px 10px rgba(10,10,10,0.02);
        transition: box-shadow 0.2s;
    }
    .br-card:hover {
        box-shadow: 0 4px 16px rgba(10,10,10,0.04);
    }
    .br-card h2 {
        font-size: 16px;
        font-weight: 800;
        margin: 0 0 6px 0;
        color: #0A0A0A;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .br-card p {
        font-size: 13.5px;
        color: var(--muted, #5B626B);
        line-height: 1.6;
        margin-bottom: 18px;
    }
    .br-row {
        display: flex;
        align-items: flex-start;
        gap: 18px;
        flex-wrap: wrap;
    }
    .br-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .br-icon.blue { background: #EEFBC9; color: #0A0A0A; }
    .br-icon.green { background: #F7F7F1; color: #16a34a; }
    .br-icon.orange { background: #F7F7F1; color: #0A0A0A; }
    .br-icon.teal { background: #e6f9f5; color: #0d9488; }

    .br-file-input { display: none; }
    .br-file-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #F7F7F1;
        border: 1.5px dashed var(--border, #C9D0D6);
        border-radius: 10px;
        padding: 12px 18px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        color: #5B626B;
        transition: all 0.2s;
    }
    .br-file-label:hover {
        border-color: #8DBA12;
        background: #EEFBC9;
        color: #0A0A0A;
    }
    .br-selected-file { font-size: 12.5px; color: var(--muted, #5B626B); margin-top: 8px; }
    .br-warning {
        background: #F7F7F1;
        border: 1px solid #fef3c7;
        border-left: 4px solid #f59e0b;
        border-radius: 8px;
        padding: 12px 16px;
        font-size: 13px;
        color: #0A0A0A;
        margin-top: 14px;
        line-height: 1.6;
    }
    .br-status {
        margin-top: 14px;
        font-size: 13px;
        font-weight: 600;
    }
    .br-status.success { color: #16a34a; }
    .br-status.error { color: #dc2626; }

    .btn-blue {
        background: #C7FF2E;
        color: #0A0A0A;
        border: none;
        border-radius: 8px;
        padding: 10px 18px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: background 0.15s;
    }
    .btn-blue:hover:not(:disabled) {
        background: #C7FF2E;
    }
    .btn-blue:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .btn-outline {
        background: #fff;
        color: #5B626B;
        border: 1px solid var(--border, #C9D0D6);
        border-radius: 8px;
        padding: 9px 16px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s;
    }
    .btn-outline:hover:not(:disabled) {
        border-color: #8DBA12;
        color: #0A0A0A;
        background: #F7F7F1;
    }
    .btn-outline:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* ═══ Auto-Backup panel ═══ */
    .ab-toggle-row { display: flex; align-items: center; gap: 12px; }
    .ab-switch { position: relative; display: inline-block; width: 44px; height: 24px; flex-shrink: 0; }
    .ab-switch input { opacity: 0; width: 0; height: 0; }
    .ab-slider { position: absolute; cursor: pointer; inset: 0; background: #C9D0D6; border-radius: 100px; transition: 0.2s; }
    .ab-slider:before { content: ""; position: absolute; width: 18px; height: 18px; left: 3px; top: 3px; background: #fff; border-radius: 50%; transition: 0.2s; box-shadow: 0 1px 3px rgba(10,10,10,0.09); }
    .ab-switch input:checked + .ab-slider { background: #C7FF2E; }
    .ab-switch input:checked + .ab-slider:before { transform: translateX(20px); }

    .ab-history-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 11px 16px; font-size: 13px; border-bottom: 1px solid var(--border, #F7F7F1); }
    .ab-history-row:last-child { border-bottom: none; }
    .ab-history-row .ab-hist-date { font-weight: 600; color: #0A0A0A; }
    .ab-history-row .ab-hist-size { color: #5B626B; }
    .ab-history-row .ab-hist-failed { color: #dc2626; font-weight: 600; }
    .ab-history-empty { padding: 18px; text-align: center; color: var(--muted, #5B626B); font-size: 13px; }
    .ab-hist-download { color: #0A0A0A; font-weight: 700; text-decoration: none; font-size: 12.5px; display: inline-flex; align-items: center; gap: 4px; }
    .ab-hist-download:hover { text-decoration: underline; }

    @media screen and (max-width: 768px) {
        .backup-container { padding: 16px 14px 80px; }
        .br-row { flex-direction: column; align-items: flex-start; }
        .br-card { padding: 18px; }
    }
</style>
@endpush

@section('content')
<div class="backup-scroll-wrapper">
    <div class="backup-container">

        <!-- CARD 1: AUTOMATIC BACKUP -->
        <div class="br-card">
            <div class="br-row">
                <div class="br-icon teal">
                    <i class="ph ph-arrows-clockwise"></i>
                </div>
                <div style="flex: 1; min-width: 240px;">
                    <h2>Automatic Backup</h2>
                    <p>Successworks automatically saves a snapshot of <strong>{{ $currentCompany->company_name ?? 'this company' }}</strong>'s data on its own — no manual download needed. The last 14 automatic backups are preserved safely so you can restore or download any point in time.</p>

                    <div id="autoBackupLoading" style="font-size: 13px; color: var(--muted, #5B626B);">
                        <i class="ph ph-spinner ph-spin"></i> Loading auto-backup settings…
                    </div>

                    <div id="autoBackupPanel" style="display: none;">
                        <div class="ab-toggle-row">
                            <label class="ab-switch">
                                <input type="checkbox" id="abEnabledToggle" onchange="abSaveSettings()">
                                <span class="ab-slider"></span>
                            </label>
                            <span id="abEnabledLabel" style="font-weight: 700; font-size: 13.5px; color: #0A0A0A;">Auto-backup is on</span>
                        </div>

                        <div style="margin-top: 14px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                            <span style="font-size: 13px; color: var(--muted, #5B626B); font-weight: 500;">Frequency:</span>
                            <select id="abFrequencySelect" onchange="abSaveSettings()" style="padding: 7px 12px; border: 1px solid var(--border, #C9D0D6); border-radius: 8px; font-size: 13px; font-weight: 600; color: #0A0A0A; outline: none;">
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                            </select>
                            <button type="button" class="btn-outline" id="abRunNowBtn" onclick="abRunNow()">
                                <i class="ph ph-play"></i> Run Backup Now
                            </button>
                        </div>

                        <div id="abLastRun" style="font-size: 12.5px; color: var(--muted, #5B626B); margin-top: 12px;"></div>
                        <div id="abRunStatus" style="font-size: 13px; font-weight: 600; margin-top: 8px;"></div>

                        <div style="margin-top: 20px;">
                            <div style="font-size: 13px; font-weight: 700; color: #0A0A0A; margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                                <i class="ph ph-clock-counter-clockwise"></i> Recent Automatic Backups
                            </div>
                            <div id="abHistoryList" style="border: 1px solid var(--border, #F7F7F1); border-radius: 10px; overflow: hidden; background: #fff;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CARD 2: DOWNLOAD BACKUP -->
        <div class="br-card">
            <div class="br-row">
                <div class="br-icon blue">
                    <i class="ph ph-download-simple"></i>
                </div>
                <div style="flex: 1; min-width: 240px;">
                    <h2>Download Backup</h2>
                    <p>Download a complete JSON copy of <strong>{{ $currentCompany->company_name ?? 'this company' }}</strong>'s data — parties, items, sales, purchases, production, staff, expenses, and accounting records — directly to your device.</p>
                    <a href="{{ route('backup.export') }}" class="btn-blue" style="text-decoration: none;">
                        <i class="ph ph-file-arrow-down"></i> Download Backup Now
                    </a>
                </div>
            </div>
        </div>

        <!-- CARD 3: RESTORE FROM BACKUP -->
        <div class="br-card">
            <div class="br-row">
                <div class="br-icon green">
                    <i class="ph ph-upload-simple"></i>
                </div>
                <div style="flex: 1; min-width: 240px;">
                    <h2>Restore from Backup</h2>
                    <p>Restoring a backup file creates a <strong>brand new company</strong> containing that data — it never overwrites or deletes your existing company data. You can switch between companies anytime from the top company picker.</p>

                    <label class="br-file-label" for="backupFileInput">
                        <i class="ph ph-folder-open"></i> <span id="fileLabel">Choose backup file (.json)</span>
                    </label>
                    <input type="file" id="backupFileInput" class="br-file-input" accept=".json">

                    <div>
                        <button type="button" class="btn-outline" style="margin-top: 14px;" id="restoreBtn" onclick="restoreBackup()" disabled>
                            <i class="ph ph-arrow-counter-clockwise"></i> Restore as New Company
                        </button>
                    </div>

                    <div class="br-warning">
                        <i class="ph ph-warning ui-ico" aria-hidden="true"></i> <strong>Note:</strong> Only restore backup files you trust — ideally ones downloaded directly from this Successworks application.
                    </div>
                    <div id="restoreStatus" class="br-status"></div>
                </div>
            </div>
        </div>

        <!-- CARD 4: IMPORT FROM VYAPAR -->
        <div class="br-card">
            <div class="br-row">
                <div class="br-icon orange">
                    <i class="ph ph-arrows-merge"></i>
                </div>
                <div style="flex: 1; min-width: 240px;">
                    <h2>Import from Vyapar</h2>
                    <p>Migrating from Vyapar? Upload your Vyapar backup file (<code>.vyb</code> or <code>.vyp</code>) below. We will inspect and show you everything inside — firms, parties, items, and transactions — before anything is created. This always creates a <strong>new company</strong> and leaves your existing data untouched.</p>

                    <label class="br-file-label" for="vyaparFileInput">
                        <i class="ph ph-folder-open"></i> <span id="vyaparFileLabel">Choose Vyapar backup file (.vyb, .vyp)</span>
                    </label>
                    <input type="file" id="vyaparFileInput" class="br-file-input" accept=".vyb,.vyp">

                    <div>
                        <button type="button" class="btn-outline" style="margin-top: 14px;" id="vyaparPreviewBtn" onclick="previewVyaparBackup()" disabled>
                            <i class="ph ph-eye"></i> Preview This Backup
                        </button>
                    </div>

                    <div id="vyaparPreviewStatus" class="br-status"></div>
                    <div id="vyaparPreviewResult" style="display: none; margin-top: 16px;"></div>
                </div>
            </div>
        </div>

        <!-- CARD 5: IMPORT ITEMS FROM EXCEL -->
        <div class="br-card">
            <div class="br-row">
                <div class="br-icon" style="background: #EEFBC9; color: #0A0A0A;">
                    <i class="ph ph-file-xls"></i>
                </div>
                <div style="flex: 1; min-width: 240px;">
                    <h2>Import Items from Excel</h2>
                    <p>Have an Items export spreadsheet from an older billing system? Upload your <code>.xlsx</code> or <code>.xls</code> file below to preview and import products directly into <strong>{{ $currentCompany->company_name ?? 'current company' }}</strong>. Existing items matched by name can be skipped automatically.</p>

                    <label class="br-file-label" for="itemsExcelInput">
                        <i class="ph ph-folder-open"></i> <span id="itemsExcelLabel">Choose Items Excel file (.xlsx, .xls)</span>
                    </label>
                    <input type="file" id="itemsExcelInput" class="br-file-input" accept=".xlsx,.xls">

                    <div>
                        <button type="button" class="btn-outline" style="margin-top: 14px;" id="itemsExcelPreviewBtn" onclick="previewItemsExcel()" disabled>
                            <i class="ph ph-magnifying-glass"></i> Preview This File
                        </button>
                    </div>

                    <div id="itemsExcelStatus" class="br-status"></div>
                    <div id="itemsExcelResult" style="display: none; margin-top: 16px;"></div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
// ══════════════════════════════════════════════
// 1. AUTO-BACKUP PANEL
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
        wrap.innerHTML = '<div class="ab-history-empty">No automatic backups generated yet.</div>';
        return;
    }
    wrap.innerHTML = history.map(h => {
        const dateStr = abFormatDate(h.created_at) || h.created_at;
        if (h.status === 'failed') {
            return `<div class="ab-history-row"><span class="ab-hist-date">${dateStr}</span><span class="ab-hist-failed">Failed: ${h.error_message || 'Error'}</span></div>`;
        }
        const sizeKb = (h.file_size / 1024).toFixed(1);
        const dlUrl = `{{ url('auto-backup-download') }}/${h.id}`;
        return `<div class="ab-history-row">
            <span class="ab-hist-date">${dateStr}</span>
            <span class="ab-hist-size">${sizeKb} KB</span>
            <a class="ab-hist-download" href="${dlUrl}"><i class="ph ph-download"></i> Download</a>
        </div>`;
    }).join('');
}

function abLoadStatus(){
    fetch('{{ route('auto-backup.status') }}')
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
    fd.append('enabled', enabled ? '1' : '0');
    fd.append('frequency', frequency);

    fetch('{{ route('auto-backup.toggle') }}', { method: 'POST', body: fd })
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
    btn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Running…';
    statusEl.textContent = '';

    fetch('{{ route('auto-backup.run-now') }}', { method: 'POST' })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="ph ph-play"></i> Run Backup Now';
            if (data.success) {
                statusEl.textContent = '✅ Backup completed successfully.';
                statusEl.style.color = '#16a34a';
                abLoadStatus();
            } else {
                statusEl.textContent = '❌ ' + (data.error || 'Backup failed.');
                statusEl.style.color = '#dc2626';
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="ph ph-play"></i> Run Backup Now';
            statusEl.textContent = '❌ Network error — please try again.';
            statusEl.style.color = '#dc2626';
        });
}

// ══════════════════════════════════════════════
// 2. RESTORE FROM BACKUP (.json)
// ══════════════════════════════════════════════
const fileInput = document.getElementById('backupFileInput');
const fileLabel = document.getElementById('fileLabel');
const restoreBtn = document.getElementById('restoreBtn');
const restoreStatusEl = document.getElementById('restoreStatus');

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
    if (!confirm('This will create a brand new company from this backup file. Continue?')) return;

    restoreBtn.disabled = true;
    restoreBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Restoring…';
    restoreStatusEl.textContent = '';
    restoreStatusEl.className = 'br-status';

    const fd = new FormData();
    fd.append('backup_file', fileInput.files[0]);

    fetch('{{ route('backup.import') }}', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            restoreBtn.innerHTML = '<i class="ph ph-arrow-counter-clockwise"></i> Restore as New Company';
            if (data.success) {
                restoreStatusEl.innerHTML = `✅ Restored successfully as "<strong>${escapeHtml(data.company_name)}</strong>". Switch companies in the header/menu to work in it.`;
                restoreStatusEl.className = 'br-status success';
                restoreBtn.disabled = true;
                fileInput.value = '';
                fileLabel.textContent = 'Choose backup file (.json)';
            } else {
                restoreStatusEl.textContent = '❌ ' + (data.error || 'Restore failed.');
                restoreStatusEl.className = 'br-status error';
                restoreBtn.disabled = false;
            }
        })
        .catch(() => {
            restoreBtn.innerHTML = '<i class="ph ph-arrow-counter-clockwise"></i> Restore as New Company';
            restoreBtn.disabled = false;
            restoreStatusEl.textContent = '❌ Network error — please try again.';
            restoreStatusEl.className = 'br-status error';
        });
}

// ══════════════════════════════════════════════
// 3. VYAPAR PREVIEW & IMPORT (.vyb / .vyp)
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
        vyaparFileLabel.textContent = 'Choose Vyapar backup file (.vyb, .vyp)';
        vyaparPreviewBtn.disabled = true;
    }
    vyaparPreviewResult.style.display = 'none';
    vyaparPreviewStatus.textContent = '';
});

function previewVyaparBackup(){
    if (!vyaparFileInput.files.length) return;

    vyaparPreviewBtn.disabled = true;
    vyaparPreviewBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Reading file…';
    vyaparPreviewStatus.textContent = '';
    vyaparPreviewStatus.className = 'br-status';
    vyaparPreviewResult.style.display = 'none';

    const fd = new FormData();
    fd.append('vyapar_file', vyaparFileInput.files[0]);

    fetch('{{ route('vyapar.preview') }}', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            vyaparPreviewBtn.disabled = false;
            vyaparPreviewBtn.innerHTML = '<i class="ph ph-eye"></i> Preview This Backup';

            if (!data.success) {
                vyaparPreviewStatus.textContent = '❌ ' + (data.error || 'Could not read this file.');
                vyaparPreviewStatus.className = 'br-status error';
                return;
            }

            let html = `<div style="background:#F7F7F1;border:1px solid var(--border,#F7F7F1);border-radius:10px;padding:18px;">`;
            html += `<div style="font-size:13.5px;margin-bottom:14px;color:#0A0A0A;"><strong>${data.party_count}</strong> parties and <strong>${data.item_count}</strong> items detected in this file.</div>`;
            html += `<div style="font-size:13px;font-weight:700;color:#0A0A0A;margin-bottom:10px;">Select which company firm to import:</div>`;

            data.firms.forEach((firm, idx) => {
                html += `<label style="display:block;background:#fff;border:1.5px solid var(--border,#C9D0D6);border-radius:10px;padding:14px;margin-bottom:10px;cursor:pointer;">`;
                html += `<div style="display:flex;align-items:center;gap:10px;">`;
                html += `<input type="radio" name="vyaparFirmChoice" value="${firm.firm_id}" data-firm-name="${escapeHtml(firm.firm_name)}" ${idx===0 ? 'checked' : ''} style="transform:scale(1.2);">`;
                html += `<strong style="font-size:14px;color:#0A0A0A;">🏢 ${escapeHtml(firm.firm_name)}</strong> <span style="font-size:12px;color:var(--muted,#5B626B);">— ${firm.total_txns} transactions</span>`;
                html += `</div>`;
                html += `<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:10px;margin-left:26px;">`;
                firm.breakdown.forEach(b => {
                    html += `<span style="background:#F7F7F1;border:1px solid #F7F7F1;border-radius:6px;padding:3px 8px;font-size:11.5px;color:#5B626B;">${escapeHtml(b.label)}: <strong>${b.count}</strong></span>`;
                });
                html += `</div></label>`;
            });

            html += `</div>`;
            html += `<div style="margin-top:14px;">`;
            html += `<label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;color:#0A0A0A;">New company name (optional):</label>`;
            html += `<input type="text" id="vyaparCompanyNameInput" placeholder="Leave blank to use the Vyapar firm name" style="width:100%;max-width:380px;padding:9px 14px;border:1px solid var(--border,#C9D0D6);border-radius:8px;font-size:13px;outline:none;">`;
            html += `</div>`;
            html += `<button type="button" class="btn-blue" style="margin-top:14px;" id="vyaparImportBtn" onclick="runVyaparImport()"><i class="ph ph-check"></i> Import Selected Company</button>`;
            html += `<div class="br-warning" style="margin-top:12px;">⚠️ <strong>Scope:</strong> Imports Parties, Items, Sales, and Purchases as a brand new company. Your current company data remains untouched.</div>`;
            html += `<div id="vyaparImportStatus" class="br-status" style="margin-top:10px;"></div>`;

            vyaparPreviewResult.innerHTML = html;
            vyaparPreviewResult.style.display = 'block';
        })
        .catch(() => {
            vyaparPreviewBtn.disabled = false;
            vyaparPreviewBtn.innerHTML = '<i class="ph ph-eye"></i> Preview This Backup';
            vyaparPreviewStatus.textContent = '❌ Network error — please try again.';
            vyaparPreviewStatus.className = 'br-status error';
        });
}

function runVyaparImport(){
    const selectedRadio = document.querySelector('input[name="vyaparFirmChoice"]:checked');
    if (!selectedRadio) {
        alert('Please select a company firm to import.');
        return;
    }
    const firmId = selectedRadio.value;
    const firmName = selectedRadio.getAttribute('data-firm-name');
    const companyNameInput = document.getElementById('vyaparCompanyNameInput');
    const customName = companyNameInput ? companyNameInput.value.trim() : '';

    if (!confirm(`This will create a NEW company from "${firmName}" with all Parties, Items, Sales, and Purchases. Continue?`)) {
        return;
    }

    const importBtn = document.getElementById('vyaparImportBtn');
    const importStatus = document.getElementById('vyaparImportStatus');
    importBtn.disabled = true;
    importBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Importing data…';
    importStatus.textContent = '';
    importStatus.className = 'br-status';

    const fd = new FormData();
    fd.append('vyapar_file', vyaparFileInput.files[0]);
    fd.append('firm_id', firmId);
    if (customName) fd.append('company_name', customName);

    fetch('{{ route('vyapar.import') }}', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            importBtn.disabled = false;
            importBtn.innerHTML = '<i class="ph ph-check"></i> Import Selected Company';

            if (!data.success) {
                importStatus.textContent = '❌ ' + (data.error || 'Import failed.');
                importStatus.className = 'br-status error';
                return;
            }

            const imp = data.imported;
            importStatus.innerHTML = `✅ Successfully imported as "<strong>${escapeHtml(data.company_name)}</strong>": ${imp.parties} parties, ${imp.items} items, ${imp.sales} sales, ${imp.purchases} purchases. Switch companies to open it!`;
            importStatus.className = 'br-status success';
            importBtn.disabled = true;
        })
        .catch(() => {
            importBtn.disabled = false;
            importBtn.innerHTML = '<i class="ph ph-check"></i> Import Selected Company';
            importStatus.textContent = '❌ Network error during import. Please try again.';
            importStatus.className = 'br-status error';
        });
}

// ══════════════════════════════════════════════
// 4. IMPORT ITEMS FROM EXCEL
// ══════════════════════════════════════════════
const itemsExcelInput = document.getElementById('itemsExcelInput');
const itemsExcelLabel = document.getElementById('itemsExcelLabel');
const itemsExcelPreviewBtn = document.getElementById('itemsExcelPreviewBtn');
const itemsExcelStatus = document.getElementById('itemsExcelStatus');
const itemsExcelResult = document.getElementById('itemsExcelResult');

let itemsExcelParsedRows = [];

itemsExcelInput.addEventListener('change', function(){
    if (itemsExcelInput.files.length > 0) {
        itemsExcelLabel.textContent = itemsExcelInput.files[0].name;
        itemsExcelPreviewBtn.disabled = false;
    } else {
        itemsExcelLabel.textContent = 'Choose Items Excel file (.xlsx, .xls)';
        itemsExcelPreviewBtn.disabled = true;
    }
    itemsExcelResult.style.display = 'none';
    itemsExcelStatus.textContent = '';
});

function previewItemsExcel(){
    if (!itemsExcelInput.files.length) return;

    itemsExcelPreviewBtn.disabled = true;
    itemsExcelPreviewBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Reading Excel file…';
    itemsExcelStatus.textContent = '';
    itemsExcelStatus.className = 'br-status';
    itemsExcelResult.style.display = 'none';

    const fd = new FormData();
    fd.append('ajax_preview_items', '1');
    fd.append('excel_file', itemsExcelInput.files[0]);

    fetch('{{ route('import-items') }}', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            itemsExcelPreviewBtn.disabled = false;
            itemsExcelPreviewBtn.innerHTML = '<i class="ph ph-magnifying-glass"></i> Preview This File';

            if (!data.success) {
                itemsExcelStatus.textContent = '❌ ' + (data.error || 'Could not parse this file.');
                itemsExcelStatus.className = 'br-status error';
                return;
            }
            if (data.count === 0) {
                itemsExcelStatus.textContent = 'No item rows found in this file.';
                itemsExcelStatus.className = 'br-status';
                return;
            }

            itemsExcelParsedRows = data.rows;

            let html = `<div style="font-size:13.5px;margin-bottom:12px;color:#0A0A0A;"><strong>${data.count}</strong> item(s) detected. Review sample rows below:</div>`;
            html += `<div style="max-height:260px;overflow-y:auto;border:1px solid var(--border,#C9D0D6);border-radius:10px;margin-bottom:14px;background:#fff;">`;
            html += `<table style="width:100%;border-collapse:collapse;font-size:12.5px;">`;
            html += `<thead><tr style="background:#F7F7F1;position:sticky;top:0;border-bottom:1px solid #F7F7F1;"><th style="text-align:left;padding:10px 12px;color:#5B626B;">Item Name</th><th style="text-align:left;padding:10px 12px;color:#5B626B;">HSN</th><th style="text-align:left;padding:10px 12px;color:#5B626B;">Unit</th><th style="text-align:left;padding:10px 12px;color:#5B626B;">Tax</th><th style="text-align:left;padding:10px 12px;color:#5B626B;">Sale Price</th></tr></thead><tbody>`;
            data.rows.slice(0, 20).forEach(row => {
                html += `<tr style="border-top:1px solid var(--border,#F7F7F1);"><td style="padding:9px 12px;font-weight:600;color:#0A0A0A;">${escapeHtml(row.item_name)}</td><td style="padding:9px 12px;color:#5B626B;">${escapeHtml(row.hsn_code)}</td><td style="padding:9px 12px;color:#5B626B;">${escapeHtml(row.unit)}</td><td style="padding:9px 12px;color:#5B626B;">${escapeHtml(row.tax_rate)}</td><td style="padding:9px 12px;font-weight:600;color:#0A0A0A;">₹${row.sale_price}</td></tr>`;
            });
            html += `</tbody></table></div>`;
            if (data.count > 20) {
                html += `<div style="font-size:12px;color:var(--muted,#5B626B);margin-bottom:12px;">…and ${data.count - 20} more items.</div>`;
            }

            html += `<label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:#0A0A0A;margin-bottom:14px;cursor:pointer;"><input type="checkbox" id="itemsSkipExisting" checked style="transform:scale(1.2);"> Skip items that already exist in current company (matched by name)</label>`;
            html += `<button type="button" class="btn-blue" id="itemsExcelConfirmBtn" onclick="confirmItemsImport()"><i class="ph ph-plus-circle"></i> Confirm Import — Add ${data.count} Items</button>`;
            html += `<div id="itemsExcelConfirmStatus" class="br-status" style="margin-top:10px;"></div>`;

            itemsExcelResult.innerHTML = html;
            itemsExcelResult.style.display = 'block';
        })
        .catch(() => {
            itemsExcelPreviewBtn.disabled = false;
            itemsExcelPreviewBtn.innerHTML = '<i class="ph ph-magnifying-glass"></i> Preview This File';
            itemsExcelStatus.textContent = '❌ Network error — please try again.';
            itemsExcelStatus.className = 'br-status error';
        });
}

function confirmItemsImport(){
    const skipExisting = document.getElementById('itemsSkipExisting').checked;
    const confirmBtn = document.getElementById('itemsExcelConfirmBtn');
    const confirmStatus = document.getElementById('itemsExcelConfirmStatus');

    confirmBtn.disabled = true;
    confirmBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Adding items…';
    confirmStatus.textContent = '';
    confirmStatus.className = 'br-status';

    const fd = new FormData();
    fd.append('ajax_confirm_items', '1');
    fd.append('rows_json', JSON.stringify(itemsExcelParsedRows));
    if (skipExisting) fd.append('skip_existing', '1');

    fetch('{{ route('import-items') }}', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                confirmBtn.disabled = false;
                confirmBtn.innerHTML = '<i class="ph ph-plus-circle"></i> Confirm Import';
                confirmStatus.textContent = '❌ Import failed.';
                confirmStatus.className = 'br-status error';
                return;
            }
            let msg = `✅ ${data.inserted} item(s) added successfully.`;
            if (data.skipped > 0) msg += ` ${data.skipped} skipped (already existed).`;
            if (data.failed > 0) msg += ` ${data.failed} failed.`;
            confirmStatus.textContent = msg;
            confirmStatus.className = 'br-status success';
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<i class="ph ph-check-circle"></i> Items Imported';
        })
        .catch(() => {
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = '<i class="ph ph-plus-circle"></i> Confirm Import';
            confirmStatus.textContent = '❌ Network error during items import.';
            confirmStatus.className = 'br-status error';
        });
}

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', abLoadStatus);
</script>
@endpush
