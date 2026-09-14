<?php
/**
 * ERP SOFTWARE v4.0 PRO - Zero-Trust Cryptographic SHA-256 Audit Ledger
 * File: crypto_audit_ledger.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

class CryptoAuditLedger {
    private $pdo;
    private $companyId;

    public function __construct($pdo, $companyId) {
        $this->pdo = $pdo;
        $this->companyId = $companyId;
        $this->ensureTableExists();
    }

    private function ensureTableExists() {
        $sql = "CREATE TABLE IF NOT EXISTS crypto_audit_blocks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            entity_type VARCHAR(50) NOT NULL DEFAULT 'SALE_INVOICE',
            entity_id INT NOT NULL,
            invoice_no VARCHAR(100) NOT NULL,
            transaction_date DATETIME NOT NULL,
            total_amount DECIMAL(15,2) NOT NULL,
            prev_hash VARCHAR(64) NOT NULL,
            block_hash VARCHAR(64) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (company_id),
            INDEX (entity_type, entity_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $this->pdo->exec($sql);
    }

    /**
     * Get the hash of the latest block in the chain for this company
     */
    public function getLatestBlockHash() {
        $stmt = $this->pdo->prepare("SELECT block_hash FROM crypto_audit_blocks WHERE company_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$this->companyId]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ? $res['block_hash'] : '0000000000000000000000000000000000000000000000000000000000000000';
    }

    /**
     * Append a new transaction block to the immutable ledger chain
     */
    public function recordTransaction($entityType, $entityId, $invoiceNo, $transactionDate, $totalAmount) {
        $prevHash = $this->getLatestBlockHash();
        
        $payload = implode('|', [
            $this->companyId,
            $entityType,
            $entityId,
            trim($invoiceNo),
            $transactionDate,
            number_format((float)$totalAmount, 2, '.', ''),
            $prevHash
        ]);

        $blockHash = hash('sha256', $payload);

        $stmt = $this->pdo->prepare("INSERT INTO crypto_audit_blocks (company_id, entity_type, entity_id, invoice_no, transaction_date, total_amount, prev_hash, block_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $this->companyId,
            $entityType,
            $entityId,
            $invoiceNo,
            $transactionDate,
            $totalAmount,
            $prevHash,
            $blockHash
        ]);

        return $blockHash;
    }

    /**
     * Audit the entire blockchain ledger to detect if any past entry was altered or deleted
     */
    public function verifyLedgerIntegrity() {
        $stmt = $this->pdo->prepare("SELECT * FROM crypto_audit_blocks WHERE company_id = ? ORDER BY id ASC");
        $stmt->execute([$this->companyId]);
        $blocks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $prevHash = '0000000000000000000000000000000000000000000000000000000000000000';
        $corruptedBlocks = [];

        foreach ($blocks as $b) {
            $expectedPayload = implode('|', [
                $b['company_id'],
                $b['entity_type'],
                $b['entity_id'],
                trim($b['invoice_no']),
                $b['transaction_date'],
                number_format((float)$b['total_amount'], 2, '.', ''),
                $prevHash
            ]);

            $recalculatedHash = hash('sha256', $expectedPayload);

            if ($recalculatedHash !== $b['block_hash'] || $b['prev_hash'] !== $prevHash) {
                $corruptedBlocks[] = [
                    'block_id' => $b['id'],
                    'invoice_no' => $b['invoice_no'],
                    'expected_hash' => $recalculatedHash,
                    'actual_hash' => $b['block_hash']
                ];
            }

            $prevHash = $b['block_hash'];
        }

        return [
            'total_blocks' => count($blocks),
            'is_valid' => (count($corruptedBlocks) === 0),
            'tampered_count' => count($corruptedBlocks),
            'tampered_blocks' => $corruptedBlocks
        ];
    }
}
