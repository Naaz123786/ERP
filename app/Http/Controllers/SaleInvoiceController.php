<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Sale;
use App\Models\Party;
use App\Models\WhatsappSendLog;
use App\Services\SaleInvoiceService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SaleInvoiceController extends Controller
{
    public function __construct(protected SaleInvoiceService $svc) {}

    /**
     * Sales list — replaces sales_list.php
     */
    public function index(Request $request)
    {
        $userId    = auth()->id();
        $companyId = session('company_id');

        // All companies for this user (multi-firm filter)
        $userCompanies = Company::where('user_id', $userId)->orderBy('company_name')->get();
        $companyIds    = $userCompanies->pluck('id')->toArray();
        if (empty($companyIds)) $companyIds = [$companyId];

        $firm = $request->input('firm', (string)$companyId);
        if ($firm !== 'all' && in_array((int)$firm, $companyIds)) {
            $filterIds = [(int)$firm];
        } else {
            $firm      = 'all';
            $filterIds = $companyIds;
        }

        // Date range filter
        $range = $request->input('range', 'this_month');
        [$from, $to] = $this->dateRange($range, $request);

        // Fetch invoices
        $invoices = Sale::with('party')
            ->whereIn('company_id', $filterIds)
            ->whereBetween('invoice_date', [$from, $to])
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->get();

        $totalOrdersAmount = $invoices->sum('total_amount');

        // WhatsApp share log
        $sharedInvoices = [];
        if ($invoices->isNotEmpty()) {
            $sharedInvoices = WhatsappSendLog::where('message_type', 'invoice')
                ->whereIn('sale_id', $invoices->pluck('id'))
                ->selectRaw('sale_id, MAX(sent_at) as last_sent')
                ->groupBy('sale_id')
                ->pluck('last_sent', 'sale_id')
                ->toArray();
        }

        return view('sales.list', compact(
            'invoices', 'totalOrdersAmount', 'sharedInvoices',
            'userCompanies', 'companyId', 'firm', 'range', 'from', 'to'
        ));
    }

    /**
     * New / edit invoice — replaces sale_invoice_new.php
     */
    public function create(Request $request)
    {
        $companyId = session('company_id');
        $company   = Company::find($companyId);

        $saleId    = $request->input('id');
        $duplicate = $request->input('duplicate');

        $sale      = null;
        if ($saleId) {
            $sale = Sale::with('items.party')->where('company_id', $companyId)->findOrFail($saleId);
        } elseif ($duplicate) {
            $sale = Sale::with('items')->where('company_id', $companyId)->findOrFail($duplicate);
        }

        $parties = Party::where('company_id', $companyId)->orderBy('party_name')->get();

        return view('sales.new', compact('company', 'sale', 'parties', 'saleId', 'duplicate'));
    }

    /**
     * Save invoice — already implemented (SaleInvoiceService)
     */
    public function store(Request $request)
    {
        $companyId = session('company_id');
        $userId    = auth()->id();
        $saleId    = $request->input('sale_id') ? (int) $request->input('sale_id') : null;

        $files = [
            'image'    => $request->file('image'),
            'document' => $request->file('document'),
        ];

        $sale = $this->svc->save($request->all(), $files, $userId, $companyId, $saleId);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Sale invoice saved successfully!',
                'sale_id'  => $sale->id,
                'redirect' => route('sales-list'),
            ]);
        }

        return redirect()->route('sales-list')->with('success', 'Sale invoice saved successfully!');
    }

    /**
     * Print invoice — replaces invoice_print.php
     */
    public function print(Request $request)
    {
        $companyId = session('company_id');
        $saleId    = $request->input('id');

        $sale    = Sale::with(['items', 'party'])->where('company_id', $companyId)->findOrFail($saleId);
        $company = Company::find($companyId);

        return view('sales.print', compact('sale', 'company'));
    }

    // ── helpers ──────────────────────────────────────────────────────────────

    private function dateRange(string $range, Request $req): array
    {
        $today = Carbon::today();
        return match ($range) {
            'last_month'    => [
                $today->copy()->subMonth()->startOfMonth()->toDateString(),
                $today->copy()->subMonth()->endOfMonth()->toDateString(),
            ],
            'this_quarter'  => [
                $today->copy()->firstOfQuarter()->toDateString(),
                $today->copy()->lastOfQuarter()->toDateString(),
            ],
            'this_year'     => [
                $today->copy()->startOfYear()->toDateString(),
                $today->copy()->endOfYear()->toDateString(),
            ],
            'custom'        => [
                $req->input('from', $today->copy()->startOfMonth()->toDateString()),
                $req->input('to',   $today->copy()->endOfMonth()->toDateString()),
            ],
            default         => [                    // 'this_month'
                $today->copy()->startOfMonth()->toDateString(),
                $today->copy()->endOfMonth()->toDateString(),
            ],
        };
    }
}
