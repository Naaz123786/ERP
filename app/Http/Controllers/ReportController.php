<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\Expense;
use App\Models\Item;
use App\Models\Party;
use App\Models\PaymentIn;
use App\Models\PaymentOut;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * reports.php — Main Reports Catalog Hub
     */
    public function index()
    {
        $activePage = 'reports';
        return view('reports.index', compact('activePage'));
    }

    /**
     * day_book.php — Day Book & Daily Cash Flow Report
     */
    public function dayBook(Request $request)
    {
        $companyId  = session('company_id');
        $date       = $request->input('date', now()->toDateString());
        $activePage = 'reports';

        $sales = Sale::with('party')
            ->where('company_id', $companyId)
            ->whereDate('invoice_date', $date)
            ->orderByDesc('id')
            ->get();

        $purchases = Purchase::with('party')
            ->where('company_id', $companyId)
            ->whereDate('bill_date', $date)
            ->orderByDesc('id')
            ->get();

        $expenses = Expense::with('category')
            ->where('company_id', $companyId)
            ->whereDate('expense_date', $date)
            ->orderByDesc('id')
            ->get();

        $paymentsIn = PaymentIn::with('party')
            ->where('company_id', $companyId)
            ->whereDate('payment_date', $date)
            ->orderByDesc('id')
            ->get();

        $paymentsOut = PaymentOut::with('party')
            ->where('company_id', $companyId)
            ->whereDate('payment_date', $date)
            ->orderByDesc('id')
            ->get();

        $creditNotes = CreditNote::with('party')
            ->where('company_id', $companyId)
            ->where(function ($q) use ($date) {
                $q->whereDate('return_date', $date)
                  ->orWhereDate('invoice_date', $date);
            })
            ->orderByDesc('id')
            ->get();

        $debitNotes = DebitNote::with('party')
            ->where('company_id', $companyId)
            ->where(function ($q) use ($date) {
                $q->whereDate('return_date', $date)
                  ->orWhereDate('bill_date', $date);
            })
            ->orderByDesc('id')
            ->get();

        $totalSales     = (float)$sales->sum('total_amount');
        $totalPurchases = (float)$purchases->sum('total_amount');
        $totalExpenses  = (float)$expenses->sum('total_amount');
        $totalIn        = (float)$paymentsIn->sum('total_received');
        $totalOut       = (float)$paymentsOut->sum('total_amount');

        return view('reports.day-book', compact(
            'date', 'sales', 'purchases', 'expenses', 'paymentsIn', 'paymentsOut',
            'creditNotes', 'debitNotes', 'totalSales', 'totalPurchases', 'totalExpenses',
            'totalIn', 'totalOut', 'activePage'
        ));
    }

    /**
     * gst_return_summary.php — GSTR-1, GSTR-2 & GSTR-3B Tax Return Summary
     */
    public function gstReturn(Request $request)
    {
        $companyId  = session('company_id');
        $range      = $request->input('range', 'this_month');
        [$from, $to] = $this->dateRange($range, $request);
        $activePage = 'reports';

        $sales = Sale::with(['party', 'items'])
            ->where('company_id', $companyId)
            ->whereBetween('invoice_date', [$from, $to])
            ->orderByDesc('invoice_date')
            ->get();

        $purchases = Purchase::with(['party', 'items'])
            ->where('company_id', $companyId)
            ->whereBetween('bill_date', [$from, $to])
            ->orderByDesc('bill_date')
            ->get();

        // GSTR-1 Metrics (Outward Taxable Supplies)
        $salesTaxable = 0;
        $salesTax     = 0;
        $salesGross   = 0;

        foreach ($sales as $s) {
            $taxTotal = (float)($s->tax_total ?? 0);
            $total    = (float)($s->total_amount ?? 0);
            $taxable  = $total - $taxTotal;

            $salesTaxable += $taxable;
            $salesTax     += $taxTotal;
            $salesGross   += $total;
        }

        // GSTR-2 Metrics (Eligible Input Tax Credit - ITC)
        $purchTaxable = 0;
        $purchTax     = 0;
        $purchGross   = 0;

        foreach ($purchases as $p) {
            $taxTotal = (float)($p->tax_total ?? 0);
            $total    = (float)($p->total_amount ?? 0);
            $taxable  = (float)($p->subtotal ?? ($total - $taxTotal));

            $purchTaxable += $taxable;
            $purchTax     += $taxTotal;
            $purchGross   += $total;
        }

        // GSTR-3B Summary
        $netTaxPayable = max(0, $salesTax - $purchTax);
        $excessItc     = max(0, $purchTax - $salesTax);

        return view('reports.gst-return', compact(
            'sales', 'purchases', 'from', 'to', 'range',
            'salesTaxable', 'salesTax', 'salesGross',
            'purchTaxable', 'purchTax', 'purchGross',
            'netTaxPayable', 'excessItc', 'activePage'
        ));
    }

    /**
     * trial_balance_pl.php — Trial Balance & Profit & Loss Statement
     */
    public function trialBalance(Request $request)
    {
        $companyId  = session('company_id');
        $range      = $request->input('range', 'this_year');
        [$from, $to] = $this->dateRange($range, $request);
        $activePage = 'reports';

        // 1. P&L Figures for the selected period
        $totalSales = (float)Sale::where('company_id', $companyId)
            ->whereBetween('invoice_date', [$from, $to])
            ->sum('total_amount');

        $totalPurchases = (float)Purchase::where('company_id', $companyId)
            ->whereBetween('bill_date', [$from, $to])
            ->sum('total_amount');

        $totalExpenses = (float)Expense::where('company_id', $companyId)
            ->whereBetween('expense_date', [$from, $to])
            ->sum('total_amount');

        $totalSalaries = 0;
        if (DB::getSchemaBuilder()->hasTable('salary_payments')) {
            $totalSalaries = (float)DB::table('salary_payments')
                ->where('company_id', $companyId)
                ->whereBetween('payment_date', [$from, $to])
                ->sum('amount_paid');
        }

        $grossProfit = $totalSales - $totalPurchases;
        $netProfit   = $grossProfit - ($totalExpenses + $totalSalaries);

        // 2. Trial Balance Ledger Accounts (Cumulative as of current period)
        $parties = DB::table('parties')->where('company_id', $companyId)->get();
        $totReceivables = 0;
        $totPayables    = 0;

        foreach ($parties as $p) {
            $sRec = (float)DB::table('sales')->where('party_id', $p->id)->where('company_id', $companyId)->sum(DB::raw('total_amount - paid_amount'))
                  - (float)DB::table('payments_in')->where('party_id', $p->id)->where('company_id', $companyId)->sum('total_received');

            $pPay = (float)DB::table('purchases')->where('party_id', $p->id)->where('company_id', $companyId)->sum(DB::raw('total_amount - paid_amount'))
                  - (float)DB::table('payments_out')->where('party_id', $p->id)->where('company_id', $companyId)->sum('total_amount');

            $net = (float)($p->opening_balance ?? 0) + $sRec - $pPay;
            if ($net > 0) {
                $totReceivables += $net;
            } elseif ($net < 0) {
                $totPayables += abs($net);
            }
        }

        // Cash & Bank Net Balances
        $cashIn = (float)DB::table('sales')->where('company_id', $companyId)->where('payment_type', '!=', 'Credit')->sum('paid_amount')
                + (float)DB::table('payments_in')->where('company_id', $companyId)->sum('total_received');

        $cashOut = (float)DB::table('purchases')->where('company_id', $companyId)->where('payment_type', '!=', 'Credit')->sum('paid_amount')
                 + (float)DB::table('payments_out')->where('company_id', $companyId)->sum('total_amount')
                 + (float)DB::table('expenses')->where('company_id', $companyId)->sum('total_amount');

        $netCash = $cashIn - $cashOut;

        $drTotal = $totalPurchases + $totalExpenses + $totalSalaries + $totReceivables + ($netCash > 0 ? $netCash : 0);
        $crTotal = $totalSales + $totPayables + ($netCash < 0 ? abs($netCash) : 0);

        return view('reports.trial-balance', compact(
            'from', 'to', 'range',
            'totalSales', 'totalPurchases', 'totalExpenses', 'totalSalaries',
            'grossProfit', 'netProfit', 'totReceivables', 'totPayables',
            'netCash', 'drTotal', 'crTotal', 'activePage'
        ));
    }

    /**
     * aging_report.php — Customer & Vendor Accounts Aging Report
     */
    public function agingReport(Request $request)
    {
        $companyId  = session('company_id');
        $type       = $request->input('type', 'customers'); // 'customers' or 'vendors'
        $activePage = 'reports';

        $customerAging = [];
        $vendorAging   = [];

        $totCust0_30 = 0; $totCust31_60 = 0; $totCust61_90 = 0; $totCust90Plus = 0; $totCustTotal = 0;
        $totVend0_30 = 0; $totVend31_60 = 0; $totVend61_90 = 0; $totVend90Plus = 0; $totVendTotal = 0;

        $parties = DB::table('parties')
            ->where('company_id', $companyId)
            ->orderBy('party_name', 'asc')
            ->get();

        $today = Carbon::today();

        foreach ($parties as $p) {
            // Customer Aging (Sales unpaid bills)
            $sales = DB::table('sales')
                ->where('party_id', $p->id)
                ->where('company_id', $companyId)
                ->whereRaw('total_amount > paid_amount')
                ->get();

            $c0 = 0; $c30 = 0; $c60 = 0; $c90 = 0;

            foreach ($sales as $s) {
                $dueAmt = (float)($s->total_amount - $s->paid_amount);
                $days = (int) Carbon::parse($s->invoice_date)->startOfDay()->diffInDays($today);

                if ($days <= 30) {
                    $c0 += $dueAmt;
                } elseif ($days <= 60) {
                    $c30 += $dueAmt;
                } elseif ($days <= 90) {
                    $c60 += $dueAmt;
                } else {
                    $c90 += $dueAmt;
                }
            }

            $cTotal = $c0 + $c30 + $c60 + $c90;
            if ($cTotal > 0.01) {
                $customerAging[] = [
                    'party_id'     => $p->id,
                    'party_name'   => $p->party_name,
                    'phone_number' => $p->phone_number,
                    'b0_30'        => $c0,
                    'b31_60'       => $c30,
                    'b61_90'       => $c60,
                    'b90_plus'     => $c90,
                    'total'        => $cTotal,
                ];
                $totCust0_30   += $c0;
                $totCust31_60  += $c30;
                $totCust61_90  += $c60;
                $totCust90Plus += $c90;
                $totCustTotal  += $cTotal;
            }

            // Vendor Aging (Purchases unpaid bills)
            $purchases = DB::table('purchases')
                ->where('party_id', $p->id)
                ->where('company_id', $companyId)
                ->whereRaw('total_amount > paid_amount')
                ->get();

            $v0 = 0; $v30 = 0; $v60 = 0; $v90 = 0;

            foreach ($purchases as $pu) {
                $dueAmt = (float)($pu->total_amount - $pu->paid_amount);
                $days = (int) Carbon::parse($pu->bill_date)->startOfDay()->diffInDays($today);

                if ($days <= 30) {
                    $v0 += $dueAmt;
                } elseif ($days <= 60) {
                    $v30 += $dueAmt;
                } elseif ($days <= 90) {
                    $v60 += $dueAmt;
                } else {
                    $v90 += $dueAmt;
                }
            }

            $vTotal = $v0 + $v30 + $v60 + $v90;
            if ($vTotal > 0.01) {
                $vendorAging[] = [
                    'party_id'     => $p->id,
                    'party_name'   => $p->party_name,
                    'phone_number' => $p->phone_number,
                    'b0_30'        => $v0,
                    'b31_60'       => $v30,
                    'b61_90'       => $v60,
                    'b90_plus'     => $v90,
                    'total'        => $vTotal,
                ];
                $totVend0_30   += $v0;
                $totVend31_60  += $v30;
                $totVend61_90  += $v60;
                $totVend90Plus += $v90;
                $totVendTotal  += $vTotal;
            }
        }

        return view('reports.aging', compact(
            'type', 'customerAging', 'vendorAging',
            'totCust0_30', 'totCust31_60', 'totCust61_90', 'totCust90Plus', 'totCustTotal',
            'totVend0_30', 'totVend31_60', 'totVend61_90', 'totVend90Plus', 'totVendTotal',
            'activePage'
        ));
    }

    /**
     * item_profit_report.php — Item-wise Profit & Gross Margin Analysis
     */
    public function itemProfitReport(Request $request)
    {
        $companyId  = session('company_id');
        $range      = $request->input('range', 'this_month');
        [$from, $to] = $this->dateRange($range, $request);
        $search     = trim($request->input('search', ''));
        $activePage = 'reports';

        $itemsQuery = DB::table('items')
            ->leftJoin('sale_items', 'sale_items.item_id', '=', 'items.id')
            ->leftJoin('sales', function ($join) use ($from, $to) {
                $join->on('sales.id', '=', 'sale_items.sale_id')
                     ->whereBetween('sales.invoice_date', [$from, $to]);
            })
            ->where('items.company_id', $companyId)
            ->select(
                'items.id',
                'items.item_name',
                'items.item_code',
                'items.unit',
                'items.sale_price',
                'items.purchase_price',
                DB::raw('COALESCE(SUM(sale_items.qty), 0) as qty_sold'),
                DB::raw('COALESCE(SUM(sale_items.row_amount), 0) as revenue')
            )
            ->groupBy('items.id', 'items.item_name', 'items.item_code', 'items.unit', 'items.sale_price', 'items.purchase_price');

        if ($search !== '') {
            $itemsQuery->where(function ($q) use ($search) {
                $q->where('items.item_name', 'LIKE', "%{$search}%")
                  ->orWhere('items.item_code', 'LIKE', "%{$search}%");
            });
        }

        $items = $itemsQuery->orderByDesc('revenue')->get();

        $totalRevenue = 0;
        $totalCost    = 0;
        $totalProfit  = 0;
        $reportItems  = [];

        foreach ($items as $it) {
            $qtySold  = (float)$it->qty_sold;
            $revenue  = (float)$it->revenue;
            $costRate = (float)($it->purchase_price > 0 ? $it->purchase_price : 0);
            $cost     = $qtySold * $costRate;
            $profit   = $revenue - $cost;
            $margin   = $revenue > 0 ? (($profit / $revenue) * 100) : 0;

            $totalRevenue += $revenue;
            $totalCost    += $cost;
            $totalProfit  += $profit;

            $reportItems[] = [
                'id'             => $it->id,
                'item_name'      => $it->item_name,
                'item_code'      => $it->item_code,
                'unit'           => $it->unit ?? 'PCS',
                'qty_sold'       => $qtySold,
                'sale_price'     => (float)$it->sale_price,
                'purchase_price' => $costRate,
                'revenue'        => $revenue,
                'cost'           => $cost,
                'profit'         => $profit,
                'margin'         => $margin,
            ];
        }

        $overallMargin = $totalRevenue > 0 ? (($totalProfit / $totalRevenue) * 100) : 0;

        return view('reports.item-profit', compact(
            'from', 'to', 'range', 'search',
            'reportItems', 'totalRevenue', 'totalCost', 'totalProfit', 'overallMargin',
            'activePage'
        ));
    }

    /**
     * kpi_scorecard.php — Monthly KPI Executive Scorecard
     */
    public function kpiScorecard(Request $request)
    {
        $companyId  = session('company_id');
        $month      = $request->input('month', now()->format('Y-m'));
        $activePage = 'reports';

        $startOfMonth = Carbon::parse($month . '-01')->startOfMonth();
        $endOfMonth   = Carbon::parse($month . '-01')->endOfMonth();

        $prevStart = $startOfMonth->copy()->subMonth()->startOfMonth();
        $prevEnd   = $startOfMonth->copy()->subMonth()->endOfMonth();

        // 1. Current Month Sales
        $currSales = (float)Sale::where('company_id', $companyId)
            ->whereBetween('invoice_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->sum('total_amount');

        $currSalesCount = Sale::where('company_id', $companyId)
            ->whereBetween('invoice_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->count();

        // 2. Previous Month Sales
        $prevSales = (float)Sale::where('company_id', $companyId)
            ->whereBetween('invoice_date', [$prevStart->toDateString(), $prevEnd->toDateString()])
            ->sum('total_amount');

        $salesGrowth = $prevSales > 0 ? ((($currSales - $prevSales) / $prevSales) * 100) : ($currSales > 0 ? 100 : 0);

        // 3. Current Month Purchases & Expenses
        $currPurchases = (float)Purchase::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->sum('total_amount');

        $currExpenses = (float)Expense::where('company_id', $companyId)
            ->whereBetween('expense_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->sum('total_amount');

        // 4. Cash Inflow vs Outflow
        $cashInflow = (float)PaymentIn::where('company_id', $companyId)
            ->whereBetween('payment_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->sum('total_received');

        $cashOutflow = (float)PaymentOut::where('company_id', $companyId)
            ->whereBetween('payment_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->sum('total_amount');

        // 5. Profit Margins
        $grossMarginAmt = $currSales - $currPurchases;
        $netMarginAmt   = $grossMarginAmt - $currExpenses;
        $grossMarginPct = $currSales > 0 ? (($grossMarginAmt / $currSales) * 100) : 0;
        $netMarginPct   = $currSales > 0 ? (($netMarginAmt / $currSales) * 100) : 0;

        // 6. Top 5 Selling Items this month
        $topItems = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.company_id', $companyId)
            ->whereBetween('sales.invoice_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->select('sale_items.item_name', DB::raw('SUM(sale_items.qty) as total_qty'), DB::raw('SUM(sale_items.row_amount) as total_revenue'))
            ->groupBy('sale_items.item_name')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get();

        // 7. Top 5 Customers by Revenue this month
        $topCustomers = DB::table('sales')
            ->leftJoin('parties', 'parties.id', '=', 'sales.party_id')
            ->where('sales.company_id', $companyId)
            ->whereBetween('sales.invoice_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->select(DB::raw("COALESCE(parties.party_name, 'Cash Consumer') as customer_name"), DB::raw('COUNT(sales.id) as total_bills'), DB::raw('SUM(sales.total_amount) as total_amount'))
            ->groupBy('parties.id', 'parties.party_name')
            ->orderByDesc('total_amount')
            ->limit(5)
            ->get();

        return view('reports.kpi-scorecard', compact(
            'month', 'startOfMonth', 'endOfMonth',
            'currSales', 'currSalesCount', 'prevSales', 'salesGrowth',
            'currPurchases', 'currExpenses', 'cashInflow', 'cashOutflow',
            'grossMarginAmt', 'netMarginAmt', 'grossMarginPct', 'netMarginPct',
            'topItems', 'topCustomers', 'activePage'
        ));
    }

    /**
     * transactions_all.php — All Transactions Consolidated Audit Log
     */
    public function allTransactions(Request $request)
    {
        $companyId  = session('company_id');
        $range      = $request->input('range', 'this_month');
        [$from, $to] = $this->dateRange($range, $request);
        $activePage = 'reports';

        $sales = Sale::with('party')
            ->where('company_id', $companyId)
            ->whereBetween('invoice_date', [$from, $to])
            ->orderByDesc('invoice_date')
            ->get();

        $purchases = Purchase::with('party')
            ->where('company_id', $companyId)
            ->whereBetween('bill_date', [$from, $to])
            ->orderByDesc('bill_date')
            ->get();

        $expenses = Expense::with('category')
            ->where('company_id', $companyId)
            ->whereBetween('expense_date', [$from, $to])
            ->orderByDesc('expense_date')
            ->get();

        return view('reports.all-transactions', compact('sales', 'purchases', 'expenses', 'from', 'to', 'range', 'activePage'));
    }

    /**
     * stock_ledger.php — Item Stock Movement Ledger
     */
    public function stockLedger(Request $request, StockService $stock)
    {
        $companyId  = (int) session('company_id');
        $itemId     = $request->input('item_id');
        $activePage = 'reports';

        $items = Item::where('company_id', $companyId)->orderBy('item_name')->get();
        $selectedItem = $itemId ? Item::where('company_id', $companyId)->find($itemId) : $items->first();

        $movements = $selectedItem ? $stock->movementsFor($selectedItem, $companyId) : collect();
        $totals = [
            'in'      => $movements->sum('in'),
            'out'     => $movements->sum('out'),
            'closing' => (float) ($movements->last()['balance'] ?? 0),
        ];

        return view('reports.stock-ledger', compact('items', 'selectedItem', 'activePage', 'movements', 'totals'));
    }

    private function dateRange(string $range, Request $req): array
    {
        $today = Carbon::today();
        return match ($range) {
            'today'        => [$today->toDateString(), $today->toDateString()],
            'this_week'    => [$today->copy()->startOfWeek()->toDateString(), $today->copy()->endOfWeek()->toDateString()],
            'last_month'   => [$today->copy()->subMonth()->startOfMonth()->toDateString(), $today->copy()->subMonth()->endOfMonth()->toDateString()],
            'this_quarter' => [$today->copy()->firstOfQuarter()->toDateString(), $today->copy()->lastOfQuarter()->toDateString()],
            'this_year'    => [$today->copy()->startOfYear()->toDateString(), $today->copy()->endOfYear()->toDateString()],
            'custom'       => [$req->input('from', $today->copy()->startOfMonth()->toDateString()), $req->input('to', $req->input('to', $today->copy()->endOfMonth()->toDateString()))],
            default        => [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()],
        };
    }
}
