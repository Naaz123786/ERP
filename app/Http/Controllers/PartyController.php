<?php

namespace App\Http\Controllers;

use App\Models\Party;
use App\Models\Sale;
use App\Models\Purchase;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\PaymentIn;
use App\Models\PaymentOut;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/** parties.php — customer / supplier list with balances */
class PartyController extends Controller
{
    public function index(Request $request)
    {
        $companyId  = session('company_id');
        $selectedId = $request->input('party_id');

        // All parties with their net balance
        $parties = Party::where('company_id', $companyId)
            ->orderBy('party_name')
            ->get()
            ->map(function ($p) use ($companyId) {
                $receivable = Sale::where('party_id', $p->id)->where('company_id', $companyId)->sum(DB::raw('total_amount - paid_amount'))
                    - PaymentIn::where('party_id', $p->id)->where('company_id', $companyId)->sum('total_received')
                    - CreditNote::where('party_id', $p->id)->where('company_id', $companyId)->sum('total_amount');

                $payable = Purchase::where('party_id', $p->id)->where('company_id', $companyId)->sum(DB::raw('total_amount - paid_amount'))
                    - PaymentOut::where('party_id', $p->id)->where('company_id', $companyId)->sum('total_amount')
                    - DebitNote::where('party_id', $p->id)->where('company_id', $companyId)->sum('total_amount');

                $p->net = (float)($p->opening_balance ?? 0) + $receivable - $payable;
                return $p;
            });

        $totalReceivable = $parties->where('net', '>', 0)->sum('net');
        $totalPayable    = $parties->where('net', '<', 0)->sum(fn($p) => abs($p->net));

        // Auto-select first party if none chosen
        if (!$selectedId && $parties->isNotEmpty()) {
            $selectedId = $parties->first()->id;
        }

        $selectedParty   = null;
        $transactions    = [];
        $periodOpeningBal = 0;

        if ($selectedId) {
            $selectedParty = Party::where('company_id', $companyId)->find($selectedId);
        }

        return view('parties.index', compact(
            'parties', 'totalReceivable', 'totalPayable',
            'selectedId', 'selectedParty', 'transactions', 'periodOpeningBal'
        ));
    }


    public function store(Request $request)
    {
        $v = $request->validate([
            'party_id'             => ['nullable', 'integer'],
            'party_name'           => ['required', 'string', 'max:190'],
            'phone_number'         => ['nullable', 'string', 'max:30'],
            'gstin'                => ['nullable', 'string', 'max:20'],
            'gst_type'             => ['nullable', 'string', 'max:60'],
            'state'                => ['nullable', 'string', 'max:60'],
            'email'                => ['nullable', 'string', 'max:190'],
            'billing_address'      => ['nullable', 'string'],
            'shipping_address'     => ['nullable', 'string'],
            'billing_pincode'      => ['nullable', 'string', 'max:12'],
            'billing_city'         => ['nullable', 'string', 'max:100'],
            'opening_balance'      => ['nullable', 'numeric'],
            'opening_balance_date' => ['nullable', 'date'],
            'credit_limit_type'    => ['nullable', 'in:no_limit,custom'],
            'credit_limit'         => ['nullable', 'numeric'],
            'additional_field_4_format' => ['nullable', 'string', 'max:20'],
        ], ['party_name.required' => 'Party Name is required.']);

        $creditType = $v['credit_limit_type'] ?? 'no_limit';

        $data = [
            'party_name'           => trim($v['party_name']),
            'phone_number'         => trim($v['phone_number'] ?? ''),
            'gstin'                => trim($v['gstin'] ?? ''),
            'gst_type'             => trim($v['gst_type'] ?? '') ?: 'Unregistered/Consumer',
            'state'                => trim($v['state'] ?? ''),
            'email'                => trim($v['email'] ?? ''),
            'billing_address'      => trim($v['billing_address'] ?? ''),
            'shipping_address'     => trim($v['shipping_address'] ?? ''),
            'billing_pincode'      => trim($v['billing_pincode'] ?? ''),
            'billing_city'         => trim($v['billing_city'] ?? ''),
            'opening_balance'      => (float) ($v['opening_balance'] ?? 0),
            'opening_balance_date' => $v['opening_balance_date'] ?? now()->toDateString(),
            'credit_limit_type'    => $creditType,
            'credit_limit'         => $creditType === 'custom' ? (float) ($v['credit_limit'] ?? 0) : null,
            'additional_field_4_format' => $v['additional_field_4_format'] ?? 'text',
        ];

        // Up to four user-defined fields, each stored as "name|||value" only when enabled.
        foreach ([1, 2, 3, 4] as $n) {
            $enabled = $request->boolean("additional_field_{$n}_enabled");
            $name = trim((string) $request->input("additional_field_{$n}_name", ''));
            $val  = trim((string) $request->input("additional_field_{$n}_value", ''));
            $data["additional_field_{$n}"] = ($enabled && ($name !== '' || $val !== '')) ? "{$name}|||{$val}" : null;
        }

        if (!empty($v['party_id'])) {
            $party = Party::findOrFail((int) $v['party_id']);      // company-scoped
            $party->update($data);
        } else {
            $party = Party::create($data + ['user_id' => $request->user()->id]);
        }

        // Modal quick-add on the invoice screens expects JSON.
        if ($request->boolean('ajax_request') || $request->expectsJson()) {
            return response()->json(['success' => true, 'party' => [
                'id' => $party->id, 'party_name' => $party->party_name,
                'phone_number' => $party->phone_number, 'net_balance' => $party->opening_balance,
            ]]);
        }

        return $request->input('save_action') === 'save_new'
            ? redirect()->route('party-new', ['added' => 1])
            : redirect()->route('parties', ['party_id' => $party->id, 'added' => 1]);
    }

    public function create(Request $request)
    {
        $companyId = session('company_id');
        $party = null;
        if ($request->has('id')) {
            $party = Party::where('company_id', $companyId)->find($request->id);
        }
        return view('parties.form', compact('party'));
    }

    /** party_ledger.php — Party Ledger Statement */
    public function partyLedger(Request $request)
    {
        $companyId = session('company_id');
        $partyId   = $request->input('party_id');
        $from      = $request->input('from', now()->startOfMonth()->toDateString());
        $to        = $request->input('to', now()->endOfMonth()->toDateString());
        $activePage = 'partydetails';

        $parties = Party::where('company_id', $companyId)->orderBy('party_name')->get();
        $selectedParty = $partyId ? $parties->firstWhere('id', $partyId) : $parties->first();

        $transactions = collect();
        $openingBalance = 0;
        $totalDebit = 0;
        $totalCredit = 0;
        $closingBalance = 0;

        if ($selectedParty) {
            // Calculate opening balance prior to $from date
            $initBal = (float)($selectedParty->opening_balance ?? 0);
            $prevSales = Sale::where('party_id', $selectedParty->id)->where('company_id', $companyId)->where('invoice_date', '<', $from)->sum('total_amount');
            $prevPayIn = PaymentIn::where('party_id', $selectedParty->id)->where('company_id', $companyId)->where('payment_date', '<', $from)->sum('total_received');
            $prevCred  = CreditNote::where('party_id', $selectedParty->id)->where('company_id', $companyId)->where('return_date', '<', $from)->sum('total_amount');
            $prevPurch = Purchase::where('party_id', $selectedParty->id)->where('company_id', $companyId)->where('bill_date', '<', $from)->sum('total_amount');
            $prevPayOut= PaymentOut::where('party_id', $selectedParty->id)->where('company_id', $companyId)->where('payment_date', '<', $from)->sum('total_amount');
            $prevDeb   = DebitNote::where('party_id', $selectedParty->id)->where('company_id', $companyId)->where('return_date', '<', $from)->sum('total_amount');

            // Money settled on the invoice/bill itself (cash sales, paid bills) has no separate payment record.
            $prevSalesPaid = Sale::where('party_id', $selectedParty->id)->where('company_id', $companyId)->where('invoice_date', '<', $from)->sum('paid_amount');
            $prevPurchPaid = Purchase::where('party_id', $selectedParty->id)->where('company_id', $companyId)->where('bill_date', '<', $from)->sum('paid_amount');

            $openingBalance = $initBal + ($prevSales + $prevPayOut + $prevDeb + $prevPurchPaid) - ($prevPurch + $prevPayIn + $prevCred + $prevSalesPaid);

            // Fetch transactions in range
            $sales = Sale::where('party_id', $selectedParty->id)->where('company_id', $companyId)->whereBetween('invoice_date', [$from, $to])->get()->flatMap(fn($s) => array_values(array_filter([
                ['date' => $s->invoice_date, 'type' => 'Sale Invoice', 'voucher_no' => $s->invoice_number, 'debit' => (float)$s->total_amount, 'credit' => 0, 'notes' => $s->notes],
                (float)$s->paid_amount > 0
                    ? ['date' => $s->invoice_date, 'type' => 'Received with Invoice', 'voucher_no' => $s->invoice_number, 'debit' => 0, 'credit' => (float)$s->paid_amount, 'notes' => null]
                    : null,
            ])));

            $purchases = Purchase::where('party_id', $selectedParty->id)->where('company_id', $companyId)->whereBetween('bill_date', [$from, $to])->get()->flatMap(fn($p) => array_values(array_filter([
                ['date' => $p->bill_date, 'type' => 'Purchase Bill', 'voucher_no' => $p->bill_number, 'debit' => 0, 'credit' => (float)$p->total_amount, 'notes' => $p->notes],
                (float)$p->paid_amount > 0
                    ? ['date' => $p->bill_date, 'type' => 'Paid with Bill', 'voucher_no' => $p->bill_number, 'debit' => (float)$p->paid_amount, 'credit' => 0, 'notes' => null]
                    : null,
            ])));

            $paymentsIn = PaymentIn::where('party_id', $selectedParty->id)->where('company_id', $companyId)->whereBetween('payment_date', [$from, $to])->get()->map(fn($pi) => [
                'date' => $pi->payment_date, 'type' => 'Payment Received', 'voucher_no' => $pi->receipt_no ?? ('PAYIN-'.$pi->id), 'debit' => 0, 'credit' => (float)$pi->total_received, 'notes' => $pi->notes
            ]);

            $paymentsOut = PaymentOut::where('party_id', $selectedParty->id)->where('company_id', $companyId)->whereBetween('payment_date', [$from, $to])->get()->map(fn($po) => [
                'date' => $po->payment_date, 'type' => 'Payment Out', 'voucher_no' => $po->receipt_no ?? ('PAYOUT-'.$po->id), 'debit' => (float)$po->total_amount, 'credit' => 0, 'notes' => $po->notes
            ]);

            $creditNotes = CreditNote::where('party_id', $selectedParty->id)->where('company_id', $companyId)->whereBetween('return_date', [$from, $to])->get()->map(fn($cn) => [
                'date' => $cn->return_date, 'type' => 'Credit Note (Return)', 'voucher_no' => $cn->return_no, 'debit' => 0, 'credit' => (float)$cn->total_amount, 'notes' => $cn->notes
            ]);

            $debitNotes = DebitNote::where('party_id', $selectedParty->id)->where('company_id', $companyId)->whereBetween('return_date', [$from, $to])->get()->map(fn($dn) => [
                'date' => $dn->return_date, 'type' => 'Debit Note (Return)', 'voucher_no' => $dn->return_no, 'debit' => (float)$dn->total_amount, 'credit' => 0, 'notes' => $dn->notes
            ]);

            $transactions = $sales->concat($purchases)->concat($paymentsIn)->concat($paymentsOut)->concat($creditNotes)->concat($debitNotes)
                ->sortBy('date')
                ->values();

            // Calculate running balance
            $running = $openingBalance;
            $txList = [];
            foreach ($transactions as $tx) {
                $running = $running + $tx['debit'] - $tx['credit'];
                $tx['running_balance'] = $running;
                $txList[] = $tx;
                $totalDebit += $tx['debit'];
                $totalCredit += $tx['credit'];
            }
            $transactions = collect($txList);
            $closingBalance = $running;
        }

        return view('parties.ledger', compact(
            'parties', 'selectedParty', 'from', 'to', 'openingBalance',
            'transactions', 'totalDebit', 'totalCredit', 'closingBalance', 'activePage'
        ));
    }

    /** customer_credit_score.php — Customer Credit Rating */
    public function creditScore(Request $request)
    {
        $companyId = session('company_id');
        $search    = trim($request->input('search', ''));
        $activePage = 'partydetails';

        $parties = Party::where('company_id', $companyId)
            ->when($search !== '', fn($q) => $q->where('party_name', 'LIKE', "%{$search}%"))
            ->orderBy('party_name')
            ->get();

        $partyScores = [];
        $totalScored = 0;
        $avgScoreSum = 0;
        $highRiskCount = 0;

        foreach ($parties as $p) {
            $salesCount = Sale::where('party_id', $p->id)->where('company_id', $companyId)->count();
            $totalSales = (float)Sale::where('party_id', $p->id)->where('company_id', $companyId)->sum('total_amount');
            $totalPaid  = (float)Sale::where('party_id', $p->id)->where('company_id', $companyId)->sum('paid_amount')
                        + (float)PaymentIn::where('party_id', $p->id)->where('company_id', $companyId)->sum('total_received');

            $receivable = max(0, $totalSales - $totalPaid);
            $limit      = (float)($p->credit_limit ?? 0);
            $limitType  = $p->credit_limit_type ?? 'no_limit';

            // Calculate Credit Rating Score (Scale 300 - 850)
            $score = 650; // base score

            // Payment ratio bonus/penalty
            $payRatio = $totalSales > 0 ? min(1.0, $totalPaid / $totalSales) : 1.0;
            $score += ($payRatio - 0.5) * 200; // -100 to +100

            // Sales history volume bonus
            if ($salesCount > 10) $score += 50;
            elseif ($salesCount > 5) $score += 25;
            elseif ($salesCount === 0) $score -= 30;

            // Credit Limit utilization penalty if custom limit set
            if ($limitType === 'custom' && $limit > 0) {
                $utilization = ($receivable / $limit) * 100;
                if ($utilization > 100) $score -= 100;
                elseif ($utilization > 80) $score -= 50;
                elseif ($utilization < 50) $score += 30;
            }

            // Clamp score between 300 and 850
            $score = (int)max(300, min(850, round($score)));

            // Risk Category
            if ($score >= 750) {
                $grade = 'AAA - Excellent';
                $badgeBg = '#10b981';
                $recommendation = 'Safe for extended credit terms (30-60 days).';
            } elseif ($score >= 650) {
                $grade = 'AA - Good';
                $badgeBg = '#3b82f6';
                $recommendation = 'Normal credit terms appropriate.';
            } elseif ($score >= 550) {
                $grade = 'B - Moderate Risk';
                $badgeBg = '#f59e0b';
                $recommendation = 'Monitor receivables closely & issue reminders.';
            } else {
                $grade = 'C - High Risk';
                $badgeBg = '#ef4444';
                $recommendation = 'Require upfront payment or Cash-on-Delivery.';
                $highRiskCount++;
            }

            $partyScores[] = [
                'party'          => $p,
                'total_sales'    => $totalSales,
                'total_paid'     => $totalPaid,
                'receivable'     => $receivable,
                'credit_limit'   => $limit,
                'limit_type'     => $limitType,
                'sales_count'    => $salesCount,
                'score'          => $score,
                'grade'          => $grade,
                'badge_bg'       => $badgeBg,
                'recommendation' => $recommendation,
            ];

            $totalScored++;
            $avgScoreSum += $score;
        }

        $avgScore = $totalScored > 0 ? (int)round($avgScoreSum / $totalScored) : 700;

        return view('parties.credit-score', compact(
            'partyScores', 'search', 'totalScored', 'avgScore', 'highRiskCount', 'activePage'
        ));
    }
}

