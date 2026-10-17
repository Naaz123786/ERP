<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\PurchaseOrder;
use App\Models\Company;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PurchaseController extends Controller
{
    /** purchase_bills_list.php */
    public function index(Request $request)
    {
        $companyId = session('company_id');
        $userId    = auth()->id();

        $userCompanies = Company::where('user_id', $userId)->orderBy('company_name')->get();
        $companyIds    = $userCompanies->pluck('id')->toArray() ?: [$companyId];

        $firm = $request->input('firm', (string)$companyId);
        $filterIds = ($firm !== 'all' && in_array((int)$firm, $companyIds))
            ? [(int)$firm] : ($firm = 'all') ?? $companyIds;
        if ($firm === 'all') $filterIds = $companyIds;

        $range = $request->input('range', 'this_month');
        [$from, $to] = $this->dateRange($range, $request);

        $purchases = Purchase::with('party')
            ->whereIn('company_id', $filterIds)
            ->whereBetween('bill_date', [$from, $to])
            ->orderByDesc('bill_date')
            ->orderByDesc('id')
            ->get();

        $totalAmount = $purchases->sum('total_amount');

        return view('purchases.list', compact(
            'purchases', 'totalAmount', 'userCompanies', 'firm', 'companyId', 'range', 'from', 'to'
        ));
    }

    /** purchase_new.php */
    public function create(Request $request)
    {
        $companyId = session('company_id');
        $id        = $request->input('id');
        $duplicate = $request->input('duplicate');

        $purchase = null;
        if ($id) {
            $purchase = Purchase::with('items')->where('company_id', $companyId)->findOrFail($id);
        } elseif ($duplicate) {
            $purchase = Purchase::with('items')->where('company_id', $companyId)->findOrFail($duplicate);
        }

        $company = Company::find($companyId);
        $parties = \App\Models\Party::where('company_id', $companyId)->orderBy('party_name')->get();
        $items   = \App\Models\Item::where('company_id', $companyId)->orderBy('item_name')->get();

        return view('purchases.form', compact('purchase', 'company', 'parties', 'items', 'id', 'duplicate'));
    }

    public function store(Request $request)
    {
        $companyId = session('company_id');
        $userId    = auth()->id();

        // Support party_id or auto-find/create by party_name
        $partyId = $request->input('party_id');
        if (!$partyId && !empty($request->input('party_name'))) {
            $name  = trim($request->input('party_name'));
            $party = \App\Models\Party::where('company_id', $companyId)->whereRaw('LOWER(party_name) = ?', [mb_strtolower($name)])->first()
                  ?? \App\Models\Party::create([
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
            $imagePath = $request->file('image')->store('purchases/images', 'public');
        }

        $documentPath = null;
        if ($request->hasFile('document')) {
            $documentPath = $request->file('document')->store('purchases/documents', 'public');
        }

        $billNumber = $request->input('bill_number') ?: ('PB-' . date('YmdHis'));
        $billDate   = $request->input('bill_date', date('Y-m-d'));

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

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $companyId, $userId, $partyId, $billNumber, $billDate, $imagePath, $documentPath, $rawItems) {
            $subtotal      = 0;
            $discountTotal = (float) $request->input('discount_total', 0);
            $taxTotal      = (float) $request->input('tax_total', 0);

            foreach ($rawItems as $it) {
                $lineAmt = ($it['qty'] * $it['price_per_unit']) - $it['discount'];
                $subtotal += $lineAmt;
            }

            $totalAmount = (float) $request->input('total_amount', $subtotal);
            $paidAmount  = (float) $request->input('paid_amount', 0);

            $pData = [
                'party_id'        => $partyId,
                'phone_no'        => $request->input('phone_no'),
                'bill_number'     => $billNumber,
                'bill_date'       => $billDate,
                'state_of_supply' => $request->input('state_of_supply'),
                'payment_type'    => $request->input('payment_type', 'Cash'),
                'subtotal'        => $subtotal,
                'discount_total'  => $discountTotal,
                'tax_total'       => $taxTotal,
                'round_off'       => (float) $request->input('round_off', 0),
                'total_amount'    => $totalAmount,
                'paid_amount'     => $paidAmount,
                'description'     => $request->input('description', $request->input('notes')),
            ];

            if ($imagePath) {
                $pData['image_path'] = $imagePath;
            }
            if ($documentPath) {
                $pData['document_path'] = $documentPath;
            }

            $purchaseId = $request->input('purchase_id') ?: $request->input('id');
            if ($purchaseId) {
                $purchase = Purchase::where('company_id', $companyId)->findOrFail((int)$purchaseId);
                $purchase->update($pData);
                $purchase->items()->delete();
            } else {
                $purchase = Purchase::create($pData + [
                    'company_id' => $companyId,
                    'user_id'    => $userId,
                ]);
            }

            foreach ($rawItems as $it) {
                $lineAmt = ($it['qty'] * $it['price_per_unit']) - $it['discount'];
                \App\Models\PurchaseItem::create([
                    'purchase_id'     => $purchase->id,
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

        $redirectRoute = ($request->input('save_action') === 'save_and_new') ? route('purchase-new') : route('purchase-bills-list');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Purchase Bill recorded successfully.',
                'redirect' => $redirectRoute,
            ]);
        }

        return redirect($redirectRoute)->with('success', 'Purchase Bill recorded successfully.');
    }

    /** purchase_orders_list.php */
    public function ordersList(Request $request)
    {
        $companyId = session('company_id');
        $orders    = PurchaseOrder::with('party')
            ->where('company_id', $companyId)
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get();

        return view('purchases.orders-list', compact('orders'));
    }

    /** purchase_order_new.php */
    public function orderCreate(Request $request)
    {
        $companyId = session('company_id');
        $id        = $request->input('id');
        $order     = $id ? PurchaseOrder::with('items')->where('company_id', $companyId)->find($id) : null;
        $parties   = \App\Models\Party::where('company_id', $companyId)->orderBy('party_name')->get();
        $items     = \App\Models\Item::where('company_id', $companyId)->orderBy('item_name')->get();
        $company   = Company::find($companyId);

        return view('purchases.order-form', compact('order', 'parties', 'items', 'company'));
    }

    public function orderStore(Request $request)
    {
        $companyId = session('company_id');
        $userId    = auth()->id();

        // Support party_id or auto-find/create by party_name
        $partyId = $request->input('party_id');
        if (!$partyId && !empty($request->input('party_name'))) {
            $name  = trim($request->input('party_name'));
            $party = \App\Models\Party::where('company_id', $companyId)->whereRaw('LOWER(party_name) = ?', [mb_strtolower($name)])->first()
                  ?? \App\Models\Party::create([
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
            $imagePath = $request->file('image')->store('purchase_orders/images', 'public');
        }

        $documentPath = null;
        if ($request->hasFile('document')) {
            $documentPath = $request->file('document')->store('purchase_orders/documents', 'public');
        }

        $orderNo   = $request->input('order_no') ?: ('PO-' . date('YmdHis'));
        $orderDate = $request->input('order_date', date('Y-m-d'));
        $dueDate   = $request->input('due_date');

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

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $companyId, $userId, $partyId, $orderNo, $orderDate, $dueDate, $imagePath, $documentPath, $rawItems) {
            $subtotal      = 0;
            $discountTotal = (float) $request->input('discount_total', 0);
            $taxTotal      = (float) $request->input('tax_total', 0);

            foreach ($rawItems as $it) {
                $lineAmt = ($it['qty'] * $it['price_per_unit']) - $it['discount'];
                $subtotal += $lineAmt;
            }

            $totalAmount   = (float) $request->input('total_amount', $subtotal);
            $advanceAmount = (float) $request->input('advance_amount', 0);

            $poData = [
                'party_id'         => $partyId,
                'phone_no'         => $request->input('phone_no'),
                'order_no'         => $orderNo,
                'order_date'       => $orderDate,
                'due_date'         => $dueDate,
                'state_of_supply'  => $request->input('state_of_supply'),
                'payment_type'     => $request->input('payment_type', 'Cash'),
                'subtotal'         => $subtotal,
                'discount_total'   => $discountTotal,
                'tax_total'        => $taxTotal,
                'round_off'        => (float) $request->input('round_off', 0),
                'total_amount'     => $totalAmount,
                'advance_amount'   => $advanceAmount,
                'terms_conditions' => $request->input('terms_conditions'),
                'description'      => $request->input('description'),
            ];

            if ($imagePath) {
                $poData['image_path'] = $imagePath;
            }
            if ($documentPath) {
                $poData['document_path'] = $documentPath;
            }

            $orderId = $request->input('id');
            if ($orderId) {
                $order = PurchaseOrder::where('company_id', $companyId)->findOrFail((int)$orderId);
                $order->update($poData);
                $order->items()->delete();
            } else {
                $order = PurchaseOrder::create($poData + [
                    'company_id' => $companyId,
                    'user_id'    => $userId,
                ]);
            }

            foreach ($rawItems as $it) {
                $lineAmt = ($it['qty'] * $it['price_per_unit']) - $it['discount'];
                \App\Models\PurchaseOrderItem::create([
                    'order_id'        => $order->id,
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
                'message'  => 'Purchase Order recorded successfully.',
                'redirect' => route('purchase-orders-list'),
            ]);
        }

        return redirect()->route('purchase-orders-list')->with('success', 'Purchase Order recorded successfully.');
    }

    private function dateRange(string $range, Request $req): array
    {
        $today = Carbon::today();
        return match ($range) {
            'last_month'   => [$today->copy()->subMonth()->startOfMonth()->toDateString(), $today->copy()->subMonth()->endOfMonth()->toDateString()],
            'this_quarter' => [$today->copy()->firstOfQuarter()->toDateString(), $today->copy()->lastOfQuarter()->toDateString()],
            'this_year'    => [$today->copy()->startOfYear()->toDateString(), $today->copy()->endOfYear()->toDateString()],
            'custom'       => [$req->input('from', $today->copy()->startOfMonth()->toDateString()), $req->input('to', $today->copy()->endOfMonth()->toDateString())],
            default        => [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()],
        };
    }
}
