<?php

namespace App\Services;

use App\Models\CryptoAuditBlock;
use Illuminate\Support\Facades\DB;

/**
 * Zero-trust SHA-256 hash chain over invoices (was crypto_audit_ledger.php).
 * Every block commits to the previous block's hash, so altering or deleting a past
 * entry breaks every later hash.
 *
 * Differences from the legacy class, on purpose:
 *  - the "read last hash + insert" is done under a row lock, so two invoices saved at the same
 *    moment can no longer both extend the SAME parent block and fork the chain;
 *  - blocks are hashed with a full 'Y-m-d H:i:s' timestamp. The legacy code hashed the bare date
 *    ('Y-m-d') but the column is DATETIME, so verifying re-hashed '2026-01-01 00:00:00' and
 *    flagged every block as tampered. verify() accepts BOTH forms so chains written by the old
 *    app still validate.
 */
class CryptoAuditLedger
{
    public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    public function __construct(private int $companyId) {}

    public function latestHash(): string
    {
        return CryptoAuditBlock::withoutGlobalScopes()
            ->where('company_id', $this->companyId)->orderByDesc('id')->value('block_hash') ?? self::GENESIS;
    }

    public function record(string $entityType, int $entityId, string $invoiceNo, string $date, float $total): string
    {
        $when = strlen($date) === 10 ? $date . ' 00:00:00' : $date;

        return DB::transaction(function () use ($entityType, $entityId, $invoiceNo, $when, $total) {
            $last = CryptoAuditBlock::withoutGlobalScopes()
                ->where('company_id', $this->companyId)->orderByDesc('id')->lockForUpdate()->first();
            $prev = $last?->block_hash ?? self::GENESIS;

            $hash = hash('sha256', $this->payload($this->companyId, $entityType, $entityId, $invoiceNo, $when, $total, $prev));

            CryptoAuditBlock::withoutGlobalScopes()->create([
                'company_id'       => $this->companyId,
                'entity_type'      => $entityType,
                'entity_id'        => $entityId,
                'invoice_no'       => $invoiceNo,
                'transaction_date' => $when,
                'total_amount'     => $total,
                'prev_hash'        => $prev,
                'block_hash'       => $hash,
            ]);

            return $hash;
        });
    }

    /** @return array{total_blocks:int,is_valid:bool,tampered_count:int,tampered_blocks:array} */
    public function verify(): array
    {
        $prev = self::GENESIS;
        $bad  = [];
        $blocks = CryptoAuditBlock::withoutGlobalScopes()->where('company_id', $this->companyId)->orderBy('id')->get();

        foreach ($blocks as $b) {
            $full = $this->payload($b->company_id, $b->entity_type, $b->entity_id, $b->invoice_no, $b->transaction_date, $b->total_amount, $prev);
            $dateOnly = $this->payload($b->company_id, $b->entity_type, $b->entity_id, $b->invoice_no, substr((string) $b->transaction_date, 0, 10), $b->total_amount, $prev);

            $ok = $b->prev_hash === $prev
                && in_array($b->block_hash, [hash('sha256', $full), hash('sha256', $dateOnly)], true);

            if (!$ok) {
                $bad[] = ['block_id' => $b->id, 'invoice_no' => $b->invoice_no, 'expected_hash' => hash('sha256', $full), 'actual_hash' => $b->block_hash];
            }
            $prev = $b->block_hash;
        }

        return ['total_blocks' => $blocks->count(), 'is_valid' => !$bad, 'tampered_count' => count($bad), 'tampered_blocks' => $bad];
    }

    private function payload($company, $type, $id, $invoiceNo, $date, $total, $prev): string
    {
        return implode('|', [$company, $type, $id, trim((string) $invoiceNo), $date, number_format((float) $total, 2, '.', ''), $prev]);
    }
}
