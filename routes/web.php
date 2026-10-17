<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SaleInvoiceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SuccessWorks ERP — web routes
|--------------------------------------------------------------------------
| URLs keep the legacy file name in kebab-case (sales_list.php -> /sales-list) so bookmarks,
| WhatsApp share links and the JavaScript inside not-yet-ported pages keep working.
| Pages that still need porting are listed in routes/pending.php (see MIGRATION_MAP.md).
*/

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));
Route::get('/index', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'))->name('index');

// ---- guests only -----------------------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt')->middleware('throttle:30,1');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store')->middleware('throttle:10,1');

    Route::get('/forgot-password', [PasswordController::class, 'forgot'])->name('password.forgot');
});

// Business-type picker is open to visitors AND to logged-in users adding another business.
Route::get('/select-business-type', [RegisterController::class, 'selectBusiness'])->name('register.business');

// Contact Us & Technical Support pages (publicly accessible and displays sidebar for logged-in users).
Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'index'])->name('contact');
Route::get('/technical', [\App\Http\Controllers\ContactController::class, 'technical'])->name('technical');
Route::get('/technical-support', [\App\Http\Controllers\ContactController::class, 'technical'])->name('technical-support');
Route::match(['get', 'post'], '/technical.php', [\App\Http\Controllers\ContactController::class, 'technical']);

// Password JSON endpoints (rate-limited inside the controller too).
Route::middleware('throttle:30,1')->group(function () {
    Route::post('/password/question',        [PasswordController::class, 'question'])->name('password.question');
    Route::post('/password/verify-answer',   [PasswordController::class, 'verifyAnswer'])->name('password.verify-answer');
    Route::post('/password/reset',           [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/password/verify-current',  [PasswordController::class, 'verifyCurrent'])->name('password.verify-current');
    Route::post('/password/update-by-login', [PasswordController::class, 'updateByLogin'])->name('password.update-by-login');
});

// ---- logged in, before a company/portal is chosen --------------------------------------------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/logout', fn () => view('auth.logout-form'))->name('logout.form');   // old links: /logout.php

    Route::get('/select-company', [CompanyController::class, 'select'])->name('company.select');
    Route::get('/company/{id}/enter', [CompanyController::class, 'choose'])->whereNumber('id')->name('company.enter');
    Route::post('/add-company', [CompanyController::class, 'store'])->name('company.store');

    Route::get('/select-portal', [PortalController::class, 'select'])->name('portal.select');

    Route::post('/change-password', [PasswordController::class, 'change'])->name('password.change');

    // ── Subscription & Plans ──────────────────────────────────────────────────
    Route::get('/plans-pricing', [\App\Http\Controllers\PricingController::class, 'index'])->name('plans-pricing');
    Route::get('/plans', [\App\Http\Controllers\PricingController::class, 'index'])->name('plans');
    Route::get('/refer-and-earn', [\App\Http\Controllers\PricingController::class, 'referAndEarn'])->name('refer-and-earn');
    Route::post('/create-subscription-order', [\App\Http\Controllers\PricingController::class, 'createOrder'])->name('subscription.order');
    Route::post('/verify-subscription-payment', [\App\Http\Controllers\PricingController::class, 'verifyPayment'])->name('subscription.verify');
});

// ---- the application proper: logged in + company chosen + active trial/plan ------------------
Route::middleware(['auth', 'company', 'subscribed'])->group(function () {

    // Dashboard & Module Hub
    Route::get('/dashboard',             [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/hub/{module}',          [\App\Http\Controllers\DashboardController::class, 'moduleHub'])->name('module.hub');
    // Removed 2026-10-06 (duplicated the dashboard / KPI scorecard): old links land on the dashboard.
    Route::redirect('/ceo-dashboard', '/dashboard');
    Route::redirect('/business-health-score', '/dashboard');

    // ── Sales ──────────────────────────────────────────────────────────────
    Route::get('/sales-list',       [\App\Http\Controllers\SaleInvoiceController::class, 'index'])->name('sales-list');
    Route::get('/sale-invoice-new', [\App\Http\Controllers\SaleInvoiceController::class, 'create'])->name('sale-invoice-new');
    Route::get('/invoice-print',    [\App\Http\Controllers\SaleInvoiceController::class, 'print'])->name('invoice.print');
    Route::post('/save-sale-invoice', [\App\Http\Controllers\SaleInvoiceController::class, 'store'])->name('sale-invoice.store');

    // ── Parties ─────────────────────────────────────────────────────────────
    Route::get('/parties',               [\App\Http\Controllers\PartyController::class, 'index'])->name('parties');
    Route::get('/party-new',             [\App\Http\Controllers\PartyController::class, 'create'])->name('party-new');
    Route::post('/add-party',            [\App\Http\Controllers\PartyController::class, 'store'])->name('party.store');
    Route::get('/party-ledger',          [\App\Http\Controllers\PartyController::class, 'partyLedger'])->name('party-ledger');
    Route::get('/customer-credit-score', [\App\Http\Controllers\PartyController::class, 'creditScore'])->name('customer-credit-score');

    // ── Purchases ───────────────────────────────────────────────────────────
    Route::get('/purchase-bills-list', [\App\Http\Controllers\PurchaseController::class, 'index'])->name('purchase-bills-list');
    Route::get('/purchase-new',        [\App\Http\Controllers\PurchaseController::class, 'create'])->name('purchase-new');
    Route::post('/save-purchase',      [\App\Http\Controllers\PurchaseController::class, 'store'])->name('purchase.store');
    Route::get('/purchase-orders-list', [\App\Http\Controllers\PurchaseController::class, 'ordersList'])->name('purchase-orders-list');
    Route::get('/purchase-order-new',  [\App\Http\Controllers\PurchaseController::class, 'orderCreate'])->name('purchase-order-new');
    Route::post('/save-purchase-order', [\App\Http\Controllers\PurchaseController::class, 'orderStore'])->name('save-purchase-order');
    Route::get('/sale-orders-list',    [\App\Http\Controllers\SaleOrderController::class, 'index'])->name('sale-orders-list');
    Route::get('/sale-order-new',      [\App\Http\Controllers\SaleOrderController::class, 'create'])->name('sale-order-new');
    Route::post('/save-sale-order',    [\App\Http\Controllers\SaleOrderController::class, 'store'])->name('save-sale-order');

    // ── Expenses ─────────────────────────────────────────────────────────────
    Route::get('/expenses-list', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('expenses-list');
    Route::get('/expense-new',   [\App\Http\Controllers\ExpenseController::class, 'create'])->name('expense-new');
    Route::post('/save-expense', [\App\Http\Controllers\ExpenseController::class, 'store'])->name('expense.store');

    // ── Items & Units ─────────────────────────────────────────────────────────
    Route::get('/items',          [\App\Http\Controllers\ItemController::class, 'index'])->name('items');
    Route::get('/item-new',       [\App\Http\Controllers\ItemController::class, 'create'])->name('item-new');
    Route::get('/add-item',       [\App\Http\Controllers\ItemController::class, 'create'])->name('add-item');
    Route::post('/save-item',     [\App\Http\Controllers\ItemController::class, 'store'])->name('item.store');
    Route::post('/add-item',      [\App\Http\Controllers\ItemController::class, 'store'])->name('add-item.store');
    Route::post('/ajax-add-item', [\App\Http\Controllers\ItemController::class, 'ajaxStore'])->name('item.ajax-store');
    Route::get('/units',          [\App\Http\Controllers\UnitController::class, 'index'])->name('units');
    Route::post('/add-unit',      [\App\Http\Controllers\UnitController::class, 'store'])->name('unit.store');

    // ── Employees ─────────────────────────────────────────────────────────────
    Route::get('/employees-list', [\App\Http\Controllers\EmployeeController::class, 'index'])->name('employees-list');
    Route::match(['get', 'post'], '/employees_list.php', [\App\Http\Controllers\EmployeeController::class, 'index']);
    Route::get('/employee-new',   [\App\Http\Controllers\EmployeeController::class, 'create'])->name('employee-new');
    Route::match(['get', 'post'], '/employee_new.php', [\App\Http\Controllers\EmployeeController::class, 'create']);
    Route::post('/save-employee', [\App\Http\Controllers\EmployeeController::class, 'store'])->name('employee.store');
    Route::match(['get', 'post'], '/save_employee.php', [\App\Http\Controllers\EmployeeController::class, 'store']);

    // ── Attendance ───────────────────────────────────────────────────────────
    Route::get('/attendance',       [\App\Http\Controllers\AttendanceController::class, 'index'])->name('attendance');
    Route::match(['get', 'post'], '/attendance.php', [\App\Http\Controllers\AttendanceController::class, 'index']);
    Route::post('/save-attendance', [\App\Http\Controllers\AttendanceController::class, 'store'])->name('attendance.store');
    Route::match(['get', 'post'], '/save_attendance.php', [\App\Http\Controllers\AttendanceController::class, 'store']);

    // ── Salary & Advances ────────────────────────────────────────────────────
    Route::get('/salary-list',               [\App\Http\Controllers\SalaryController::class, 'index'])->name('salary-list');
    Route::match(['get', 'post'], '/salary_list.php', [\App\Http\Controllers\SalaryController::class, 'index']);
    Route::post('/save-salary-payment',      [\App\Http\Controllers\SalaryController::class, 'store'])->name('save-salary-payment');
    Route::match(['get', 'post'], '/save_salary_payment.php', [\App\Http\Controllers\SalaryController::class, 'store']);
    Route::get('/advances-list',             [\App\Http\Controllers\AdvanceController::class, 'index'])->name('advances-list');
    Route::match(['get', 'post'], '/advances_list.php', [\App\Http\Controllers\AdvanceController::class, 'index']);
    Route::get('/advance-new',               [\App\Http\Controllers\AdvanceController::class, 'create'])->name('advance-new');
    Route::match(['get', 'post'], '/advance_new.php', [\App\Http\Controllers\AdvanceController::class, 'create']);
    Route::post('/save-advance',             [\App\Http\Controllers\AdvanceController::class, 'store'])->name('save-advance');
    Route::match(['get', 'post'], '/save_advance.php', [\App\Http\Controllers\AdvanceController::class, 'store']);
    Route::post('/settle-advance',           [\App\Http\Controllers\AdvanceController::class, 'settle'])->name('settle-advance');
    Route::match(['get', 'post'], '/settle_advance.php', [\App\Http\Controllers\AdvanceController::class, 'settle']);
    Route::delete('/advances/{id}',          [\App\Http\Controllers\AdvanceController::class, 'destroy'])->name('advances.delete');
    Route::match(['get', 'post'], '/delete-advance', [\App\Http\Controllers\AdvanceController::class, 'destroy'])->name('delete-advance');
    Route::match(['get', 'post'], '/delete_advance.php', [\App\Http\Controllers\AdvanceController::class, 'destroy']);
    Route::get('/advance-report',            [\App\Http\Controllers\AdvanceController::class, 'report'])->name('advance-report');
    Route::match(['get', 'post'], '/advance_report.php', [\App\Http\Controllers\AdvanceController::class, 'report']);

    // ── Reports ──────────────────────────────────────────────────────────────
    Route::get('/reports',            [\App\Http\Controllers\ReportController::class, 'index'])->name('reports');
    Route::get('/day-book',           [\App\Http\Controllers\ReportController::class, 'dayBook'])->name('day-book');
    Route::get('/gst-return',         [\App\Http\Controllers\ReportController::class, 'gstReturn'])->name('gst-return');
    Route::get('/gst-return-summary', [\App\Http\Controllers\ReportController::class, 'gstReturn'])->name('gst-return-summary');
    Route::get('/trial-balance',      [\App\Http\Controllers\ReportController::class, 'trialBalance'])->name('trial-balance');
    Route::get('/trial-balance-pl',   [\App\Http\Controllers\ReportController::class, 'trialBalance'])->name('trial-balance-pl');
    Route::get('/aging-report',       [\App\Http\Controllers\ReportController::class, 'agingReport'])->name('aging-report');
    Route::get('/item-profit-report', [\App\Http\Controllers\ReportController::class, 'itemProfitReport'])->name('item-profit-report');
    Route::get('/kpi-scorecard',      [\App\Http\Controllers\ReportController::class, 'kpiScorecard'])->name('kpi-scorecard');
    Route::get('/transactions-all',   [\App\Http\Controllers\ReportController::class, 'allTransactions'])->name('transactions-all');

    // ── Production & Costing ─────────────────────────────────────────────────
    Route::get('/product-list',      [\App\Http\Controllers\CostingController::class, 'index'])->name('product-list');
    Route::post('/save-department',         [\App\Http\Controllers\CostingController::class, 'storeDepartment'])->name('save-department');
    Route::match(['get', 'post'], '/save_department.php',     [\App\Http\Controllers\CostingController::class, 'storeDepartment']);
    Route::match(['get', 'post'], '/ajax-create-mfg-dept',   [\App\Http\Controllers\CostingController::class, 'storeDepartment'])->name('ajax-create-mfg-dept');
    Route::match(['get', 'post'], '/ajax_create_mfg_dept.php', [\App\Http\Controllers\CostingController::class, 'storeDepartment']);
    Route::get('/product-costing',   [\App\Http\Controllers\CostingController::class, 'costing'])->name('product-costing');
    Route::post('/save-costing',     [\App\Http\Controllers\CostingController::class, 'saveCosting'])->name('save-costing');
    Route::get('/production-list',   [\App\Http\Controllers\ProductionController::class, 'index'])->name('production-list');
    Route::get('/production-new',    [\App\Http\Controllers\ProductionController::class, 'create'])->name('production-new');
    Route::post('/save-production',  [\App\Http\Controllers\ProductionController::class, 'store'])->name('production.store');
    Route::delete('/production/{id}',[\App\Http\Controllers\ProductionController::class, 'destroy'])->name('production.delete');

    // ── Payments & Cash/Bank ───────────────────────────────────────────────────
    Route::get('/payments-in-list', [\App\Http\Controllers\PaymentController::class, 'inIndex'])->name('payments-in-list');
    Route::get('/payment-in-new',   [\App\Http\Controllers\PaymentController::class, 'inCreate'])->name('payment-in-new');
    Route::post('/save-payment-in', [\App\Http\Controllers\PaymentController::class, 'inStore'])->name('save-payment-in');
    Route::get('/payment-out-list', [\App\Http\Controllers\PaymentController::class, 'outIndex'])->name('payment-out-list');
    Route::get('/payment-out-new',  [\App\Http\Controllers\PaymentController::class, 'outCreate'])->name('payment-out-new');
    Route::post('/save-payment-out',[\App\Http\Controllers\PaymentController::class, 'outStore'])->name('save-payment-out');
    Route::get('/cash-bank',        [\App\Http\Controllers\PaymentController::class, 'cashBank'])->name('cash-bank');

    // ── Cash & Bank Operations ────────────────────────────────────────────────
    Route::get('/bank-accounts-list',        [\App\Http\Controllers\BankCashController::class, 'bankAccounts'])->name('bank-accounts-list');
    Route::post('/save-bank-account',        [\App\Http\Controllers\BankCashController::class, 'saveBankAccount'])->name('save-bank-account');
    Route::delete('/delete-bank-account/{id}', [\App\Http\Controllers\BankCashController::class, 'deleteBankAccount'])->name('delete-bank-account');
    // Removed 2026-10-06: not a real reconciliation (no statement import).
    Route::redirect('/bank-reconciliation', '/bank-accounts-list');
    Route::get('/cash-in-hand',              [\App\Http\Controllers\BankCashController::class, 'cashInHand'])->name('cash-in-hand');
    Route::post('/save-cash-adjustment',     [\App\Http\Controllers\BankCashController::class, 'saveCashAdjustment'])->name('save-cash-adjustment');
    Route::get('/cheques-list',              [\App\Http\Controllers\BankCashController::class, 'cheques'])->name('cheques-list');
    Route::post('/save-cheque',              [\App\Http\Controllers\BankCashController::class, 'saveCheque'])->name('save-cheque');
    Route::match(['get', 'post'], '/update-cheque-status', [\App\Http\Controllers\BankCashController::class, 'updateChequeStatus'])->name('update-cheque-status');
    Route::get('/loan-accounts-list',        [\App\Http\Controllers\BankCashController::class, 'loanAccounts'])->name('loan-accounts-list');
    Route::post('/save-loan-account',        [\App\Http\Controllers\BankCashController::class, 'saveLoanAccount'])->name('save-loan-account');
    Route::delete('/delete-loan-account/{id}', [\App\Http\Controllers\BankCashController::class, 'deleteLoanAccount'])->name('delete-loan-account');

    // ── Delivery Challans ──────────────────────────────────────────────────────
    Route::get('/delivery-challans-list',  [\App\Http\Controllers\DeliveryChallanController::class, 'index'])->name('delivery-challans-list');
    Route::get('/delivery-challan-new',    [\App\Http\Controllers\DeliveryChallanController::class, 'create'])->name('delivery-challan-new');
    Route::post('/save-delivery-challan',  [\App\Http\Controllers\DeliveryChallanController::class, 'store'])->name('save-delivery-challan');

    // ── Proforma Invoices & Quotations ───────────────────────────────────────
    Route::get('/proformas-list',          [\App\Http\Controllers\ProformaController::class, 'index'])->name('proformas-list');
    Route::get('/proforma-new',            [\App\Http\Controllers\ProformaController::class, 'create'])->name('proforma-new');
    Route::post('/save-proforma',          [\App\Http\Controllers\ProformaController::class, 'store'])->name('save-proforma');

    // ── Recurring Billing ─────────────────────────────────────────────────────
    // Removed 2026-10-06: schedules were saved but never generated invoices.
    Route::redirect('/recurring-billing', '/sales-list');

    // ── Multi-Currency & Settings ──────────────────────────────────────────────
    Route::get('/multi-currency',          [\App\Http\Controllers\MultiCurrencyController::class, 'index'])->name('multi-currency');

    // ── Tally Prime Integration ────────────────────────────────────────────────
    // Removed 2026-10-06: vouchers had no Tally export and fed no report.
    Route::redirect('/tally-voucher-entry', '/reports');

    // ── AI Billing & Pricing ──────────────────────────────────────────────────
    Route::get('/ai-voice-billing',        [\App\Http\Controllers\AiBillingController::class, 'voiceBilling'])->name('ai-voice-billing');
    Route::get('/ai-smart-pricing',        [\App\Http\Controllers\AiBillingController::class, 'smartPricing'])->name('ai-smart-pricing');
    Route::get('/ai-demand-forecasting',   [\App\Http\Controllers\AiBillingController::class, 'demandForecasting'])->name('ai-demand-forecasting');

    // ── Inventory & Stock Transfers ───────────────────────────────────────────
    // Removed 2026-10-06: transfers didn't affect stock anywhere.
    Route::redirect('/godown-transfer', '/items');
    Route::get('/stock-ledger',            [\App\Http\Controllers\ReportController::class, 'stockLedger'])->name('stock-ledger');

    // ── Estimates & Quotations ────────────────────────────────────────────────
    Route::get('/estimates-list', [\App\Http\Controllers\EstimateController::class, 'index'])->name('estimates-list');
    Route::get('/estimate-new',    [\App\Http\Controllers\EstimateController::class, 'create'])->name('estimate-new');
    Route::post('/save-estimate',  [\App\Http\Controllers\EstimateController::class, 'store'])->name('save-estimate');

    // ── Credit & Debit Notes ──────────────────────────────────────────────────
    Route::get('/credit-notes-list', [\App\Http\Controllers\CreditNoteController::class, 'creditList'])->name('credit-notes-list');
    Route::get('/credit-note-new',   [\App\Http\Controllers\CreditNoteController::class, 'creditCreate'])->name('credit-note-new');
    Route::post('/save-credit-note', [\App\Http\Controllers\CreditNoteController::class, 'creditStore'])->name('save-credit-note');
    Route::get('/debit-notes-list',  [\App\Http\Controllers\CreditNoteController::class, 'debitList'])->name('debit-notes-list');
    Route::get('/debit-note-new',    [\App\Http\Controllers\CreditNoteController::class, 'debitCreate'])->name('debit-note-new');
    Route::post('/save-debit-note',  [\App\Http\Controllers\CreditNoteController::class, 'debitStore'])->name('save-debit-note');

    // ── Delivery Challans ─────────────────────────────────────────────────────
    Route::get('/delivery-challans-list', [\App\Http\Controllers\DeliveryChallanController::class, 'index'])->name('delivery-challans-list');

    // ── Handy Aliases & Legacy Slugs (prevents 404s) ─────────────────────────
    Route::redirect('/quotation', '/estimates-list');
    Route::redirect('/quotations', '/estimates-list');
    Route::redirect('/payment-in', '/payments-in-list');
    Route::redirect('/payment-out', '/payment-out-list');
    Route::redirect('/sale-orders', '/sale-orders-list');
    Route::redirect('/purchase-orders', '/purchase-orders-list');
    Route::redirect('/purchase-list', '/purchase-bills-list');
    Route::redirect('/delivery-challans', '/delivery-challans-list');
    Route::redirect('/sale-return', '/credit-notes-list');
    Route::redirect('/purchase-return', '/debit-notes-list');
    Route::redirect('/bank-accounts', '/bank-accounts-list');
    Route::redirect('/cheques', '/cheques-list');
    Route::redirect('/expenses', '/expenses-list');
    Route::redirect('/pos', '/sale-invoice-new');
    Route::redirect('/parties/create', '/party-new');
    Route::redirect('/items/create', '/item-new');
    Route::redirect('/expenses/create', '/expense-new');

    // ── Settings ─────────────────────────────────────────────────────────────
    Route::get('/settings',                  [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings');
    Route::post('/settings/update',          [\App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/theme',           [\App\Http\Controllers\SettingsController::class, 'saveTheme'])->name('settings.theme');
    Route::post('/save-theme-preference',    [\App\Http\Controllers\SettingsController::class, 'saveTheme'])->name('save-theme-preference');
    Route::post('/settings/page-lock',       [\App\Http\Controllers\SettingsController::class, 'savePageLock'])->name('settings.page-lock');
    Route::post('/page-lock-save',           [\App\Http\Controllers\SettingsController::class, 'savePageLock'])->name('page-lock-save');
    Route::delete('/company/delete/{id?}',   [\App\Http\Controllers\SettingsController::class, 'deleteCompany'])->name('company.delete');
    Route::post('/delete-record',            [\App\Http\Controllers\SettingsController::class, 'deleteCompany'])->name('delete-record');
    Route::match(['get', 'post'], '/lookup-gstin',     [\App\Http\Controllers\SettingsController::class, 'lookupGstin'])->name('lookup-gstin');
    Route::match(['get', 'post'], '/lookup_gstin.php', [\App\Http\Controllers\SettingsController::class, 'lookupGstin']);

    // ── WhatsApp Connect ──────────────────────────────────────────────────────
    Route::get('/whatsapp',               [\App\Http\Controllers\WhatsAppController::class, 'index'])->name('whatsapp');
    Route::post('/whatsapp/logout',       [\App\Http\Controllers\WhatsAppController::class, 'logout'])->name('whatsapp.logout');
    Route::match(['get', 'post'], '/whatsapp-logout', [\App\Http\Controllers\WhatsAppController::class, 'logout'])->name('whatsapp.logout-alias');
    Route::post('/queue-whatsapp',        [\App\Http\Controllers\WhatsAppController::class, 'queue'])->name('whatsapp.queue');
    Route::post('/queue_whatsapp.php',    [\App\Http\Controllers\WhatsAppController::class, 'queue']);
    Route::post('/log-whatsapp-send',     [\App\Http\Controllers\WhatsAppController::class, 'logSend'])->name('whatsapp.log-send');
    Route::post('/log_whatsapp_send.php', [\App\Http\Controllers\WhatsAppController::class, 'logSend']);
    Route::match(['get', 'post'], '/wa-templates-api',     [\App\Http\Controllers\WhatsAppController::class, 'templatesApi'])->name('whatsapp.templates-api');
    Route::match(['get', 'post'], '/wa_templates_api.php', [\App\Http\Controllers\WhatsAppController::class, 'templatesApi']);

    // ── Backup & Restore ──────────────────────────────────────────────────────
    Route::get('/backup-restore',            [\App\Http\Controllers\BackupController::class, 'index'])->name('backup-restore');
    Route::get('/backup-export',             [\App\Http\Controllers\BackupController::class, 'export'])->name('backup.export');
    Route::post('/backup-import',            [\App\Http\Controllers\BackupController::class, 'import'])->name('backup.import');
    Route::get('/auto-backup-status',        [\App\Http\Controllers\BackupController::class, 'autoBackupStatus'])->name('auto-backup.status');
    Route::post('/auto-backup-toggle',       [\App\Http\Controllers\BackupController::class, 'autoBackupToggle'])->name('auto-backup.toggle');
    Route::post('/auto-backup-run-now',      [\App\Http\Controllers\BackupController::class, 'autoBackupRunNow'])->name('auto-backup.run-now');
    Route::get('/auto-backup-download/{id?}',[\App\Http\Controllers\BackupController::class, 'autoBackupDownload'])->name('auto-backup.download');
    Route::post('/vyapar-preview',           [\App\Http\Controllers\BackupController::class, 'vyaparPreview'])->name('vyapar.preview');
    Route::post('/vyapar-import',            [\App\Http\Controllers\BackupController::class, 'vyaparImport'])->name('vyapar.import');
    Route::match(['get', 'post'], '/import-items', [\App\Http\Controllers\BackupController::class, 'importItems'])->name('import-items');

    // ── Salesmen Tracking ─────────────────────────────────────────────────────
    Route::get('/salesmen-master',           [\App\Http\Controllers\SalesmanController::class, 'index'])->name('salesmen-master');
    Route::post('/salesmen/store',           [\App\Http\Controllers\SalesmanController::class, 'store'])->name('salesmen.store');
    Route::post('/salesmen/{id}/update',     [\App\Http\Controllers\SalesmanController::class, 'update'])->name('salesmen.update');
    Route::delete('/salesmen/{id}',          [\App\Http\Controllers\SalesmanController::class, 'destroy'])->name('salesmen.delete');
    Route::get('/salesmen-tracking',         [\App\Http\Controllers\SalesmanController::class, 'tracking'])->name('salesmen-tracking');
    Route::get('/salesman-device',           [\App\Http\Controllers\SalesmanController::class, 'device'])->name('salesman-device');
});

// ── Public API & Device Pings ───────────────────────────────────────────────
Route::match(['get', 'post'], '/api-tracking', [\App\Http\Controllers\SalesmanController::class, 'apiTracking'])->name('api-tracking');
Route::match(['get', 'post'], '/api_tracking.php', [\App\Http\Controllers\SalesmanController::class, 'apiTracking']);

// ── Public Keepalive & Healthcheck ──────────────────────────────────────────
Route::get('/keepalive', function () {
    try {
        \Illuminate\Support\Facades\DB::select('SELECT 1');
        return response()->json(['status' => 'ok', 'db' => 'connected', 'time' => date('c')]);
    } catch (\Exception $e) {
        return response()->json(['status' => 'degraded', 'db' => 'unreachable', 'time' => date('c')]);
    }
})->name('keepalive');
Route::get('/keepalive.php', function () {
    try {
        \Illuminate\Support\Facades\DB::select('SELECT 1');
        return response()->json(['status' => 'ok', 'db' => 'connected', 'time' => date('c')]);
    } catch (\Exception $e) {
        return response()->json(['status' => 'degraded', 'db' => 'unreachable', 'time' => date('c')]);
    }
});
Route::get('/cron-whatsapp', [\App\Http\Controllers\WhatsAppController::class, 'cron'])->name('whatsapp.cron');
Route::get('/cron_whatsapp.php', [\App\Http\Controllers\WhatsAppController::class, 'cron']);

// ---- everything not ported yet ----------------------------------------------------------------
require __DIR__ . '/pending.php';

// Old bookmarks: /sales_list.php -> /sales-list
Route::get('/{file}.php', function (string $file) {
    $target = '/' . str_replace('_', '-', $file);
    return redirect($target . (request()->getQueryString() ? '?' . request()->getQueryString() : ''), 301);
})->where('file', '[A-Za-z0-9_]+');
