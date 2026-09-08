/* ══════════════════════════════════════════════════════════════
   SHARED ENTER-KEY NAVIGATION ENGINE — enter-key-nav.js
   ══════════════════════════════════════════════════════════════
   One file, included by every form (proforma, sale invoice,
   estimate, purchase bill, product costing, etc.) so the Enter-key
   behavior is fixed and improved in ONE place going forward.

   HOW TO USE IN A FORM:
   Add this single line before </body>, after your form's own
   <script> block (so functions like addItemRow/recalculate/
   filterItems already exist when this runs):

       <script src="enter-key-nav.js"></script>

   No other changes needed in the form's own file. This script
   auto-detects the form on the page, its item-row table, and its
   dropdown search fields by class name — it does NOT depend on
   any specific id like "saleForm" or "customerSearch".

   THE CORE BUG THIS FIXES:
   Every form on this site was missing e.preventDefault() on Enter
   in at least one case (usually: typed manually, no dropdown match
   selected). When that happens inside a <form>, the browser's
   native behavior takes over and SUBMITS the form — which is what
   caused "press Enter → opens Print/Save" on every module.
   This script ALWAYS calls preventDefault() on Enter inside a
   tracked form, then decides where focus should go next. Only the
   real Save/Print <button type="submit"> elements are ever allowed
   to actually submit on Enter.

   WHAT IT RECOGNIZES (by class/attribute, present across modules):
     .item-name-input   → item/product search field in a row
     .qty-input         → quantity
     .unit-input        → unit dropdown
     .price-input        → price per unit
     .price-tax-select  → With/Without Tax select
     .disc-pct-input    → discount %
     .tax-input / .tax-select → tax rate select
     #customerSearch    → party/customer search (if present)
     .item-dropdown / .party-dropdown → autocomplete dropdown boxes,
                                          each with .open when visible
     .item-dd-row / .party-dd-row     → individual dropdown result rows

   Any field not covered by the above falls through to a GENERIC
   fallback: Enter moves to the next visible, enabled field in the
   same <form>, in DOM order — so newly added fields in any module
   automatically get sensible Enter behavior with zero extra code.
   ══════════════════════════════════════════════════════════════ */

(function () {
    let ddActiveIndex = -1;

    function focusAndSelect(el) {
        if (!el) return false;
        try {
            el.focus();
            if (typeof el.select === 'function' && el.tagName === 'INPUT' &&
                (el.type === 'text' || el.type === 'number' || el.type === 'search')) {
                el.select();
            }
            return true;
        } catch (err) {
            return false;
        }
    }

    function isVisible(el) {
        return !!el && el.offsetWidth > 0 && el.offsetHeight > 0 && !el.disabled;
    }

    // Finds the open dropdown (if any) tied to the given search input,
    // whether it's the customer search (#partyDropdown) or a per-row
    // item search (.item-dropdown, usually id="itemDd-<rowId>").
    function findOpenDropdown(inputEl) {
        if (!inputEl) return null;
        if (inputEl.id === 'customerSearch') {
            const dd = document.getElementById('partyDropdown');
            return (dd && dd.classList.contains('open')) ? dd : null;
        }
        if (inputEl.classList.contains('item-name-input')) {
            // Look for a sibling/nearby .item-dropdown, however it's wired up
            // (oninput="filterItems(ID, ...)" or a plain sibling element).
            const td = inputEl.closest('td') || inputEl.parentElement;
            let dd = td ? td.querySelector('.item-dropdown') : null;
            if (!dd) {
                const oninput = inputEl.getAttribute('oninput') || '';
                const idMatch = oninput.match(/\d+/);
                if (idMatch) dd = document.getElementById('itemDd-' + idMatch[0]);
            }
            return (dd && dd.classList.contains('open')) ? dd : null;
        }
        return null;
    }

    function ddRowsFor(dd) {
        if (!dd) return [];
        return dd.querySelectorAll('.item-dd-row, .party-dd-row');
    }

    function updateDdHighlight(rows) {
        rows.forEach(r => r.classList.remove('kb-highlight'));
        if (ddActiveIndex >= 0 && rows[ddActiveIndex]) {
            rows[ddActiveIndex].classList.add('kb-highlight');
            rows[ddActiveIndex].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
    }

    // Order of fields inside one item row, used to chain Enter presses
    // row-field to row-field. Matches whichever classes actually exist
    // on the row — modules that skip a field (e.g. no discount column)
    // just skip that step automatically.
    const ROW_FIELD_CHAIN = [
        'item-name-input', 'qty-input', 'unit-input', 'price-input',
        'price-tax-select', 'disc-pct-input', 'tax-select', 'tax-input'
    ];

    function nextRowField(tr, currentClass) {
        const idx = ROW_FIELD_CHAIN.indexOf(currentClass);
        for (let i = idx + 1; i < ROW_FIELD_CHAIN.length; i++) {
            const el = tr.querySelector('.' + ROW_FIELD_CHAIN[i]);
            if (el) return el;
        }
        return null;
    }

    function handleRowEnter(e, tr) {
        const target = e.target;
        const matchedClass = ROW_FIELD_CHAIN.find(c => target.classList.contains(c));
        if (!matchedClass) return false;

        e.preventDefault();
        const next = nextRowField(tr, matchedClass);
        if (next) {
            focusAndSelect(next);
            return true;
        }

        // Last field in the row — move to the next row's item-name field,
        // or add a new row if this was the last one and an "addItemRow"-
        // style function exists on the page.
        const nextTr = tr.nextElementSibling;
        const nextRowItemField = nextTr ? nextTr.querySelector('.item-name-input') : null;
        if (nextRowItemField) {
            focusAndSelect(nextRowItemField);
            return true;
        }

        const addRowFn = window.addItemRow || window.addCostRow || window.addRow;
        if (typeof addRowFn === 'function') {
            const tbody = tr.parentElement;
            const before = tbody.children.length;
            addRowFn();
            if (tbody.children.length > before) {
                const newRow = tbody.children[tbody.children.length - 1];
                focusAndSelect(newRow.querySelector('.item-name-input'));
                return true;
            }
        }

        // No further row to go to — fall through to the generic
        // form-wide handler below so Enter still does *something*
        // sensible (moves to the next field after the table).
        return false;
    }

    function genericFormAdvance(target) {
        const form = target.closest('form');
        if (!form) return;
        const focusables = Array.from(
            form.querySelectorAll('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled])')
        ).filter(isVisible);
        const idx = focusables.indexOf(target);
        if (idx >= 0 && idx < focusables.length - 1) {
            focusAndSelect(focusables[idx + 1]);
        }
    }

    document.addEventListener('keydown', function (e) {
        const target = e.target;
        const inForm = !!target.closest('form');
        if (!inForm) return;

        const isSearchField = target.id === 'customerSearch' || target.classList.contains('item-name-input');

        if (e.key !== 'Enter') {
            // Arrow-key navigation inside an open dropdown — unchanged
            // behavior from before, just centralized here.
            if (!isSearchField) { ddActiveIndex = -1; return; }
            if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;

            const dd = findOpenDropdown(target);
            const rows = ddRowsFor(dd);
            if (rows.length === 0) return;

            e.preventDefault();
            if (e.key === 'ArrowDown') {
                ddActiveIndex = Math.min(ddActiveIndex + 1, rows.length - 1);
            } else {
                ddActiveIndex = Math.max(ddActiveIndex - 1, 0);
            }
            updateDdHighlight(rows);
            return;
        }

        // ── ENTER KEY ──
        if (target.tagName === 'TEXTAREA' && e.shiftKey) return; // allow newline

        // Never intercept the actual Save/Print/Submit buttons themselves.
        if (target.type === 'submit') return;

        // 1. Dropdown open with a highlighted row → select it.
        if (isSearchField) {
            const dd = findOpenDropdown(target);
            const rows = ddRowsFor(dd);
            if (ddActiveIndex >= 0 && rows.length > 0 && rows[ddActiveIndex]) {
                e.preventDefault();
                rows[ddActiveIndex].click();
                ddActiveIndex = -1;
                return;
            }
        }

        // 2. Inside an item row → chain through that row's fields.
        const tr = target.closest('tr');
        const inRowTable = tr && tr.parentElement && tr.parentElement.tagName === 'TBODY';
        if (inRowTable && handleRowEnter(e, tr)) {
            return;
        }

        // 3. Customer/party search typed manually, no dropdown match →
        //    move to whatever's next in the form.
        // 4. Everything else not covered above → generic fallback.
        if (target.tagName === 'INPUT' || target.tagName === 'SELECT' || target.tagName === 'TEXTAREA') {
            e.preventDefault();
            genericFormAdvance(target);
        }
    });
})();
