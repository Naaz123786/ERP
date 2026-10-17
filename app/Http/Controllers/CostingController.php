<?php

namespace App\Http\Controllers;

use App\Models\CostingHistory;
use App\Models\CostingItem;
use App\Models\Department;
use App\Models\Item;
use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CostingController extends Controller
{
    /**
     * product_list.php — Manufacturing Departments & BOM Costing Hub
     */
    public function index(Request $request)
    {
        $companyId  = session('company_id');
        $search     = trim($request->input('search', ''));
        $status     = $request->input('status', 'all'); // 'costed', 'uncosted', 'all'
        $activePage = 'product_list';

        // Fetch Manufacturing Departments
        $mfgDeptQuery = Department::where('company_id', $companyId)
            ->where('dept_type', 'manufacturing');

        if ($search !== '') {
            $mfgDeptQuery->where('department_name', 'LIKE', "%{$search}%");
        }

        $mfgDepartments = $mfgDeptQuery->orderBy('department_name', 'asc')->get();

        // Only items that have an explicit CostingHistory BOM formulation appear under product costing
        $costedItemIds = CostingHistory::where('company_id', $companyId)->pluck('item_id')->unique()->toArray();

        $query = Item::where('company_id', $companyId)->whereIn('id', $costedItemIds);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('item_name', 'LIKE', "%{$search}%")
                  ->orWhere('item_code', 'LIKE', "%{$search}%")
                  ->orWhere('category', 'LIKE', "%{$search}%");
            });
        }

        $items = $query->orderBy('item_name', 'asc')->get();

        $costedCount = 0;
        $totalMarginSum = 0;

        $itemsWithCosting = $items->map(function ($it) use ($companyId, &$costedCount, &$totalMarginSum) {
            $latestCost = CostingHistory::where('company_id', $companyId)
                ->where('item_id', $it->id)
                ->orderByDesc('id')
                ->first();

            $unitCost = (float)($latestCost?->per_unit_cost ?? ($it->purchase_price ?: 0));
            $salePrice = (float)($it->sale_price ?: 0);
            $margin = $salePrice > 0 ? ((($salePrice - $unitCost) / $salePrice) * 100) : 0;

            if ($latestCost) {
                $costedCount++;
                $totalMarginSum += $margin;
            }

            return [
                'item'        => $it,
                'latest_cost' => $latestCost,
                'unit_cost'   => $unitCost,
                'sale_price'  => $salePrice,
                'margin'      => $margin,
                'is_costed'   => (bool)$latestCost,
            ];
        });

        $totalStockValue = $mfgDepartments->sum('costing_amount') + $itemsWithCosting->sum('unit_cost');

        return view('costing.products', compact(
            'itemsWithCosting', 'mfgDepartments', 'search', 'status',
            'costedCount', 'totalStockValue',
            'activePage'
        ));
    }

    /**
     * Create Manufacturing Department modal handler
     */
    public function storeDepartment(Request $request)
    {
        $companyId = session('company_id');

        $name = trim($request->input('department_name') ?: $request->input('name') ?: $request->input('dept_name') ?: '');
        if (!$name) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Please enter a department name.'], 422);
            }
            return redirect()->back()->with('error', 'Please enter a department name.');
        }

        $isMfgRoute = $request->is('*ajax-create-mfg-dept*') || $request->is('*ajax_create_mfg_dept*');
        $defaultDeptType = $isMfgRoute ? 'manufacturing' : 'regular';
        $deptType = $request->input('dept_type', $defaultDeptType);

        $dept = Department::create([
            'company_id'      => $companyId,
            'department_name' => $name,
            'dept_type'       => $deptType,
        ]);

        if ($request->wantsJson() || $request->ajax() || $request->has('ajax')) {
            return response()->json([
                'success'       => true,
                'message'       => "Department '{$dept->department_name}' created successfully.",
                'department_id' => $dept->id,
                'department'    => $dept,
                'id'            => $dept->id,
                'name'          => $dept->department_name,
            ]);
        }

        return redirect()->back()->with('success', "Department '{$dept->department_name}' created successfully.");
    }

    /**
     * product_costing.php — Interactive BOM Costing Calculator & Entry
     */
    public function costing(Request $request)
    {
        $companyId  = session('company_id');
        $itemId     = $request->input('item_id');
        $activePage = 'product_costing';

        $allItems = Item::where('company_id', $companyId)->orderBy('item_name')->get();
        $mfgDepartments = Department::where('company_id', $companyId)->where('dept_type', 'manufacturing')->orderBy('department_name')->get();

        $selectedItem = null;
        $latestCosting = null;
        $costingItems = collect();

        if ($itemId) {
            $selectedItem = Item::where('company_id', $companyId)->find($itemId);
            if (!$selectedItem) {
                // Check if itemId is actually a department ID
                $dept = Department::where('company_id', $companyId)->where('dept_type', 'manufacturing')->find($itemId);
                if ($dept) {
                    $selectedItem = (object)[
                        'id' => $dept->id,
                        'item_name' => $dept->department_name,
                        'item_code' => '',
                        'unit' => 'PCS',
                        'hsn_code' => '',
                        'category' => '',
                    ];
                }
            }

            if ($selectedItem) {
                $latestCosting = CostingHistory::where('company_id', $companyId)
                    ->where('item_id', $selectedItem->id)
                    ->with('items')
                    ->orderByDesc('id')
                    ->first();
                if ($latestCosting) {
                    $costingItems = $latestCosting->items;
                }
            }
        } elseif ($allItems->isNotEmpty()) {
            $selectedItem = $allItems->first();
            $latestCosting = CostingHistory::where('company_id', $companyId)
                ->where('item_id', $selectedItem->id)
                ->with('items')
                ->orderByDesc('id')
                ->first();
            if ($latestCosting) {
                $costingItems = $latestCosting->items;
            }
        }

        $rawMaterials = Item::where('company_id', $companyId)->orderBy('item_name')->get();

        // Categories list
        $categoriesList = Category::where('company_id', $companyId)->pluck('category_name')->toArray();
        $defaultCategories = ['Electronics', 'Textile', 'Grocery', 'Stationery', 'Other'];
        $allCategories = array_unique(array_merge($defaultCategories, $categoriesList));

        // Tax Rates list
        $taxRates = ['NONE', 'IGST@0%', 'GST@0%', 'IGST@0.25%', 'GST@0.25%', 'IGST@5%', 'GST@5%', 'IGST@12%', 'GST@12%', 'IGST@18%', 'GST@18%', 'IGST@28%', 'GST@28%'];

        return view('costing.calculator', compact(
            'allItems', 'mfgDepartments', 'selectedItem', 'latestCosting', 'costingItems',
            'rawMaterials', 'allCategories', 'taxRates', 'activePage'
        ));
    }

    /**
     * Store or update BOM Costing calculation
     */
    public function saveCosting(Request $request)
    {
        $companyId = session('company_id');

        $validated = $request->validate([
            'item_id'        => 'nullable|integer',
            'item_name'      => 'nullable|string',
            'output_qty'     => 'required|numeric|min:0.01',
            'costing_date'   => 'required|date',
            'cost_type'      => 'nullable|string',
            'hsn_code'       => 'nullable|string',
            'unit'           => 'nullable|string',
            'category'       => 'nullable|string',
            'item_code'      => 'nullable|string',
            'materials'      => 'required|array|min:1',
            'materials.*.name'     => 'required|string',
            'materials.*.qty'      => 'required|numeric|min:0.001',
            'materials.*.unit'     => 'nullable|string',
            'materials.*.rate'     => 'required|numeric|min:0',
            'materials.*.discount' => 'nullable|numeric|min:0',
            'materials.*.tax_percent' => 'nullable|numeric|min:0',
            'materials.*.amount'   => 'required|numeric|min:0',
            'labor_overhead'       => 'nullable|numeric|min:0',
            'round_off'            => 'nullable|numeric',
            'received_amount'      => 'nullable|numeric|min:0',
        ]);

        $itemId = $validated['item_id'] ?? null;
        $itemName = trim($validated['item_name'] ?? '');

        if (!$itemId && $itemName !== '') {
            $foundItem = Item::where('company_id', $companyId)->where('item_name', $itemName)->first();
            if ($foundItem) {
                $itemId = $foundItem->id;
            } else {
                // Find department
                $foundDept = Department::where('company_id', $companyId)->where('department_name', $itemName)->first();
                if ($foundDept) {
                    $itemId = $foundDept->id;
                }
            }
        }

        if (!$itemId) {
            $itemId = 1; // Fallback default
        }

        $materialSum = 0;
        $totalDiscount = 0;
        foreach ($validated['materials'] as $m) {
            $materialSum += (float)$m['amount'];
            $totalDiscount += (float)($m['discount'] ?? 0);
        }

        $laborOverhead = (float)($validated['labor_overhead'] ?? 0);
        $totalCost = $materialSum + $laborOverhead;
        $roundOff = (float)($validated['round_off'] ?? 0);
        $finalTotal = max(0, $totalCost + $roundOff);
        $outputQty = (float)$validated['output_qty'];
        $perUnitCost = $outputQty > 0 ? ($finalTotal / $outputQty) : 0;

        DB::transaction(function () use ($companyId, $itemId, $validated, $totalCost, $outputQty, $perUnitCost, $totalDiscount) {
            $history = CostingHistory::create([
                'company_id'     => $companyId,
                'item_id'        => $itemId,
                'costing_date'   => $validated['costing_date'],
                'output_qty'     => $outputQty,
                'total_cost'     => $totalCost,
                'per_unit_cost'  => $perUnitCost,
                'total_discount' => $totalDiscount,
                'cost_type'      => $validated['cost_type'] ?? 'Manufacturing',
            ]);

            foreach ($validated['materials'] as $mat) {
                CostingItem::create([
                    'company_id'         => $companyId,
                    'costing_history_id' => $history->id,
                    'item_name'          => $mat['name'],
                    'qty'                => $mat['qty'],
                    'unit'               => $mat['unit'] ?? 'PCS',
                    'rate'               => $mat['rate'],
                    'discount'           => $mat['discount'] ?? 0,
                    'amount'             => $mat['amount'],
                ]);
            }

            // Update item details if item exists
            $item = Item::where('company_id', $companyId)->find($itemId);
            if ($item) {
                $item->update([
                    'purchase_price' => $perUnitCost,
                    'hsn_code'       => $validated['hsn_code'] ?? $item->hsn_code,
                    'unit'           => $validated['unit'] ?? $item->unit,
                    'category'       => $validated['category'] ?? $item->category,
                    'item_code'      => $validated['item_code'] ?? $item->item_code,
                ]);
            } else {
                // Update department
                Department::where('company_id', $companyId)->where('id', $itemId)->update([
                    'costing_amount' => $finalTotal,
                    'purchase_price' => $perUnitCost,
                ]);
            }
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Costing saved successfully!',
                'item_id' => $itemId,
            ]);
        }

        return redirect()->route('product-list')->with('success', "Costing for '{$itemName}' calculated and saved at ₹" . number_format($perUnitCost, 2) . "/unit.");
    }
}
