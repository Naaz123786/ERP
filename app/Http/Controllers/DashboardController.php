<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Expense;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Party;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\PaymentIn;
use App\Models\PaymentOut;
use App\Models\PaymentType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $companyId = session('company_id');

        // ── Company details ──────────────────────────────────────────────────
        $company = Company::find($companyId);
        $companyName = $company->company_name ?? 'Company';
        $businessType = $company->business_type ?? '';
        $companyLogo = $company->logo_path ?? null;
        if ($companyLogo && !file_exists(public_path($companyLogo)) && !file_exists(base_path($companyLogo))) {
            $companyLogo = null;
        }
        $needsCompanyDetails = in_array($companyName, ['My Shop', 'My Garage', 'My Hotel'], true);

        // ── Party balances (receivable / payable) ────────────────────────────
        $parties = Party::where('company_id', $companyId)->get();

        $totalReceivable      = 0;
        $totalPayable         = 0;
        $receivablePartyCount = 0;
        $payablePartyCount    = 0;
        $allDebtors           = [];
        $allCreditors         = [];

        foreach ($parties as $p) {
            $saleDue = (float) Sale::where('party_id', $p->id)->where('company_id', $companyId)->sum(DB::raw('total_amount - paid_amount'));
            $payIn   = (float) PaymentIn::where('party_id', $p->id)->where('company_id', $companyId)->sum('total_received');
            $crNote  = (float) CreditNote::where('party_id', $p->id)->where('company_id', $companyId)->sum('total_amount');
            $receivable = $saleDue - $payIn - $crNote;

            $purchDue = (float) Purchase::where('party_id', $p->id)->where('company_id', $companyId)->sum(DB::raw('total_amount - paid_amount'));
            $payOut   = (float) PaymentOut::where('party_id', $p->id)->where('company_id', $companyId)->sum('total_amount');
            $drNote   = (float) DebitNote::where('party_id', $p->id)->where('company_id', $companyId)->sum('total_amount');
            $payable  = $purchDue - $payOut - $drNote;

            $net = (float)($p->opening_balance ?? 0) + $receivable - $payable;

            if ($net > 0.005) {
                $totalReceivable += $net;
                $receivablePartyCount++;
                $allDebtors[] = ['party_name' => $p->party_name, 'due' => $net];
            } elseif ($net < -0.005) {
                $totalPayable += abs($net);
                $payablePartyCount++;
                $allCreditors[] = ['party_name' => $p->party_name, 'due' => abs($net)];
            }
        }

        usort($allDebtors, fn($a, $b) => $b['due'] <=> $a['due']);
        usort($allCreditors, fn($a, $b) => $b['due'] <=> $a['due']);
        $topDebtors   = array_slice($allDebtors, 0, 4);
        $topCreditors = array_slice($allCreditors, 0, 4);
        $maxDebt      = empty($topDebtors) ? 0 : (float)$topDebtors[0]['due'];
        $maxCred      = empty($topCreditors) ? 0 : (float)$topCreditors[0]['due'];

        // ── Sales KPIs ───────────────────────────────────────────────────────
        $totalSaleThisMonth = (float) Sale::where('company_id', $companyId)
            ->whereMonth('invoice_date', now()->month)
            ->whereYear('invoice_date', now()->year)
            ->sum('total_amount');

        $totalSaleLastMonth = (float) Sale::where('company_id', $companyId)
            ->whereMonth('invoice_date', now()->subMonth()->month)
            ->whereYear('invoice_date', now()->subMonth()->year)
            ->sum('total_amount');

        $saleTrendPct = null;
        if ($totalSaleLastMonth > 0) {
            $saleTrendPct = (($totalSaleThisMonth - $totalSaleLastMonth) / $totalSaleLastMonth) * 100;
        } elseif ($totalSaleThisMonth > 0) {
            $saleTrendPct = 100;
        }

        // ── Daily chart data (current month) ─────────────────────────────────
        $salesThisMonth = Sale::where('company_id', $companyId)
            ->whereMonth('invoice_date', now()->month)
            ->whereYear('invoice_date', now()->year)
            ->get(['invoice_date', 'total_amount']);

        $chartRaw = [];
        foreach ($salesThisMonth as $s) {
            $day = (int)\Carbon\Carbon::parse($s->invoice_date)->format('j');
            $chartRaw[$day] = ($chartRaw[$day] ?? 0) + (float)$s->total_amount;
        }

        $daysInMonth  = (int) now()->format('t');
        $chartData    = [];
        $chartLabels  = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $chartData[]   = isset($chartRaw[$d]) ? (float)$chartRaw[$d] : 0;
            $chartLabels[] = (string)$d;
        }

        // ── Purchases & Expenses ─────────────────────────────────────────────
        $totalPurchaseThisMonth = (float) Purchase::where('company_id', $companyId)
            ->whereMonth('bill_date', now()->month)
            ->whereYear('bill_date', now()->year)
            ->sum('total_amount');

        $totalExpenses = (float) Expense::where('company_id', $companyId)
            ->whereMonth('expense_date', now()->month)
            ->whereYear('expense_date', now()->year)
            ->sum('total_amount');

        $expenseCount = Expense::where('company_id', $companyId)
            ->whereMonth('expense_date', now()->month)
            ->whereYear('expense_date', now()->year)
            ->count();

        // ── Cash & Bank Balance ──────────────────────────────────────────────
        $paymentTypes = PaymentType::where('company_id', $companyId)->get();
        $accountBalances = ['cash' => 0.0];
        foreach ($paymentTypes as $b) {
            $accountBalances[strtolower($b->type_name)] = (float)$b->opening_balance;
        }

        $salesPaid = Sale::where('company_id', $companyId)->whereNotNull('payment_type')->select('payment_type', DB::raw('SUM(paid_amount) as total'))->groupBy('payment_type')->get();
        foreach ($salesPaid as $sp) {
            $k = strtolower($sp->payment_type);
            $accountBalances[$k] = ($accountBalances[$k] ?? 0) + (float)$sp->total;
        }

        $payInSplits = DB::table('payment_in_splits as pis')
            ->join('payments_in as pi', 'pi.id', '=', 'pis.payment_in_id')
            ->where('pi.company_id', $companyId)
            ->select('pis.payment_type', DB::raw('SUM(pis.amount) as total'))
            ->groupBy('pis.payment_type')
            ->get();
        foreach ($payInSplits as $pis) {
            $k = strtolower($pis->payment_type);
            $accountBalances[$k] = ($accountBalances[$k] ?? 0) + (float)$pis->total;
        }

        $purchPaid = Purchase::where('company_id', $companyId)->whereNotNull('payment_type')->select('payment_type', DB::raw('SUM(paid_amount) as total'))->groupBy('payment_type')->get();
        foreach ($purchPaid as $pp) {
            $k = strtolower($pp->payment_type);
            $accountBalances[$k] = ($accountBalances[$k] ?? 0) - (float)$pp->total;
        }

        $payOuts = PaymentOut::where('company_id', $companyId)->whereNotNull('payment_type')->select('payment_type', DB::raw('SUM(total_amount) as total'))->groupBy('payment_type')->get();
        foreach ($payOuts as $po) {
            $k = strtolower($po->payment_type);
            $accountBalances[$k] = ($accountBalances[$k] ?? 0) - (float)$po->total;
        }

        $exps = Expense::where('company_id', $companyId)->whereNotNull('payment_type')->select('payment_type', DB::raw('SUM(total_amount) as total'))->groupBy('payment_type')->get();
        foreach ($exps as $ex) {
            $k = strtolower($ex->payment_type);
            $accountBalances[$k] = ($accountBalances[$k] ?? 0) - (float)$ex->total;
        }

        $salaryPayments = DB::table('salary_payments')->where('company_id', $companyId)->whereNotNull('payment_type')->select('payment_type', DB::raw('SUM(amount_paid) as total'))->groupBy('payment_type')->get();
        foreach ($salaryPayments as $sal) {
            $k = strtolower($sal->payment_type);
            $accountBalances[$k] = ($accountBalances[$k] ?? 0) - (float)$sal->total;
        }

        $totalCashBank = array_sum($accountBalances);

        // ── Today's Attendance ───────────────────────────────────────────────
        $totalActiveEmployees = Employee::where('company_id', $companyId)
            ->where('status', 'Active')->count();

        $todayCounts = ['Present' => 0, 'Absent' => 0, 'Half Day' => 0, 'Paid Leave' => 0, 'Holiday' => 0];
        $rows = Attendance::where('company_id', $companyId)
            ->whereDate('attendance_date', today())
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->get();
        foreach ($rows as $r) {
            $todayCounts[$r->status] = (int)$r->cnt;
        }
        $todayUnmarked = max(0, $totalActiveEmployees - array_sum($todayCounts));

        // ── Salary Due ───────────────────────────────────────────────────────
        $currentMonth = now()->format('Y-m');
        $activeEmps = Employee::where('company_id', $companyId)->where('status', 'Active')->get();
        $totalSalaryDue = 0;
        if ($activeEmps->isNotEmpty()) {
            $empIds = $activeEmps->pluck('id')->toArray();
            $attRows = Attendance::whereIn('employee_id', $empIds)
                ->where('attendance_date', 'like', $currentMonth . '-%')
                ->select('employee_id', 'status', DB::raw('COUNT(*) as cnt'))
                ->groupBy('employee_id', 'status')
                ->get();

            $attendanceCounts = [];
            foreach ($attRows as $ar) {
                $attendanceCounts[$ar->employee_id][$ar->status] = (int)$ar->cnt;
            }

            $paidMap = DB::table('salary_payments')
                ->whereIn('employee_id', $empIds)
                ->where('salary_month', $currentMonth)
                ->groupBy('employee_id')
                ->select('employee_id', DB::raw('COALESCE(SUM(amount_paid),0) as total'))
                ->pluck('total', 'employee_id')
                ->toArray();

            foreach ($activeEmps as $emp) {
                $c = $attendanceCounts[$emp->id] ?? ['Present' => 0, 'Half Day' => 0, 'Paid Leave' => 0, 'Holiday' => 0];
                $paidDays = ($c['Present'] ?? 0) + (($c['Half Day'] ?? 0) * 0.5) + ($c['Paid Leave'] ?? 0) + ($c['Holiday'] ?? 0);
                if ($emp->salary_type === 'Monthly') {
                    $divideDays = (int)($emp->salary_divide_days ?: 26);
                    if ($divideDays <= 0) $divideDays = 26;
                    $perDayRate = (float)$emp->monthly_salary / $divideDays;
                } else {
                    $perDayRate = (float)($emp->daily_wage ?? 0);
                }
                $payable = $perDayRate * $paidDays;
                $paid = (float)($paidMap[$emp->id] ?? 0);
                $totalSalaryDue += max(0, $payable - $paid);
            }
        }

        // ── Low Stock Items ──────────────────────────────────────────────────
        $items = \App\Models\Item::where('company_id', $companyId)
            ->where('item_type', 'product')
            ->where('min_stock', '>', 0)
            ->get();

        $lowStockItems = [];
        foreach ($items as $it) {
            $purchased  = (float) DB::table('purchase_items')->where('item_id', $it->id)->sum('qty');
            $sold       = (float) DB::table('sale_items')->where('item_id', $it->id)->sum('qty');
            $creditIn   = (float) DB::table('credit_note_items')->where('item_id', $it->id)->sum('qty');
            $debitOut   = (float) DB::table('debit_note_items')->where('item_id', $it->id)->sum('qty');
            $challanOut = (float) DB::table('delivery_challan_items')->where('item_id', $it->id)->sum('qty');

            $curStock = (float)$it->opening_qty + $purchased - $sold + $creditIn - $debitOut - $challanOut;
            if ($curStock <= (float)$it->min_stock) {
                $lowStockItems[] = [
                    'name'    => $it->item_name,
                    'current' => $curStock,
                    'min'     => $it->min_stock,
                    'unit'    => $it->unit
                ];
            }
        }

        // ── Recent Activity ──────────────────────────────────────────────────
        $recentActivity = [];
        $actSpecs = [
            ['table' => 'sales', 'date_col' => 'invoice_date', 'ref_col' => 'invoice_number', 'amt_col' => 'total_amount', 'label' => 'Sale', 'type' => 'sale', 'route' => 'sale-invoice-new'],
            ['table' => 'purchases', 'date_col' => 'bill_date', 'ref_col' => 'bill_number', 'amt_col' => 'total_amount', 'label' => 'Purchase', 'type' => 'purchase', 'route' => 'purchase-new'],
            ['table' => 'payments_in', 'date_col' => 'payment_date', 'ref_col' => 'receipt_no', 'amt_col' => 'total_received', 'label' => 'Payment-In', 'type' => 'payment_in', 'route' => 'payments-in-list'],
            ['table' => 'payments_out', 'date_col' => 'payment_date', 'ref_col' => 'receipt_no', 'amt_col' => 'total_amount', 'label' => 'Payment-Out', 'type' => 'payment_out', 'route' => 'payment-out-new'],
            ['table' => 'expenses', 'date_col' => 'expense_date', 'ref_col' => 'expense_no', 'amt_col' => 'total_amount', 'label' => 'Expense', 'type' => 'expense', 'route' => 'expense-new'],
        ];

        foreach ($actSpecs as $spec) {
            $rows = DB::table($spec['table'] . ' as x')
                ->leftJoin('parties as p', 'p.id', '=', 'x.party_id')
                ->where('x.company_id', $companyId)
                ->select('x.id', "x.{$spec['date_col']} as dt", "x.{$spec['ref_col']} as ref_no", "x.{$spec['amt_col']} as amt", 'p.party_name', 'x.created_at')
                ->orderByDesc('x.created_at')
                ->limit(8)
                ->get();

            foreach ($rows as $r) {
                $recentActivity[] = [
                    'date'       => $r->dt,
                    'created_at' => $r->created_at,
                    'ref_no'     => $r->ref_no,
                    'party_name' => $r->party_name,
                    'amt'        => (float)$r->amt,
                    'label'      => $spec['label'],
                    'type'       => $spec['type'],
                    'url'        => route($spec['route']) . ($spec['type'] !== 'payment_in' ? ('?id=' . $r->id) : ''),
                ];
            }
        }
        usort($recentActivity, fn($a, $b) => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''));
        $recentActivity = array_slice($recentActivity, 0, 8);

        return view('dashboard.index', compact(
            'company', 'companyName', 'businessType', 'companyLogo', 'needsCompanyDetails',
            'totalReceivable', 'totalPayable', 'receivablePartyCount', 'payablePartyCount',
            'topDebtors', 'topCreditors', 'maxDebt', 'maxCred',
            'totalSaleThisMonth', 'totalSaleLastMonth', 'saleTrendPct',
            'chartData', 'chartLabels',
            'totalExpenses', 'expenseCount',
            'totalPurchaseThisMonth',
            'totalCashBank',
            'totalActiveEmployees', 'todayCounts', 'todayUnmarked',
            'totalSalaryDue',
            'lowStockItems',
            'recentActivity'
        ));
    }

    /**
     * Dedicated Sub-category Hub Page for mobile & desktop navigation.
     */
    public function moduleHub(string $module)
    {
        $moduleKey = strtolower(str_replace(['-', ' '], '_', trim($module)));
        if ($moduleKey === 'sale') $moduleKey = 'sales';
        if ($moduleKey === 'purchases') $moduleKey = 'purchase';
        if ($moduleKey === 'party') $moduleKey = 'parties';
        if ($moduleKey === 'items' || $moduleKey === 'item') $moduleKey = 'inventory';
        if ($moduleKey === 'cashbank' || $moduleKey === 'cash_and_bank') $moduleKey = 'cash_bank';
        if ($moduleKey === 'day_book') $moduleKey = 'daybook';

        $allModules = [
            'sales' => [
                'title' => 'Sales & Invoicing',
                'subtitle' => 'Manage tax invoices, POS billing, estimates & delivery challans',
                'icon' => 'ph-fill ph-receipt',
                'color' => '#f97316',
                'bg' => '#fff7ed',
                'items' => [
                    [
                        'title' => 'Sale Invoices',
                        'desc' => 'View, print, share and manage all sales tax invoices',
                        'url' => url('sales-list'),
                        'icon' => 'ph-fill ph-receipt',
                        'badge' => 'Main',
                        'color' => '#ea580c',
                    ],
                    [
                        'title' => '+ New Sale Invoice',
                        'desc' => 'Create a brand new GST/Non-GST sales bill',
                        'url' => url('sale-invoice-new'),
                        'icon' => 'ph-fill ph-plus-circle',
                        'badge' => 'Quick',
                        'color' => '#16a34a',
                    ],
                    [
                        'title' => 'Estimate / Quotation',
                        'desc' => 'Generate formal price quotations and convert to invoice',
                        'url' => url('estimates-list'),
                        'icon' => 'ph-fill ph-file-text',
                        'badge' => 'Estimate',
                        'color' => '#0284c7',
                    ],
                    [
                        'title' => 'Proforma Invoice',
                        'desc' => 'Issue proforma invoices prior to dispatch',
                        'url' => url('proformas-list'),
                        'icon' => 'ph-fill ph-newspaper-clipping',
                        'badge' => 'Proforma',
                        'color' => '#8b5cf6',
                    ],
                    [
                        'title' => 'Sale Order',
                        'desc' => 'Track incoming customer orders before fulfillment',
                        'url' => url('sale-orders-list'),
                        'icon' => 'ph-fill ph-clipboard-text',
                        'badge' => 'Orders',
                        'color' => '#d97706',
                    ],
                    [
                        'title' => 'Delivery Challan',
                        'desc' => 'Generate goods dispatch delivery challans',
                        'url' => url('delivery-challans-list'),
                        'icon' => 'ph-fill ph-truck',
                        'badge' => 'Dispatch',
                        'color' => '#0891b2',
                    ],
                    [
                        'title' => 'Sale Return / Credit Note',
                        'desc' => 'Issue customer return vouchers & credit notes',
                        'url' => url('credit-notes-list'),
                        'icon' => 'ph-fill ph-arrow-counter-clockwise',
                        'badge' => 'Returns',
                        'color' => '#dc2626',
                    ],
                    [
                        'title' => 'Payment-In',
                        'desc' => 'Record cash, UPI or bank payments received from customers',
                        'url' => url('payments-in-list'),
                        'icon' => 'ph-fill ph-arrow-down-left',
                        'badge' => 'Inflow',
                        'color' => '#059669',
                    ],
                ],
            ],
            'purchase' => [
                'title' => 'Purchases & Expenses',
                'subtitle' => 'Track vendor bills, purchase orders & supplier payments',
                'icon' => 'ph-fill ph-shopping-bag',
                'color' => '#2563eb',
                'bg' => '#eff6ff',
                'items' => [
                    [
                        'title' => 'Purchase Bills',
                        'desc' => 'All vendor bills, purchase register and purchase records',
                        'url' => url('purchase-bills-list'),
                        'icon' => 'ph-fill ph-shopping-cart-simple',
                        'badge' => 'Main',
                        'color' => '#2563eb',
                    ],
                    [
                        'title' => '+ New Purchase Bill',
                        'desc' => 'Record a new purchase bill from supplier',
                        'url' => url('purchase-new'),
                        'icon' => 'ph-fill ph-plus-circle',
                        'badge' => 'Quick',
                        'color' => '#16a34a',
                    ],
                    [
                        'title' => 'Payment-Out',
                        'desc' => 'Record payments made to vendors and suppliers',
                        'url' => url('payment-out-list'),
                        'icon' => 'ph-fill ph-arrow-up-right',
                        'badge' => 'Outflow',
                        'color' => '#dc2626',
                    ],
                    [
                        'title' => 'Purchase Order',
                        'desc' => 'Issue purchase orders (PO) to your suppliers',
                        'url' => url('purchase-orders-list'),
                        'icon' => 'ph-fill ph-clipboard-text',
                        'badge' => 'Orders',
                        'color' => '#ca8a04',
                    ],
                    [
                        'title' => 'Purchase Return / Debit Note',
                        'desc' => 'Record return of goods to vendor with debit note',
                        'url' => url('debit-notes-list'),
                        'icon' => 'ph-fill ph-arrow-u-down-left',
                        'badge' => 'Returns',
                        'color' => '#9333ea',
                    ],
                    [
                        'title' => 'Expenses Register',
                        'desc' => 'Record operational overheads, bills and office expenses',
                        'url' => url('expenses-list'),
                        'icon' => 'ph-fill ph-coins',
                        'badge' => 'Expense',
                        'color' => '#ea580c',
                    ],
                ],
            ],
            'parties' => [
                'title' => 'Parties & Ledgers',
                'subtitle' => 'Customer & vendor directories, statements & risk score',
                'icon' => 'ph-fill ph-users-three',
                'color' => '#16a34a',
                'bg' => '#f0fdf4',
                'items' => [
                    [
                        'title' => 'All Parties List',
                        'desc' => 'Complete directory of all customers and suppliers',
                        'url' => url('parties'),
                        'icon' => 'ph-fill ph-users-three',
                        'badge' => 'All',
                        'color' => '#16a34a',
                    ],
                    [
                        'title' => '+ Add New Party',
                        'desc' => 'Create a new customer or supplier ledger account',
                        'url' => url('party-new'),
                        'icon' => 'ph-fill ph-user-plus',
                        'badge' => 'Create',
                        'color' => '#2563eb',
                    ],
                    [
                        'title' => 'Party Ledger Statement',
                        'desc' => 'Complete statement of accounts, debits, credits and balance',
                        'url' => url('party-ledger'),
                        'icon' => 'ph-fill ph-book-open-text',
                        'badge' => 'Ledger',
                        'color' => '#6366f1',
                    ],
                    [
                        'title' => 'Customer Credit Rating',
                        'desc' => 'AI credit risk evaluation and payment history score',
                        'url' => url('customer-credit-score'),
                        'icon' => 'ph-fill ph-gauge',
                        'badge' => 'Risk',
                        'color' => '#3b82f6',
                    ],
                    [
                        'title' => 'Customers',
                        'desc' => 'Filter only retail & wholesale customers',
                        'url' => url('parties') . '?type=customer',
                        'icon' => 'ph-fill ph-user-circle-gear',
                        'badge' => 'Clients',
                        'color' => '#0284c7',
                    ],
                    [
                        'title' => 'Suppliers',
                        'desc' => 'Filter raw material & merchandise suppliers',
                        'url' => url('parties') . '?type=supplier',
                        'icon' => 'ph-fill ph-truck',
                        'badge' => 'Vendors',
                        'color' => '#ea580c',
                    ],
                ],
            ],
            'inventory' => [
                'title' => 'Items & Inventory',
                'subtitle' => 'Product catalog, stock levels, pricing and measurement units',
                'icon' => 'ph-fill ph-cube',
                'color' => '#ea580c',
                'bg' => '#fff7ed',
                'items' => [
                    [
                        'title' => 'Item Master List',
                        'desc' => 'Browse, search, edit and manage entire product stock',
                        'url' => url('items'),
                        'icon' => 'ph-fill ph-cube',
                        'badge' => 'Stock',
                        'color' => '#ea580c',
                    ],
                    [
                        'title' => '+ Add New Item',
                        'desc' => 'Add new product with pricing, tax rate & opening stock',
                        'url' => url('item-new'),
                        'icon' => 'ph-fill ph-plus-circle',
                        'badge' => 'New',
                        'color' => '#16a34a',
                    ],
                    [
                        'title' => 'Units of Measure',
                        'desc' => 'Manage measurement units (PCS, KG, BOX, MTR, etc.)',
                        'url' => url('units'),
                        'icon' => 'ph-fill ph-ruler',
                        'badge' => 'Units',
                        'color' => '#0284c7',
                    ],
                    [
                        'title' => 'Stock Movement Ledger',
                        'desc' => 'Detailed opening, inward, outward and closing balance audit',
                        'url' => url('stock-ledger'),
                        'icon' => 'ph-fill ph-arrows-left-right',
                        'badge' => 'Audit',
                        'color' => '#10b981',
                    ],
                    [
                        'title' => 'AI Demand Forecasting',
                        'desc' => 'Predict seasonal stock requirements & low-stock alerts',
                        'url' => url('ai-demand-forecasting'),
                        'icon' => 'ph-fill ph-trend-up',
                        'badge' => 'AI',
                        'color' => '#6366f1',
                    ],
                ],
            ],
            'cash_bank' => [
                'title' => 'Cash & Bank Accounts',
                'subtitle' => 'Bank accounts, cheques, passbooks and transfers',
                'icon' => 'ph-fill ph-bank',
                'color' => '#0d9488',
                'bg' => '#f0fdfa',
                'items' => [
                    [
                        'title' => 'Bank Accounts',
                        'desc' => 'View all bank accounts, cash in hand & live balances',
                        'url' => url('bank-accounts-list'),
                        'icon' => 'ph-fill ph-bank',
                        'badge' => 'Accounts',
                        'color' => '#0d9488',
                    ],
                    [
                        'title' => '+ Add Bank Account',
                        'desc' => 'Link a new bank account or petty cash ledger',
                        'url' => url('bank-accounts-list') . '?add=1',
                        'icon' => 'ph-fill ph-plus-circle',
                        'badge' => 'Add',
                        'color' => '#16a34a',
                    ],
                    [
                        'title' => 'Cash In Hand',
                        'desc' => 'Petty cash drawer tracking and balance adjustment',
                        'url' => url('cash-in-hand'),
                        'icon' => 'ph-fill ph-wallet',
                        'badge' => 'Cash',
                        'color' => '#10b981',
                    ],
                    [
                        'title' => 'Cheques Management',
                        'desc' => 'Track post-dated (PDC) and cleared bank cheques',
                        'url' => url('cheques-list'),
                        'icon' => 'ph-fill ph-money',
                        'badge' => 'PDC',
                        'color' => '#2563eb',
                    ],
                    [
                        'title' => 'Loan Accounts',
                        'desc' => 'Manage active business loans, EMI schedules and limits',
                        'url' => url('loan-accounts-list'),
                        'icon' => 'ph-fill ph-currency-inr',
                        'badge' => 'Loans',
                        'color' => '#d97706',
                    ],
                ],
            ],
            'expenses' => [
                'title' => 'Expenses Register',
                'subtitle' => 'Operational overheads, categories and expense tracking',
                'icon' => 'ph-fill ph-coins',
                'color' => '#ef4444',
                'bg' => '#fef2f2',
                'items' => [
                    [
                        'title' => 'All Expenses List',
                        'desc' => 'Complete ledger of all office & factory expenditures',
                        'url' => url('expenses-list'),
                        'icon' => 'ph-fill ph-coins',
                        'badge' => 'Ledger',
                        'color' => '#ef4444',
                    ],
                    [
                        'title' => '+ Record New Expense',
                        'desc' => 'Add an expense voucher with receipt upload',
                        'url' => url('expense-new'),
                        'icon' => 'ph-fill ph-plus-circle',
                        'badge' => 'Voucher',
                        'color' => '#16a34a',
                    ],
                    [
                        'title' => 'Day Book & Cash Flow',
                        'desc' => 'Daily operational expenditures and cash disbursements',
                        'url' => url('day-book'),
                        'icon' => 'ph-fill ph-notebook',
                        'badge' => 'Daily',
                        'color' => '#8b5cf6',
                    ],
                ],
            ],
            'staff' => [
                'title' => 'Staff & Payroll',
                'subtitle' => 'Employee database, daily attendance, salaries & advances',
                'icon' => 'ph-fill ph-identification-card',
                'color' => '#8b5cf6',
                'bg' => '#f5f3ff',
                'items' => [
                    [
                        'title' => 'Employees Directory',
                        'desc' => 'Manage staff profiles, contact info and salaries',
                        'url' => url('employees-list'),
                        'icon' => 'ph-fill ph-identification-card',
                        'badge' => 'Staff',
                        'color' => '#8b5cf6',
                    ],
                    [
                        'title' => '+ Add New Employee',
                        'desc' => 'Register a new team member or labor staff',
                        'url' => url('employee-new'),
                        'icon' => 'ph-fill ph-user-plus',
                        'badge' => 'Register',
                        'color' => '#16a34a',
                    ],
                    [
                        'title' => 'Daily Attendance',
                        'desc' => 'Mark Present, Absent, Half-Day and Overtime',
                        'url' => url('attendance'),
                        'icon' => 'ph-fill ph-calendar-check',
                        'badge' => 'Daily',
                        'color' => '#0284c7',
                    ],
                    [
                        'title' => 'Salary / Payroll',
                        'desc' => 'Monthly wage calculation, deductions and payouts',
                        'url' => url('salary-list'),
                        'icon' => 'ph-fill ph-wallet',
                        'badge' => 'Payroll',
                        'color' => '#059669',
                    ],
                    [
                        'title' => 'Employee Advances',
                        'desc' => 'Track staff loans, advances and recovery EMIs',
                        'url' => url('advances-list'),
                        'icon' => 'ph-fill ph-hand-coins',
                        'badge' => 'Loans',
                        'color' => '#d97706',
                    ],
                    [
                        'title' => 'Advance Report',
                        'desc' => 'Detailed statement of employee advances and balances',
                        'url' => url('advance-report'),
                        'icon' => 'ph-fill ph-file-text',
                        'badge' => 'Report',
                        'color' => '#3b82f6',
                    ],
                ],
            ],
            'salesman' => [
                'title' => 'Salesman Tracking',
                'subtitle' => 'Field sales team, live GPS routes and performance',
                'icon' => 'ph-fill ph-map-pin',
                'color' => '#2563eb',
                'bg' => '#eff6ff',
                'items' => [
                    [
                        'title' => 'Salesmen Directory',
                        'desc' => 'View active salesmen, designated beats & performance',
                        'url' => url('salesmen-master'),
                        'icon' => 'ph-fill ph-map-pin',
                        'badge' => 'Directory',
                        'color' => '#2563eb',
                    ],
                    [
                        'title' => '+ Add New Salesman',
                        'desc' => 'Register field executive with commission structure',
                        'url' => url('salesmen-master') . '?action=new',
                        'icon' => 'ph-fill ph-user-plus',
                        'badge' => 'Add',
                        'color' => '#16a34a',
                    ],
                    [
                        'title' => 'Live GPS Tracking',
                        'desc' => 'Real-time salesmen locations and customer visit logs',
                        'url' => url('salesmen-tracking'),
                        'icon' => 'ph-fill ph-navigation-arrow',
                        'badge' => 'GPS',
                        'color' => '#059669',
                    ],
                    [
                        'title' => 'Salesman Device Check',
                        'desc' => 'Verify salesman phone battery, connectivity and status',
                        'url' => url('salesman-device'),
                        'icon' => 'ph-fill ph-device-mobile',
                        'badge' => 'Device',
                        'color' => '#7c3aed',
                    ],
                ],
            ],
            'costing' => [
                'title' => 'Product Costing',
                'subtitle' => 'Raw material formulations, labor costs and pricing breakdown',
                'icon' => 'ph-fill ph-calculator',
                'color' => '#ca8a04',
                'bg' => '#fefce8',
                'items' => [
                    [
                        'title' => 'Product Costing Hub',
                        'desc' => 'View bill of materials (BOM) & cost per piece calculation',
                        'url' => url('product-list'),
                        'icon' => 'ph-fill ph-calculator',
                        'badge' => 'BOM',
                        'color' => '#ca8a04',
                    ],
                    [
                        'title' => 'Product Costing Calculator',
                        'desc' => 'Calculate new item recipe with margins & packaging',
                        'url' => url('product-costing'),
                        'icon' => 'ph-fill ph-plus-circle',
                        'badge' => 'Calculate',
                        'color' => '#16a34a',
                    ],
                ],
            ],
            'production' => [
                'title' => 'Production & Manufacturing',
                'subtitle' => 'Department tracking, batch jobs and stage-wise progress',
                'icon' => 'ph-fill ph-factory',
                'color' => '#d97706',
                'bg' => '#fffbeb',
                'items' => [
                    [
                        'title' => 'Production Monitoring',
                        'desc' => 'Track active factory batches across manufacturing floors',
                        'url' => url('production-list'),
                        'icon' => 'ph-fill ph-factory',
                        'badge' => 'Floors',
                        'color' => '#d97706',
                    ],
                    [
                        'title' => '+ New Production Batch',
                        'desc' => 'Create a brand new manufacturing batch entry',
                        'url' => url('production-new'),
                        'icon' => 'ph-fill ph-plus-circle',
                        'badge' => 'New',
                        'color' => '#16a34a',
                    ],
                ],
            ],
            'reports' => [
                'title' => 'Reports & Analytics',
                'subtitle' => 'Trial Balance, GSTR summary, Aging, P&L and KPI dashboards',
                'icon' => 'ph-fill ph-chart-pie-slice',
                'color' => '#0284c7',
                'bg' => '#f0f9ff',
                'items' => [
                    [
                        'title' => 'All Reports Hub',
                        'desc' => 'Central dashboard for all financial & inventory reports',
                        'url' => url('reports'),
                        'icon' => 'ph-fill ph-squares-four',
                        'badge' => 'Hub',
                        'color' => '#0284c7',
                    ],
                    [
                        'title' => 'Trial Balance & P&L',
                        'desc' => 'Real-time profit & loss statement and general balance',
                        'url' => url('trial-balance-pl'),
                        'icon' => 'ph-fill ph-scales',
                        'badge' => 'Live',
                        'color' => '#3b82f6',
                    ],
                    [
                        'title' => 'GSTR-1 & GSTR-3B Summary',
                        'desc' => 'Monthly GST returns summaries, tax liability and ITC',
                        'url' => url('gst-return-summary'),
                        'icon' => 'ph-fill ph-seal-percent',
                        'badge' => 'GST',
                        'color' => '#eab308',
                    ],
                    [
                        'title' => 'Customer & Vendor Aging',
                        'desc' => 'Outstanding dues bucketed by 30, 60, 90+ days',
                        'url' => url('aging-report'),
                        'icon' => 'ph-fill ph-hourglass-medium',
                        'badge' => 'Dues',
                        'color' => '#ef4444',
                    ],
                    [
                        'title' => 'Day Book & Cash Flow',
                        'desc' => 'Daily incoming/outgoing cash transactions register',
                        'url' => url('day-book'),
                        'icon' => 'ph-fill ph-notebook',
                        'badge' => 'Daily',
                        'color' => '#8b5cf6',
                    ],
                    [
                        'title' => 'Item Profit & Margins',
                        'desc' => 'Gross profit margins and profitability ranked by product',
                        'url' => url('item-profit-report'),
                        'icon' => 'ph-fill ph-coins',
                        'badge' => 'Margins',
                        'color' => '#10b981',
                    ],
                    [
                        'title' => 'Monthly KPI Scorecard',
                        'desc' => 'Monthly targets, revenue growth and performance KPIs',
                        'url' => url('kpi-scorecard'),
                        'icon' => 'ph-fill ph-target',
                        'badge' => 'Goals',
                        'color' => '#06b6d4',
                    ],
                    [
                        'title' => 'All Transactions Log',
                        'desc' => 'Master audit log of all financial vouchers and invoices',
                        'url' => url('transactions-all'),
                        'icon' => 'ph-fill ph-list-dashes',
                        'badge' => 'Audit',
                        'color' => '#475569',
                    ],
                ],
            ],
            'daybook' => [
                'title' => 'Day Book & Cash Register',
                'subtitle' => 'Daily chronological log of all receipts, payments and sales',
                'icon' => 'ph-fill ph-notebook',
                'color' => '#6366f1',
                'bg' => '#eef2ff',
                'items' => [
                    [
                        'title' => 'Day Book Register',
                        'desc' => 'Complete chronological transaction log for today',
                        'url' => url('day-book'),
                        'icon' => 'ph-fill ph-notebook',
                        'badge' => 'Today',
                        'color' => '#6366f1',
                    ],
                    [
                        'title' => 'Live Cash In / Out Flow',
                        'desc' => 'Filter only liquid cash inflows and drawer disbursements',
                        'url' => url('day-book') . '?filter=cash',
                        'icon' => 'ph-fill ph-coins',
                        'badge' => 'Cash',
                        'color' => '#10b981',
                    ],
                ],
            ],
            'whatsapp' => [
                'title' => 'WhatsApp Marketing & Alerts',
                'subtitle' => 'Instant customer messaging, invoice PDFs and automated alerts',
                'icon' => 'ph-fill ph-whatsapp-logo',
                'color' => '#25d366',
                'bg' => '#f0fdf4',
                'items' => [
                    [
                        'title' => 'WhatsApp Connect Hub',
                        'desc' => 'Scan QR code, device connection status and message logs',
                        'url' => url('whatsapp'),
                        'icon' => 'ph-fill ph-whatsapp-logo',
                        'badge' => 'Connect',
                        'color' => '#25d366',
                    ],
                    [
                        'title' => 'Send Invoice to WhatsApp',
                        'desc' => 'Instantly send invoice PDF and balance reminder to party',
                        'url' => url('whatsapp') . '?tab=send',
                        'icon' => 'ph-fill ph-paper-plane-tilt',
                        'badge' => 'Send',
                        'color' => '#16a34a',
                    ],
                    [
                        'title' => 'Message Templates',
                        'desc' => 'Customize greeting, billing and payment reminder text',
                        'url' => url('whatsapp') . '?tab=templates',
                        'icon' => 'ph-fill ph-chat-text',
                        'badge' => 'Templates',
                        'color' => '#059669',
                    ],
                ],
            ],
            'backup' => [
                'title' => 'Backup & Restore',
                'subtitle' => 'Download complete business database and safely restore backups',
                'icon' => 'ph-fill ph-cloud-arrow-up',
                'color' => '#06b6d4',
                'bg' => '#ecfeff',
                'items' => [
                    [
                        'title' => 'Backup & Restore Hub',
                        'desc' => 'Manage full database backups and cloud sync',
                        'url' => url('backup-restore'),
                        'icon' => 'ph-fill ph-cloud-arrow-up',
                        'badge' => 'Hub',
                        'color' => '#06b6d4',
                    ],
                    [
                        'title' => 'Export Backup File',
                        'desc' => 'Immediately download full database backup snapshot',
                        'url' => url('backup-export'),
                        'icon' => 'ph-fill ph-download-simple',
                        'badge' => 'Download',
                        'color' => '#10b981',
                    ],
                ],
            ],
            'settings' => [
                'title' => 'Settings & Configuration',
                'subtitle' => 'Company profile, print layouts, units and security locks',
                'icon' => 'ph-fill ph-gear-six',
                'color' => '#475569',
                'bg' => '#f8fafc',
                'items' => [
                    [
                        'title' => 'Company Settings',
                        'desc' => 'Update business name, GSTIN, address, logo & signature',
                        'url' => url('settings'),
                        'icon' => 'ph-fill ph-gear-six',
                        'badge' => 'Profile',
                        'color' => '#475569',
                    ],
                    [
                        'title' => 'Units of Measure',
                        'desc' => 'Manage inventory item units and conversions',
                        'url' => url('units'),
                        'icon' => 'ph-fill ph-ruler',
                        'badge' => 'Units',
                        'color' => '#ea580c',
                    ],
                    [
                        'title' => 'Multi-Currency Settings',
                        'desc' => 'Configure exchange rates and currency symbols',
                        'url' => url('multi-currency'),
                        'icon' => 'ph-fill ph-currency-circle-dollar',
                        'badge' => 'Currency',
                        'color' => '#0284c7',
                    ],
                ],
            ],
        ];

        if (!isset($allModules[$moduleKey])) {
            return redirect()->route('dashboard');
        }

        $moduleData = $allModules[$moduleKey];
        return view('dashboard.module-hub', compact('moduleData', 'moduleKey'));
    }
}

