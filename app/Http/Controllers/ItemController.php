<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Department;
use App\Models\Item;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * add_item.php + item_new.php
 * Create / update products and services (also handles the AJAX inline quick-add from invoice/bill screens).
 */
class ItemController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search', '');
        $catId  = $request->input('category_id', '');

        $query = Item::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('item_name', 'like', "%{$search}%")
                  ->orWhere('item_code', 'like', "%{$search}%")
                  ->orWhere('hsn_code', 'like', "%{$search}%");
            });
        }

        if ($catId) {
            $category = Category::find($catId);
            if ($category) {
                $query->where('category', $category->category_name);
            }
        }

        $items = $query->orderBy('item_name')->get();
        $totalItems = Item::count();
        $lowStockItems = Item::where('opening_qty', '<=', 5)->count();
        $categories = Category::orderBy('category_name')->get();

        return view('items.list', compact('items', 'totalItems', 'lowStockItems', 'search', 'categories', 'catId'));
    }

    public function create(Request $request)
    {
        $units       = Unit::orderBy('unit_name')->get();
        $categories  = Category::orderBy('category_name')->get();
        $departments = Department::orderBy('department_name')->get();

        return view('items.create', [
            'item'        => new Item(),
            'units'       => $units,
            'categories'  => $categories,
            'departments' => $departments,
            'isEdit'      => false,
        ]);
    }

    public function edit(Request $request, int $id)
    {
        $item        = Item::findOrFail($id); // company-scoped via BelongsToCompany
        $units       = Unit::orderBy('unit_name')->get();
        $categories  = Category::orderBy('category_name')->get();
        $departments = Department::orderBy('department_name')->get();

        return view('items.create', [
            'item'        => $item,
            'units'       => $units,
            'categories'  => $categories,
            'departments' => $departments,
            'isEdit'      => true,
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'item_id'              => ['nullable', 'integer'],
            'item_type'            => ['nullable', 'in:product,service'],
            'item_name'            => ['required', 'string', 'max:255'],
            'hsn_code'             => ['nullable', 'string', 'max:50'],
            'unit'                 => ['nullable', 'string', 'max:50'],
            'category'             => ['nullable', 'string', 'max:100'],
            'department_id'        => ['nullable', 'integer'],
            'item_code'            => ['nullable', 'string', 'max:100'],
            'sale_price'           => ['nullable', 'numeric'],
            'sale_price_tax_type'  => ['nullable', 'string', 'max:50'],
            'discount_on_sale'     => ['nullable', 'numeric'],
            'discount_type'        => ['nullable', 'string', 'max:50'],
            'wholesale_price'      => ['nullable', 'numeric'],
            'purchase_price'       => ['nullable', 'numeric'],
            'purchase_price_tax_type' => ['nullable', 'string', 'max:50'],
            'tax_rate'             => ['nullable', 'string', 'max:50'],
            'opening_qty'          => ['nullable', 'numeric'],
            'at_price'             => ['nullable', 'numeric'],
            'as_of_date'           => ['nullable', 'date'],
            'min_stock'            => ['nullable', 'numeric'],
            'location'             => ['nullable', 'string', 'max:100'],
            'item_image'           => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ], [
            'item_name.required'   => 'Item Name is required.',
        ]);

        $itemType = ($v['item_type'] ?? 'product') === 'service' ? 'service' : 'product';

        $data = [
            'item_type'               => $itemType,
            'item_name'               => trim($v['item_name']),
            'hsn_code'                => trim($v['hsn_code'] ?? ''),
            'unit'                    => trim($v['unit'] ?? ''),
            'category'                => trim($v['category'] ?? ''),
            'department_id'           => !empty($v['department_id']) ? (int) $v['department_id'] : null,
            'item_code'               => trim($v['item_code'] ?? ''),
            'sale_price'              => (float) ($v['sale_price'] ?? 0),
            'sale_price_tax_type'     => trim($v['sale_price_tax_type'] ?? 'Without Tax'),
            'discount_on_sale'        => (float) ($v['discount_on_sale'] ?? 0),
            'discount_type'           => trim($v['discount_type'] ?? 'Percentage'),
            'wholesale_price'         => isset($v['wholesale_price']) && $v['wholesale_price'] !== '' ? (float) $v['wholesale_price'] : null,
            'purchase_price'          => (float) ($v['purchase_price'] ?? 0),
            'purchase_price_tax_type' => trim($v['purchase_price_tax_type'] ?? 'Without Tax'),
            'tax_rate'                => trim($v['tax_rate'] ?? 'None'),
            'opening_qty'             => $itemType === 'product' ? (float) ($v['opening_qty'] ?? 0) : 0,
            'at_price'                => $itemType === 'product' ? (float) ($v['at_price'] ?? 0) : 0,
            'as_of_date'              => $itemType === 'product' && !empty($v['as_of_date']) ? $v['as_of_date'] : null,
            'min_stock'               => $itemType === 'product' ? (float) ($v['min_stock'] ?? 0) : 0,
            'location'                => $itemType === 'product' ? trim($v['location'] ?? '') : '',
        ];

        if ($request->hasFile('item_image') && ($img = $this->storeImage($request->file('item_image')))) {
            $data['image_path'] = $img;
        }

        if (!empty($v['item_id'])) {
            $item = Item::findOrFail((int) $v['item_id']); // company-scoped
            $item->update($data);
        } else {
            // Auto-generate code if left blank
            if (empty($data['item_code'])) {
                $count = Item::count();
                $data['item_code'] = 'ITM' . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
            }
            $item = Item::create($data);
        }

        // Inline modal AJAX quick-add on sales / purchases
        if ($request->boolean('ajax_request') || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'item'    => [
                    'id'         => $item->id,
                    'item_name'  => $item->item_name,
                    'unit'       => $item->unit,
                    'sale_price' => $item->sale_price,
                    'tax_rate'   => $item->tax_rate,
                    'hsn_code'   => $item->hsn_code,
                ],
            ]);
        }

        return !empty($v['item_id'])
            ? redirect()->route('items', ['updated' => 1])
            : redirect()->route('items', ['added' => 1]);
    }

    public function ajaxStore(Request $request)
    {
        $v = $request->validate([
            'item_name'  => ['required', 'string', 'max:255'],
            'sale_price' => ['nullable', 'numeric'],
            'unit'       => ['nullable', 'string', 'max:50'],
            'tax_rate'   => ['nullable', 'string', 'max:50'],
        ]);

        $item = Item::create([
            'item_name'  => trim($v['item_name']),
            'sale_price' => (float)($v['sale_price'] ?? 0),
            'unit'       => trim($v['unit'] ?? 'PCS'),
            'tax_rate'   => trim($v['tax_rate'] ?? 'None'),
            'item_type'  => 'product',
        ]);

        return response()->json([
            'success' => true,
            'item'    => [
                'id'         => $item->id,
                'item_name'  => $item->item_name,
                'sale_price' => $item->sale_price,
                'unit'       => $item->unit,
                'tax_rate'   => $item->tax_rate,
            ],
        ]);
    }

    private function storeImage(?UploadedFile $file): ?string
    {
        if (!$file || !$file->isValid()) return null;
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) return null;

        $name = 'item_' . time() . '_' . random_int(1000, 9999) . '.' . $ext;
        $file->move(public_path('uploads/items'), $name);
        return 'uploads/items/' . $name;
    }
}
