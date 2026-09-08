<?php
// ══════════════════════════════════════════════════════════════════
// SHARED PAYMENT TYPES HELPER
//
// Single source of truth for every "Payment Type" dropdown across the
// whole app (Sale Invoice, Estimate, Proforma, Payment-In, Sale Order,
// Delivery Challan, Credit Note, Purchase Bill, Payment-Out, Debit
// Note, Purchase Order, Expenses — every module that has a payment
// method field).
//
// Add a bank account (with a UPI ID) once on the Bank Accounts page,
// and it automatically appears in every module's dropdown — nothing
// to wire up per-page beyond calling getPaymentTypesForDropdown()
// below and echoing the JSON it returns into a JS array, exactly like
// payments_in_list.php already does today.
//
// USAGE (put this near the top of any module's PHP, after $company_id
// is known):
//
//     require_once 'includes/payment_types_helper.php';
//     $paymentTypes = getPaymentTypesForDropdown($pdo, $company_id);
//
// Then in your <script> block, exactly like the existing pattern:
//
//     var paymentTypes = <?php echo json_encode($paymentTypes); ?>;
//     var optionsHtml = paymentTypes.map(function(t) {
//         var label = t.upi ? (t.name + ' (UPI ready)') : t.name;
//         var sel = (t.name === currentValue) ? 'selected' : '';
//         return '<option value="' + t.name + '" ' + sel + '>' + label + '</option>';
//     }).join('');
//
// If a page currently expects a flat array of plain strings (like the
// older piPaymentTypes pattern), use getPaymentTypeNamesForDropdown()
// instead — same data, simpler shape, drop-in compatible with that
// existing code without touching its JS.
// ══════════════════════════════════════════════════════════════════

/**
 * Full payment-type list for a company: built-in Cash/Cheque/Credit
 * plus every saved bank account (from payment_types), each flagged
 * with whether it has a UPI ID on file.
 *
 * Returns an array of associative arrays:
 *   [
 *     ['name' => 'Cash',        'upi' => false, 'is_primary' => false, 'builtin' => true],
 *     ['name' => 'Cheque',      'upi' => false, 'is_primary' => false, 'builtin' => true],
 *     ['name' => 'Credit',      'upi' => false, 'is_primary' => false, 'builtin' => true],
 *     ['name' => 'DCB Bank',    'upi' => true,  'is_primary' => true,  'builtin' => false],
 *     ...
 *   ]
 */
function getPaymentTypesForDropdown(PDO $pdo, int $company_id): array {
    $builtIns = [
        ['name' => 'Cash',   'upi' => false, 'is_primary' => false, 'builtin' => true],
        ['name' => 'Cheque', 'upi' => false, 'is_primary' => false, 'builtin' => true],
        ['name' => 'Credit', 'upi' => false, 'is_primary' => false, 'builtin' => true],
    ];

    $stmt = $pdo->prepare(
        "SELECT type_name, upi_id, is_primary
         FROM payment_types
         WHERE company_id = ?
         ORDER BY is_primary DESC, type_name ASC"
    );
    $stmt->execute([$company_id]);
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $bankAccounts = [];
    $seenNames = ['cash' => true, 'cheque' => true, 'credit' => true];

    foreach ($accounts as $acc) {
        $nameKey = strtolower(trim($acc['type_name']));
        // A saved account named exactly "Cash"/"Cheque"/"Credit" would
        // otherwise duplicate a built-in option — skip it rather than
        // showing the same label twice in one dropdown.
        if (isset($seenNames[$nameKey])) continue;
        $seenNames[$nameKey] = true;

        $bankAccounts[] = [
            'name'       => $acc['type_name'],
            'upi'        => !empty($acc['upi_id']),
            'is_primary' => !empty($acc['is_primary']),
            'builtin'    => false,
        ];
    }

    return array_merge($builtIns, $bankAccounts);
}

/**
 * Same data as above, but as a flat array of plain name strings —
 * drop-in compatible with existing code that expects a simple string
 * list (e.g. the current piPaymentTypes pattern in payments_in_list.php),
 * so older pages can adopt the shared source without rewriting their
 * JS rendering logic.
 */
function getPaymentTypeNamesForDropdown(PDO $pdo, int $company_id): array {
    $full = getPaymentTypesForDropdown($pdo, $company_id);
    return array_map(function ($t) { return $t['name']; }, $full);
}
