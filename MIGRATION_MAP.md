# Legacy → Laravel page map

Generated from the uploaded project: **230 PHP files** — ported: 27, pending: 175, artisan commands: 9, Blade partials/services: 14, intentionally dropped: 5.

URLs keep the old file name in kebab-case (`sales_list.php` → `/sales-list`), so links, bookmarks and the JavaScript inside the old pages keep working. Old `*.php` URLs 301-redirect to the new ones.

## Sales

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `build_invoice_share_link.php` | `/build-invoice-share-link` | ⏳ pending | PendingController placeholder |
| `credit_note_new.php` | `/credit-note-new` | ✅ ported | CreditNoteController@creditCreate + views/notes/credit-form.blade.php |
| `credit_note_print.php` | `/credit-note-print` | ⏳ pending | PendingController placeholder |
| `credit_notes_list.php` | `/credit-notes-list` | ✅ ported | CreditNoteController@creditList + views/notes/credit-list.blade.php |
| `delivery_challan_new.php` | `/delivery-challan-new` | ⏳ pending | PendingController placeholder |
| `delivery_challan_print.php` | `/delivery-challan-print` | ⏳ pending | PendingController placeholder |
| `delivery_challans_list.php` | `/delivery-challans-list` | ⏳ pending | PendingController placeholder |
| `estimate_new.php` | `/estimate-new` | ⏳ pending | PendingController placeholder |
| `estimate_print.php` | `/estimate-print` | ⏳ pending | PendingController placeholder |
| `estimates_list.php` | `/estimates-list` | ⏳ pending | PendingController placeholder |
| `generate_einvoice.php` | `/generate-einvoice` | ⏳ pending | PendingController placeholder |
| `invoice_print.php` | `/invoice-print` | ⏳ pending | PendingController placeholder |
| `payments_in_list.php` | `/payments-in-list` | ✅ ported | PaymentController@inIndex + views/payments/in-list.blade.php |
| `proforma_new.php` | `/proforma-new` | ✅ ported | ProformaController@create + views/proforma/form.blade.php |
| `proforma_print.php` | `/proforma-print` | ⏳ pending | PendingController placeholder |
| `proformas_list.php` | `/proformas-list` | ✅ ported | ProformaController@index + views/proforma/list.blade.php |
| `recurring_billing.php` | `/recurring-billing` | ✅ ported | RecurringBillingController@index + views/billing/recurring.blade.php |
| `sale_invoice_new.php` | `/sale-invoice-new` | ✅ ported | SaleInvoiceController@create + views/sales/new.blade.php |
| `sale_order_new.php` | `/sale-order-new` | ⏳ pending | PendingController placeholder |
| `sale_order_print.php` | `/sale-order-print` | ⏳ pending | PendingController placeholder |
| `sale_orders_list.php` | `/sale-orders-list` | ⏳ pending | PendingController placeholder |
| `sales_list.php` | `/sales-list` | ✅ ported | SaleInvoiceController@index + views/sales/list.blade.php |
| `save_credit_note.php` | `/save-credit-note` | ✅ ported | CreditNoteController@creditStore |
| `save_delivery_challan.php` | `/save-delivery-challan` | ✅ ported | DeliveryChallanController@store |
| `save_estimate.php` | `/save-estimate` | ⏳ pending | PendingController placeholder |
| `save_invoice_snapshot.php` | `/save-invoice-snapshot` | ⏳ pending | PendingController placeholder |
| `save_payment_in.php` | `/save-payment-in` | ✅ ported | PaymentController@inStore |
| `save_proforma.php` | `/save-proforma` | ✅ ported | ProformaController@store |
| `save_sale_invoice.php` | `/save-sale-invoice` | ✅ ported | SaleInvoiceController@store + Services\SaleInvoiceService |
| `save_sale_order.php` | `/save-sale-order` | ⏳ pending | PendingController placeholder |
| `payment_in_new.php` | `/payment-in-new` | ✅ ported | PaymentController@inCreate + views/payments/in-form.blade.php |

## Purchases

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `debit_note_new.php` | `/debit-note-new` | ✅ ported | CreditNoteController@debitCreate + views/notes/debit-form.blade.php |
| `debit_note_print.php` | `/debit-note-print` | ⏳ pending | PendingController placeholder |
| `debit_notes_list.php` | `/debit-notes-list` | ✅ ported | CreditNoteController@debitList + views/notes/debit-list.blade.php |
| `delivery_challan_new.php` | `/delivery-challan-new` | ✅ ported | DeliveryChallanController@create + views/challans/form.blade.php |
| `delivery_challans_list.php` | `/delivery-challans-list` | ✅ ported | DeliveryChallanController@index + views/challans/list.blade.php |
| `payment_out_list.php` | `/payment-out-list` | ✅ ported | PaymentController@outIndex + views/payments/out-list.blade.php |
| `payment_out_new.php` | `/payment-out-new` | ✅ ported | PaymentController@outCreate + views/payments/out-form.blade.php |
| `save_payment_out.php` | `/save-payment-out` | ✅ ported | PaymentController@outStore |
| `purchase_bills_list.php` | `/purchase-bills-list` | ⏳ pending | PendingController placeholder |
| `purchase_new.php` | `/purchase-new` | ⏳ pending | PendingController placeholder |
| `purchase_order_new.php` | `/purchase-order-new` | ⏳ pending | PendingController placeholder |
| `purchase_order_print.php` | `/purchase-order-print` | ⏳ pending | PendingController placeholder |
| `purchase_orders_list.php` | `/purchase-orders-list` | ⏳ pending | PendingController placeholder |
| `purchase_print.php` | `/purchase-print` | ⏳ pending | PendingController placeholder |
| `save_debit_note.php` | `/save-debit-note` | ✅ ported | CreditNoteController@debitStore |
| `save_purchase.php` | `/save-purchase` | ⏳ pending | PendingController placeholder |
| `save_purchase_order.php` | `/save-purchase-order` | ⏳ pending | PendingController placeholder |

## Parties

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `add_party.php` | `/add-party` | ✅ ported | PartyController@store |
| `customer_credit_score.php` | `/customer-credit-score` | ✅ ported | PartyController@creditScore + views/parties/credit-score.blade.php |
| `lookup_gstin.php` | `/lookup-gstin` | ✅ ported | SettingsController@lookupGstin |
| `parties.php` | `/parties` | ✅ ported | PartyController@index |
| `party_ledger.php` | `/party-ledger` | ✅ ported | PartyController@partyLedger + views/parties/ledger.blade.php |
| `party_new.php` | `/party-new` | ✅ ported | PartyController@create |

## Items & Stock

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `add_category.php` | `/add-category` | ⏳ pending | PendingController placeholder |
| `godown_transfer.php` | `/godown-transfer` | ⏳ pending | PendingController placeholder |
| `import_items.php` | `/import-items` | ✅ ported | BackupController@importItems + views/items/import.blade.php |
| `item_profit_report.php` | `/item-profit-report` | ✅ ported | ReportController@itemProfitReport + views/reports/item-profit.blade.php |
| `items.php` | `/items` | ⏳ pending | PendingController placeholder |
| `product_list.php` | `/product-list` | ✅ ported | CostingController@index + views/costing/products.blade.php |
| `raw_material_stock.php` | `/raw-material-stock` | ⏳ pending | PendingController placeholder |
| `raw_material_stock_new.php` | `/raw-material-stock-new` | ⏳ pending | PendingController placeholder |
| `scanner.php` | `/scanner` | ⏳ pending | PendingController placeholder |
| `search_hsn.php` | `/search-hsn` | ⏳ pending | PendingController placeholder |
| `stock_ledger.php` | `/stock-ledger` | ⏳ pending | PendingController placeholder |

## Production & Costing

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `departments_manage.php` | `/departments-manage` | ⏳ pending | PendingController placeholder |
| `product_costing.php` | `/product-costing` | ✅ ported | CostingController@costing + views/costing/calculator.blade.php |
| `production_entry.php` | `/production-entry` | ⏳ pending | PendingController placeholder |
| `production_list.php` | `/production-list` | ✅ ported | ProductionController@index + views/production/list.blade.php |
| `production_new.php` | `/production-new` | ✅ ported | ProductionController@create + views/production/form.blade.php |
| `save_department.php` | `/save-department` | ⏳ pending | PendingController placeholder |
| `save_production.php` | `/save-production` | ✅ ported | ProductionController@store |
| `update_department.php` | `/update-department` | ⏳ pending | PendingController placeholder |
| `ajax_create_mfg_dept.php` | `/ajax-create-mfg-dept` | ⏳ pending | PendingController placeholder — Linked from the sidebar, but this file was NOT in the uploaded folder — check whether it exists on your live server |

## Expenses

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `add_expense_category.php` | `/add-expense-category` | ⏳ pending | PendingController placeholder |
| `expense_new.php` | `/expense-new` | ⏳ pending | PendingController placeholder |
| `expense_print.php` | `/expense-print` | ⏳ pending | PendingController placeholder |
| `expenses_list.php` | `/expenses-list` | ⏳ pending | PendingController placeholder |
| `save_expense.php` | `/save-expense` | ⏳ pending | PendingController placeholder |

## Payroll & HR

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `advance_new.php` | `/advance-new` | ✅ ported | AdvanceController@create + views/advances/form.blade.php |
| `advance_report.php` | `/advance-report` | ✅ ported | AdvanceController@report + views/advances/report.blade.php |
| `advances_list.php` | `/advances-list` | ✅ ported | AdvanceController@index + views/advances/list.blade.php |
| `attendance.php` | `/attendance` | ✅ ported | AttendanceController@index + views/attendance/index.blade.php |
| `delete_advance.php` | `/delete-advance` | ✅ ported | AdvanceController@destroy |
| `employee_new.php` | `/employee-new` | ✅ ported | EmployeeController@create + views/employees/form.blade.php |
| `employees_list.php` | `/employees-list` | ✅ ported | EmployeeController@index + views/employees/list.blade.php |
| `salary_list.php` | `/salary-list` | ✅ ported | SalaryController@index + views/payroll/salary-list.blade.php |
| `save_advance.php` | `/save-advance` | ✅ ported | AdvanceController@store |
| `save_attendance.php` | `/save-attendance` | ✅ ported | AttendanceController@store |
| `save_employee.php` | `/save-employee` | ✅ ported | EmployeeController@store |
| `save_salary_payment.php` | `/save-salary-payment` | ⏳ pending | PendingController placeholder |
| `settle_advance.php` | `/settle-advance` | ✅ ported | AdvanceController@settle |

## Cash & Bank

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `add_payment_type.php` | `/add-payment-type` | ⏳ pending | PendingController placeholder |
| `bank_accounts_list.php` | `/bank-accounts-list` | ✅ ported | BankCashController@bankAccounts + views/cash_bank/bank-accounts.blade.php |
| `bank_reconciliation.php` | `/bank-reconciliation` | ✅ ported | BankCashController@reconciliation + views/cash_bank/reconciliation.blade.php |
| `cash_bank.php` | `/cash-bank` | ✅ ported | PaymentController@cashBank + views/payments/cash-bank.blade.php |
| `cash_in_hand.php` | `/cash-in-hand` | ✅ ported | BankCashController@cashInHand + views/cash_bank/cash-in-hand.blade.php |
| `cheques_list.php` | `/cheques-list` | ✅ ported | BankCashController@cheques + views/cash_bank/cheques.blade.php |
| `loan_accounts_list.php` | `/loan-accounts-list` | ✅ ported | BankCashController@loanAccounts + views/cash_bank/loan-accounts.blade.php |
| `save_cash_adjustment.php` | `/save-cash-adjustment` | ✅ ported | BankCashController@saveCashAdjustment |
| `save_cheque.php` | `/save-cheque` | ✅ ported | BankCashController@saveCheque |
| `save_loan_account.php` | `/save-loan-account` | ✅ ported | BankCashController@saveLoanAccount |
| `tally_voucher_entry.php` | `/tally-voucher-entry` | ✅ ported | TallyController@index + views/tally/voucher-entry.blade.php |
| `update_cheque_status.php` | `/update-cheque-status` | ✅ ported | BankCashController@updateChequeStatus |

## Reports

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `aging_report.php` | `/aging-report` | ✅ ported | ReportController@agingReport + views/reports/aging.blade.php |
| `day_book.php` | `/day-book` | ✅ ported | ReportController@dayBook + views/reports/day-book.blade.php |
| `download_report_pdf.php` | `/download-report-pdf` | ⏳ pending | PendingController placeholder |
| `gst_return_summary.php` | `/gst-return-summary` | ✅ ported | ReportController@gstReturn + views/reports/gst-return.blade.php |
| `kpi_scorecard.php` | `/kpi-scorecard` | ✅ ported | ReportController@kpiScorecard + views/reports/kpi-scorecard.blade.php |
| `reports.php` | `/reports` | ✅ ported | ReportController@index + views/reports/index.blade.php |
| `save_report_pdf.php` | `/save-report-pdf` | ⏳ pending | PendingController placeholder |
| `stock_ledger.php` | `/stock-ledger` | ✅ ported | ReportController@stockLedger + views/reports/stock-ledger.blade.php |
| `transactions_all.php` | `/transactions-all` | ✅ ported | ReportController@allTransactions + views/reports/all-transactions.blade.php |
| `trial_balance_pl.php` | `/trial-balance-pl` | ✅ ported | ReportController@trialBalance + views/reports/trial-balance.blade.php |

## Dashboards & AI

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `admin_dashboard.php` | `/admin-dashboard` | ⏳ pending | PendingController placeholder |
| `ai_anomaly_detector.php` | `/ai-anomaly-detector` | ⏳ pending | PendingController placeholder |
| `ai_demand_forecasting.php` | `/ai-demand-forecasting` | ✅ ported | AiBillingController@demandForecasting + views/ai/demand-forecasting.blade.php |
| `ai_smart_pricing.php` | `/ai-smart-pricing` | ✅ ported | AiBillingController@smartPricing + views/ai/smart-pricing.blade.php |
| `ai_voice_billing.php` | `/ai-voice-billing` | ✅ ported | AiBillingController@voiceBilling + views/ai/voice-billing.blade.php |
| `business_health_score.php` | `/business-health-score` | ✅ ported | DashboardController@businessHealthScore + views/dashboard/business-health.blade.php |
| `ceo_dashboard.php` | `/ceo-dashboard` | ✅ ported | DashboardController@ceoDashboard + views/dashboard/ceo-dashboard.blade.php |
| `dashboard.php` | `/dashboard` | ⏳ pending | PendingController placeholder |
| `esg_carbon_calculator.php` | `/esg-carbon-calculator` | ⏳ pending | PendingController placeholder |
| `godown_transfer.php` | `/godown-transfer` | ✅ ported | GodownTransferController@index + views/inventory/godown-transfer.blade.php |
| `multi_currency.php` | `/multi-currency` | ✅ ported | MultiCurrencyController@index + views/settings/multi-currency.blade.php |
| `predictive_cashflow.php` | `/predictive-cashflow` | ⏳ pending | PendingController placeholder |

## Salesmen tracking

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `api_tracking.php` | `/api-tracking` | ✅ ported | SalesmanController@apiTracking |
| `salesman_device.php` | `/salesman-device` | ✅ ported | SalesmanController@device + views/salesmen/device.blade.php |
| `salesmen_master.php` | `/salesmen-master` | ✅ ported | SalesmanController@index + views/salesmen/master.blade.php |
| `salesmen_tracking.php` | `/salesmen-tracking` | ✅ ported | SalesmanController@tracking + views/salesmen/tracking.blade.php |

## Backup & data

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `auto_backup_download.php` | `/auto-backup-download` | ⏳ pending | PendingController placeholder |
| `auto_backup_run_now.php` | `/auto-backup-run-now` | ⏳ pending | PendingController placeholder |
| `auto_backup_status.php` | `/auto-backup-status` | ⏳ pending | PendingController placeholder |
| `auto_backup_toggle.php` | `/auto-backup-toggle` | ⏳ pending | PendingController placeholder |
| `backup_export.php` | `/backup-export` | ⏳ pending | PendingController placeholder |
| `backup_import.php` | `/backup-import` | ⏳ pending | PendingController placeholder |
| `backup_restore.php` | `/backup-restore` | ⏳ pending | PendingController placeholder |
| `bulk_actions.php` | `/bulk-actions` | ⏳ pending | PendingController placeholder |
| `bulk_delete.php` | `/bulk-delete` | ⏳ pending | PendingController placeholder |
| `delete_record.php` | `/delete-record` | ⏳ pending | PendingController placeholder |
| `vyapar_import.php` | `/vyapar-import` | ⏳ pending | PendingController placeholder |
| `vyapar_preview.php` | `/vyapar-preview` | ⏳ pending | PendingController placeholder |

## WhatsApp & messaging

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `log_whatsapp_send.php` | `/log-whatsapp-send` | ⏳ pending | PendingController placeholder |
| `queue_whatsapp.php` | `/queue-whatsapp` | ⏳ pending | PendingController placeholder |
| `send_campaign.php` | `/send-campaign` | ⏳ pending | PendingController placeholder |
| `wa_templates_api.php` | `/wa-templates-api` | ⏳ pending | PendingController placeholder |
| `whatsapp_redirect.php` | `/whatsapp-redirect` | ⏳ pending | PendingController placeholder |
| `whatsapp_self_service.php` | `/whatsapp-self-service` | ⏳ pending | PendingController placeholder |
| `whatsapp.php` | `/whatsapp` | ⏳ pending | PendingController placeholder — Linked from the sidebar, but this file was NOT in the uploaded folder — check whether it exists on your live server |

## Subscription & payments

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `activate_business_free.php` | `/activate-business-free` | ⏳ pending | PendingController placeholder |
| `activate_business_payment.php` | `/activate-business-payment` | ⏳ pending | PendingController placeholder |
| `create_business_activation_order.php` | `/create-business-activation-order` | ⏳ pending | PendingController placeholder |
| `create_razorpay_order.php` | `/create-razorpay-order` | ⏳ pending | PendingController placeholder |
| `create_subscription_order.php` | `/create-subscription-order` | ✅ ported | PricingController@createOrder |
| `create_trial_order.php` | `/create-trial-order` | ⏳ pending | PendingController placeholder |
| `create_upgrade_order.php` | `/create-upgrade-order` | ⏳ pending | PendingController placeholder |
| `device_check.php` | `/device-check` | ⏳ pending | PendingController placeholder |
| `device_check_pass.php` | `/device-check-pass` | ⏳ pending | PendingController placeholder |
| `plans_pricing.php` | `/plans-pricing` | ✅ ported | PricingController@index + views/subscription/plans.blade.php |
| `pricing_config.php` | `/pricing-config` | ✅ ported | config/pricing.php |
| `razorpay_config.php` | `/razorpay-config` | ✅ ported | config/erp.php + .env |
| `razorpay_webhook.php` | `/razorpay-webhook` | ⏳ pending | PendingController placeholder |
| `refer_and_earn.php` | `/refer-and-earn` | ✅ ported | PricingController@referAndEarn + views/subscription/refer-and-earn.blade.php |
| `start_trial.php` | `/start-trial` | ⏳ pending | PendingController placeholder |
| `upgrade_to_platinum.php` | `/upgrade-to-platinum` | ⏳ pending | PendingController placeholder |
| `verify_business_activation_payment.php` | `/verify-business-activation-payment` | ⏳ pending | PendingController placeholder |
| `verify_razorpay_payment.php` | `/verify-razorpay-payment` | ⏳ pending | PendingController placeholder |
| `verify_subscription_payment.php` | `/verify-subscription-payment` | ✅ ported | PricingController@verifyPayment + Services\SubscriptionService |
| `verify_upgrade_payment.php` | `/verify-upgrade-payment` | ⏳ pending | PendingController placeholder |

## Settings & security

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `dismiss_overdue_alert.php` | `/dismiss-overdue-alert` | ⏳ pending | PendingController placeholder |
| `page_lock_check.php` | `/page-lock-check` | ⏳ pending | PendingController placeholder |
| `page_lock_protect.php` | `/page-lock-protect` | ✅ ported | Middleware\EnforcePageLock |
| `page_lock_save.php` | `/page-lock-save` | ✅ ported | SettingsController@savePageLock |
| `process_register.php` | `/process-register` | ✅ ported | Auth\RegisterController@store |
| `save_theme_preference.php` | `/save-theme-preference` | ✅ ported | SettingsController@saveTheme |
## Backup & Restore

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `backup_restore.php` | `/backup-restore` | ✅ ported | BackupController@index + views/backup/index.blade.php |
| `backup_export.php` | `/backup-export` | ✅ ported | BackupController@export |
| `backup_import.php` | `/backup-import` | ✅ ported | BackupController@import |
| `auto_backup_status.php` | `/auto-backup-status` | ✅ ported | BackupController@autoBackupStatus |
| `auto_backup_toggle.php` | `/auto-backup-toggle` | ✅ ported | BackupController@autoBackupToggle |
| `auto_backup_run_now.php` | `/auto-backup-run-now` | ✅ ported | BackupController@autoBackupRunNow |
| `auto_backup_download.php` | `/auto-backup-download` | ✅ ported | BackupController@autoBackupDownload |
| `vyapar_preview.php` | `/vyapar-preview` | ✅ ported | BackupController@vyaparPreview |
| `vyapar_import.php` | `/vyapar-import` | ✅ ported | BackupController@vyaparImport |

## Shared includes

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `includes/access_check.php` |  | ✅ ported | Middleware\CheckSubscription (was a second, slightly different copy) |
| `includes/action_menu.php` |  | 🧩 component | Blade component / service |
| `includes/announcement_banner.php` |  | 🧩 component | Blade component / service |
| `includes/page_lock_protect.php` |  | ✅ ported | Middleware\EnforcePageLock |
| `includes/payment_types_helper.php` |  | 🧩 component | Blade component / service |
| `includes/pwa_setup.php` |  | 🧩 component | Blade component / service |
| `includes/run_auto_backup.php` |  | 🧩 component | Blade component / service |
| `includes/sidebar.php` |  | ✅ ported | views/partials/sidebar.blade.php + View\Composers\SidebarComposer |
| `includes/trial_check.php` |  | ✅ ported | Middleware\CheckSubscription + Services\SubscriptionService |
| `includes/whatsapp_engine.php` |  | 🧩 component | Blade component / service |

## Other

| Legacy file | New URL | Status | Target / note |
|---|---|---|---|
| `action_menu_fn_.php` |  | 🧩 component | Blade component / service |
| `action_menu_ui.php` |  | 🧩 component | Blade component / service |
| `add_company.php` | `/add-company` | ✅ ported | CompanyController@store |
| `appsidecheck.php` |  | 🗑 dropped | Diagnostic |
| `authenticate.php` | `/authenticate` | ✅ ported | Auth\LoginController@login |
| `change_password.php` | `/change-password` | ✅ ported | Auth\PasswordController@change |
| `check.php` |  | 🗑 dropped | Diagnostic |
| `check_security.php` |  | 🗑 dropped | Diagnostic |
| `check_sqlite.php` |  | 🗑 dropped | Diagnostic |
| `checkcookie.php` |  | 🗑 dropped | Diagnostic |
| `cleanup_never_purchased_users.php` |  | 🛠 artisan | Artisan command |
| `coming_soon.php` | `/coming-soon` | ⏳ pending | PendingController placeholder |
| `contact.php` | `/contact` | ✅ ported | ContactController@index + views/pages/contact.blade.php |
| `cron_auto_backup.php` |  | 🛠 artisan | Artisan command + scheduler |
| `cron_trial_reminders.php` |  | 🛠 artisan | Artisan command + scheduler (v1, superseded by v2) |
| `cron_trial_reminders_v2.php` |  | 🛠 artisan | Artisan command + scheduler |
| `crypto_audit_ledger.php` | `/crypto-audit-ledger` | ✅ ported | Services\CryptoAuditLedger (UI page for verification still pending) |
| `db.php` | `/db` | ✅ ported | Laravel database layer (.env) |
| `db_session_handler.php` | `/db-session-handler` | ✅ ported | Laravel database session driver |
| `enter_shortcut.php` |  | 🧩 component | Blade component / service |
| `esc_shortcut.php` |  | 🧩 component | Blade component / service |
| `forgot_password.php` | `/forgot-password` | ✅ ported | Auth\PasswordController@forgot |
| `hotel_portal.php` | `/hotel-portal` | ⏳ pending | PendingController placeholder |
| `includes_trial_check.php` | `/includes-trial-check` | ✅ ported | Middleware\CheckSubscription (was a third copy) |
| `index.php` | `/index` | ⏳ pending | PendingController placeholder |
| `login.php` | `/login` | ✅ ported | Auth\LoginController@show |
| `logout.php` | `/logout` | ✅ ported | Auth\LoginController@logout |
| `overdue_payment_alert_compute.php` |  | 🧩 component | Blade component / service |
| `overdue_payment_alert_render.php` |  | 🧩 component | Blade component / service |
| `platinum_feature_gate.php` |  | 🧩 component | Blade component / service |
| `privacy.php` | `/privacy` | ⏳ pending | PendingController placeholder |
| `quick_add_menu.php` | `/quick-add-menu` | ⏳ pending | PendingController placeholder |
| `register.php` | `/register` | ✅ ported | Auth\RegisterController@show |
| `repair_stuck_trial.php` |  | 🛠 artisan | Artisan command |
| `select_business_type.php` | `/select-business-type` | ✅ ported | Auth\RegisterController@selectBusiness (picker only; logged-in paid/free activation flow still pending) |
| `select_company.php` | `/select-company` | ✅ ported | CompanyController@select/choose |
| `select_portal.php` | `/select-portal` | ✅ ported | PortalController@select |
| `setup_live_plans.php` |  | 🛠 artisan | Artisan command (one-time) |
| `setup_page_locks.php` |  | 🛠 artisan | Covered by the page_locks migration |
| `setup_razorpay_plans.php` |  | 🛠 artisan | Artisan command (one-time) |
| `setup_razorpay_webhook.php` |  | 🛠 artisan | Artisan command (one-time) |
| `splash.php` | `/splash` | ⏳ pending | PendingController placeholder |
| `trial_expired.php` | `/trial-expired` | ⏳ pending | PendingController placeholder |
| `update_password.php` | `/update-password` | ✅ ported | Auth\PasswordController@reset |
| `update_password_by_login.php` | `/update-password-by-login` | ✅ ported | Auth\PasswordController@updateByLogin |
| `verify_action_menu.php` |  | 🧩 component | Blade component / service |
| `verify_answer.php` | `/verify-answer` | ✅ ported | Auth\PasswordController@verifyAnswer |
| `verify_current_password.php` | `/verify-current-password` | ✅ ported | Auth\PasswordController@verifyCurrent |
| `view_snapshot.php` | `/view-snapshot` | ⏳ pending | PendingController placeholder |
