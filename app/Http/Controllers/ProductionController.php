<?php

namespace App\Http\Controllers;

use App\Models\ProductionEntry;
use App\Models\ProductionItem;
use App\Models\Department;
use App\Models\Item;
use App\Models\Party;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ProductionController extends Controller
{
    public function index(Request $request)
    {
        $companyId = session('company_id');

        // Fetch Production Departments (dept_type != 'manufacturing')
        $departmentsList = Department::where('company_id', $companyId)
            ->where(function ($q) {
                $q->whereNull('dept_type')->orWhere('dept_type', '!=', 'manufacturing');
            })
            ->orderBy('department_name', 'asc')
            ->get();

        // Fetch Products list
        $productsList = Item::where('company_id', $companyId)->orderBy('item_name', 'asc')->get();

        $dropdownOptions = [];
        foreach ($departmentsList as $d) {
            $dropdownOptions[] = [
                'value'   => 'dept_' . $d->id,
                'name'    => $d->department_name,
                'type'    => 'dept',
                'real_id' => $d->id,
            ];
        }
        foreach ($productsList as $p) {
            $dropdownOptions[] = [
                'value'   => 'item_' . $p->id,
                'name'    => $p->item_name,
                'type'    => 'item',
                'real_id' => $p->id,
            ];
        }

        $preselectVal = '';
        if ($request->filled('department_id')) {
            $preselectVal = $request->department_id;
            if (is_numeric($preselectVal)) {
                $preselectVal = 'dept_' . $preselectVal;
            }
        } elseif (!empty($dropdownOptions)) {
            $preselectVal = $dropdownOptions[0]['value'];
        }

        $selectedOpt = null;
        foreach ($dropdownOptions as $opt) {
            if ($opt['value'] === $preselectVal) {
                $selectedOpt = $opt;
                break;
            }
        }

        $query = ProductionEntry::where('company_id', $companyId)
            ->with(['party', 'items.item'])
            ->orderBy('production_date', 'desc')
            ->orderBy('id', 'desc');

        if ($selectedOpt) {
            if ($selectedOpt['type'] === 'dept') {
                $query->where('department_id', $selectedOpt['real_id']);
            } else {
                $query->whereHas('items', function ($iq) use ($selectedOpt) {
                    $iq->where('item_id', $selectedOpt['real_id']);
                });
            }
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('production_no', 'like', "%{$s}%")
                  ->orWhere('entry_number', 'like', "%{$s}%")
                  ->orWhereHas('party', fn($pq) => $pq->where('party_name', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('start_date')) {
            $query->where('production_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('production_date', '<=', $request->end_date);
        }

        $productions = $query->paginate(25)->withQueryString();

        $totalQty = ProductionEntry::where('company_id', $companyId)
            ->when($selectedOpt && $selectedOpt['type'] === 'dept', fn($q) => $q->where('department_id', $selectedOpt['real_id']))
            ->sum('total_qty') ?: 0;

        $totalDamageQty = ProductionEntry::where('company_id', $companyId)
            ->when($selectedOpt && $selectedOpt['type'] === 'dept', fn($q) => $q->where('department_id', $selectedOpt['real_id']))
            ->sum('total_damage_qty') ?: 0;

        return view('production.list', compact(
            'productions', 'departmentsList', 'productsList', 'dropdownOptions',
            'preselectVal', 'selectedOpt', 'totalQty', 'totalDamageQty'
        ));
    }

    public function create(Request $request)
    {
        $companyId = session('company_id');
        $parties   = Party::where('company_id', $companyId)->orderBy('party_name')->get();
        $items     = Item::where('company_id', $companyId)->orderBy('item_name')->get();
        $departments = Department::where('company_id', $companyId)
            ->where(function ($q) {
                $q->whereNull('dept_type')->orWhere('dept_type', '!=', 'manufacturing');
            })
            ->orderBy('department_name')->get();

        $production = null;
        if ($request->has('id')) {
            $production = ProductionEntry::where('company_id', $companyId)->with('items')->find($request->id);
        }

        return view('production.form', compact('parties', 'items', 'departments', 'production'));
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'production_no'   => 'nullable|string|max:60',
            'entry_number'    => 'nullable|string|max:60',
            'production_date' => 'nullable|date',
            'entry_date'      => 'nullable|date',
            'department_id'   => 'nullable|integer',
            'party_id'        => 'nullable|integer',
            'notes'           => 'nullable|string',
            'items'           => 'required|array|min:1',
            'items.*.item_id'  => 'required|integer',
            'items.*.type'     => 'nullable|in:finished,raw',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.rate'     => 'nullable|numeric|min:0',
        ]);

        $companyId = session('company_id');
        $prodNo   = $v['production_no'] ?? $v['entry_number'] ?? ('PE' . str_pad(ProductionEntry::where('company_id', $companyId)->count() + 1, 4, '0', STR_PAD_LEFT));
        $prodDate = $v['production_date'] ?? $v['entry_date'] ?? now()->toDateString();

        DB::transaction(function () use ($request, $v, $companyId, $prodNo, $prodDate) {
            $totalQty = 0;
            $totalAmount = 0;
            foreach ($v['items'] as $it) {
                $qty = (float)$it['quantity'];
                $rate = (float)($it['rate'] ?? 0);
                $totalQty += $qty;
                $totalAmount += ($qty * $rate);
            }

            $entry = ProductionEntry::create([
                'company_id'         => $companyId,
                'user_id'            => $request->user()->id,
                'department_id'      => $v['department_id'] ?? null,
                'entry_number'       => $prodNo,
                'production_no'      => $prodNo,
                'entry_date'         => $prodDate,
                'production_date'    => $prodDate,
                'party_id'           => $v['party_id'] ?? null,
                'total_qty'          => $totalQty,
                'total_amount'       => $totalAmount,
                'total_damage_qty'   => 0,
                'total_damage_amount'=> 0,
                'notes'              => $v['notes'] ?? null,
                'status'             => 'open',
            ]);

            foreach ($v['items'] as $it) {
                $qty = (float)$it['quantity'];
                $rate = (float)($it['rate'] ?? 0);
                $type = $it['type'] ?? 'finished';

                ProductionItem::create([
                    'production_entry_id' => $entry->id,
                    'production_id'       => $entry->id,
                    'item_id'             => $it['item_id'],
                    'type'                => $type,
                    'quantity'            => $qty,
                    'qty'                 => $qty,
                    'rate'                => $rate,
                    'amount'              => ($qty * $rate),
                ]);

                // Stock adjustment: raw reduces stock, finished increases stock
                $itemObj = Item::find($it['item_id']);
                if ($itemObj) {
                    if ($type === 'raw') {
                        $itemObj->decrement('opening_stock', $qty);
                    } else {
                        $itemObj->increment('opening_stock', $qty);
                    }
                }
            }
        });

        return redirect()->route('production-list')->with('success', 'Production entry created successfully.');
    }

    public function destroy($id)
    {
        $companyId = session('company_id');
        $production = ProductionEntry::where('company_id', $companyId)->findOrFail($id);
        $production->delete();

        return redirect()->route('production-list')->with('success', 'Production entry deleted.');
    }
}
