<?php

namespace App\Http\Controllers;

use App\Models\AiPricingRule;
use App\Models\Item;
use App\Services\StockService;
use Illuminate\Http\Request;

class AiBillingController extends Controller
{
    public function voiceBilling(Request $request)
    {
        $companyId = session('company_id');
        $items     = Item::where('company_id', $companyId)->orderBy('item_name')->get();

        return view('ai.voice-billing', compact('items'));
    }

    public function smartPricing(Request $request)
    {
        $companyId = session('company_id');
        $rules     = AiPricingRule::where('company_id', $companyId)->orderBy('id', 'desc')->get();

        return view('ai.smart-pricing', compact('rules'));
    }

    public function demandForecasting(Request $request, StockService $stock)
    {
        $companyId = (int) session('company_id');
        $forecast  = $stock->forecast($companyId);

        $summary = [
            'items'       => $forecast->count(),
            'reorder'     => $forecast->whereIn('status', ['out', 'reorder'])->count(),
            'watch'       => $forecast->where('status', 'watch')->count(),
            'stock_value' => $forecast->sum(fn ($r) => max(0, $r['stock']) * (float) ($r['item']->purchase_price ?? 0)),
        ];

        $order = ['out' => 0, 'reorder' => 1, 'watch' => 2, 'healthy' => 3, 'no_sales' => 4, 'empty' => 5];
        $forecast = $forecast->sortBy(fn ($r) => $order[$r['status']] . str_pad((string) round($r['days_cover'] ?? 99999), 6, '0', STR_PAD_LEFT))->values();

        return view('ai.demand-forecasting', compact('forecast', 'summary'));
    }
}
