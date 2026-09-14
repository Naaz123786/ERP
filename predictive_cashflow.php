<?php
/**
 * ERP SOFTWARE v4.0 PRO - Predictive Cash Flow & Customer Credit Risk Index (CCRI)
 * File: predictive_cashflow.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

class PredictiveCashFlow {
    private $pdo;
    private $companyId;

    public function __construct($pdo, $companyId) {
        $this->pdo = $pdo;
        $this->companyId = $companyId;
    }

    /**
     * Calculate Customer Credit Risk Index (0 - 100)
     */
    public function calculateCustomerCCRI($partyId) {
        $stmt = $this->pdo->prepare("SELECT party_name, credit_limit, opening_balance FROM parties WHERE id = ? AND company_id = ?");
        $stmt->execute([(int)$partyId, $this->companyId]);
        $party = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$party) return ['ccri_score' => 50, 'risk_label' => 'UNKNOWN'];

        // Get total unpaid sales
        $stmtSales = $this->pdo->prepare("SELECT SUM(total_amount - paid_amount) as total_due, COUNT(*) as unpaid_bills, MAX(DATEDIFF(NOW(), invoice_date)) as max_overdue_days FROM sales WHERE party_id = ? AND company_id = ? AND (total_amount - paid_amount) > 0");
        $stmtSales->execute([(int)$partyId, $this->companyId]);
        $salesData = $stmtSales->fetch(PDO::FETCH_ASSOC);

        $totalDue = (float)($salesData['total_due'] ?? 0);
        $maxOverdue = (int)($salesData['max_overdue_days'] ?? 0);
        $creditLimit = (float)($party['credit_limit'] ?? 0);

        $riskScore = 20; // Base score (Good)

        if ($maxOverdue > 90) $riskScore += 45;
        elseif ($maxOverdue > 45) $riskScore += 30;
        elseif ($maxOverdue > 30) $riskScore += 15;

        if ($creditLimit > 0 && $totalDue > $creditLimit) {
            $riskScore += 25;
        }

        $riskLabel = 'LOW RISK (SAFE)';
        if ($riskScore >= 75) $riskLabel = 'HIGH RISK (CRITICAL OVERDUE)';
        elseif ($riskScore >= 50) $riskLabel = 'MODERATE RISK';

        return [
            'party_id' => $partyId,
            'party_name' => $party['party_name'],
            'total_due' => $totalDue,
            'max_overdue_days' => $maxOverdue,
            'credit_limit' => $creditLimit,
            'ccri_score' => min(100, $riskScore),
            'risk_label' => $riskLabel,
            'recommended_action' => ($riskScore >= 75) ? 'Require 100% Advance Payment' : 'Standard Payment Terms (30 Days)'
        ];
    }
}
