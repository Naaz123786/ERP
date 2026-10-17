<?php

namespace App\Http\Controllers;

use App\Models\Party;
use App\Models\Proforma;
use App\Models\ProformaItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProformaController extends Controller
{
    public function index(Request $request)
    {
        $companyId = session('company_id');

        $query = Proforma::where('company_id', $companyId)->with('party')->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('ref_no', 'like', "%{$s}%")
                  ->orWhereHas('party', fn($pq) => $pq->where('party_name', 'like', "%{$s}%"));
            });
        }

        $proformas = $query->paginate(20)->withQueryString();

        return view('proforma.list', compact('proformas'));
    }

    public function create(Request $request)
    {
        $companyId = session('company_id');
        $id        = $request->input('id');
        $proforma  = $id ? Proforma::where('company_id', $companyId)->with('items')->find($id) : null;
        $parties   = Party::where('company_id', $companyId)->orderBy('party_name')->get();

        return view('proforma.form', compact('proforma', 'parties'));
    }

    public function store(Request $request)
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
            $imagePath = $request->file('image')->store('proformas/images', 'public');
        }

        $documentPath = null;
        if ($request->hasFile('document')) {
            $documentPath = $request->file('document')->store('proformas/documents', 'public');
        }

        $refNo = $request->input('ref_no') ?: ('PRF-' . date('YmdHis'));
        $invoiceDate = $request->input('invoice_date', date('Y-m-d'));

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

        DB::transaction(function () use ($request, $companyId, $userId, $partyId, $refNo, $invoiceDate, $imagePath, $documentPath, $rawItems) {
            $subtotal      = 0;
            $discountTotal = (float) $request->input('discount_total', 0);
            $taxTotal      = (float) $request->input('tax_total', 0);

            foreach ($rawItems as $it) {
                $lineAmt = ($it['qty'] * $it['price_per_unit']) - $it['discount'];
                $subtotal += $lineAmt;
            }

            $totalAmount = (float) $request->input('total_amount', $subtotal);

            $profData = [
                'party_id'         => $partyId,
                'ref_no'           => $refNo,
                'invoice_date'     => $invoiceDate,
                'state_of_supply'  => $request->input('state_of_supply'),
                'subtotal'         => $subtotal,
                'discount_total'   => $discountTotal,
                'tax_total'        => $taxTotal,
                'round_off'        => (float) $request->input('round_off', 0),
                'total_amount'     => $totalAmount,
                'terms_conditions' => $request->input('terms_conditions'),
                'description'      => $request->input('description'),
                'status'           => 'Draft',
            ];

            if ($imagePath) {
                $profData['image_path'] = $imagePath;
            }
            if ($documentPath) {
                $profData['document_path'] = $documentPath;
            }

            if ($request->filled('id')) {
                $proforma = Proforma::where('company_id', $companyId)->findOrFail($request->input('id'));
                $proforma->update($profData);
                $proforma->items()->delete();
            } else {
                $proforma = Proforma::create($profData + [
                    'company_id' => $companyId,
                    'user_id'    => $userId,
                ]);
            }

            foreach ($rawItems as $it) {
                $lineAmt = ($it['qty'] * $it['price_per_unit']) - $it['discount'];
                ProformaItem::create([
                    'proforma_id'     => $proforma->id,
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
                'message'  => 'Proforma invoice saved successfully.',
                'redirect' => route('proformas-list'),
            ]);
        }

        return redirect()->route('proformas-list')->with('success', 'Proforma invoice saved successfully.');
    }
}
