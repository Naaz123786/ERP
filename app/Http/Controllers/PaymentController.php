<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Party;
use App\Models\PaymentIn;
use App\Models\PaymentOut;
use App\Models\PaymentType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    // ==========================================
    // 1. PAYMENT IN (Receipts)
    // ==========================================
    public function inIndex(Request $request)
    {
        $companyId = session('company_id');
        $userId    = auth()->id();

        $userCompanies = Company::where('user_id', $userId)->orderBy('company_name')->get();
        $companyIds    = $userCompanies->pluck('id')->toArray() ?: [$companyId];

        $firm = $request->input('firm', (string)$companyId);
        if ($firm !== 'all' && in_array((int)$firm, $companyIds)) {
            $filterIds = [(int)$firm];
        } else {
            $firm      = 'all';
            $filterIds = $companyIds;
        }

        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate   = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        $dateFilter = $request->input('date_filter', 'This Month');

        $query = PaymentIn::whereIn('company_id', $filterIds)
            ->with(['party'])
            ->orderBy('payment_date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('receipt_no', 'like', "%{$s}%")
                  ->orWhereHas('party', fn($pq) => $pq->where('party_name', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('payment_date', [$startDate, $endDate]);
        }

        $totalReceived = (clone $query)->sum('total_received');
        $totalCount    = (clone $query)->count();

        $payments = $query->paginate(20)->withQueryString();

        return view('payments.in-list', compact(
            'payments', 'totalReceived', 'totalCount', 'userCompanies',
            'firm', 'startDate', 'endDate', 'dateFilter'
        ));
    }

    public function inCreate(Request $request)
    {
        $companyId = session('company_id');
        $id        = $request->input('id');
        $payment   = $id ? PaymentIn::where('company_id', $companyId)->find($id) : null;
        $parties   = Party::where('company_id', $companyId)->orderBy('party_name')->get();
        $bankAccounts = PaymentType::where('company_id', $companyId)->orderBy('type_name')->get();

        return view('payments.in-form', compact('payment', 'parties', 'bankAccounts'));
    }

    public function inStore(Request $request)
    {
        $companyId = session('company_id');

        $validated = $request->validate([
            'id'             => 'nullable|integer',
            'party_id'       => 'nullable|integer',
            'receipt_no'     => 'nullable|string|max:255',
            'payment_date'   => 'required|date',
            'total_received' => 'required|numeric|min:0.01',
            'description'    => 'nullable|string',
        ]);

        $data = [
            'party_id'       => $validated['party_id'] ?? null,
            'receipt_no'     => $validated['receipt_no'] ?? ('RCP-' . date('ymd') . rand(10,99)),
            'payment_date'   => $validated['payment_date'],
            'total_received' => $validated['total_received'],
            'description'    => $validated['description'] ?? null,
        ];

        if (!empty($validated['id'])) {
            PaymentIn::where('company_id', $companyId)->findOrFail($validated['id'])->update($data);
            return redirect()->route('payments-in-list')->with('success', 'Payment In receipt updated successfully.');
        }

        PaymentIn::create($data + [
            'company_id' => $companyId,
            'user_id'    => auth()->id(),
        ]);

        if ($request->input('action') === 'save_and_new') {
            return redirect()->route('payment-in-new')->with('success', 'Payment In receipt recorded successfully.');
        }

        return redirect()->route('payments-in-list')->with('success', 'Payment In receipt recorded successfully.');
    }

    // ==========================================
    // 2. PAYMENT OUT (Vouchers)
    // ==========================================
    public function outIndex(Request $request)
    {
        $companyId = session('company_id');
        $userId    = auth()->id();

        $userCompanies = Company::where('user_id', $userId)->orderBy('company_name')->get();
        $companyIds    = $userCompanies->pluck('id')->toArray() ?: [$companyId];

        $firm = $request->input('firm', (string)$companyId);
        if ($firm !== 'all' && in_array((int)$firm, $companyIds)) {
            $filterIds = [(int)$firm];
        } else {
            $firm      = 'all';
            $filterIds = $companyIds;
        }

        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate   = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        $dateFilter = $request->input('date_filter', 'This Month');

        $query = PaymentOut::whereIn('company_id', $filterIds)
            ->with(['party'])
            ->orderBy('payment_date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('receipt_no', 'like', "%{$s}%")
                  ->orWhereHas('party', fn($pq) => $pq->where('party_name', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('payment_date', [$startDate, $endDate]);
        }

        $totalPaid  = (clone $query)->sum('total_amount');
        $totalCount = (clone $query)->count();

        $payments = $query->paginate(20)->withQueryString();

        return view('payments.out-list', compact(
            'payments', 'totalPaid', 'totalCount', 'userCompanies',
            'firm', 'startDate', 'endDate', 'dateFilter'
        ));
    }

    public function outCreate(Request $request)
    {
        $companyId = session('company_id');
        $id        = $request->input('id');
        $payment   = $id ? PaymentOut::where('company_id', $companyId)->find($id) : null;
        $parties   = Party::where('company_id', $companyId)->orderBy('party_name')->get();
        $bankAccounts = PaymentType::where('company_id', $companyId)->orderBy('type_name')->get();

        return view('payments.out-form', compact('payment', 'parties', 'bankAccounts'));
    }

    public function outStore(Request $request)
    {
        $companyId = session('company_id');

        $validated = $request->validate([
            'id'           => 'nullable|integer',
            'party_id'     => 'nullable|integer',
            'receipt_no'   => 'nullable|string|max:255',
            'payment_date' => 'required|date',
            'payment_type' => 'nullable|string|max:255',
            'total_amount' => 'required|numeric|min:0.01',
            'description'  => 'nullable|string',
        ]);

        $data = [
            'party_id'     => $validated['party_id'] ?? null,
            'receipt_no'   => $validated['receipt_no'] ?? ('VCH-' . date('ymd') . rand(10,99)),
            'payment_date' => $validated['payment_date'],
            'payment_type' => $validated['payment_type'] ?? 'Cash',
            'total_amount' => $validated['total_amount'],
            'description'  => $validated['description'] ?? null,
        ];

        if (!empty($validated['id'])) {
            PaymentOut::where('company_id', $companyId)->findOrFail($validated['id'])->update($data);
            return redirect()->route('payment-out-list')->with('success', 'Payment Out voucher updated successfully.');
        }

        PaymentOut::create($data + [
            'company_id' => $companyId,
            'user_id'    => auth()->id(),
        ]);

        return redirect()->route('payment-out-list')->with('success', 'Payment Out voucher recorded successfully.');
    }

    // ==========================================
    // 3. CASH & BANK OVERVIEW
    // ==========================================
    public function cashBank(Request $request)
    {
        $companyId = session('company_id');

        $paymentIns  = PaymentIn::where('company_id', $companyId)->sum('total_received');
        $paymentOuts = PaymentOut::where('company_id', $companyId)->sum('total_amount');
        $expenses    = DB::table('expenses')->where('company_id', $companyId)->sum('total_amount');

        $cashBalance = $paymentIns - $paymentOuts - $expenses;

        return view('payments.cash-bank', compact('cashBalance', 'paymentIns', 'paymentOuts', 'expenses'));
    }
}
