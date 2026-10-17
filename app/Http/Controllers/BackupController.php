<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PDO;
use ZipArchive;

class BackupController extends Controller
{
    private const DIRECT_TABLES = [
        'attendance', 'cash_adjustments', 'categories', 'cheques', 'departments',
        'employees', 'expense_categories', 'items', 'loan_accounts', 'parties',
        'payments_out', 'payment_types', 'salary_payments', 'units', 'whatsapp_settings'
    ];

    private const IMPORT_ORDER_DIRECT_TABLES = [
        'departments', 'employees', 'parties', 'expense_categories',
        'categories', 'cash_adjustments', 'loan_accounts', 'payment_types', 'units', 'whatsapp_settings',
        'items', 'attendance', 'salary_payments', 'cheques'
    ];

    private const PARENT_CHILD_MAP = [
        'credit_notes'       => ['credit_note_items', 'credit_note_id'],
        'debit_notes'        => ['debit_note_items', 'debit_note_id'],
        'delivery_challans'  => ['delivery_challan_items', 'challan_id'],
        'estimates'          => ['estimate_items', 'estimate_id'],
        'expenses'           => ['expense_items', 'expense_id'],
        'payments_in'        => ['payment_in_splits', 'payment_in_id'],
        'production_entries' => ['production_items', 'production_id'],
        'proformas'          => ['proforma_items', 'proforma_id'],
        'purchases'          => ['purchase_items', 'purchase_id'],
        'purchase_orders'    => ['purchase_order_items', 'order_id'],
        'sales'              => ['sale_items', 'sale_id'],
        'sale_orders'        => ['sale_order_items', 'order_id'],
    ];

    private const CROSS_REFS = [
        'attendance'        => ['employee_id' => 'employees'],
        'cheques'           => ['party_id' => 'parties'],
        'credit_notes'      => ['party_id' => 'parties'],
        'debit_notes'       => ['party_id' => 'parties'],
        'delivery_challans' => ['party_id' => 'parties'],
        'estimates'         => ['party_id' => 'parties'],
        'expenses'          => ['category_id' => 'expense_categories', 'party_id' => 'parties'],
        'items'             => ['department_id' => 'departments'],
        'payments_in'       => ['party_id' => 'parties'],
        'payments_out'      => ['party_id' => 'parties'],
        'production_entries'=> ['department_id' => 'departments'],
        'proformas'         => ['party_id' => 'parties'],
        'purchases'         => ['party_id' => 'parties'],
        'purchase_orders'   => ['party_id' => 'parties', 'converted_purchase_id' => 'purchases'],
        'salary_payments'   => ['employee_id' => 'employees'],
        'sales'             => ['party_id' => 'parties'],
        'sale_orders'       => ['party_id' => 'parties'],
    ];

    private const VYAPAR_TXN_TYPE_LABELS = [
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
     * Show Backup & Restore UI
     */
    public function index(Request $request)
    {
        $companyId = session('company_id');
        $user = $request->user();

        $currentCompany = Company::where('id', $companyId)
            ->where('user_id', $user->id)
            ->first();

        if (!$currentCompany) {
            $currentCompany = Company::where('user_id', $user->id)->first();
            if ($currentCompany) {
                session(['company_id' => $currentCompany->id, 'company_name' => $currentCompany->company_name]);
            }
        }

        $activePage = 'backup_restore';
        return view('backup.index', compact('currentCompany', 'activePage'));
    }

    /**
     * Export JSON snapshot of active company data
     */
    public function export(Request $request)
    {
        $companyId = session('company_id');
        $userId = $request->user()->id;

        $company = DB::table('companies')
            ->where('id', $companyId)
            ->where('user_id', $userId)
            ->first();

        if (!$company) {
            abort(403, 'Could not verify company ownership.');
        }

        $backup = $this->buildBackupPayload((int)$companyId, (array)$company);

        $companyNameSafe = preg_replace('/[^a-zA-Z0-9_-]/', '_', $company->company_name ?? 'Company');
        $filename = 'successworks_backup_' . $companyNameSafe . '_' . date('Y-m-d_His') . '.json';

        return response()->streamDownload(function () use ($backup) {
            echo json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }

    /**
     * Restore from JSON backup file (creates brand new company)
     */
    public function import(Request $request)
    {
        if (!$request->hasFile('backup_file')) {
            return response()->json(['success' => false, 'error' => 'No backup file received'], 400);
        }

        $file = $request->file('backup_file');
        if (!$file->isValid()) {
            return response()->json(['success' => false, 'error' => 'Uploaded file is invalid'], 400);
        }

        $raw = file_get_contents($file->getRealPath());
        $backup = json_decode($raw, true);

        if (!$backup || !isset($backup['meta']['app']) || $backup['meta']['app'] !== 'Successworks' || empty($backup['company'])) {
            return response()->json(['success' => false, 'error' => 'This file is not a valid Successworks backup.'], 422);
        }

        $userId = $request->user()->id;

        try {
            DB::beginTransaction();

            $companyRow = $backup['company'];
            unset($companyRow['id']);
            $companyRow['company_name'] = ($companyRow['company_name'] ?? 'Restored Company') . ' (Restored)';
            $companyRow['user_id'] = $userId;
            $companyRow['created_at'] = now();
            $companyRow['updated_at'] = now();

            // Filter columns to existing schema columns
            $companyCols = Schema::getColumnListing('companies');
            $filteredCompanyRow = array_intersect_key($companyRow, array_flip($companyCols));

            $newCompanyId = DB::table('companies')->insertGetId($filteredCompanyRow);

            $idMap = [];

            foreach (self::IMPORT_ORDER_DIRECT_TABLES as $t) {
                if (!Schema::hasTable($t)) {
                    continue;
                }
                $idMap[$t] = [];
                $tableCols = array_flip(Schema::getColumnListing($t));

                foreach (($backup['tables'][$t] ?? []) as $row) {
                    $oldId = $row['id'] ?? null;
                    unset($row['id']);

                    $row['company_id'] = $newCompanyId;
                    if (array_key_exists('user_id', $row)) {
                        $row['user_id'] = $userId;
                    }

                    foreach ((self::CROSS_REFS[$t] ?? []) as $col => $refTable) {
                        if (array_key_exists($col, $row) && $row[$col] !== null) {
                            $row[$col] = $idMap[$refTable][$row[$col]] ?? null;
                        }
                    }

                    $filteredRow = array_intersect_key($row, $tableCols);
                    $newId = DB::table($t)->insertGetId($filteredRow);
                    if ($oldId !== null) {
                        $idMap[$t][$oldId] = $newId;
                    }
                }
            }

            foreach (self::PARENT_CHILD_MAP as $parent => $childInfo) {
                [$child, $fk] = $childInfo;
                if (!Schema::hasTable($parent)) {
                    continue;
                }

                $idMap[$parent] = [];
                $parentTableCols = array_flip(Schema::getColumnListing($parent));
                $hasChildTable = Schema::hasTable($child);
                $childTableCols = $hasChildTable ? array_flip(Schema::getColumnListing($child)) : [];

                foreach (($backup['tables'][$parent] ?? []) as $row) {
                    $oldId = $row['id'] ?? null;
                    unset($row['id']);

                    $row['company_id'] = $newCompanyId;
                    if (array_key_exists('user_id', $row)) {
                        $row['user_id'] = $userId;
                    }

                    foreach ((self::CROSS_REFS[$parent] ?? []) as $col => $refTable) {
                        if (array_key_exists($col, $row) && $row[$col] !== null) {
                            $row[$col] = $idMap[$refTable][$row[$col]] ?? null;
                        }
                    }

                    $filteredRow = array_intersect_key($row, $parentTableCols);
                    $newId = DB::table($parent)->insertGetId($filteredRow);
                    if ($oldId !== null) {
                        $idMap[$parent][$oldId] = $newId;
                    }
                }

                if ($hasChildTable) {
                    foreach (($backup['tables'][$child] ?? []) as $row) {
                        unset($row['id']);
                        $oldParentId = $row[$fk] ?? null;
                        if ($oldParentId === null || !isset($idMap[$parent][$oldParentId])) {
                            continue;
                        }
                        $row[$fk] = $idMap[$parent][$oldParentId];

                        if (array_key_exists('item_id', $row) && $row['item_id'] !== null) {
                            $row['item_id'] = $idMap['items'][$row['item_id']] ?? null;
                        }

                        $filteredChildRow = array_intersect_key($row, $childTableCols);
                        DB::table($child)->insert($filteredChildRow);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'new_company_id' => $newCompanyId,
                'company_name' => $companyRow['company_name'],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Backup restore failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'error' => 'Restore failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get auto-backup status, configuration and recent log history
     */
    public function autoBackupStatus(Request $request)
    {
        $companyId = session('company_id');
        if (!$companyId) {
            return response()->json(['success' => false, 'error' => 'No active company.'], 400);
        }

        $settings = DB::table('auto_backup_settings')
            ->where('company_id', $companyId)
            ->first();

        if (!$settings) {
            $settings = (object)[
                'enabled' => 1,
                'frequency' => 'daily',
                'last_run_at' => null,
            ];
        }

        $history = DB::table('auto_backup_log')
            ->where('company_id', $companyId)
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'settings' => [
                'enabled' => (bool)$settings->enabled,
                'frequency' => $settings->frequency ?? 'daily',
                'last_run_at' => $settings->last_run_at,
            ],
            'history' => $history,
        ]);
    }

    /**
     * Toggle auto-backup settings (enabled, frequency)
     */
    public function autoBackupToggle(Request $request)
    {
        $companyId = session('company_id');
        if (!$companyId) {
            return response()->json(['success' => false, 'error' => 'No active company.'], 400);
        }

        $enabled = $request->filled('enabled') && $request->input('enabled') != '0' ? 1 : 0;
        $frequency = $request->input('frequency') === 'weekly' ? 'weekly' : 'daily';

        DB::table('auto_backup_settings')->updateOrInsert(
            ['company_id' => $companyId],
            ['enabled' => $enabled, 'frequency' => $frequency]
        );

        return response()->json(['success' => true]);
    }

    /**
     * Trigger manual auto-backup snapshot run immediately
     */
    public function autoBackupRunNow(Request $request)
    {
        $companyId = session('company_id');
        if (!$companyId) {
            return response()->json(['success' => false, 'error' => 'No active company.'], 400);
        }

        $result = $this->runAutoBackupForCompany((int)$companyId);
        return response()->json($result);
    }

    /**
     * Download a specific automatic backup file
     */
    public function autoBackupDownload(Request $request, $id = null)
    {
        $companyId = session('company_id');
        $backupId = $id ?? $request->query('id');

        if (!$companyId || !$backupId) {
            abort(404, 'Backup not found.');
        }

        $log = DB::table('auto_backup_log')
            ->where('id', $backupId)
            ->where('company_id', $companyId)
            ->where('status', 'success')
            ->first();

        if (!$log || empty($log->file_path)) {
            abort(404, 'Backup record not found.');
        }

        $filePath = $log->file_path;
        $fullPath = null;

        // Try standard storage paths
        if (Storage::disk('local')->exists($filePath)) {
            return Storage::disk('local')->download($filePath);
        }

        if (file_exists(storage_path('app/' . $filePath))) {
            $fullPath = storage_path('app/' . $filePath);
        } elseif (file_exists(public_path($filePath))) {
            $fullPath = public_path($filePath);
        } elseif (file_exists(base_path($filePath))) {
            $fullPath = base_path($filePath);
        }

        if (!$fullPath || !file_exists($fullPath)) {
            abort(404, 'Backup file missing on disk.');
        }

        return response()->download($fullPath, basename($fullPath), [
            'Content-Type' => 'application/json',
        ]);
    }

    /**
     * Preview Vyapar backup (.vyb or .vyp)
     */
    public function vyaparPreview(Request $request)
    {
        if (!$request->hasFile('vyapar_file')) {
            return response()->json(['success' => false, 'error' => 'No file received.'], 400);
        }

        $file = $request->file('vyapar_file');
        if (!$file->isValid()) {
            return response()->json(['success' => false, 'error' => 'Upload failed.'], 400);
        }

        $uploadedPath = $file->getRealPath();
        $originalName = $file->getClientOriginalName();

        $sqlitePath = null;
        $extractDir = null;

        try {
            [$sqlitePath, $extractDir] = $this->locateVyaparSqliteFile($uploadedPath, $originalName);

            $vyaparPdo = new PDO('sqlite:' . $sqlitePath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $vyaparPdo->exec('PRAGMA query_only = ON;');

            $requiredTables = ['kb_firms', 'kb_names', 'kb_items', 'kb_transactions'];
            $existingTables = $vyaparPdo->query("SELECT name FROM sqlite_master WHERE type='table'")
                ->fetchAll(PDO::FETCH_COLUMN);

            $missing = array_diff($requiredTables, $existingTables);
            if (!empty($missing)) {
                throw new \Exception('This SQLite file is missing expected Vyapar tables (' . implode(', ', $missing) . '). It may not be a genuine Vyapar backup.');
            }

            $firms = $vyaparPdo->query("SELECT firm_id, firm_name FROM kb_firms ORDER BY firm_id")
                ->fetchAll(PDO::FETCH_ASSOC);

            $partyCount = (int)$vyaparPdo->query("SELECT COUNT(*) FROM kb_names WHERE name_type = 1")->fetchColumn();
            $itemCount  = (int)$vyaparPdo->query("SELECT COUNT(*) FROM kb_items")->fetchColumn();

            $firmDetails = [];
            foreach ($firms as $firm) {
                $firmId = (int)$firm['firm_id'];

                $typeCountsStmt = $vyaparPdo->prepare(
                    "SELECT txn_type, COUNT(*) as cnt FROM kb_transactions WHERE txn_firm_id = ? GROUP BY txn_type"
                );
                $typeCountsStmt->execute([$firmId]);
                $typeCounts = $typeCountsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

                $breakdown = [];
                $totalTxns = 0;
                foreach ($typeCounts as $type => $count) {
                    $label = self::VYAPAR_TXN_TYPE_LABELS[$type] ?? ('Other (type ' . $type . ')');
                    $breakdown[] = ['type' => (int)$type, 'label' => $label, 'count' => (int)$count];
                    $totalTxns += (int)$count;
                }
                usort($breakdown, fn($a, $b) => $b['count'] <=> $a['count']);

                $firmDetails[] = [
                    'firm_id'    => $firmId,
                    'firm_name'  => $firm['firm_name'],
                    'total_txns' => $totalTxns,
                    'breakdown'  => $breakdown,
                ];
            }

            $this->cleanupTempVyapar($sqlitePath, $extractDir);

            return response()->json([
                'success' => true,
                'party_count' => $partyCount,
                'item_count' => $itemCount,
                'firms' => $firmDetails,
            ]);
        } catch (\Exception $e) {
            $this->cleanupTempVyapar($sqlitePath, $extractDir);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * Import selected firm from Vyapar backup file as a new company
     */
    public function vyaparImport(Request $request)
    {
        if (!$request->hasFile('vyapar_file')) {
            return response()->json(['success' => false, 'error' => 'No file received.'], 400);
        }

        $file = $request->file('vyapar_file');
        if (!$file->isValid()) {
            return response()->json(['success' => false, 'error' => 'Upload failed.'], 400);
        }

        $firmId = $request->filled('firm_id') ? (int)$request->input('firm_id') : null;
        if ($firmId === null) {
            return response()->json(['success' => false, 'error' => 'No firm selected to import.'], 400);
        }

        $newCompanyName = trim($request->input('company_name', ''));
        $userId = $request->user()->id;
        $uploadedPath = $file->getRealPath();
        $originalName = $file->getClientOriginalName();

        $sqlitePath = null;
        $extractDir = null;

        try {
            [$sqlitePath, $extractDir] = $this->locateVyaparSqliteFile($uploadedPath, $originalName);

            $vyaparPdo = new PDO('sqlite:' . $sqlitePath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $vyaparPdo->exec('PRAGMA query_only = ON;');

            $firmStmt = $vyaparPdo->prepare("SELECT firm_name FROM kb_firms WHERE firm_id = ?");
            $firmStmt->execute([$firmId]);
            $firmRow = $firmStmt->fetch(PDO::FETCH_ASSOC);
            if (!$firmRow) {
                throw new \Exception('The selected firm was not found in this backup file.');
            }

            $companyNameToUse = $newCompanyName !== '' ? $newCompanyName : ($firmRow['firm_name'] . ' (from Vyapar)');

            DB::beginTransaction();

            $newCompanyId = DB::table('companies')->insertGetId([
                'user_id' => $userId,
                'company_name' => $companyNameToUse,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 1. Import Parties (name_type = 1)
            $partyIdMap = $this->importVyaparParties($vyaparPdo, $newCompanyId, $userId);

            // 2. Import Items
            $itemIdMap = $this->importVyaparItems($vyaparPdo, $newCompanyId);

            // 3. Import Sales & Purchases
            $salesCount = $this->importVyaparSales($vyaparPdo, $newCompanyId, $userId, $firmId, $partyIdMap, $itemIdMap);
            $purchasesCount = $this->importVyaparPurchases($vyaparPdo, $newCompanyId, $userId, $firmId, $partyIdMap, $itemIdMap);

            DB::commit();

            $this->cleanupTempVyapar($sqlitePath, $extractDir);

            return response()->json([
                'success' => true,
                'new_company_id' => $newCompanyId,
                'company_name' => $companyNameToUse,
                'imported' => [
                    'parties' => count($partyIdMap),
                    'items' => count($itemIdMap),
                    'sales' => $salesCount,
                    'purchases' => $purchasesCount,
                ],
                'note' => 'Parties, Items, Sales, and Purchases imported successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            $this->cleanupTempVyapar($sqlitePath, $extractDir);
            Log::error('Vyapar import failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Import items from Excel (AJAX and full page view)
     */
    public function importItems(Request $request)
    {
        $companyId = session('company_id');
        $activePage = 'items';

        // 1. AJAX Preview
        if ($request->filled('ajax_preview_items') || $request->is('*/preview')) {
            if (!$request->hasFile('excel_file')) {
                return response()->json(['success' => false, 'error' => 'File upload failed. Please try again.']);
            }
            $errs = [];
            $rows = $this->parseItemsExcel($request->file('excel_file')->getRealPath(), $errs);
            if (!empty($errs)) {
                return response()->json(['success' => false, 'error' => implode(' ', $errs)]);
            }
            session(['pending_import_rows' => $rows]);
            return response()->json(['success' => true, 'rows' => $rows, 'count' => count($rows)]);
        }

        // 2. AJAX Confirm
        if ($request->filled('ajax_confirm_items') || $request->is('*/confirm')) {
            $rowsToImport = [];
            if ($request->filled('rows_json')) {
                $decoded = json_decode($request->input('rows_json'), true);
                if (is_array($decoded)) {
                    $rowsToImport = $decoded;
                }
            }
            if (empty($rowsToImport)) {
                $rowsToImport = session('pending_import_rows', []);
            }
            $skipExisting = $request->boolean('skip_existing', true);

            $result = $this->executeItemsImport((int)$companyId, $rowsToImport, $skipExisting);
            session()->forget('pending_import_rows');
            return response()->json(array_merge(['success' => true], $result));
        }

        // 3. Standalone standard page handling
        $previewRows = [];
        $importErrors = [];
        $importResult = null;

        if ($request->isMethod('post') && $request->has('preview_import') && $request->hasFile('excel_file')) {
            $file = $request->file('excel_file');
            if ($file->isValid()) {
                $previewRows = $this->parseItemsExcel($file->getRealPath(), $importErrors);
                if (!empty($previewRows)) {
                    session(['pending_import_rows' => $previewRows]);
                }
            } else {
                $importErrors[] = 'File upload failed. Please try again.';
            }
        } elseif ($request->isMethod('post') && $request->has('confirm_import')) {
            $rowsToImport = [];
            if ($request->filled('rows_json')) {
                $decoded = json_decode($request->input('rows_json'), true);
                if (is_array($decoded)) {
                    $rowsToImport = $decoded;
                }
            }
            if (empty($rowsToImport)) {
                $rowsToImport = session('pending_import_rows', []);
            }
            $skipExisting = $request->has('skip_existing');
            $importResult = $this->executeItemsImport((int)$companyId, $rowsToImport, $skipExisting);
            session()->forget('pending_import_rows');
        }

        return view('items.import', compact('previewRows', 'importErrors', 'importResult', 'activePage'));
    }

    // ──────────────────────────────────────────────────────────────────────────
    // INTERNAL ENGINE HELPERS
    // ──────────────────────────────────────────────────────────────────────────

    private function buildBackupPayload(int $companyId, array $company): array
    {
        $backup = [
            'meta' => [
                'app' => 'Successworks',
                'backup_version' => 1,
                'exported_at' => date('c'),
                'source_company_id' => $companyId,
            ],
            'company' => $company,
            'tables' => [],
        ];

        foreach (self::DIRECT_TABLES as $t) {
            if (Schema::hasTable($t)) {
                $backup['tables'][$t] = DB::table($t)
                    ->where('company_id', $companyId)
                    ->get()
                    ->map(fn($row) => (array)$row)
                    ->all();
            } else {
                $backup['tables'][$t] = [];
            }
        }

        foreach (self::PARENT_CHILD_MAP as $parent => $childInfo) {
            [$child, $fk] = $childInfo;
            if (Schema::hasTable($parent)) {
                $parentRows = DB::table($parent)
                    ->where('company_id', $companyId)
                    ->get()
                    ->map(fn($row) => (array)$row)
                    ->all();

                $backup['tables'][$parent] = $parentRows;
                $ids = array_column($parentRows, 'id');

                if (!empty($ids) && Schema::hasTable($child)) {
                    $backup['tables'][$child] = DB::table($child)
                        ->whereIn($fk, $ids)
                        ->get()
                        ->map(fn($row) => (array)$row)
                        ->all();
                } else {
                    $backup['tables'][$child] = [];
                }
            } else {
                $backup['tables'][$parent] = [];
                $backup['tables'][$child] = [];
            }
        }

        return $backup;
    }

    private function runAutoBackupForCompany(int $companyId): array
    {
        try {
            $company = DB::table('companies')->where('id', $companyId)->first();
            if (!$company) {
                throw new \Exception("Company #$companyId not found.");
            }

            $backup = $this->buildBackupPayload($companyId, (array)$company);
            $backup['meta']['auto'] = true;

            $dir = 'auto_backups/' . $companyId;
            if (!Storage::disk('local')->exists($dir)) {
                Storage::disk('local')->makeDirectory($dir);
            }

            $filename = 'auto_backup_' . date('Y-m-d_His') . '.json';
            $relativePath = $dir . '/' . $filename;
            $json = json_encode($backup, JSON_UNESCAPED_UNICODE);

            Storage::disk('local')->put($relativePath, $json);
            $fileSize = strlen($json);

            DB::table('auto_backup_log')->insert([
                'company_id' => $companyId,
                'file_path' => $relativePath,
                'file_size' => $fileSize,
                'status' => 'success',
                'created_at' => now(),
            ]);

            // Keep only latest 14 backups
            $allLogs = DB::table('auto_backup_log')
                ->where('company_id', $companyId)
                ->where('status', 'success')
                ->orderBy('created_at', 'desc')
                ->get();

            if ($allLogs->count() > 14) {
                $toDelete = $allLogs->slice(14);
                foreach ($toDelete as $old) {
                    Storage::disk('local')->delete($old->file_path);
                    DB::table('auto_backup_log')->where('id', $old->id)->delete();
                }
            }

            DB::table('auto_backup_settings')->updateOrInsert(
                ['company_id' => $companyId],
                ['last_run_at' => now()]
            );

            return ['success' => true, 'file' => $relativePath, 'error' => null];
        } catch (\Exception $e) {
            try {
                DB::table('auto_backup_log')->insert([
                    'company_id' => $companyId,
                    'file_path' => '',
                    'file_size' => 0,
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'created_at' => now(),
                ]);
            } catch (\Exception $inner) {
                // Ignore log insertion failure
            }

            return ['success' => false, 'file' => null, 'error' => $e->getMessage()];
        }
    }

    private function locateVyaparSqliteFile(string $uploadedPath, string $originalName): array
    {
        $lowerName = strtolower($originalName);
        $firstBytes = file_get_contents($uploadedPath, false, null, 0, 4);
        $looksLikeZip = $firstBytes !== false && substr($firstBytes, 0, 2) === 'PK';

        if ($looksLikeZip || str_ends_with($lowerName, '.vyb')) {
            $zip = new ZipArchive();
            $openResult = $zip->open($uploadedPath);
            if ($openResult !== true) {
                throw new \Exception('Could not open this file as a .vyb backup (zip error code ' . $openResult . ').');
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
                throw new \Exception('This .vyb file does not contain a .vyp database inside it.');
            }

            $extractDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vyapar_import_' . uniqid();
            if (!is_dir($extractDir)) {
                mkdir($extractDir, 0700, true);
            }
            $zip->extractTo($extractDir, [$innerVypName]);
            $zip->close();

            $extractedPath = $extractDir . DIRECTORY_SEPARATOR . $innerVypName;
            if (!file_exists($extractedPath)) {
                throw new \Exception('Extraction succeeded but the expected file was not found afterward.');
            }
            return [$extractedPath, $extractDir];
        }

        $tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vyapar_import_' . uniqid() . '.vyp';
        if (!copy($uploadedPath, $tempPath)) {
            throw new \Exception('Could not prepare the uploaded file for reading.');
        }
        return [$tempPath, null];
    }

    private function cleanupTempVyapar(?string $sqlitePath, ?string $extractDir): void
    {
        if ($sqlitePath && file_exists($sqlitePath)) {
            @unlink($sqlitePath);
        }
        if ($extractDir && is_dir($extractDir)) {
            @rmdir($extractDir);
        }
    }

    private function importVyaparParties(PDO $vyaparPdo, int $newCompanyId, int $userId): array
    {
        $stmt = $vyaparPdo->query("
            SELECT name_id, full_name, phone_number, email, amount, address,
                   name_gstin_number, name_state, name_shipping_address, pincode,
                   credit_limit, party_billing_name
            FROM kb_names
            WHERE name_type = 1
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $idMap = [];
        $cols = array_flip(Schema::getColumnListing('parties'));

        foreach ($rows as $row) {
            $creditLimitType = ($row['credit_limit'] && (float)$row['credit_limit'] > 0) ? 'limited' : 'no_limit';

            $data = [
                'user_id' => $userId,
                'company_id' => $newCompanyId,
                'party_name' => trim($row['full_name'] ?? '') ?: 'Unnamed Party',
                'phone_number' => $row['phone_number'] ?: null,
                'gstin' => $row['name_gstin_number'] ?: null,
                'state' => $row['name_state'] ?: null,
                'email' => $row['email'] ?: null,
                'billing_address' => $row['address'] ?: null,
                'shipping_address' => $row['name_shipping_address'] ?: null,
                'opening_balance' => (float)($row['amount'] ?? 0),
                'credit_limit_type' => $creditLimitType,
                'credit_limit' => $row['credit_limit'] ? (float)$row['credit_limit'] : null,
                'billing_pincode' => $row['pincode'] ?: null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $filtered = array_intersect_key($data, $cols);
            $newId = DB::table('parties')->insertGetId($filtered);
            $idMap[(int)$row['name_id']] = (int)$newId;
        }

        return $idMap;
    }

    private function importVyaparItems(PDO $vyaparPdo, int $newCompanyId): array
    {
        $stmt = $vyaparPdo->query("
            SELECT i.item_id, i.item_name, i.item_hsn_sac_code, i.item_code,
                   i.item_sale_unit_price, i.item_purchase_unit_price,
                   i.item_wholesale_price, i.item_stock_quantity,
                   i.item_min_stock_quantity, i.item_location, i.item_type,
                   u.unit_short_name
            FROM kb_items i
            LEFT JOIN kb_item_units u ON u.unit_id = i.base_unit_id
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $idMap = [];
        $cols = array_flip(Schema::getColumnListing('items'));

        foreach ($rows as $row) {
            $itemType = ((int)$row['item_type'] === 4) ? 'service' : 'product';

            $data = [
                'company_id' => $newCompanyId,
                'item_type' => $itemType,
                'item_name' => trim($row['item_name'] ?? '') ?: 'Unnamed Item',
                'hsn_code' => $row['item_hsn_sac_code'] ?: null,
                'unit' => $row['unit_short_name'] ?: 'PCS',
                'item_code' => $row['item_code'] ?: null,
                'sale_price' => (float)($row['item_sale_unit_price'] ?? 0),
                'wholesale_price' => $row['item_wholesale_price'] ? (float)$row['item_wholesale_price'] : null,
                'purchase_price' => (float)($row['item_purchase_unit_price'] ?? 0),
                'opening_qty' => (float)($row['item_stock_quantity'] ?? 0),
                'min_stock' => (float)($row['item_min_stock_quantity'] ?? 0),
                'location' => $row['item_location'] ?: null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $filtered = array_intersect_key($data, $cols);
            $newId = DB::table('items')->insertGetId($filtered);
            $idMap[(int)$row['item_id']] = (int)$newId;
        }

        return $idMap;
    }

    private function importVyaparSales(
        PDO $vyaparPdo, int $newCompanyId, int $userId, int $firmId,
        array $partyIdMap, array $itemIdMap
    ): int {
        if (!Schema::hasTable('sales')) {
            return 0;
        }

        $stmt = $vyaparPdo->prepare("
            SELECT txn_id, txn_ref_number_char, txn_date, txn_name_id,
                   txn_cash_amount, txn_balance_amount, txn_description
            FROM kb_transactions
            WHERE txn_type = 3 AND txn_firm_id = ?
            ORDER BY txn_id ASC
        ");
        $stmt->execute([$firmId]);
        $txns = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $lineStmt = $vyaparPdo->prepare("
            SELECT item_id, quantity, priceperunit, total_amount, lineitem_tax_amount, lineitem_discount_amount
            FROM kb_lineitems
            WHERE lineitem_txn_id = ?
        ");

        $saleCols = array_flip(Schema::getColumnListing('sales'));
        $itemCols = Schema::hasTable('sale_items') ? array_flip(Schema::getColumnListing('sale_items')) : [];

        $count = 0;
        foreach ($txns as $txn) {
            $paidSoFar = (float)($txn['txn_cash_amount'] ?? 0);
            $outstanding = (float)($txn['txn_balance_amount'] ?? 0);
            $total = $paidSoFar + $outstanding;
            $mappedPartyId = $partyIdMap[$txn['txn_name_id']] ?? null;

            $saleData = [
                'user_id' => $userId,
                'company_id' => $newCompanyId,
                'party_id' => $mappedPartyId,
                'invoice_number' => $txn['txn_ref_number_char'] ?: null,
                'invoice_date' => $txn['txn_date'] ?: date('Y-m-d'),
                'total_amount' => $total,
                'paid_amount' => $paidSoFar,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $newSaleId = DB::table('sales')->insertGetId(array_intersect_key($saleData, $saleCols));
            $count++;

            if (!empty($itemCols)) {
                $lineStmt->execute([$txn['txn_id']]);
                foreach ($lineStmt->fetchAll(PDO::FETCH_ASSOC) as $line) {
                    $mappedItemId = $itemIdMap[$line['item_id']] ?? null;
                    $itemNameStmt = $vyaparPdo->prepare("SELECT item_name FROM kb_items WHERE item_id = ?");
                    $itemNameStmt->execute([$line['item_id']]);
                    $itemName = $itemNameStmt->fetchColumn() ?: 'Item';

                    $lineData = [
                        'sale_id' => $newSaleId,
                        'item_id' => $mappedItemId,
                        'item_name' => $itemName,
                        'qty' => (float)$line['quantity'],
                        'price_per_unit' => (float)$line['priceperunit'],
                        'tax_amount' => (float)($line['lineitem_tax_amount'] ?? 0),
                        'discount_amount' => (float)($line['lineitem_discount_amount'] ?? 0),
                        'row_amount' => (float)$line['total_amount'],
                    ];
                    DB::table('sale_items')->insert(array_intersect_key($lineData, $itemCols));
                }
            }
        }

        return $count;
    }

    private function importVyaparPurchases(
        PDO $vyaparPdo, int $newCompanyId, int $userId, int $firmId,
        array $partyIdMap, array $itemIdMap
    ): int {
        if (!Schema::hasTable('purchases')) {
            return 0;
        }

        $stmt = $vyaparPdo->prepare("
            SELECT txn_id, txn_ref_number_char, txn_date, txn_name_id,
                   txn_cash_amount, txn_balance_amount, txn_description
            FROM kb_transactions
            WHERE txn_type = 4 AND txn_firm_id = ?
            ORDER BY txn_id ASC
        ");
        $stmt->execute([$firmId]);
        $txns = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $lineStmt = $vyaparPdo->prepare("
            SELECT item_id, quantity, priceperunit, total_amount, lineitem_tax_amount, lineitem_discount_amount
            FROM kb_lineitems
            WHERE lineitem_txn_id = ?
        ");

        $purchCols = array_flip(Schema::getColumnListing('purchases'));
        $itemCols = Schema::hasTable('purchase_items') ? array_flip(Schema::getColumnListing('purchase_items')) : [];

        $count = 0;
        foreach ($txns as $txn) {
            $paidSoFar = (float)($txn['txn_cash_amount'] ?? 0);
            $outstanding = (float)($txn['txn_balance_amount'] ?? 0);
            $total = $paidSoFar + $outstanding;
            $mappedPartyId = $partyIdMap[$txn['txn_name_id']] ?? null;

            $purchData = [
                'user_id' => $userId,
                'company_id' => $newCompanyId,
                'party_id' => $mappedPartyId,
                'bill_number' => $txn['txn_ref_number_char'] ?: null,
                'bill_date' => $txn['txn_date'] ?: date('Y-m-d'),
                'total_amount' => $total,
                'paid_amount' => $paidSoFar,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $newPurchId = DB::table('purchases')->insertGetId(array_intersect_key($purchData, $purchCols));
            $count++;

            if (!empty($itemCols)) {
                $lineStmt->execute([$txn['txn_id']]);
                foreach ($lineStmt->fetchAll(PDO::FETCH_ASSOC) as $line) {
                    $mappedItemId = $itemIdMap[$line['item_id']] ?? null;
                    $itemNameStmt = $vyaparPdo->prepare("SELECT item_name FROM kb_items WHERE item_id = ?");
                    $itemNameStmt->execute([$line['item_id']]);
                    $itemName = $itemNameStmt->fetchColumn() ?: 'Item';

                    $lineData = [
                        'purchase_id' => $newPurchId,
                        'item_id' => $mappedItemId,
                        'item_name' => $itemName,
                        'qty' => (float)$line['quantity'],
                        'price_per_unit' => (float)$line['priceperunit'],
                        'tax_amount' => (float)($line['lineitem_tax_amount'] ?? 0),
                        'discount_amount' => (float)($line['lineitem_discount_amount'] ?? 0),
                        'row_amount' => (float)$line['total_amount'],
                    ];
                    DB::table('purchase_items')->insert(array_intersect_key($lineData, $itemCols));
                }
            }
        }

        return $count;
    }

    private function parseItemsExcel(string $tmpPath, array &$importErrors): array
    {
        $previewRows = [];
        if (!class_exists('ZipArchive') || !function_exists('simplexml_load_string')) {
            $importErrors[] = 'Missing Zip/XML extensions needed to read Excel files.';
            return $previewRows;
        }

        try {
            $rows = $this->readXlsxToArray($tmpPath);

            $headerRowIdx = null;
            foreach ($rows as $idx => $r) {
                $joined = implode('|', array_map('strval', array_slice($r, 0, 10)));
                if (stripos($joined, 'Name') !== false && stripos($joined, 'HSN') !== false) {
                    $headerRowIdx = $idx;
                    break;
                }
            }

            if ($headerRowIdx === null) {
                $importErrors[] = 'Could not find the header row (expected columns like "Name" and "HSN/SAC").';
                return $previewRows;
            }

            $header = $rows[$headerRowIdx];
            $colMap = [];
            foreach ($header as $i => $label) {
                $colMap[trim((string)$label)] = $i;
            }

            $nameCol     = $colMap['Name'] ?? null;
            $hsnCol      = $colMap['HSN/SAC'] ?? null;
            $codeCol     = $colMap['Item Code'] ?? null;
            $uomCol      = $colMap['UOM'] ?? null;
            $taxCol      = $colMap['Tax category'] ?? null;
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
                    'tax_rate'    => $this->normalizeTaxRate($taxCol !== null ? ($r[$taxCol] ?? '') : ''),
                    'opening_qty' => $openQtyCol !== null ? (float)($r[$openQtyCol] ?? 0) : 0,
                    'at_price'    => $openCostCol !== null ? (float)($r[$openCostCol] ?? 0) : 0,
                    'sale_price'  => $saleRateCol !== null ? (float)($r[$saleRateCol] ?? 0) : 0,
                    'stock_qty'   => $stockQtyCol !== null ? (float)($r[$stockQtyCol] ?? 0) : 0,
                ];
            }
        } catch (\Exception $e) {
            $importErrors[] = 'Could not read this file: ' . $e->getMessage();
        }

        return $previewRows;
    }

    private function readXlsxToArray(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \Exception('Could not open the Excel file — it may be corrupted or not a valid .xlsx.');
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = simplexml_load_string($sharedXml);
            if ($sx !== false) {
                foreach ($sx->si as $si) {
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

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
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
            throw new \Exception('Could not find worksheet data inside this file.');
        }

        $xml = simplexml_load_string($sheetXml);
        if ($xml === false) {
            throw new \Exception('Could not parse the Excel internal structure.');
        }

        $rows = [];
        foreach ($xml->sheetData->row as $rowXml) {
            $rowArr = [];
            foreach ($rowXml->c as $cellXml) {
                $ref = (string)$cellXml['r'];
                preg_match('/^([A-Z]+)(\d+)$/', $ref, $m);
                $colLetters = $m[1] ?? '';
                $colIndex = 0;
                for ($i = 0; $i < strlen($colLetters); $i++) {
                    $colIndex = $colIndex * 26 + (ord($colLetters[$i]) - ord('A') + 1);
                }
                $colIndex -= 1;

                $type = (string)$cellXml['t'];
                $rawValue = isset($cellXml->v) ? (string)$cellXml->v : '';

                if ($type === 's') {
                    $idx = (int)$rawValue;
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = isset($cellXml->is->t) ? (string)$cellXml->is->t : '';
                } else {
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

    private function normalizeTaxRate($raw): string
    {
        $raw = trim((string)$raw);
        if ($raw === '' || stripos($raw, 'non-gst') !== false || stripos($raw, 'exempt') !== false) {
            return 'None';
        }
        if (preg_match('/([\d.]+)\s*%/', $raw, $m)) {
            $pct = $m[1];
            $type = stripos($raw, 'igst') !== false ? 'IGST' : 'GST';
            return $type . '@' . $pct . '%';
        }
        return 'None';
    }

    private function executeItemsImport(int $companyId, array $rowsToImport, bool $skipExisting): array
    {
        $inserted = 0;
        $skipped = 0;
        $failed = 0;

        $cols = array_flip(Schema::getColumnListing('items'));

        foreach ($rowsToImport as $row) {
            try {
                $name = trim($row['item_name'] ?? '');
                if ($name === '') continue;

                if ($skipExisting) {
                    $exists = DB::table('items')
                        ->where('company_id', $companyId)
                        ->where('item_name', $name)
                        ->exists();
                    if ($exists) {
                        $skipped++;
                        continue;
                    }
                }

                $data = [
                    'company_id' => $companyId,
                    'item_type' => 'product',
                    'item_name' => $name,
                    'hsn_code' => $row['hsn_code'] ?: null,
                    'item_code' => $row['item_code'] ?: null,
                    'unit' => $row['unit'] ?: 'PCS',
                    'tax_rate' => $row['tax_rate'] ?: 'None',
                    'opening_qty' => (float)($row['opening_qty'] ?? 0),
                    'at_price' => (float)($row['at_price'] ?? 0),
                    'sale_price' => (float)($row['sale_price'] ?? 0),
                    'purchase_price' => (float)($row['at_price'] ?? 0),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                DB::table('items')->insert(array_intersect_key($data, $cols));
                $inserted++;
            } catch (\Exception $e) {
                $failed++;
            }
        }

        return ['inserted' => $inserted, 'skipped' => $skipped, 'failed' => $failed];
    }
}
