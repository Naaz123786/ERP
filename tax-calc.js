/* ══════════════════════════════════════════════
   SUCCESSWORKS — SHARED TAX CALCULATION (tax-calc.js)
   ══════════════════════════════════════════════
   One place for the CGST/SGST/IGST live-calculation logic used across
   every entry form (Sale Invoice, Purchase Bill, and any future one —
   Sale Order, Estimate/Quotation, Proforma Invoice, Delivery Challan,
   Product Costing, etc.). Previously this logic was hand-copied into
   each form separately, which is why some modules had working
   CGST/SGST/IGST totals and others never did — this file is the single
   source of truth going forward.

   HOW TO USE ON A NEW FORM:

   1. Include this file:
        <script src="tax-calc.js"></script>

   2. Give each item row a `.tax-input` element (select or hidden input)
      holding a tax rate string like "GST@18%" or "IGST@18%" or "NONE" —
      same convention already used by Sale Invoice / Purchase Bill.
      Each row also needs a `data-tax-amt` and `data-disc-amt` attribute
      already set by that row's own per-row calculation (calcRow-style
      function), matching the existing pattern.

   3. Add these three rows to your totals box HTML (copy the exact
      structure from sale_invoice_new.php or purchase_new.php):
        <div class="final-total-row" id="cgstRow" style="display:none;">
            <label>CGST</label><input type="text" id="cgstAmt" readonly>
        </div>
        <div class="final-total-row" id="sgstRow" style="display:none;">
            <label>SGST</label><input type="text" id="sgstAmt" readonly>
        </div>
        <div class="final-total-row" id="igstRow" style="display:none;">
            <label>IGST</label><input type="text" id="igstAmt" readonly>
        </div>

   4. Call calculateTaxSplit('#itemsTbody') from inside your form's own
      calcTotals() function, and use the returned totals however that
      form already builds its other totals — see the two call patterns
      below (updateTaxRowsUI does the DOM writing for you).
══════════════════════════════════════════════ */

/**
 * Reads every row inside the given table body selector, sums up CGST/SGST
 * vs IGST based on each row's .tax-input value and data-tax-amt, and
 * returns the totals. Does NOT touch the DOM — call updateTaxRowsUI()
 * separately (or do your own DOM writes) with the result.
 *
 * @param {string} rowsContainerSelector - e.g. '#itemsTbody'
 * @returns {{totalCgst: number, totalSgst: number, totalIgst: number}}
 */
function calculateTaxSplit(rowsContainerSelector) {
    let totalCgst = 0, totalSgst = 0, totalIgst = 0;

    document.querySelectorAll(rowsContainerSelector + ' tr').forEach(function (tr) {
        const tAmt = parseFloat(tr.dataset.taxAmt) || 0;
        if (tAmt <= 0) return;

        const taxInput = tr.querySelector('.tax-input');
        const taxType = taxInput ? (taxInput.value || '') : '';

        if (taxType.toUpperCase().includes('IGST')) {
            totalIgst += tAmt;
        } else {
            totalCgst += tAmt / 2;
            totalSgst += tAmt / 2;
        }
    });

    return { totalCgst: totalCgst, totalSgst: totalSgst, totalIgst: totalIgst };
}

/**
 * Writes the CGST/SGST/IGST totals into the standard #cgstRow/#sgstRow/
 * #igstRow + #cgstAmt/#sgstAmt/#igstAmt elements, showing/hiding each row
 * based on whether that tax type actually applies to this document.
 * Safe to call even if a form doesn't have all three rows — missing
 * elements are just skipped.
 *
 * @param {{totalCgst: number, totalSgst: number, totalIgst: number}} totals
 */
function updateTaxRowsUI(totals) {
    const cgstAmtEl = document.getElementById('cgstAmt');
    const sgstAmtEl = document.getElementById('sgstAmt');
    const igstAmtEl = document.getElementById('igstAmt');
    const cgstRowEl = document.getElementById('cgstRow');
    const sgstRowEl = document.getElementById('sgstRow');
    const igstRowEl = document.getElementById('igstRow');

    if (cgstAmtEl) cgstAmtEl.value = '+ ₹' + totals.totalCgst.toFixed(2);
    if (sgstAmtEl) sgstAmtEl.value = '+ ₹' + totals.totalSgst.toFixed(2);
    if (igstAmtEl) igstAmtEl.value = '+ ₹' + totals.totalIgst.toFixed(2);

    if (cgstRowEl) cgstRowEl.style.display = totals.totalCgst > 0 ? 'flex' : 'none';
    if (sgstRowEl) sgstRowEl.style.display = totals.totalSgst > 0 ? 'flex' : 'none';
    if (igstRowEl) igstRowEl.style.display = totals.totalIgst > 0 ? 'flex' : 'none';
}

/**
 * Convenience one-call version: computes AND writes to the DOM in one
 * step. Most forms can just call this from inside their own calcTotals().
 *
 * @param {string} rowsContainerSelector - e.g. '#itemsTbody'
 * @returns {{totalCgst: number, totalSgst: number, totalIgst: number}}
 */
function applyTaxSplit(rowsContainerSelector) {
    const totals = calculateTaxSplit(rowsContainerSelector);
    updateTaxRowsUI(totals);
    return totals;
}
