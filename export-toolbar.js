// ══════════════════════════════════════════════════════════
// SUCCESSWORKS — STANDARD EXCEL EXPORT (shared across every module)
// Include this ONE file on any list page:
//   <script src="export-toolbar.js"></script>
// Then use this toolbar markup (Excel + Print) in the page topbar:
//
//   <div class="export-toolbar">
//       <button type="button" class="export-btn export-btn-excel"
//               onclick="exportTableToExcel('YOUR_TABLE_ID','File_Name')">
//           <i class="ph ph-file-csv ic"></i><span>Excel</span>
//       </button>
//       <button type="button" class="export-btn export-btn-print"
//               onclick="window.print()">
//           <i class="ph ph-printer ic"></i><span>Print</span>
//       </button>
//   </div>
//
// Give your <table> an id matching what you pass as the first
// argument, e.g. <table class="tbl" id="YOUR_TABLE_ID">.
// Mark any column that should NOT be exported (like the 3-dot
// actions menu) with class="no-export" on both the <th> and <td>.
// ══════════════════════════════════════════════════════════

function exportTableToExcel(tableId, filenamePrefix) {
    const table = document.getElementById(tableId);
    if (!table) { alert('No data table found to export.'); return; }
    const rows = table.querySelectorAll('tr');
    if (rows.length === 0) { alert('No data entries found to export.'); return; }

    let csvLines = ['\ufeff'];
    rows.forEach(row => {
        if (row.style.display === 'none') return;
        const cells = row.querySelectorAll('td, th');
        if (cells.length === 0) return;
        const cellValues = [];
        cells.forEach(cell => {
            if (cell.classList.contains('no-export')) return;
            const clone = cell.cloneNode(true);
            clone.querySelectorAll('.no-export, .filter-icon').forEach(el => el.remove());
            const text = clone.innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/"/g, '""').trim();
            cellValues.push('"' + text + '"');
        });
        if (cellValues.length) csvLines.push(cellValues.join(','));
    });

    const blob = new Blob([csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.download = filenamePrefix + '_' + new Date().toISOString().slice(0,10) + '.csv';
    link.href = URL.createObjectURL(blob);
    link.style.display = 'none';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
