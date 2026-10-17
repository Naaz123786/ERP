<?php

use App\Http\Controllers\PendingController;
use Illuminate\Support\Facades\Route;

/*
| AUTO-GENERATED route table for pages that exist in the legacy app but have not been ported yet.
| Each one renders a placeholder naming its legacy file, so the sidebar/menus never 404 while the
| conversion is in progress. To port a page: create its controller, register the real route in
| routes/web.php, and delete its line here.
*/

// ---- public pages ----
Route::middleware([])->group(function () {
    Route::match(['get', 'post'], '/coming-soon', PendingController::class)->name('coming-soon')->defaults('legacy', 'coming_soon.php');
    // /contact -> now handled by ContactController in web.php
    Route::match(['get', 'post'], '/hotel-portal', PendingController::class)->name('hotel-portal')->defaults('legacy', 'hotel_portal.php');
    // / -> now in web.php // PendingController::class)->name('index')->defaults('legacy', 'index.php');
    // /invoice-print â†’ now handled by SaleInvoiceController in web.php
    Route::match(['get', 'post'], '/privacy', PendingController::class)->name('privacy')->defaults('legacy', 'privacy.php');
    Route::match(['get', 'post'], '/razorpay-webhook', PendingController::class)->name('razorpay-webhook')->defaults('legacy', 'razorpay_webhook.php');
    Route::match(['get', 'post'], '/splash', PendingController::class)->name('splash')->defaults('legacy', 'splash.php');
    Route::match(['get', 'post'], '/trial-expired', PendingController::class)->name('trial-expired')->defaults('legacy', 'trial_expired.php');
    Route::match(['get', 'post'], '/view-snapshot', PendingController::class)->name('view-snapshot')->defaults('legacy', 'view_snapshot.php');
});

// ---- subscription & payment pages (login required, exempt from the subscription gate) ----
Route::middleware(['auth', 'subscribed'])->group(function () {
    Route::match(['get', 'post'], '/activate-business-free', PendingController::class)->name('activate-business-free')->defaults('legacy', 'activate_business_free.php');
    Route::match(['get', 'post'], '/activate-business-payment', PendingController::class)->name('activate-business-payment')->defaults('legacy', 'activate_business_payment.php');
    Route::match(['get', 'post'], '/create-business-activation-order', PendingController::class)->name('create-business-activation-order')->defaults('legacy', 'create_business_activation_order.php');
    Route::match(['get', 'post'], '/create-razorpay-order', PendingController::class)->name('create-razorpay-order')->defaults('legacy', 'create_razorpay_order.php');
    // /create-subscription-order -> now handled by PricingController in web.php
    Route::match(['get', 'post'], '/create-trial-order', PendingController::class)->name('create-trial-order')->defaults('legacy', 'create_trial_order.php');
    Route::match(['get', 'post'], '/create-upgrade-order', PendingController::class)->name('create-upgrade-order')->defaults('legacy', 'create_upgrade_order.php');
    Route::match(['get', 'post'], '/device-check', PendingController::class)->name('device.check')->defaults('legacy', 'device_check.php');
    Route::match(['get', 'post'], '/device-check-pass', PendingController::class)->name('device.check.pass')->defaults('legacy', 'device_check_pass.php');
    // /plans-pricing -> now handled by PricingController in web.php
    // /refer-and-earn -> now handled by PricingController in web.php
    Route::match(['get', 'post'], '/start-trial', PendingController::class)->name('trial.start')->defaults('legacy', 'start_trial.php');
    Route::match(['get', 'post'], '/upgrade-to-platinum', PendingController::class)->name('upgrade-to-platinum')->defaults('legacy', 'upgrade_to_platinum.php');
    Route::match(['get', 'post'], '/verify-business-activation-payment', PendingController::class)->name('verify-business-activation-payment')->defaults('legacy', 'verify_business_activation_payment.php');
    Route::match(['get', 'post'], '/verify-razorpay-payment', PendingController::class)->name('verify-razorpay-payment')->defaults('legacy', 'verify_razorpay_payment.php');
    // /verify-subscription-payment -> now handled by PricingController in web.php
    Route::match(['get', 'post'], '/verify-upgrade-payment', PendingController::class)->name('verify-upgrade-payment')->defaults('legacy', 'verify_upgrade_payment.php');
});

// ---- application pages ----
Route::middleware(['auth', 'company', 'subscribed'])->group(function () {
    Route::match(['get', 'post'], '/add-category', PendingController::class)->name('add-category')->defaults('legacy', 'add_category.php');
    Route::match(['get', 'post'], '/add-expense-category', PendingController::class)->name('add-expense-category')->defaults('legacy', 'add_expense_category.php');
    Route::match(['get', 'post'], '/add-payment-type', PendingController::class)->name('add-payment-type')->defaults('legacy', 'add_payment_type.php');
    Route::match(['get', 'post'], '/admin-dashboard', PendingController::class)->name('admin-dashboard')->defaults('legacy', 'admin_dashboard.php');
    // /advance-new, /advance-report, /advances-list -> now handled by AdvanceController in web.php
    // /aging-report -> now handled by ReportController in web.php
    Route::match(['get', 'post'], '/ai-anomaly-detector', PendingController::class)->name('ai-anomaly-detector')->defaults('legacy', 'ai_anomaly_detector.php');
    // /ai-demand-forecasting -> now handled by AiBillingController in web.php
    // /ai-smart-pricing -> now handled by AiBillingController in web.php
    // /ai-voice-billing -> now handled by AiBillingController in web.php
    // /api-tracking -> now handled by SalesmanController in web.php
    // / -> now in web.php // PendingController::class)->name('attendance')->defaults('legacy', 'attendance.php');
    // /auto-backup-* and /backup-* -> now handled by BackupController in web.php
    // /bank-accounts-list, /bank-reconciliation -> now handled by BankCashController in web.php
    Route::match(['get', 'post'], '/build-invoice-share-link', PendingController::class)->name('build-invoice-share-link')->defaults('legacy', 'build_invoice_share_link.php');
    Route::match(['get', 'post'], '/bulk-actions', PendingController::class)->name('bulk-actions')->defaults('legacy', 'bulk_actions.php');
    Route::match(['get', 'post'], '/bulk-delete', PendingController::class)->name('bulk-delete')->defaults('legacy', 'bulk_delete.php');
    // /business-health-score -> now handled by DashboardController in web.php
    // /cash-in-hand -> now handled by BankCashController in web.php
    // /ceo-dashboard -> now handled by DashboardController in web.php
    // /cheques-list -> now handled by BankCashController in web.php
    // /credit-note-new, /credit-notes-list -> now handled by CreditNoteController in web.php
    Route::match(['get', 'post'], '/credit-note-print', PendingController::class)->name('credit-note-print')->defaults('legacy', 'credit_note_print.php');
    // / -> now in web.php // PendingController::class)->name('credit-notes-list')->defaults('legacy', 'credit_notes_list.php');
    // /customer-credit-score -> now handled by PartyController in web.php
    // /dashboard â†’ now handled by DashboardController in web.php
    // / -> now in web.php // PendingController::class)->name('day-book')->defaults('legacy', 'day_book.php');
    // /debit-note-new, /debit-notes-list -> now handled by CreditNoteController in web.php
    Route::match(['get', 'post'], '/debit-note-print', PendingController::class)->name('debit-note-print')->defaults('legacy', 'debit_note_print.php');
    // / -> now in web.php // PendingController::class)->name('debit-notes-list')->defaults('legacy', 'debit_notes_list.php');
    // /delete-advance -> now handled by AdvanceController in web.php
    // /delete-record -> now handled by SettingsController in web.php
    // /delivery-challan-new -> now handled by DeliveryChallanController in web.php
    Route::match(['get', 'post'], '/delivery-challan-print', PendingController::class)->name('delivery-challan-print')->defaults('legacy', 'delivery_challan_print.php');
    // / -> now in web.php // PendingController::class)->name('delivery-challans-list')->defaults('legacy', 'delivery_challans_list.php');
    Route::match(['get', 'post'], '/departments-manage', PendingController::class)->name('departments-manage')->defaults('legacy', 'departments_manage.php');
    Route::match(['get', 'post'], '/dismiss-overdue-alert', PendingController::class)->name('dismiss-overdue-alert')->defaults('legacy', 'dismiss_overdue_alert.php');
    Route::match(['get', 'post'], '/download-report-pdf', PendingController::class)->name('download-report-pdf')->defaults('legacy', 'download_report_pdf.php');
    // / -> now in web.php // PendingController::class)->name('employee-new')->defaults('legacy', 'employee_new.php');
    // / -> now in web.php // PendingController::class)->name('employees-list')->defaults('legacy', 'employees_list.php');
    Route::match(['get', 'post'], '/esg-carbon-calculator', PendingController::class)->name('esg-carbon-calculator')->defaults('legacy', 'esg_carbon_calculator.php');
    // / -> now in web.php // PendingController::class)->name('estimate-new')->defaults('legacy', 'estimate_new.php');
    Route::match(['get', 'post'], '/estimate-print', PendingController::class)->name('estimate-print')->defaults('legacy', 'estimate_print.php');
    // / -> now in web.php // PendingController::class)->name('estimates-list')->defaults('legacy', 'estimates_list.php');
    // / -> now in web.php // PendingController::class)->name('expense-new')->defaults('legacy', 'expense_new.php');
    Route::match(['get', 'post'], '/expense-print', PendingController::class)->name('expense-print')->defaults('legacy', 'expense_print.php');
    // / -> now in web.php // PendingController::class)->name('expenses-list')->defaults('legacy', 'expenses_list.php');
    Route::match(['get', 'post'], '/generate-einvoice', PendingController::class)->name('generate-einvoice')->defaults('legacy', 'generate_einvoice.php');
    // /godown-transfer -> now handled by GodownTransferController in web.php
    // / -> now in web.php // PendingController::class)->name('gst-return-summary')->defaults('legacy', 'gst_return_summary.php');
    // /item-profit-report -> now handled by ReportController in web.php
    // / -> now in web.php // PendingController::class)->name('items')->defaults('legacy', 'items.php');
    // /kpi-scorecard -> now handled by ReportController in web.php
    // /loan-accounts-list -> now handled by BankCashController in web.php
    // /lookup-gstin -> now handled by SettingsController in web.php
    // /multi-currency -> now handled by MultiCurrencyController in web.php
    Route::match(['get', 'post'], '/page-lock-check', PendingController::class)->name('page-lock-check')->defaults('legacy', 'page_lock_check.php');
    // /page-lock-save -> now handled by SettingsController in web.php
    // /parties â†’ now handled by PartyController in web.php
    // /party-ledger -> now handled by PartyController in web.php
    // / -> now in web.php // PendingController::class)->name('party-new')->defaults('legacy', 'party_new.php');
    // /payment-out-new -> now handled by PaymentController in web.php
    // / -> now in web.php // PendingController::class)->name('payments-in-list')->defaults('legacy', 'payments_in_list.php');
    Route::match(['get', 'post'], '/predictive-cashflow', PendingController::class)->name('predictive-cashflow')->defaults('legacy', 'predictive_cashflow.php');
    Route::match(['get', 'post'], '/pricing-config', PendingController::class)->name('pricing-config')->defaults('legacy', 'pricing_config.php');
    // /product-costing, /product-list -> now handled by CostingController in web.php
    Route::match(['get', 'post'], '/production-entry', PendingController::class)->name('production-entry')->defaults('legacy', 'production_entry.php');
    // / -> now in web.php // PendingController::class)->name('production-list')->defaults('legacy', 'production_list.php');
    // / -> now in web.php // PendingController::class)->name('production-new')->defaults('legacy', 'production_new.php');
    // /proforma-new -> now handled by ProformaController in web.php
    Route::match(['get', 'post'], '/proforma-print', PendingController::class)->name('proforma-print')->defaults('legacy', 'proforma_print.php');
    // /proformas-list -> now handled by ProformaController in web.php
    // / -> now in web.php // PendingController::class)->name('purchase-bills-list')->defaults('legacy', 'purchase_bills_list.php');
    // / -> now in web.php // PendingController::class)->name('purchase-new')->defaults('legacy', 'purchase_new.php');
    // / -> now in web.php // PendingController::class)->name('purchase-order-new')->defaults('legacy', 'purchase_order_new.php');
    Route::match(['get', 'post'], '/purchase-order-print', PendingController::class)->name('purchase-order-print')->defaults('legacy', 'purchase_order_print.php');
    // / -> now in web.php // PendingController::class)->name('purchase-orders-list')->defaults('legacy', 'purchase_orders_list.php');
    Route::match(['get', 'post'], '/purchase-print', PendingController::class)->name('purchase-print')->defaults('legacy', 'purchase_print.php');
    Route::match(['get', 'post'], '/quick-add-menu', PendingController::class)->name('quick-add-menu')->defaults('legacy', 'quick_add_menu.php');
    Route::match(['get', 'post'], '/raw-material-stock', PendingController::class)->name('raw-material-stock')->defaults('legacy', 'raw_material_stock.php');
    Route::match(['get', 'post'], '/raw-material-stock-new', PendingController::class)->name('raw-material-stock-new')->defaults('legacy', 'raw_material_stock_new.php');
    // /recurring-billing -> now handled by RecurringBillingController in web.php
    // / -> now in web.php // PendingController::class)->name('reports')->defaults('legacy', 'reports.php');
    // / -> now in web.php // PendingController::class)->name('salary-list')->defaults('legacy', 'salary_list.php');
    // /sale-invoice-new â†’ now handled by SaleInvoiceController in web.php
    // / -> now in web.php // PendingController::class)->name('sale-order-new')->defaults('legacy', 'sale_order_new.php');
    Route::match(['get', 'post'], '/sale-order-print', PendingController::class)->name('sale-order-print')->defaults('legacy', 'sale_order_print.php');
    // / -> now in web.php // PendingController::class)->name('sale-orders-list')->defaults('legacy', 'sale_orders_list.php');
    // /sales-list â†’ now handled by SaleInvoiceController in web.php
    // /salesman-device, /salesmen-master, /salesmen-tracking -> now handled by SalesmanController in web.php
    // /save-advance -> now handled by AdvanceController in web.php
    // / -> now in web.php // PendingController::class)->name('save-attendance')->defaults('legacy', 'save_attendance.php');
    // /save-cash-adjustment, /save-cheque -> now handled by BankCashController in web.php
    // /save-credit-note, /save-debit-note -> now handled by CreditNoteController in web.php
    // /save-delivery-challan -> now handled by DeliveryChallanController in web.php
    // /save-department -> now handled by CostingController in web.php
    // / -> now in web.php // PendingController::class)->name('save-employee')->defaults('legacy', 'save_employee.php');
    Route::match(['get', 'post'], '/save-estimate', PendingController::class)->name('save-estimate')->defaults('legacy', 'save_estimate.php');
    // / -> now in web.php // PendingController::class)->name('save-expense')->defaults('legacy', 'save_expense.php');
    Route::match(['get', 'post'], '/save-invoice-snapshot', PendingController::class)->name('save-invoice-snapshot')->defaults('legacy', 'save_invoice_snapshot.php');
    // /save-loan-account -> now handled by BankCashController in web.php
    // /save-payment-in -> now handled by PaymentController in web.php
    // / -> now in web.php // PendingController::class)->name('save-production')->defaults('legacy', 'save_production.php');
    // /save-proforma -> now handled by ProformaController in web.php
    // / -> now in web.php // PendingController::class)->name('save-purchase')->defaults('legacy', 'save_purchase.php');
    Route::match(['get', 'post'], '/save-purchase-order', PendingController::class)->name('save-purchase-order')->defaults('legacy', 'save_purchase_order.php');
    Route::match(['get', 'post'], '/save-report-pdf', PendingController::class)->name('save-report-pdf')->defaults('legacy', 'save_report_pdf.php');
    // / -> now in web.php // PendingController::class)->name('save-salary-payment')->defaults('legacy', 'save_salary_payment.php');
    Route::match(['get', 'post'], '/save-sale-order', PendingController::class)->name('save-sale-order')->defaults('legacy', 'save_sale_order.php');
    // /save-theme-preference -> now handled by SettingsController in web.php
    Route::match(['get', 'post'], '/scanner', PendingController::class)->name('scanner')->defaults('legacy', 'scanner.php');
    Route::match(['get', 'post'], '/search-hsn', PendingController::class)->name('search-hsn')->defaults('legacy', 'search_hsn.php');
    Route::match(['get', 'post'], '/send-campaign', PendingController::class)->name('send-campaign')->defaults('legacy', 'send_campaign.php');
    // / -> now in web.php // PendingController::class)->name('settings')->defaults('legacy', 'settings.php');
    // /settle-advance -> now handled by AdvanceController in web.php
    // /stock-ledger -> now handled by ReportController in web.php
    // /tally-voucher-entry -> now handled by TallyController in web.php
    // / -> now in web.php // PendingController::class)->name('transactions-all')->defaults('legacy', 'transactions_all.php');
    // /trial-balance-pl -> now handled by ReportController in web.php
    // /update-cheque-status -> now handled by BankCashController in web.php
    Route::match(['get', 'post'], '/update-department', PendingController::class)->name('update-department')->defaults('legacy', 'update_department.php');
    // /vyapar-import -> now handled by BackupController in web.php
    Route::match(['get', 'post'], '/whatsapp-redirect', PendingController::class)->name('whatsapp-redirect')->defaults('legacy', 'whatsapp_redirect.php');
    Route::match(['get', 'post'], '/whatsapp-self-service', PendingController::class)->name('whatsapp-self-service')->defaults('legacy', 'whatsapp_self_service.php');
    // /payment-in-new -> now handled by PaymentController in web.php
    // /ajax-create-mfg-dept -> now handled by CostingController in web.php
});

