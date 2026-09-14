<?php
/**
 * ERP SOFTWARE v4.0 PRO - ESG Carbon Footprint & Eco-Invoice Meter
 * File: esg_carbon_calculator.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

class ESGCarbonCalculator {
    private $pdo;
    private $companyId;

    public function __construct($pdo, $companyId) {
        $this->pdo = $pdo;
        $this->companyId = $companyId;
    }

    /**
     * Calculate carbon footprint (kg CO2e) for an invoice
     */
    public function calculateInvoiceCarbonFootprint($items) {
        $totalCo2Kg = 0.0;

        foreach ($items as $item) {
            $qty = (float)($item['qty'] ?? 1);
            $unit = strtolower(trim($item['unit'] ?? 'pcs'));
            $itemName = strtolower($item['item_name'] ?? '');

            // Emission factor (kg CO2 per unit)
            $factor = 0.5; // Default paper/electronics baseline
            if (strpos($itemName, 'cement') !== false) $factor = 0.8;
            elseif (strpos($itemName, 'steel') !== false) $factor = 1.9;
            elseif (strpos($itemName, 'plastic') !== false) $factor = 2.4;
            elseif (strpos($itemName, 'paper') !== false) $factor = 0.3;

            $totalCo2Kg += ($qty * $factor);
        }

        $treesToOffset = ceil($totalCo2Kg / 21.0); // 1 mature tree absorbs ~21kg CO2/year

        return [
            'total_co2_kg' => round($totalCo2Kg, 2),
            'trees_to_offset' => max(1, $treesToOffset),
            'eco_badge' => ($totalCo2Kg < 10) ? '🌱 LOW CARBON' : (($totalCo2Kg < 50) ? '🍃 MODERATE ECO IMPACT' : '⚠️ HIGH CARBON FOOTPRINT'),
            'sustainability_note' => "Estimated CO2 emission: " . round($totalCo2Kg, 2) . " kg CO2e. Plant " . max(1, $treesToOffset) . " tree(s) to offset."
        ];
    }
}
