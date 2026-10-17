<?php

namespace App\Http\Controllers;

use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use App\Models\DebitNote;
use App\Models\DebitNoteItem;
use App\Models\Party;
use Illuminate\Http\Request;

class CreditNoteController extends Controller
{
    // ==========================================
    // 1. CREDIT NOTES (Sales Return)
    // ==========================================
    public function creditList(Request $request)
    {
        $companyId = session('company_id');
        $search    = trim($request->input('search', ''));

        $query = CreditNote::where('company_id', $companyId)->with('party');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('return_no', 'like', "%{$search}%")
                  ->orWhere('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('party', fn($pq) => $pq->where('party_name', 'like', "%{$search}%"));
            });
        }

        $notes = $query->orderByRaw('COALESCE(return_date, invoice_date, created_at) DESC')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('notes.credit-list', compact('notes', 'search'));
    }

    public function creditCreate(Request $request)
    {
        $companyId = session('company_id');
        $id        = $request->input('id');
        $note      = $id ? CreditNote::where('company_id', $companyId)->find($id) : null;
        $parties   = Party::where('company_id', $companyId)->orderBy('party_name')->get();

        return view('notes.credit-form', compact('note', 'parties'));
    }

    public function creditStore(Request $request)
    {
        $companyId = session('company_id');
        $userId    = auth()->id();

        // Support party_id or auto-find/create by party_name
        $partyId = $request->input('party_id');
        if (!$partyId && !empty($request->input('party_name'))) {
            $name  = trim($request->input('party_name'));
            $party = Party::where('company_id', $companyId)->whereRaw('LOWER(party_name) = ?', [mb_strtolower($name)])->first()
                  ?? Party::create([
                      'party_name'      => $name,
                      'phone_number'    => trim($request->input('phone_no', '')),
                      'opening_balance' => 0,
                      'company_id'      => $companyId,
                      'user_id'         => $userId,
                  ]);
            $partyId = $party->id;
        }

        // Handle file uploads
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('credit_notes/images', 'public');
        }

        $documentPath = null;
        if ($request->hasFile('document')) {
            $documentPath = $request->file('document')->store('credit_notes/documents', 'public');
        }

        $returnNo    = $request->input('return_no') ?: ('CN-' . time());
        $returnDate  = $request->input('return_date', $request->input('date', date('Y-m-d')));
        $invoiceDate = $request->input('invoice_date');

        // Prepare line items list from both potential formats
        $rawItems = [];
        if ($request->has('items') && is_array($request->input('items'))) {
            foreach ($request->input('items') as $it) {
                if (!empty($it['item_name'])) {
                    $rawItems[] = [
                        'item_name'      => $it['item_name'],
                        'qty'            => (float) ($it['qty'] ?? 1),
                        'unit'           => $it['unit'] ?? 'BAGS',
                        'price_per_unit' => (float) ($it['price_per_unit'] ?? 0),
                        'discount'       => (float) ($it['discount'] ?? 0),
                        'tax'            => (float) ($it['tax'] ?? 0),
                    ];
                }
            }
        } elseif ($request->has('item_name') && is_array($request->input('item_name'))) {
            $names     = $request->input('item_name');
            $qtys      = $request->input('qty', []);
            $units     = $request->input('unit', []);
            $prices    = $request->input('price_per_unit', []);
            $discounts = $request->input('discount', []);
            $taxes     = $request->input('tax', []);

            foreach ($names as $idx => $name) {
                if (!empty(trim($name))) {
                    $rawItems[] = [
                        'item_name'      => trim($name),
                        'qty'            => (float) ($qtys[$idx] ?? 1),
                        'unit'           => $units[$idx] ?? 'BAGS',
                        'price_per_unit' => (float) ($prices[$idx] ?? 0),
                        'discount'       => (float) ($discounts[$idx] ?? 0),
                        'tax'            => (float) ($taxes[$idx] ?? 0),
                    ];
                }
            }
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $companyId, $userId, $partyId, $returnNo, $returnDate, $invoiceDate, $imagePath, $documentPath, $rawItems) {
            $subtotal      = 0;
            $discountTotal = (float) $request->input('discount_total', 0);
            $taxTotal      = (float) $request->input('tax_total', 0);

            foreach ($rawItems as $it) {
                $lineAmt = ($it['qty'] * $it['price_per_unit']) - $it['discount'];
                $subtotal += $lineAmt;
            }

            $totalAmount = (float) $request->input('total_amount', $subtotal);

            $cnData = [
                'party_id'        => $partyId,
                'phone_no'        => $request->input('phone_no'),
                'return_no'       => $returnNo,
                'invoice_number'  => $request->input('invoice_number'),
                'invoice_date'    => $invoiceDate,
                'return_date'     => $returnDate,
                'state_of_supply' => $request->input('state_of_supply'),
                'payment_type'    => $request->input('payment_type', 'Cash'),
                'discount_total'  => $discountTotal,
                'tax_total'       => $taxTotal,
                'round_off'       => (float) $request->input('round_off', 0),
                'total_amount'    => $totalAmount,
                'description'     => $request->input('description'),
            ];

            if ($imagePath) {
                $cnData['image_path'] = $imagePath;
            }
            if ($documentPath) {
                $cnData['document_path'] = $documentPath;
            }

            if ($request->filled('id')) {
                $note = CreditNote::where('company_id', $companyId)->findOrFail($request->input('id'));
                $note->update($cnData);
                $note->items()->delete();
            } else {
                $note = CreditNote::create($cnData + [
                    'company_id' => $companyId,
                    'user_id'    => $userId,
                ]);
            }

            foreach ($rawItems as $it) {
                $lineAmt = ($it['qty'] * $it['price_per_unit']) - $it['discount'];
                \App\Models\CreditNoteItem::create([
                    'credit_note_id'  => $note->id,
                    'item_name'       => $it['item_name'],
                    'qty'             => $it['qty'],
                    'unit'            => $it['unit'],
                    'price_per_unit'  => $it['price_per_unit'],
                    'discount_amount' => $it['discount'],
                    'tax_rate'        => $it['tax'],
                    'row_amount'      => $lineAmt,
                ]);
            }
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Credit Note recorded successfully.',
                'redirect' => route('credit-notes-list'),
            ]);
        }

        return redirect()->route('credit-notes-list')->with('success', 'Credit Note recorded successfully.');
    }

    // ==========================================
    // 2. DEBIT NOTES (Purchase Return)
    // ==========================================
    public function debitList(Request $request)
    {
        $companyId = session('company_id');
        $search    = trim($request->input('search', ''));

        $query = DebitNote::where('company_id', $companyId)->with('party');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('return_no', 'like', "%{$search}%")
                  ->orWhere('bill_number', 'like', "%{$search}%")
                  ->orWhereHas('party', fn($pq) => $pq->where('party_name', 'like', "%{$search}%"));
            });
        }

        $notes = $query->orderByRaw('COALESCE(return_date, bill_date, created_at) DESC')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('notes.debit-list', compact('notes', 'search'));
    }

    public function debitCreate(Request $request)
    {
        $companyId = session('company_id');
        $id        = $request->input('id');
        $note      = $id ? DebitNote::where('company_id', $companyId)->find($id) : null;
        $parties   = Party::where('company_id', $companyId)->orderBy('party_name')->get();

        return view('notes.debit-form', compact('note', 'parties'));
    }

    public function debitStore(Request $request)
    {
        $companyId = session('company_id');
        $userId    = auth()->id();

        // Support party_id or auto-find/create by party_name
        $partyId = $request->input('party_id');
        if (!$partyId && !empty($request->input('party_name'))) {
            $name  = trim($request->input('party_name'));
            $party = Party::where('company_id', $companyId)->whereRaw('LOWER(party_name) = ?', [mb_strtolower($name)])->first()
                  ?? Party::create([
                      'party_name'      => $name,
                      'phone_number'    => trim($request->input('phone_no', '')),
                      'opening_balance' => 0,
                      'company_id'      => $companyId,
                      'user_id'         => $userId,
                  ]);
            $partyId = $party->id;
        }

        // Handle file uploads
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('debit_notes/images', 'public');
        }

        $documentPath = null;
        if ($request->hasFile('document')) {
            $documentPath = $request->file('document')->store('debit_notes/documents', 'public');
        }

        $returnNo   = $request->input('return_no') ?: ('DN-' . time());
        $returnDate = $request->input('return_date', $request->input('date', date('Y-m-d')));
        $billDate   = $request->input('bill_date');

        // Prepare line items list from both potential formats
        $rawItems = [];
        if ($request->has('items') && is_array($request->input('items'))) {
            foreach ($request->input('items') as $it) {
                if (!empty($it['item_name'])) {
                    $rawItems[] = [
                        'item_name'      => $it['item_name'],
                        'qty'            => (float) ($it['qty'] ?? 1),
                        'unit'           => $it['unit'] ?? 'BAGS',
                        'price_per_unit' => (float) ($it['price_per_unit'] ?? 0),
                        'discount'       => (float) ($it['discount'] ?? 0),
                        'tax'            => (float) ($it['tax'] ?? 0),
                    ];
                }
            }
        } elseif ($request->has('item_name') && is_array($request->input('item_name'))) {
            $names     = $request->input('item_name');
            $qtys      = $request->input('qty', []);
            $units     = $request->input('unit', []);
            $prices    = $request->input('price_per_unit', []);
            $discounts = $request->input('discount', []);
            $taxes     = $request->input('tax', []);

            foreach ($names as $idx => $name) {
                if (!empty(trim($name))) {
                    $rawItems[] = [
                        'item_name'      => trim($name),
                        'qty'            => (float) ($qtys[$idx] ?? 1),
                        'unit'           => $units[$idx] ?? 'BAGS',
                        'price_per_unit' => (float) ($prices[$idx] ?? 0),
                        'discount'       => (float) ($discounts[$idx] ?? 0),
                        'tax'            => (float) ($taxes[$idx] ?? 0),
                    ];
                }
            }
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $companyId, $userId, $partyId, $returnNo, $returnDate, $billDate, $imagePath, $documentPath, $rawItems) {
            $subtotal      = 0;
            $discountTotal = (float) $request->input('discount_total', 0);
            $taxTotal      = (float) $request->input('tax_total', 0);

            foreach ($rawItems as $it) {
                $lineAmt = ($it['qty'] * $it['price_per_unit']) - $it['discount'];
                $subtotal += $lineAmt;
            }

            $totalAmount = (float) $request->input('total_amount', $subtotal);

            $dnData = [
                'party_id'        => $partyId,
                'phone_no'        => $request->input('phone_no'),
                'return_no'       => $returnNo,
                'bill_number'     => $request->input('bill_number'),
                'bill_date'       => $billDate,
                'return_date'     => $returnDate,
                'state_of_supply' => $request->input('state_of_supply'),
                'payment_type'    => $request->input('payment_type', 'Cash'),
                'discount_total'  => $discountTotal,
                'tax_total'       => $taxTotal,
                'round_off'       => (float) $request->input('round_off', 0),
                'total_amount'    => $totalAmount,
                'description'     => $request->input('description'),
            ];

            if ($imagePath) {
                $dnData['image_path'] = $imagePath;
            }
            if ($documentPath) {
                $dnData['document_path'] = $documentPath;
            }

            if ($request->filled('id')) {
                $note = DebitNote::where('company_id', $companyId)->findOrFail($request->input('id'));
                $note->update($dnData);
                $note->items()->delete();
            } else {
                $note = DebitNote::create($dnData + [
                    'company_id' => $companyId,
                    'user_id'    => $userId,
                ]);
            }

            foreach ($rawItems as $it) {
                $lineAmt = ($it['qty'] * $it['price_per_unit']) - $it['discount'];
                \App\Models\DebitNoteItem::create([
                    'debit_note_id'   => $note->id,
                    'item_name'       => $it['item_name'],
                    'qty'             => $it['qty'],
                    'unit'            => $it['unit'],
                    'price_per_unit'  => $it['price_per_unit'],
                    'discount_amount' => $it['discount'],
                    'tax_rate'        => $it['tax'],
                    'row_amount'      => $lineAmt,
                ]);
            }
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Debit Note recorded successfully.',
                'redirect' => route('debit-notes-list'),
            ]);
        }

        return redirect()->route('debit-notes-list')->with('success', 'Debit Note recorded successfully.');
    }
}
