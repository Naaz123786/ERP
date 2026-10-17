<?php

namespace App\Services;

use App\Models\Item;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Stock quantities derived from real transactions:
 * opening qty + purchases - sales + sales returns (credit notes) - purchase returns (debit notes).
 * Godown transfers only move stock between locations, so they don't change the total.
 */
class StockService
{
    /**
     * Every stock movement for one item, oldest first, with a running balance.
     *
     * @return Collection<int, array{date: string, type: string, ref: string, party: ?string, in: float, out: float, balance: float}>
     */
    public function movementsFor(Item $item, int $companyId): Collection
    {
        $openingDate = $item->as_of_date ?: ($item->created_at ? Carbon::parse($item->created_at)->toDateString() : '1970-01-01');

        $rows = collect([[
            'date' => (string) $openingDate, 'type' => 'Opening Stock', 'ref' => '-', 'party' => null,
            'in' => (float) ($item->opening_qty ?? 0), 'out' => 0.0,
        ]]);

        $sources = [
            ['purchase_items', 'purchases', 'purchase_id', 'bill_date', 'bill_number', 'Purchase', 'in'],
            ['sale_items', 'sales', 'sale_id', 'invoice_date', 'invoice_number', 'Sale', 'out'],
            ['credit_note_items', 'credit_notes', 'credit_note_id', 'COALESCE(credit_notes.return_date, credit_notes.invoice_date)', 'return_no', 'Sales Return', 'in'],
            ['debit_note_items', 'debit_notes', 'debit_note_id', 'COALESCE(debit_notes.return_date, debit_notes.bill_date)', 'return_no', 'Purchase Return', 'out'],
        ];

        foreach ($sources as [$lineTable, $docTable, $fk, $dateCol, $refCol, $label, $direction]) {
            $dateExpr = str_contains($dateCol, '(') ? $dateCol : "{$docTable}.{$dateCol}";

            DB::table($lineTable)
                ->join($docTable, "{$docTable}.id", '=', "{$lineTable}.{$fk}")
                ->leftJoin('parties', 'parties.id', '=', "{$docTable}.party_id")
                ->where("{$docTable}.company_id", $companyId)
                ->where("{$lineTable}.item_id", $item->id)
                ->select(
                    DB::raw("{$dateExpr} as doc_date"),
                    "{$docTable}.{$refCol} as ref",
                    'parties.party_name',
                    "{$lineTable}.qty"
                )
                ->get()
                ->each(function ($r) use ($rows, $label, $direction) {
                    $qty = (float) $r->qty;
                    $rows->push([
                        'date' => (string) $r->doc_date, 'type' => $label, 'ref' => (string) ($r->ref ?? '-'),
                        'party' => $r->party_name,
                        'in' => $direction === 'in' ? $qty : 0.0,
                        'out' => $direction === 'out' ? $qty : 0.0,
                    ]);
                });
        }

        $balance = 0.0;

        return $rows
            ->sortBy(fn ($r) => ($r['type'] === 'Opening Stock' ? '0' : '1') . $r['date'])
            ->values()
            ->map(function ($r) use (&$balance) {
                $balance += $r['in'] - $r['out'];
                $r['balance'] = $balance;

                return $r;
            });
    }

    /**
     * Current stock and recent sales velocity for every item of a company.
     *
     * @return Collection<int, array{item: Item, stock: float, sold_90d: float, monthly_rate: float, days_cover: ?float, reorder_qty: float, status: string}>
     */
    public function forecast(int $companyId, int $lookbackDays = 90, int $targetCoverDays = 45): Collection
    {
        $since = Carbon::today()->subDays($lookbackDays)->toDateString();

        $sumBy = fn (string $lineTable, string $docTable, string $fk, ?string $dateCol = null) => DB::table($lineTable)
            ->join($docTable, "{$docTable}.id", '=', "{$lineTable}.{$fk}")
            ->where("{$docTable}.company_id", $companyId)
            ->when($dateCol, fn ($q) => $q->where("{$docTable}.{$dateCol}", '>=', $since))
            ->groupBy("{$lineTable}.item_id")
            ->select("{$lineTable}.item_id", DB::raw("SUM({$lineTable}.qty) as total_qty"))
            ->pluck('total_qty', 'item_id');

        $purchased = $sumBy('purchase_items', 'purchases', 'purchase_id');
        $sold      = $sumBy('sale_items', 'sales', 'sale_id');
        $returned  = $sumBy('credit_note_items', 'credit_notes', 'credit_note_id');
        $sentBack  = $sumBy('debit_note_items', 'debit_notes', 'debit_note_id');
        $recent    = $sumBy('sale_items', 'sales', 'sale_id', 'invoice_date');

        return Item::where('company_id', $companyId)->orderBy('item_name')->get()->map(function (Item $item) use ($purchased, $sold, $returned, $sentBack, $recent, $lookbackDays, $targetCoverDays) {
            $id    = $item->id;
            $stock = (float) ($item->opening_qty ?? 0) + (float) ($purchased[$id] ?? 0) - (float) ($sold[$id] ?? 0)
                   + (float) ($returned[$id] ?? 0) - (float) ($sentBack[$id] ?? 0);

            $sold90      = (float) ($recent[$id] ?? 0);
            $dailyRate   = $sold90 / $lookbackDays;
            $daysCover   = $dailyRate > 0 ? max(0, $stock) / $dailyRate : null;
            $reorderQty  = $dailyRate > 0 ? max(0, ceil($dailyRate * $targetCoverDays - $stock)) : 0;
            $minStock    = (float) ($item->min_stock ?? 0);

            $status = match (true) {
                $stock <= 0 && $dailyRate > 0                => 'out',
                $stock <= 0                                  => 'empty',
                $daysCover !== null && $daysCover < 15,
                $minStock > 0 && $stock <= $minStock         => 'reorder',
                $daysCover !== null && $daysCover < 30       => 'watch',
                $dailyRate == 0                              => 'no_sales',
                default                                      => 'healthy',
            };

            return [
                'item' => $item, 'stock' => $stock, 'sold_90d' => $sold90,
                'monthly_rate' => $dailyRate * 30, 'days_cover' => $daysCover,
                'reorder_qty' => (float) $reorderQty, 'status' => $status,
            ];
        });
    }
}
