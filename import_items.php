<?php
session_start();
require_once 'db.php';

// 🚀 No external library needed — .xlsx files are just ZIP archives containing
// XML internally, and PHP's built-in ZipArchive + SimpleXML can read that
// directly. This avoids depending on Composer/PhpSpreadsheet being installed
// on the server at all.
$xlsxReaderAvailable = class_exists('ZipArchive') && function_exists('simplexml_load_string');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) {
    header('Location: select_company.php');
    exit();
}

$company_id = $_SESSION['company_id'];
$activePage = 'items';

/**
 * Reads a real .xlsx file's first worksheet into a plain array of rows,
 * each row itself an array of cell values indexed by column number
 * (0-based: A=0, B=1, ...). No external library required.
 */
function readXlsxToArray($filePath) {
    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        throw new Exception('Could not open the Excel file — it may be corrupted or not a real .xlsx file.');
    }

    // Shared strings: Excel stores repeated text once and cells reference it by index.
    $sharedStrings = [];
    $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($sharedXml !== false) {
        $sx = simplexml_load_string($sharedXml);
        if ($sx !== false) {
            foreach ($sx->si as $si) {
                // A shared string can be plain text (<t>) or made of multiple
                // runs (<r><t>...</t></r>) for mixed formatting — join all of them.
                if (isset($si->t)) {
                    $sharedStrings[] = (string)$si->t;
                } else {
                    $parts = [];
                    foreach ($si->r as $r) {
                        $parts[] = (string)$r->t;
                    }
                    $sharedStrings[] = implode('', $parts);
                }
            }
        }
    }

    // Find the first real worksheet (usually xl/worksheets/sheet1.xml)
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($sheetXml === false) {
        // Fall back to scanning the archive for any worksheet file
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                $sheetXml = $zip->getFromName($name);
                break;
            }
        }
    }
    $zip->close();

    if ($sheetXml === false) {
        throw new Exception('Could not find worksheet data inside this file.');
    }

    $xml = simplexml_load_string($sheetXml);
    if ($xml === false) {
        throw new Exception('Could not parse the Excel file\'s internal structure.');
    }

    $rows = [];
    foreach ($xml->sheetData->row as $rowXml) {
        $rowArr = [];
        foreach ($rowXml->c as $cellXml) {
            $ref = (string)$cellXml['r']; // e.g. "C8"
            preg_match('/^([A-Z]+)(\d+)$/', $ref, $m);
            $colLetters = $m[1] ?? '';
            $colIndex = 0;
            for ($i = 0; $i < strlen($colLetters); $i++) {
                $colIndex = $colIndex * 26 + (ord($colLetters[$i]) - ord('A') + 1);
            }
            $colIndex -= 1; // 0-based

            $type = (string)$cellXml['t'];
            $rawValue = isset($cellXml->v) ? (string)$cellXml->v : '';

            if ($type === 's') {
                $idx = (int)$rawValue;
                $value = $sharedStrings[$idx] ?? '';
            } elseif ($type === 'inlineStr') {
                $value = isset($cellXml->is->t) ? (string)$cellXml->is->t : '';
            } else {
                // Numeric or blank
                $value = $rawValue;
            }

            $rowArr[$colIndex] = $value;
        }
        if (!empty($rowArr)) {
            $maxCol = max(array_keys($rowArr));
            $normalized = [];
            for ($c = 0; $c <= $maxCol; $c++) {
                $normalized[$c] = $rowArr[$c] ?? '';
            }
            $rows[] = $normalized;
        } else {
            $rows[] = [];
        }
    }
    return $rows;
}


$previewRows = [];
$importErrors = [];
$importResult = null;

// ── Normalize a Vyapar/BillHisab-style "GST @ 18%" tax string into this
//    app's own "GST@18%" / "IGST@18%" / "None" format ──
function normalizeTaxRate($raw) {
    $raw = trim((string)$raw);
    if ($raw === '' || stripos($raw, 'non-gst') !== false || stripos($raw, 'exempt') !== false) {
        return 'None';
    }
    if (preg_match('/([\d.]+)\s*%/', $raw, $m)) {
        $pct = $m[1];
        // Preserve IGST vs GST if the source explicitly says so; default to GST
        $type = stripos($raw, 'igst') !== false ? 'IGST' : 'GST';
        return $type . '@' . $pct . '%';
    }
    return 'None';
}

function parseItemsExcel($tmpPath, &$importErrors) {
    global $xlsxReaderAvailable;
    $previewRows = [];
    if (!$xlsxReaderAvailable) {
        $importErrors[] = 'This server\'s PHP is missing the Zip/XML extensions needed to read Excel files. Please contact your hosting provider to enable the php-zip and php-xml extensions.';
        return $previewRows;
    }
    try {
        $rows = readXlsxToArray($tmpPath);

        $headerRowIdx = null;
        foreach ($rows as $idx => $r) {
            $joined = implode('|', array_map('strval', array_slice($r, 0, 10)));
            if (stripos($joined, 'Name') !== false && stripos($joined, 'HSN') !== false) {
                $headerRowIdx = $idx;
                break;
            }
        }

        if ($headerRowIdx === null) {
            $importErrors[] = 'Could not find the header row (expected columns like "Name" and "HSN/SAC"). Please confirm this is an Items export file.';
            return $previewRows;
        }

        $header = $rows[$headerRowIdx];
        $colMap = [];
        foreach ($header as $i => $label) {
            $colMap[trim((string)$label)] = $i;
        }

        $nameCol   = $colMap['Name'] ?? null;
        $hsnCol    = $colMap['HSN/SAC'] ?? null;
        $codeCol   = $colMap['Item Code'] ?? null;
        $uomCol    = $colMap['UOM'] ?? null;
        $taxCol    = $colMap['Tax category'] ?? null;
        $openQtyCol  = $colMap['Opening Stock - Qty'] ?? null;
        $openCostCol = $colMap['Opening Stock - Cost'] ?? null;
        $saleRateCol = $colMap['Sales Price - Rate'] ?? null;
        $stockQtyCol = $colMap['Stock Qty'] ?? null;

        if ($nameCol === null) {
            $importErrors[] = 'Could not find a "Name" column in the file.';
            return $previewRows;
        }

        for ($i = $headerRowIdx + 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            $name = trim((string)($r[$nameCol] ?? ''));
            if ($name === '') continue;

            $previewRows[] = [
                'item_name'   => $name,
                'hsn_code'    => $hsnCol !== null ? trim((string)($r[$hsnCol] ?? '')) : '',
                'item_code'   => $codeCol !== null ? trim((string)($r[$codeCol] ?? '')) : '',
                'unit'        => $uomCol !== null ? (trim((string)($r[$uomCol] ?? '')) ?: 'PCS') : 'PCS',
                'tax_rate'    => normalizeTaxRate($taxCol !== null ? ($r[$taxCol] ?? '') : ''),
                'opening_qty' => $openQtyCol !== null ? (float)($r[$openQtyCol] ?? 0) : 0,
                'at_price'    => $openCostCol !== null ? (float)($r[$openCostCol] ?? 0) : 0,
                'sale_price'  => $saleRateCol !== null ? (float)($r[$saleRateCol] ?? 0) : 0,
                'stock_qty'   => $stockQtyCol !== null ? (float)($r[$stockQtyCol] ?? 0) : 0,
            ];
        }
    } catch (Exception $e) {
        $importErrors[] = 'Could not read this file: ' . $e->getMessage();
    }
    return $previewRows;
}

// ── AJAX MODE: called from the Backup & Restore page's "Import Items from
//    Excel" card, so it can preview/confirm without leaving that page.
//    Any unexpected error while handling these becomes clean JSON instead of
//    a blank/broken response (which showed up in the browser as a generic
//    "Network error" with no real explanation). ──
if (isset($_POST['ajax_preview_items']) || isset($_POST['ajax_confirm_items'])) {
    set_error_handler(function($errno, $errstr) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Server error: ' . $errstr]);
        exit;
    });
    register_shutdown_function(function() {
        $err = error_get_last();
        if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            if (!headers_sent()) header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Server error: ' . $err['message']]);
        }
    });
}

if (isset($_POST['ajax_preview_items'])) {
    header('Content-Type: application/json');
    if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'error' => 'File upload failed. Please try again.']);
        exit;
    }
    $errs = [];
    $rows = parseItemsExcel($_FILES['excel_file']['tmp_name'], $errs);
    if (!empty($errs)) {
        echo json_encode(['success' => false, 'error' => implode(' ', $errs)]);
        exit;
    }
    $_SESSION['pending_import_rows'] = $rows;
    echo json_encode(['success' => true, 'rows' => $rows, 'count' => count($rows)]);
    exit;
}

if (isset($_POST['ajax_confirm_items'])) {
    header('Content-Type: application/json');
    // 🚀 Read rows directly from the request (sent back by the JS from the
    // preview response) instead of relying on $_SESSION surviving between
    // the two AJAX calls — that session dependency was the reason imports
    // silently inserted 0 items despite Preview finding all of them correctly.
    $rowsToImport = [];
    if (!empty($_POST['rows_json'])) {
        $decoded = json_decode($_POST['rows_json'], true);
        if (is_array($decoded)) {
            $rowsToImport = $decoded;
        }
    }
    if (empty($rowsToImport)) {
        $rowsToImport = $_SESSION['pending_import_rows'] ?? [];
    }
    $skipExisting = !empty($_POST['skip_existing']);

    $inserted = 0; $skipped = 0; $failed = 0;

    if (!empty($rowsToImport)) {
        $checkStmt = $pdo->prepare("SELECT id FROM items WHERE company_id = ? AND item_name = ?");
        $insertStmt = $pdo->prepare("INSERT INTO items
            (company_id, item_type, item_name, hsn_code, item_code, unit, tax_rate,
             opening_qty, at_price, sale_price, purchase_price)
            VALUES (?, 'product', ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($rowsToImport as $row) {
            try {
                if ($skipExisting) {
                    $checkStmt->execute([$company_id, $row['item_name']]);
                    if ($checkStmt->fetch()) { $skipped++; continue; }
                }
                $insertStmt->execute([
                    $company_id, $row['item_name'], $row['hsn_code'], $row['item_code'],
                    $row['unit'], $row['tax_rate'], $row['opening_qty'], $row['at_price'],
                    $row['sale_price'], $row['at_price']
                ]);
                $inserted++;
            } catch (Exception $e) {
                $failed++;
            }
        }
    }

    unset($_SESSION['pending_import_rows']);
    echo json_encode(['success' => true, 'inserted' => $inserted, 'skipped' => $skipped, 'failed' => $failed]);
    exit;
}


// ── STEP 1: Upload + Preview (no DB writes yet) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['preview_import']) && isset($_FILES['excel_file'])) {
    if ($_FILES['excel_file']['error'] === UPLOAD_ERR_OK && $_FILES['excel_file']['tmp_name']) {
        $previewRows = parseItemsExcel($_FILES['excel_file']['tmp_name'], $importErrors);
        if (!empty($previewRows)) {
            // Stash the parsed rows in the session so STEP 2 (confirm) doesn't
            // need the file re-uploaded — avoids a second file input round-trip.
            $_SESSION['pending_import_rows'] = $previewRows;
        }
    } else {
        $importErrors[] = 'File upload failed. Please try again.';
    }
}

// ── STEP 2: Confirm Import (actually writes to the items table) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_import'])) {
    // 🚀 Read the actual rows straight from the form submission (rows_json)
    // instead of relying on $_SESSION persisting between the Preview and
    // Confirm requests — session data not surviving between those two POSTs
    // was silently importing 0 items despite Preview correctly finding 57.
    $rowsToImport = [];
    if (!empty($_POST['rows_json'])) {
        $decoded = json_decode($_POST['rows_json'], true);
        if (is_array($decoded)) {
            $rowsToImport = $decoded;
        }
    }
    if (empty($rowsToImport)) {
        // Fallback to session, in case an older link/bookmark still uses it
        $rowsToImport = $_SESSION['pending_import_rows'] ?? [];
    }
    $skipExisting = isset($_POST['skip_existing']);

    $inserted = 0;
    $skipped = 0;
    $failed = 0;

    if (!empty($rowsToImport)) {
        $checkStmt = $pdo->prepare("SELECT id FROM items WHERE company_id = ? AND item_name = ?");
        $insertStmt = $pdo->prepare("INSERT INTO items
            (company_id, item_type, item_name, hsn_code, item_code, unit, tax_rate,
             opening_qty, at_price, sale_price, purchase_price)
            VALUES (?, 'product', ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($rowsToImport as $row) {
            try {
                if ($skipExisting) {
                    $checkStmt->execute([$company_id, $row['item_name']]);
                    if ($checkStmt->fetch()) {
                        $skipped++;
                        continue;
                    }
                }
                $insertStmt->execute([
                    $company_id, $row['item_name'], $row['hsn_code'], $row['item_code'],
                    $row['unit'], $row['tax_rate'], $row['opening_qty'], $row['at_price'],
                    $row['sale_price'], $row['at_price']
                ]);
                $inserted++;
            } catch (Exception $e) {
                $failed++;
            }
        }
    }

    unset($_SESSION['pending_import_rows']);
    $importResult = ['inserted' => $inserted, 'skipped' => $skipped, 'failed' => $failed];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Import Items — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css?v=<?php echo file_exists('app-layout.css') ? filemtime('app-layout.css') : time(); ?>" rel="stylesheet">
<style>
    .import-card { background:#fff; border:1px solid var(--border); border-radius:14px; padding:28px; max-width:900px; }
    .import-drop { border:2px dashed #cbd5e1; border-radius:12px; padding:36px 20px; text-align:center; background:#f8fafc; }
    .import-drop input[type=file] { margin-top:14px; }
    .import-note { font-size:13px; color:#64748b; margin-top:10px; }
    .btn-blue { background:var(--blue); color:#fff; border:none; border-radius:10px; padding:12px 22px; font-weight:700; cursor:pointer; }
    .error-box { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; border-radius:10px; padding:14px 16px; margin-bottom:18px; font-size:13.5px; }
    .result-box { background:#f0fdf4; border:1px solid #bbf7d0; color:#15803d; border-radius:10px; padding:16px 18px; margin-bottom:18px; font-size:14px; }
    .table-responsive { width:100%; overflow-x:auto; margin-top:18px; max-height: 420px; overflow-y: auto; }
    .tbl { width:100%; border-collapse:collapse; min-width:700px; }
    .tbl th, .tbl td { border:1px solid #e2e8f0; padding:10px 12px; text-align:left; font-size:13px; }
    .tbl th { background:#f8fafc; position: sticky; top: 0; }
    .checkbox-row { display:flex; align-items:center; gap:8px; margin:14px 0; font-size:13.5px; color:#475569; }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Import Items</div>
            <div class="topbar-actions">
                <a href="items.php" class="btn btn-outline">← Back to Items</a>
            </div>
        </div>
        <div class="content">
            <div class="import-card">

                <?php if ($importResult): ?>
                    <div class="result-box">
                        <b>Import complete.</b><br>
                        <?php echo $importResult['inserted']; ?> item(s) added.
                        <?php if ($importResult['skipped'] > 0): ?> <?php echo $importResult['skipped']; ?> skipped (already existed).<?php endif; ?>
                        <?php if ($importResult['failed'] > 0): ?> <?php echo $importResult['failed']; ?> failed to import.<?php endif; ?>
                    </div>
                    <a href="items.php" class="btn-blue" style="display:inline-block; text-decoration:none;">Go to Items</a>

                <?php elseif (!empty($previewRows)): ?>
                    <h3 style="margin:0 0 6px 0;">Preview — <?php echo count($previewRows); ?> item(s) found</h3>
                    <p style="color:#64748b; font-size:13.5px; margin:0 0 6px 0;">Review below, then confirm to add these to your Items list.</p>

                    <form method="POST">
                        <input type="hidden" name="rows_json" value="<?php echo htmlspecialchars(json_encode($previewRows), ENT_QUOTES); ?>">
                        <div class="checkbox-row">
                            <input type="checkbox" id="skipExisting" name="skip_existing" checked>
                            <label for="skipExisting">Skip items that already exist (matched by name)</label>
                        </div>
                        <button type="submit" name="confirm_import" class="btn-blue">Confirm Import — Add <?php echo count($previewRows); ?> Items</button>
                    </form>

                    <div class="table-responsive">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>HSN</th>
                                    <th>Item Code</th>
                                    <th>Unit</th>
                                    <th>Tax Rate</th>
                                    <th>Opening Qty</th>
                                    <th>Cost/Unit</th>
                                    <th>Sale Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($previewRows as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['hsn_code']); ?></td>
                                        <td><?php echo htmlspecialchars($row['item_code']); ?></td>
                                        <td><?php echo htmlspecialchars($row['unit']); ?></td>
                                        <td><?php echo htmlspecialchars($row['tax_rate']); ?></td>
                                        <td><?php echo htmlspecialchars($row['opening_qty']); ?></td>
                                        <td><?php echo htmlspecialchars($row['at_price']); ?></td>
                                        <td><?php echo htmlspecialchars($row['sale_price']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php else: ?>
                    <?php if (!empty($importErrors)): ?>
                        <div class="error-box">
                            <?php foreach ($importErrors as $err): ?>
                                <div><?php echo htmlspecialchars($err); ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <h3 style="margin:0 0 10px 0;">Import Items from Excel</h3>
                    <p style="color:#64748b; font-size:13.5px; margin:0 0 18px 0;">
                        Upload the Items backup Excel file exported from your old billing app (e.g. Vyapar's "Items" export). We'll read it, show you a preview, and let you confirm before anything is added.
                    </p>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="import-drop">
                            <div style="font-size:15px; color:#334155; font-weight:600;">Select your Items Excel file (.xlsx)</div>
                            <input type="file" name="excel_file" accept=".xlsx,.xls" required>
                            <div class="import-note">Only .xlsx / .xls files are supported. Nothing is saved until you review and confirm on the next screen.</div>
                        </div>
                        <div style="margin-top:20px; text-align:right;">
                            <button type="submit" name="preview_import" class="btn-blue">Upload &amp; Preview</button>
                        </div>
                    </form>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>
</body>
</html>