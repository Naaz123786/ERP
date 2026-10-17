<?php

namespace App\Services;

use App\Models\Estimate;
use App\Models\Item;
use App\Models\Party;
use App\Models\ProductionEntry;
use App\Models\Proforma;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Business logic of save_sale_invoice.php.
 * The maths (per-line discount, GST "with tax"/"without tax" pricing, paid-amount clamping)
 * is a line-for-line port so saved invoices produce identical totals.
 */
class SaleInvoiceService
{
    /**
     * @param array<string,mixed> $in     validated form input
     * @param array<string,UploadedFile|null> $files ['image' => ..., 'document' => ...]
     */
    public function save(array $in, array $files, int $userId, int $companyId, ?int $saleId = null): Sale
    {
        return DB::transaction(function () use ($in, $files, $userId, $companyId, $saleId) {

            $partyId = !empty($in['party_id']) ? (int) $in['party_id'] : null;
            $phone   = trim($in['phone_no'] ?? '');

            // Typed a brand-new party name in the invoice: find it (case-insensitive) or create it.
            if (!$partyId && !empty($in['party_name'])) {
                $name  = trim($in['party_name']);
                $party = Party::whereRaw('LOWER(party_name) = ?', [mb_strtolower($name)])->first()
                      ?? Party::create(['party_name' => $name, 'phone_number' => $phone, 'opening_balance' => 0, 'user_id' => $userId]);
                $partyId = $party->id;
            }
            if ($phone === '' && $partyId) {
                $phone = Party::whereKey($partyId)->value('phone_number') ?: '';
            }

            // ---- lines ----
            $names = $in['item_name'] ?? [];
            $qtys  = $in['qty'] ?? [];
            // The form sometimes posts two name inputs per row (visible + hidden).
            $step  = (count($names) === count($qtys) * 2) ? 2 : 1;
            $rates = !empty($in['price_per_unit']) ? $in['price_per_unit'] : ($in['rate'] ?? []);

            $subtotal = 0.0;
            foreach ($qtys as $i => $q) {
                if (trim($names[$i * $step] ?? '') === '') continue;
                $subtotal += (float) $q * (float) ($rates[$i] ?? 0);
            }

            $discountTotal = (float) ($in['discount_total'] ?? 0);
            $taxTotal      = (float) ($in['tax_total'] ?? 0);
            $roundOff      = (float) ($in['round_off'] ?? 0);
            $total         = (float) ($in['total_amount'] ?? ($in['final_total'] ?? 0));
            if ($total <= 0 && $subtotal > 0) {
                $total = $subtotal + $taxTotal - $discountTotal + $roundOff;
            }

            $paymentType = trim($in['invoice_mode'] ?? ($in['payment_type'] ?? 'credit'));
            $paid = (float) ($in['paid_amount'] ?? 0);
            if (strtolower($paymentType) === 'credit') $paid = 0;
            if ($paid > $total) $paid = $total;

            $irn = $in['irn'] ?? null;

            $data = [
                'party_id'         => $partyId,
                'invoice_number'   => trim($in['invoice_number'] ?? ''),
                'invoice_date'     => !empty($in['invoice_date']) ? $in['invoice_date'] : now()->toDateString(),
                'payment_type'     => $paymentType,
                'total_amount'     => $total,
                'paid_amount'      => $paid,
                'discount_total'   => $discountTotal,
                'tax_total'        => $taxTotal,
                'round_off'        => $roundOff,
                'phone_no'         => $phone,
                'billing_name'     => trim($in['billing_name'] ?? ''),
                'billing_address'  => trim($in['billing_address'] ?? ''),
                'description'      => trim($in['description'] ?? ''),
                'terms_conditions' => trim($in['terms_conditions'] ?? ''),
                'state_of_supply'  => trim($in['state_of_supply'] ?? ''),
                'irn'              => $irn,
                'eway_bill_no'     => $in['eway_bill_no'] ?? null,
                'signed_qr_code'   => $in['signed_qr_code'] ?? null,
                'ack_no'           => $in['ack_no'] ?? null,
                'ack_date'         => $in['ack_date'] ?? null,
                'e_invoice_status' => !empty($irn) ? 'Generated' : 'Pending',
                'warranty_years'   => round((float) ($in['warranty_years'] ?? 0), 2),
                'guarantee_years'  => round((float) ($in['guarantee_years'] ?? 0), 2),
            ];

            if ($img = $this->store($files['image'] ?? null, ['jpg', 'jpeg', 'png', 'webp', 'gif'], 'sale_img')) {
                $data['image_path'] = $img;
            }
            if ($doc = $this->store($files['document'] ?? null, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'png'], 'sale_doc')) {
                $data['document_path'] = $doc;
            }

            if ($saleId) {
                // Company scope makes findOrFail 404 for another tenant's invoice
                // (the legacy DELETE on sale_items had no ownership check at all).
                $sale = Sale::findOrFail($saleId);
                $sale->update($data);           // keeps the old image/document when none was uploaded
                $sale->items()->delete();
            } else {
                $sale = Sale::create($data + ['user_id' => $userId]);
            }

            // ---- line items ----
            $ids   = $in['item_id'] ?? [];
            $units = $in['unit'] ?? [];
            $types = $in['price_tax_type'] ?? [];
            $discs = $in['discount_percent'] ?? [];
            $taxes = $in['tax_rate'] ?? [];

            foreach ($qtys as $i => $qRaw) {
                $itemName = trim($names[$i * $step] ?? '');
                if ($itemName === '') continue;

                $qty   = (float) $qRaw;
                $rate  = (float) ($rates[$i] ?? 0);
                $unit  = trim($units[$i] ?? 'NONE') ?: 'NONE';
                $ptt   = trim($types[$i] ?? 'Without Tax') ?: 'Without Tax';
                $dPct  = (float) ($discs[$i] ?? 0);
                $taxStr = trim($taxes[$i] ?? 'NONE') ?: 'NONE';
                [$dPct, $tPct, $discAmt, $taxAmt, $rowAmount] = self::calcLine($qty, $rate, $dPct, $taxStr, $ptt);

                [$itemId, $hsn] = $this->resolveItem(!empty($ids[$i]) ? (int) $ids[$i] : null, $itemName, $unit, $rate, $taxStr);

                SaleItem::create([
                    'sale_id'          => $sale->id,
                    'item_id'          => $itemId,
                    'item_name'        => $itemName,
                    'qty'              => $qty,
                    'unit'             => $unit,
                    'price_per_unit'   => $rate,
                    'discount_percent' => $dPct,
                    'discount_amount'  => $discAmt,
                    'tax_rate'         => $taxStr,
                    'tax_amount'       => $taxAmt,
                    'price_tax_type'   => $ptt,
                    'row_amount'       => $rowAmount,
                    'hsn_code'         => $hsn,
                ]);
            }

            $this->markSources($in);

            return $sale->fresh();
        });
    }

    /**
     * Per-line maths, identical to save_sale_invoice.php.
     * $taxStr looks like "GST@18%" / "18%" / "NONE"; $priceTaxType is "With Tax" or "Without Tax".
     *
     * @return array{0:float,1:float,2:float,3:float,4:float} [discountPct, taxPct, discountAmount, taxAmount, rowAmount]
     */
    public static function calcLine(float $qty, float $rate, float $discPct, string $taxStr, string $priceTaxType): array
    {
        $taxPct = preg_match('/([\d.]+)%/', $taxStr, $m) ? (float) $m[1] : 0.0;

        $gross     = $qty * $rate;
        $discAmt   = $gross * ($discPct / 100);
        $afterDisc = $gross - $discAmt;

        if ($priceTaxType === 'With Tax') {          // price already includes GST
            $taxAmt    = $afterDisc - ($afterDisc / (1 + $taxPct / 100));
            $rowAmount = $afterDisc;
        } else {
            $taxAmt    = $afterDisc * ($taxPct / 100);
            $rowAmount = $afterDisc + $taxAmt;
        }

        return [$discPct, $taxPct, $discAmt, $taxAmt, $rowAmount];
    }

    /** Existing item by id, else by name (case-insensitive), else auto-create ITM0001-style. */
    private function resolveItem(?int $id, string $name, string $unit, float $rate, string $taxStr): array
    {
        if ($id) {
            return [$id, Item::whereKey($id)->value('hsn_code') ?: ''];
        }

        $existing = Item::whereRaw('LOWER(item_name) = ?', [mb_strtolower($name)])->first();
        if ($existing) {
            return [$existing->id, $existing->hsn_code ?? ''];
        }

        $code = 'ITM' . str_pad((string) (Item::count() + 1), 4, '0', STR_PAD_LEFT);
        $item = Item::create([
            'item_name' => $name, 'item_code' => $code, 'item_type' => 'product',
            'unit' => $unit, 'sale_price' => $rate, 'tax_rate' => $taxStr,
        ]);
        return [$item->id, ''];
    }

    /** Mark the estimate / production entry / order / proforma this invoice was converted from. */
    private function markSources(array $in): void
    {
        $pick = fn (array $keys) => (int) (collect($keys)->map(fn ($k) => $in[$k] ?? null)->first(fn ($v) => !empty($v)) ?? 0);

        $map = [
            Estimate::class        => $pick(['converted_from_estimate_id', 'from_estimate', 'estimate_id']),
            ProductionEntry::class => $pick(['converted_from_production_id', 'from_production', 'production_id']),
            SaleOrder::class       => $pick(['converted_from_order_id', 'from_order']),
            Proforma::class        => $pick(['converted_from_proforma_id', 'from_proforma', 'proforma_id']),
        ];

        foreach ($map as $model => $id) {
            if ($id > 0) {
                try { $model::whereKey($id)->update(['status' => 'converted']); }
                catch (\Throwable $e) { Log::error("Failed to mark {$model} #{$id} as converted: " . $e->getMessage()); }
            }
        }
    }

    private function store(?UploadedFile $file, array $allowed, string $prefix): ?string
    {
        if (!$file || !$file->isValid()) return null;
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, $allowed, true)) return null;

        // Same public path the legacy app used, so existing rows keep working.
        $name = $prefix . '_' . time() . '_' . random_int(1000, 9999) . '.' . $ext;
        $file->move(public_path('uploads/sales'), $name);
        return 'uploads/sales/' . $name;
    }
}
