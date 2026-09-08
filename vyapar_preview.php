<?php
/**
 * vyapar_preview.php — Step 1 of the Vyapar import: read-only preview.
 *
 * Takes an uploaded .vyb (or .vyp) file, opens it, and reports back what's
 * actually inside — firm names and per-firm transaction counts, plus
 * overall party/item counts. This NEVER writes anything to the
 * application's database — it's purely inspection, so the person can see
 * what they're about to import and pick which firm to bring in before
 * anything actually happens.
 *
 * File format notes (confirmed by directly opening a real backup):
 *   - A .vyb file is a ZIP archive containing exactly one file, a .vyp
 *     file, which is itself a real SQLite 3 database — no encryption on
 *     the container, no proprietary format beyond "it's SQLite".
 *   - Some exports may hand over the inner .vyp file directly instead of
 *     the .vyb wrapper — this endpoint accepts either.
 *   - Key tables (verified against a real backup):
 *       kb_firms        — companies within this one backup file
 *       kb_names        — parties/customers (NOT firm-scoped — shared)
 *       kb_items        — items/products (NOT firm-scoped — shared)
 *       kb_transactions — every transaction type in one table, distinguished
 *                         by txn_type, AND scoped per firm via txn_firm_id
 *       kb_lineitems    — line items for a transaction, via lineitem_txn_id
 *
 *   Confirmed txn_type codes (decoded empirically from real data, since
 *   Vyapar has no public documentation for this):
 *     1  = Payment-In        4  = Purchase          24 = Purchase Order
 *     2  = Payment-Out       7  = Expense            27 = Estimate/Quotation
 *     3  = Sale Invoice      21 = Sale Order         65 = Purchase Return
 */

session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['vyapar_file'])) {
    echo json_encode(['success' => false, 'error' => 'No file received']);
    exit();
}
if ($_FILES['vyapar_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'Upload failed (code ' . $_FILES['vyapar_file']['error'] . ')']);
    exit();
}

$uploadedPath = $_FILES['vyapar_file']['tmp_name'];
$originalName = $_FILES['vyapar_file']['name'];

// Human-readable labels for the txn_type codes, used only for the preview
// breakdown shown to the person — not used anywhere in actual import logic.
const VYAPAR_TXN_TYPE_LABELS = [
    1  => 'Payment-In',
    2  => 'Payment-Out',
    3  => 'Sale Invoice',
    4  => 'Purchase',
    7  => 'Expense',
    21 => 'Sale Order',
    24 => 'Purchase Order',
    27 => 'Estimate/Quotation',
    65 => 'Purchase Return',
];

/**
 * Locates the actual SQLite (.vyp) file we need to open, handling both
 * possible upload shapes:
 *   - a .vyb ZIP wrapper containing one .vyp file inside, or
 *   - a bare .vyp SQLite file uploaded directly.
 * Returns the filesystem path to a real SQLite file, or throws on failure.
 */
function locateVyparSqliteFile(string $uploadedPath, string $originalName): string {
    $lowerName = strtolower($originalName);

    // Quick signature check: a ZIP file always starts with "PK".
    $firstBytes = file_get_contents($uploadedPath, false, null, 0, 4);
    $looksLikeZip = $firstBytes !== false && substr($firstBytes, 0, 2) === 'PK';

    if ($looksLikeZip || str_ends_with($lowerName, '.vyb')) {
        $zip = new ZipArchive();
        $openResult = $zip->open($uploadedPath);
        if ($openResult !== true) {
            throw new Exception('Could not open this file as a .vyb backup (zip error code ' . $openResult . '). The file may be corrupted — try re-exporting the backup from Vyapar and uploading it directly here, without sending it through WhatsApp or another messaging app first, since that can corrupt binary files.');
        }

        $innerVypName = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_ends_with(strtolower($name), '.vyp')) {
                $innerVypName = $name;
                break;
            }
        }

        if ($innerVypName === null) {
            $zip->close();
            throw new Exception('This .vyb file does not contain a .vyp database inside it — it may not be a genuine Vyapar backup.');
        }

        $extractDir = sys_get_temp_dir() . '/vyapar_import_' . uniqid();
        mkdir($extractDir, 0700, true);
        $zip->extractTo($extractDir, [$innerVypName]);
        $zip->close();

        $extractedPath = $extractDir . '/' . $innerVypName;
        if (!file_exists($extractedPath)) {
            throw new Exception('Extraction succeeded but the expected file was not found afterward.');
        }
        return $extractedPath;
    }

    // Not a zip — assume it's already the bare .vyp SQLite file.
    // Copy it to a temp path with a predictable name, since PDO_SQLITE
    // needs an actual file path, and the uploaded tmp_name may not have
    // a name PDO is happy opening depending on server config.
    $tempPath = sys_get_temp_dir() . '/vyapar_import_' . uniqid() . '.vyp';
    if (!copy($uploadedPath, $tempPath)) {
        throw new Exception('Could not prepare the uploaded file for reading.');
    }
    return $tempPath;
}

try {
    $sqlitePath = locateVyparSqliteFile($uploadedPath, $originalName);

    // Sanity check: confirm this is genuinely a SQLite database before
    // handing it to PDO, so a non-Vyapar file gets a clear error instead
    // of a confusing PDO exception.
    $header = file_get_contents($sqlitePath, false, null, 0, 16);
    if ($header === false || strncmp($header, "SQLite format 3", 15) !== 0) {
        throw new Exception('The file inside this backup is not a valid SQLite database. This may not be a genuine Vyapar backup file.');
    }

    // Open read-only — this endpoint must never be able to write to the
    // person's actual Vyapar backup file, even by accident.
    $vyaporPdo = new PDO('sqlite:' . $sqlitePath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $vyaporPdo->exec('PRAGMA query_only = ON;');

    // Confirm the expected tables actually exist before querying them —
    // gives a clear error rather than a cryptic "no such table" exception
    // if this turns out to be some other kind of SQLite file entirely.
    $requiredTables = ['kb_firms', 'kb_names', 'kb_items', 'kb_transactions'];
    $existingTables = $vyaporPdo->query("SELECT name FROM sqlite_master WHERE type='table'")
        ->fetchAll(PDO::FETCH_COLUMN);
    $missing = array_diff($requiredTables, $existingTables);
    if (!empty($missing)) {
        throw new Exception('This SQLite file is missing expected Vyapar tables (' . implode(', ', $missing) . '). It may not be a genuine Vyapar backup, or may be from an incompatible version.');
    }

    // ── Firms ──
    $firms = $vyaporPdo->query("SELECT firm_id, firm_name FROM kb_firms ORDER BY firm_id")
        ->fetchAll(PDO::FETCH_ASSOC);

    // ── Overall (non-firm-scoped) counts ──
    $partyCount = (int)$vyaporPdo->query("SELECT COUNT(*) FROM kb_names")->fetchColumn();
    $itemCount  = (int)$vyaporPdo->query("SELECT COUNT(*) FROM kb_items")->fetchColumn();

    // ── Per-firm transaction breakdown ──
    $firmDetails = [];
    foreach ($firms as $firm) {
        $firmId = (int)$firm['firm_id'];

        $typeCountsStmt = $vyaporPdo->prepare(
            "SELECT txn_type, COUNT(*) as cnt FROM kb_transactions WHERE txn_firm_id = ? GROUP BY txn_type"
        );
        $typeCountsStmt->execute([$firmId]);
        $typeCounts = $typeCountsStmt->fetchAll(PDO::FETCH_KEY_PAIR); // txn_type => count

        $breakdown = [];
        $totalTxns = 0;
        foreach ($typeCounts as $type => $count) {
            $label = VYAPAR_TXN_TYPE_LABELS[$type] ?? ('Other (type ' . $type . ')');
            $breakdown[] = ['type' => (int)$type, 'label' => $label, 'count' => (int)$count];
            $totalTxns += (int)$count;
        }
        // Sort by count descending so the most common transaction types
        // show first in the preview.
        usort($breakdown, fn($a, $b) => $b['count'] <=> $a['count']);

        $firmDetails[] = [
            'firm_id'    => $firmId,
            'firm_name'  => $firm['firm_name'],
            'total_txns' => $totalTxns,
            'breakdown'  => $breakdown,
        ];
    }

    // Clean up the temp extracted file — this is only a preview, nothing
    // needs to persist between this request and the eventual import step.
    @unlink($sqlitePath);
    if (isset($extractDir) && is_dir($extractDir)) {
        @rmdir($extractDir);
    }

    echo json_encode([
        'success' => true,
        'party_count' => $partyCount,
        'item_count' => $itemCount,
        'firms' => $firmDetails,
    ]);

} catch (Exception $e) {
    if (isset($sqlitePath) && file_exists($sqlitePath)) {
        @unlink($sqlitePath);
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}