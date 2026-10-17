<?php

namespace App\Http\Controllers;

use App\Models\Estimate;
use App\Models\Party;
use App\Models\Item;
use Illuminate\Http\Request;
use Carbon\Carbon;

class EstimateController extends Controller
{
    public function index(Request $request)
    {
        $companyId = session('company_id');

        $estimates = Estimate::where('company_id', $companyId)
            ->with('party')
            ->orderBy('estimate_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20);

        return view('estimates.list', compact('estimates'));
    }

    public function create(Request $request)
    {
        $companyId = session('company_id');
        $parties   = Party::where('company_id', $companyId)->orderBy('party_name')->get();
        $items     = Item::where('company_id', $companyId)->orderBy('item_name')->get();

        return view('estimates.form', compact('parties', 'items'));
    }

    public function store(Request $request)
    {
        $companyId = session('company_id');
        $userId    = auth()->id();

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

        $refNo = $request->input('ref_no', $request->input('estimate_number', '2'));

        $estimate = Estimate::create([
            'company_id'       => $companyId,
            'user_id'          => $userId,
            'party_id'         => $partyId,
            'estimate_number'  => $refNo,
            'ref_no'           => $refNo,
            'estimate_date'    => $request->input('estimate_date', now()->toDateString()),
            'state_of_supply'  => $request->input('state_of_supply', ''),
            'total_amount'     => (float) $request->input('total_amount', 0),
            'discount_total'   => (float) $request->input('discount_total', 0),
            'tax_total'        => (float) $request->input('tax_total', 0),
            'round_off'        => (float) $request->input('round_off', 0),
            'notes'            => $request->input('terms_conditions', $request->input('notes', '')),
            'terms_conditions' => $request->input('terms_conditions', ''),
            'description'      => $request->input('description', ''),
        ]);

        $itemNames = $request->input('item_name', []);
        $qtys      = $request->input('qty', []);
        $prices    = $request->input('price_per_unit', []);
        $discounts = $request->input('discount', []);
        $taxes     = $request->input('tax', []);
        $units     = $request->input('unit', []);

        foreach ($itemNames as $i => $name) {
            if (empty(trim($name))) continue;
            $qty   = (float) ($qtys[$i] ?? 0);
            $price = (float) ($prices[$i] ?? 0);
            $disc  = (float) ($discounts[$i] ?? 0);
            $gst   = (float) ($taxes[$i] ?? 0);
            $unit  = $units[$i] ?? 'BAGS';

            if (\Illuminate\Support\Facades\Schema::hasTable('estimate_items')) {
                \App\Models\EstimateItem::create([
                    'estimate_id'     => $estimate->id,
                    'item_name'       => trim($name),
                    'quantity'        => $qty,
                    'unit'            => $unit,
                    'rate'            => $price,
                    'discount_amount' => $disc,
                    'gst_rate'        => $gst,
                    'total_amount'    => ($qty * $price) - $disc,
                ]);
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Estimate / Quotation saved successfully!',
                'redirect' => route('estimates-list'),
            ]);
        }

        return redirect()->route('estimates-list')->with('success', 'Estimate / Quotation saved successfully!');
    }
}
