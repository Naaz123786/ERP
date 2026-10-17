<?php

namespace App\Services;

class TaxCalculationService
{
    /**
     * Centralized CGST/SGST/IGST calculation logic for print and document flows.
     * Ported from legacy tax-calc.php.
     *
     * @param array $items Array of items with qty, price_per_unit, discount_percent, discount_amount, tax_rate, tax_amount, row_amount
     * @param string $companyGstin
     * @param string $partyGstin
     * @param string $companyState
     * @param string $partyState
     * @param float $documentTaxTotalFallback
     * @return array
     */
    public function calculateDocumentTax(
        array $items,
        string $companyGstin = '',
        string $partyGstin = '',
        string $companyState = '',
        string $partyState = '',
        float $documentTaxTotalFallback = 0.0
    ): array {
        $sumAllRowsGross = 0.0;
        foreach ($items as $it) {
            $q = (float)($it['qty'] ?? 0);
            $p = (float)($it['price_per_unit'] ?? 0);
            $d = (float)($it['discount_amount'] ?? 0);
            if ($d == 0 && !empty($it['discount_percent'])) {
                $d = ($q * $p) * ((float)$it['discount_percent'] / 100);
            }
            $sumAllRowsGross += ($q * $p) - $d;
        }

        $totalCgst = 0.0;
        $totalSgst = 0.0;
        $totalIgst = 0.0;
        $hasCgst = false;
        $hasIgst = false;
        $dynamicSubtotal = 0.0;
        $dynamicDiscount = 0.0;

        foreach ($items as &$it) {
            $qty = (float)($it['qty'] ?? 0);
            $price = (float)($it['price_per_unit'] ?? 0);
            $discPct = (float)($it['discount_percent'] ?? 0);
            $discAmt = (float)($it['discount_amount'] ?? 0);
            if ($discAmt == 0 && $discPct > 0) {
                $discAmt = ($qty * $price) * ($discPct / 100);
            }

            $grossAfterDisc = ($qty * $price) - $discAmt;
            $taxRateStr = (string)($it['tax_rate'] ?? '');

            $taxPct = 0.0;
            if (preg_match('/([\d.]+)%/', $taxRateStr, $m)) {
                $taxPct = (float)$m[1];
            }

            $dbTaxAmt = (float)($it['tax_amount'] ?? 0);
            $dbRowAmt = (float)($it['row_amount'] ?? 0);

            $rowTaxAmt = 0.0;
            if ($dbTaxAmt > 0) {
                $rowTaxAmt = $dbTaxAmt;
            } elseif ($dbRowAmt > ($grossAfterDisc + 0.5)) {
                $rowTaxAmt = $dbRowAmt - $grossAfterDisc;
            } elseif ($taxPct > 0) {
                $rowTaxAmt = $grossAfterDisc * ($taxPct / 100);
            } elseif ($documentTaxTotalFallback > 0 && $sumAllRowsGross > 0) {
                $rowTaxAmt = $documentTaxTotalFallback * ($grossAfterDisc / $sumAllRowsGross);
            }

            if ($taxPct == 0 && $grossAfterDisc > 0 && $rowTaxAmt > 0) {
                $taxPct = round(($rowTaxAmt / $grossAfterDisc) * 100, 2);
            }

            // Decide IGST vs CGST/SGST
            $isIgst = false;
            if (stripos($taxRateStr, 'IGST') !== false) {
                $isIgst = true;
            } elseif (stripos($taxRateStr, 'GST') === false) {
                if (strlen($companyGstin) >= 2 && strlen($partyGstin) >= 2) {
                    if (substr($companyGstin, 0, 2) !== substr($partyGstin, 0, 2)) {
                        $isIgst = true;
                    }
                } elseif (!empty($partyState) && !empty($companyState) && strcasecmp($companyState, $partyState) !== 0) {
                    $isIgst = true;
                }
            }

            $it['cgst_amt'] = 0.0;
            $it['sgst_amt'] = 0.0;
            $it['igst_amt'] = 0.0;
            $it['cgst_pct'] = 0.0;
            $it['sgst_pct'] = 0.0;
            $it['igst_pct'] = 0.0;

            if ($rowTaxAmt > 0) {
                if ($isIgst) {
                    $it['igst_amt'] = $rowTaxAmt;
                    $it['igst_pct'] = $taxPct;
                    $totalIgst += $rowTaxAmt;
                    $hasIgst = true;
                } else {
                    $it['cgst_amt'] = $rowTaxAmt / 2;
                    $it['sgst_amt'] = $rowTaxAmt / 2;
                    $it['cgst_pct'] = $taxPct / 2;
                    $it['sgst_pct'] = $taxPct / 2;
                    $totalCgst += $rowTaxAmt / 2;
                    $totalSgst += $rowTaxAmt / 2;
                    $hasCgst = true;
                }
            }

            $it['calc_row_amt'] = $grossAfterDisc + $rowTaxAmt;
            $it['calc_disc_amt'] = $discAmt;

            $dynamicSubtotal += ($grossAfterDisc + $rowTaxAmt);
            $dynamicDiscount += $discAmt;
        }
        unset($it);

        return [
            'items' => $items,
            'total_cgst' => $totalCgst,
            'total_sgst' => $totalSgst,
            'total_igst' => $totalIgst,
            'has_cgst' => $hasCgst,
            'has_igst' => $hasIgst,
            'sum_all_rows_gross' => $sumAllRowsGross,
            'dynamic_subtotal' => $dynamicSubtotal,
            'dynamic_discount' => $dynamicDiscount,
        ];
    }
}
