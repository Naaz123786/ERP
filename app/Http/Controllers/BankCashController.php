<?php

namespace App\Http\Controllers;

use App\Models\CashAdjustment;
use App\Models\Cheque;
use App\Models\Expense;
use App\Models\LoanAccount;
use App\Models\Party;
use App\Models\PaymentIn;
use App\Models\PaymentOut;
use App\Models\PaymentType;
use App\Models\Purchase;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BankCashController extends Controller
{
    // ==========================================
    // 1. BANK ACCOUNTS (bank_accounts_list.php)
    // ==========================================
    public function bankAccounts(Request $request)
    {
        $companyId  = session('company_id');
        $search     = trim($request->input('search', ''));
        $activePage = 'cash_bank';

        $query = PaymentType::where('company_id', $companyId);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('type_name', 'LIKE', "%{$search}%")
                  ->orWhere('account_number', 'LIKE', "%{$search}%")
                  ->orWhere('account_holder_name', 'LIKE', "%{$search}%")
                  ->orWhere('ifsc_code', 'LIKE', "%{$search}%");
            });
        }

        $accounts = $query->orderByDesc('is_primary')->orderBy('type_name')->get();

        $totalOpeningBalance = (float)$accounts->sum('opening_balance');
        $primaryAccount = $accounts->where('is_primary', true)->first() ?? $accounts->first();
        $totalAccounts = $accounts->count();
        $totalUpi = $accounts->whereNotNull('ifsc_code')->count();

        return view('cash_bank.bank-accounts', compact(
            'accounts', 'search', 'totalOpeningBalance', 'primaryAccount', 'totalAccounts', 'totalUpi', 'activePage'
        ));
    }

    public function saveBankAccount(Request $request)
    {
        $companyId = session('company_id');

        $validated = $request->validate([
            'id'                   => 'nullable|integer',
            'type_name'            => 'required|string|max:190',
            'account_holder_name'  => 'nullable|string|max:190',
            'account_number'       => 'nullable|string|max:100',
            'ifsc_code'            => 'nullable|string|max:50',
            'upi_id'               => 'nullable|string|max:100',
            'opening_balance'      => 'nullable|numeric',
            'opening_balance_date' => 'nullable|date',
            'as_of_date'           => 'nullable|date',
            'is_primary'           => 'nullable|boolean',
            'print_qr_on_invoice'  => 'nullable|boolean',
            'print_bank_details'   => 'nullable|boolean',
        ]);

        $isPrimary = !empty($validated['is_primary']);

        if ($isPrimary) {
            PaymentType::where('company_id', $companyId)->update(['is_primary' => false]);
        }

        $data = [
            'type_name'            => $validated['type_name'],
            'account_holder_name'  => $validated['account_holder_name'] ?? null,
            'account_number'       => $validated['account_number'] ?? null,
            'ifsc_code'            => $validated['ifsc_code'] ?? null,
            'upi_id'               => $validated['upi_id'] ?? null,
            'opening_balance'      => (float)($validated['opening_balance'] ?? 0),
            'opening_balance_date' => $validated['opening_balance_date'] ?? $validated['as_of_date'] ?? date('Y-m-d'),
            'is_primary'           => $isPrimary,
            'print_qr_on_invoice'  => !empty($validated['print_qr_on_invoice']),
            'print_bank_details'   => !empty($validated['print_bank_details']),
        ];

        if (!empty($validated['id'])) {
            $account = PaymentType::where('company_id', $companyId)->findOrFail($validated['id']);
            $account->update($data);
            return redirect()->route('bank-accounts-list')->with('success', 'Bank account updated successfully.');
        }

        PaymentType::create($data + ['company_id' => $companyId]);
        return redirect()->route('bank-accounts-list')->with('success', 'Bank account added successfully.');
    }

    public function deleteBankAccount($id)
    {
        $companyId = session('company_id');
        PaymentType::where('company_id', $companyId)->findOrFail($id)->delete();

        return redirect()->route('bank-accounts-list')->with('success', 'Bank account removed.');
    }

    // ==========================================
    // 3. CASH IN HAND (cash_in_hand.php)
    // ==========================================
    public function cashInHand(Request $request)
    {
        $companyId  = session('company_id');
        $range      = $request->input('range', 'this_month');
        $activePage = 'cash_bank';

        $today = Carbon::today();
        [$from, $to] = match ($range) {
            'today'      => [$today->toDateString(), $today->toDateString()],
            'this_month' => [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()],
            'last_month' => [$today->copy()->subMonth()->startOfMonth()->toDateString(), $today->copy()->subMonth()->endOfMonth()->toDateString()],
            'this_year'  => [$today->copy()->startOfYear()->toDateString(), $today->copy()->endOfYear()->toDateString()],
            default      => [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()],
        };

        // Inflows
        $salesList = Sale::with('party')->where('company_id', $companyId)->where('payment_type', 'Cash')->get();
        $cashSales = (float)$salesList->sum('paid_amount');

        $paymentInsList = PaymentIn::with('party')->where('company_id', $companyId)->get();
        $cashPaymentIn = (float)$paymentInsList->sum('total_received');

        $adjustmentsList = CashAdjustment::where('company_id', $companyId)->get();
        $cashAdjustmentsIn = (float)$adjustmentsList->where('adjustment_type', 'Add Cash')->sum('amount');
        $totalInflow = $cashSales + $cashPaymentIn + $cashAdjustmentsIn;

        // Outflows
        $purchasesList = Purchase::with('party')->where('company_id', $companyId)->where('payment_type', 'Cash')->get();
        $cashPurchases = (float)$purchasesList->sum('paid_amount');

        $paymentOutsList = PaymentOut::with('party')->where('company_id', $companyId)->where('payment_type', 'Cash')->get();
        $cashPaymentOut = (float)$paymentOutsList->sum('total_amount');

        $expensesList = Expense::where('company_id', $companyId)->where('payment_type', 'Cash')->get();
        $cashExpenses = (float)$expensesList->sum('total_amount');

        $cashAdjustmentsOut = (float)$adjustmentsList->where('adjustment_type', 'Reduce Cash')->sum('amount');
        $totalOutflow = $cashPurchases + $cashPaymentOut + $cashExpenses + $cashAdjustmentsOut;

        $netCash = $totalInflow - $totalOutflow;

        // Build combined transactions list
        $transactions = collect();

        foreach ($salesList as $s) {
            $transactions->push([
                'type'   => 'Sale',
                'name'   => $s->party->party_name ?? 'Walk-in Customer',
                'date'   => $s->invoice_date,
                'amount' => (float)$s->paid_amount,
            ]);
        }

        foreach ($paymentOutsList as $po) {
            $transactions->push([
                'type'   => 'Payment-Out',
                'name'   => $po->party->party_name ?? '—',
                'date'   => $po->payment_date,
                'amount' => (float)$po->total_amount,
            ]);
        }

        foreach ($paymentInsList as $pi) {
            $transactions->push([
                'type'   => 'Payment-In',
                'name'   => $pi->party->party_name ?? '—',
                'date'   => $pi->payment_date,
                'amount' => (float)$pi->total_received,
            ]);
        }

        foreach ($purchasesList as $pu) {
            $transactions->push([
                'type'   => 'Purchase',
                'name'   => $pu->party->party_name ?? '—',
                'date'   => $pu->bill_date,
                'amount' => (float)$pu->paid_amount,
            ]);
        }

        foreach ($expensesList as $ex) {
            $transactions->push([
                'type'   => 'Expense',
                'name'   => $ex->category->category_name ?? 'Expense',
                'date'   => $ex->expense_date,
                'amount' => (float)$ex->total_amount,
            ]);
        }

        foreach ($adjustmentsList as $ad) {
            $transactions->push([
                'type'   => $ad->adjustment_type,
                'name'   => $ad->description ?: 'Cash Adjustment',
                'date'   => $ad->adjustment_date,
                'amount' => (float)$ad->amount,
            ]);
        }

        $transactions = $transactions->sortByDesc('date')->values();

        return view('cash_bank.cash-in-hand', compact(
            'cashSales', 'cashPaymentIn', 'cashAdjustmentsIn', 'totalInflow',
            'cashPurchases', 'cashPaymentOut', 'cashExpenses', 'cashAdjustmentsOut', 'totalOutflow',
            'netCash', 'transactions', 'adjustmentsList', 'range', 'from', 'to', 'activePage'
        ));
    }

    public function saveCashAdjustment(Request $request)
    {
        $companyId = session('company_id');

        $validated = $request->validate([
            'adjustment_type' => 'required|in:Add Cash,Reduce Cash',
            'amount'          => 'required|numeric|min:0.01',
            'adjustment_date' => 'required|date',
            'description'     => 'nullable|string|max:255',
        ]);

        CashAdjustment::create([
            'company_id'      => $companyId,
            'user_id'         => auth()->id(),
            'adjustment_type' => $validated['adjustment_type'],
            'amount'          => $validated['amount'],
            'adjustment_date' => $validated['adjustment_date'],
            'description'     => $validated['description'] ?? null,
        ]);

        return redirect()->route('cash-in-hand')->with('success', 'Cash adjustment entry recorded.');
    }

    // ==========================================
    // 4. CHEQUES (cheques_list.php)
    // ==========================================
    public function cheques(Request $request)
    {
        $companyId  = session('company_id');
        $type       = $request->input('type', 'all'); // 'Received', 'Issued', 'all'
        $status     = $request->input('status', 'all'); // 'Pending', 'Cleared', 'Bounced', 'all'
        $search     = trim($request->input('search', ''));
        $activePage = 'cash_bank';

        $query = Cheque::with('party')->where('company_id', $companyId);

        if ($type !== 'all') {
            $query->where('cheque_type', $type);
        }
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('cheque_number', 'LIKE', "%{$search}%")
                  ->orWhere('bank_name', 'LIKE', "%{$search}%")
                  ->orWhereHas('party', fn($pq) => $pq->where('party_name', 'LIKE', "%{$search}%"));
            });
        }

        $cheques = $query->orderByDesc('cheque_date')->get();

        $parties = Party::where('company_id', $companyId)->orderBy('party_name')->get();

        $totalCheques  = Cheque::where('company_id', $companyId)->count();
        $totalAmount   = (float)Cheque::where('company_id', $companyId)->sum('amount');
        $pendingAmount = (float)Cheque::where('company_id', $companyId)->where('status', 'Pending')->sum('amount');
        $clearedAmount = (float)Cheque::where('company_id', $companyId)->where('status', 'Cleared')->sum('amount');

        return view('cash_bank.cheques', compact(
            'cheques', 'parties', 'type', 'status', 'search',
            'totalCheques', 'totalAmount', 'pendingAmount', 'clearedAmount', 'activePage'
        ));
    }

    public function saveCheque(Request $request)
    {
        $companyId = session('company_id');

        $validated = $request->validate([
            'cheque_type'   => 'required|in:Received,Issued',
            'cheque_number' => 'required|string|max:50',
            'party_id'      => 'nullable|integer',
            'bank_name'     => 'nullable|string|max:100',
            'amount'        => 'required|numeric|min:1',
            'cheque_date'   => 'required|date',
            'status'        => 'required|in:Pending,Cleared,Bounced,Cancelled',
            'description'   => 'nullable|string',
        ]);

        Cheque::create([
            'company_id'    => $companyId,
            'cheque_type'   => $validated['cheque_type'],
            'cheque_number' => $validated['cheque_number'],
            'party_id'      => $validated['party_id'] ?? null,
            'bank_name'     => $validated['bank_name'] ?? null,
            'amount'        => $validated['amount'],
            'cheque_date'   => $validated['cheque_date'],
            'status'        => $validated['status'],
            'description'   => $validated['description'] ?? null,
        ]);

        return redirect()->route('cheques-list')->with('success', 'Cheque recorded successfully.');
    }

    public function updateChequeStatus(Request $request)
    {
        $companyId = session('company_id');
        $id        = $request->input('id');
        $status    = $request->input('status');

        $cheque = Cheque::where('company_id', $companyId)->findOrFail($id);
        $cheque->update(['status' => $status]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('cheques-list')->with('success', "Cheque #{$cheque->cheque_number} marked as {$status}.");
    }

    // ==========================================
    // 5. LOAN ACCOUNTS (loan_accounts_list.php)
    // ==========================================
    public function loanAccounts(Request $request)
    {
        $companyId  = session('company_id');
        $search     = trim($request->input('search', ''));
        $activePage = 'cash_bank';

        $query = LoanAccount::where('company_id', $companyId);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('account_name', 'LIKE', "%{$search}%")
                  ->orWhere('lender_bank', 'LIKE', "%{$search}%")
                  ->orWhere('account_number', 'LIKE', "%{$search}%");
            });
        }

        $loans = $query->orderBy('account_name')->get();

        $totalBalance = (float)$loans->sum('current_balance');
        $totalLoans   = $loans->count();
        $lendersCount = $loans->pluck('lender_bank')->filter()->unique()->count();
        $bankAccounts = PaymentType::where('company_id', $companyId)->orderBy('type_name')->pluck('type_name');

        return view('cash_bank.loan-accounts', compact(
            'loans', 'search', 'totalBalance', 'totalLoans', 'lendersCount', 'bankAccounts', 'activePage'
        ));
    }

    public function saveLoanAccount(Request $request)
    {
        $companyId = session('company_id');

        $validated = $request->validate([
            'id'                       => 'nullable|integer',
            'account_name'             => 'required|string|max:190',
            'lender_bank'              => 'nullable|string|max:190',
            'account_number'           => 'nullable|string|max:100',
            'current_balance'          => 'required|numeric|min:0',
            'balance_as_of'            => 'nullable|date',
            'loan_received_in'         => 'nullable|string|max:190',
            'interest_rate'            => 'nullable|string|max:50',
            'term_duration_months'     => 'nullable|numeric|min:0',
            'processing_fee'           => 'nullable|string|max:50',
            'processing_fee_paid_from' => 'nullable|string|max:190',
            'description'              => 'nullable|string',
        ]);

        $data = [
            'account_name'             => $validated['account_name'],
            'lender_bank'              => $validated['lender_bank'] ?? null,
            'account_number'           => $validated['account_number'] ?? null,
            'current_balance'          => $validated['current_balance'],
            'balance_as_of'            => $validated['balance_as_of'] ?? date('Y-m-d'),
            'loan_received_in'         => $validated['loan_received_in'] ?? 'Cash',
            'interest_rate'            => $validated['interest_rate'] ?? null,
            'term_duration_months'     => $validated['term_duration_months'] ?? null,
            'processing_fee'           => $validated['processing_fee'] ?? null,
            'processing_fee_paid_from' => $validated['processing_fee_paid_from'] ?? 'Cash',
            'description'              => $validated['description'] ?? null,
        ];

        if (!empty($validated['id'])) {
            LoanAccount::where('company_id', $companyId)->findOrFail($validated['id'])->update($data);
            return redirect()->route('loan-accounts-list')->with('success', 'Loan account updated successfully.');
        }

        LoanAccount::create($data + ['company_id' => $companyId]);
        return redirect()->route('loan-accounts-list')->with('success', 'Loan account created successfully.');
    }

    public function deleteLoanAccount($id)
    {
        $companyId = session('company_id');
        LoanAccount::where('company_id', $companyId)->findOrFail($id)->delete();

        return redirect()->route('loan-accounts-list')->with('success', 'Loan account removed.');
    }
}
