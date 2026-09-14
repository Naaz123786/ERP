<?php
/**
 * ERP SOFTWARE v4.0 PRO - AI Fraud & Anomaly Guard Engine
 * File: ai_anomaly_detector.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

class AIAnomalyDetector {
    private $pdo;
    private $companyId;

    public function __construct($pdo, $companyId) {
        $this->pdo = $pdo;
        $this->companyId = $companyId;
    }

    /**
     * Scan a sale transaction before saving to detect fraudulent or suspicious data
     */
    public function scanSaleInvoice($partyId, $items, $totalAmount, $invoiceDate = null, $salesmanId = null, $userLat = null, $userLng = null) {
        $anomalies = [];
        $score = 0; // 0 (Clean) to 100 (High Risk Fraud)

        if (empty($invoiceDate)) {
            $invoiceDate = date('Y-m-d H:i:s');
        }

        // 1. CHECK FOR EXCESSIVE DISCOUNT ABUSE
        foreach ($items as $index => $item) {
            $discountPct = isset($item['discount_percent']) ? (float)$item['discount_percent'] : 0;
            if ($discountPct > 25) {
                $score += 30;
                $anomalies[] = [
                    'type' => 'DISCOUNT_ABUSE',
                    'severity' => 'HIGH',
                    'message' => "Item '{$item['item_name']}' has an unusually high discount of {$discountPct}% (Limit: 25%)."
                ];
            }

            // Check if selling price is below purchase price (Loss Sale)
            if (!empty($item['item_id'])) {
                $stmtPrice = $this->pdo->prepare("SELECT purchase_price, item_name FROM items WHERE id = ? AND company_id = ?");
                $stmtPrice->execute([(int)$item['item_id'], $this->companyId]);
                $itemMaster = $stmtPrice->fetch(PDO::FETCH_ASSOC);
                if ($itemMaster && (float)$itemMaster['purchase_price'] > 0) {
                    $salePrice = (float)$item['price_per_unit'];
                    $costPrice = (float)$itemMaster['purchase_price'];
                    if ($salePrice < $costPrice) {
                        $score += 25;
                        $anomalies[] = [
                            'type' => 'BELOW_COST_SALE',
                            'severity' => 'MEDIUM',
                            'message' => "Item '{$itemMaster['item_name']}' selling rate (₹{$salePrice}) is below unit purchase cost (₹{$costPrice})."
                        ];
                    }
                }
            }
        }

        // 2. CHECK FOR DUPLICATE INVOICE SPIKE IN SHORT WINDOW (60 Seconds)
        $stmtDup = $this->pdo->prepare("SELECT id, created_at FROM sales WHERE company_id = ? AND party_id = ? AND total_amount = ? AND created_at >= NOW() - INTERVAL 1 MINUTE");
        $stmtDup->execute([$this->companyId, (int)$partyId, (float)$totalAmount]);
        $duplicate = $stmtDup->fetch(PDO::FETCH_ASSOC);
        if ($duplicate) {
            $score += 40;
            $anomalies[] = [
                'type' => 'DUPLICATE_TRANSACTION_SPIKE',
                'severity' => 'HIGH',
                'message' => "Identical invoice total (₹{$totalAmount}) for this party was generated within the last 60 seconds (ID: #{$duplicate['id']})."
            ];
        }

        // 3. CHECK FOR SEVERE BACKDATED INVOICE ENTRY
        $diffDays = (time() - strtotime($invoiceDate)) / 86400;
        if ($diffDays > 15) {
            $score += 20;
            $anomalies[] = [
                'type' => 'BACKDATED_ENTRY',
                'severity' => 'LOW',
                'message' => "Invoice date is backdated by " . round($diffDays) . " days."
            ];
        }

        // 4. CHECK FOR SALESMAN GPS SPOOFING
        if ($salesmanId && $userLat && $userLng) {
            $stmtGps = $this->pdo->prepare("SELECT latitude, longitude, created_at FROM salesmen_tracking WHERE salesman_id = ? ORDER BY id DESC LIMIT 1");
            $stmtGps->execute([(int)$salesmanId]);
            $lastGps = $stmtGps->fetch(PDO::FETCH_ASSOC);
            if ($lastGps && !empty($lastGps['latitude']) && !empty($lastGps['longitude'])) {
                $distKm = $this->haversineGreatCircleDistance($lastGps['latitude'], $lastGps['longitude'], $userLat, $userLng);
                $timeDiffMin = (time() - strtotime($lastGps['created_at'])) / 60;
                
                // If salesman jumps > 50km in < 10 minutes -> Impossible velocity (Spoofed GPS)
                if ($timeDiffMin > 0 && ($distKm / ($timeDiffMin / 60)) > 300) {
                    $score += 50;
                    $anomalies[] = [
                        'type' => 'GPS_VELOCITY_SPOOF',
                        'severity' => 'CRITICAL',
                        'message' => "Salesman location jumped " . round($distKm, 1) . " km in " . round($timeDiffMin, 1) . " minutes (GPS Spoofing Suspected!)."
                    ];
                }
            }
        }

        $riskLevel = 'SAFE';
        if ($score >= 70) $riskLevel = 'CRITICAL';
        elseif ($score >= 40) $riskLevel = 'HIGH';
        elseif ($score >= 20) $riskLevel = 'MEDIUM';

        return [
            'risk_level' => $riskLevel,
            'anomaly_score' => min(100, $score),
            'anomalies_found' => count($anomalies),
            'details' => $anomalies,
            'is_safe' => ($score < 50)
        ];
    }

    private function haversineGreatCircleDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371) {
        $latFrom = deg2rad($latitudeFrom);
        $lonFrom = deg2rad($longitudeFrom);
        $latTo = deg2rad($latitudeTo);
        $lonTo = deg2rad($longitudeTo);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        return $angle * $earthRadius;
    }
}

// Handle Direct AJAX API Request
if (isset($_GET['action']) && $_GET['action'] === 'scan_sale') {
    header('Content-Type: application/json');
    if (!isset($_SESSION['company_id'])) {
        echo json_encode(['error' => 'Unauthorized']);
        exit();
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $detector = new AIAnomalyDetector($pdo, $_SESSION['company_id']);
    
    $result = $detector->scanSaleInvoice(
        $input['party_id'] ?? 0,
        $input['items'] ?? [],
        $input['total_amount'] ?? 0,
        $input['invoice_date'] ?? null,
        $input['salesman_id'] ?? null,
        $input['lat'] ?? null,
        $input['lng'] ?? null
    );
    
    echo json_encode($result);
    exit();
}
