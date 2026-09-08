(function() {
    // Inject custom CSS styling for filter popovers
    const style = document.createElement('style');
    style.innerHTML = `
        .th-filter-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 6px;
            vertical-align: middle;
            transition: background 0.15s, color 0.15s;
            color: #9ca3af;
        }
        .th-filter-btn:hover {
            background: #f3f4f6;
            color: #374151;
        }
        .th-filter-btn.active-filter {
            color: #2563eb !important;
            background: #eff6ff !important;
        }
        .filter-popover {
            display: none;
            position: fixed;
            z-index: 999999;
            width: 220px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.12);
            padding: 12px;
            font-family: inherit;
            box-sizing: border-box;
        }
        .filter-popover input[type="text"] {
            width: 100%;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 6px 10px;
            font-size: 12.5px;
            margin-bottom: 8px;
            box-sizing: border-box;
            outline: none;
            transition: border-color 0.15s;
        }
        .filter-popover input[type="text"]:focus {
            border-color: #2563eb;
        }
        .filter-options-list {
            max-height: 160px;
            overflow-y: auto;
            margin-bottom: 8px;
            padding-right: 4px;
        }
        .filter-opt-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 4px 6px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12.5px;
            color: #374151;
            user-select: none;
        }
        .filter-opt-item:hover {
            background: #f9fafb;
        }
        .filter-opt-item input[type="checkbox"] {
            margin: 0;
            cursor: pointer;
            width: 14px;
            height: 14px;
        }
        .filter-popover-ftr {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #f3f4f6;
            padding-top: 8px;
            margin-top: 4px;
        }
        .filter-popover-ftr button {
            cursor: pointer;
            font-size: 12px;
            font-weight: 700;
            border-radius: 6px;
            font-family: inherit;
        }
        .filter-popover-ftr .btn-clear {
            background: none;
            border: none;
            color: #2563eb;
            padding: 4px 0;
        }
        .filter-popover-ftr .btn-clear:hover {
            text-decoration: underline;
        }
        .filter-popover-ftr .btn-cancel {
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            color: #4b5563;
            padding: 5px 10px;
        }
        .filter-popover-ftr .btn-cancel:hover {
            background: #e5e7eb;
        }
        .filter-popover-ftr .btn-apply {
            background: #2563eb;
            border: 1px solid #2563eb;
            color: #fff;
            padding: 5px 10px;
        }
        .filter-popover-ftr .btn-apply:hover {
            background: #1d4ed8;
        }
    `;
    document.head.appendChild(style);

    // Global filters tracker: { colIndex: Set of selected values }
    const activeFilters = {};

    document.addEventListener('DOMContentLoaded', function() {
        // 🚀 FIX: querySelector only grabbed the FIRST table.tbl/vy-table/rep-tbl
        // on the page. If any hidden/template table with fewer columns exists
        // earlier in the DOM (e.g. inside a modal), the filter would silently
        // bind to that one instead — causing every column's filter to be
        // offset from the visible table it's actually sitting on top of.
        // Now we collect ALL matching tables and pick the first one that is
        // actually visible with real rows, which is always the real data table.
        const candidateTables = Array.from(document.querySelectorAll('table.tbl, table.vy-table, table.rep-tbl'));
        const table = candidateTables.find(t => {
            if (t.offsetParent === null) return false; // hidden (display:none or in a closed modal)
            const bodyRows = t.querySelectorAll('tbody tr');
            return bodyRows.length > 0 && t.querySelectorAll('thead th').length > 0;
        }) || candidateTables[0];
        if (!table) return;

        const ths = table.querySelectorAll('thead th');
        const allRows = Array.from(table.querySelectorAll('tbody tr'));
        // Skip nested item sub-tables and empty-state colspan rows
        const rows = allRows.filter(r => {
            if (r.classList.contains('sub-table-row')) return false;
            if (r.querySelector('td[colspan]')) return false;
            return r.cells.length > 0;
        });
        if (rows.length === 0 || ths.length === 0) return;

        // 🚀 FIX: header <th> count and body <td> count can drift apart —
        // e.g. a checkbox column injected into every row without a matching
        // header cell. If we assign filter buttons using raw header index
        // but read data using that same index against body rows, every
        // column after the mismatch silently points at the wrong data.
        // Compute the real offset once, from actual rendered cell counts,
        // and use it whenever we read a <td> for a given header's column.
        const headerCount = ths.length;
        const bodyCellCount = rows[0].cells.length;
        const colOffset = Math.max(0, bodyCellCount - headerCount);

        // Initialize popover container
        const popover = document.createElement('div');
        popover.className = 'filter-popover';
        popover.innerHTML = `
            <input type="text" class="filter-search" placeholder="Search values...">
            <div class="filter-opt-item select-all-wrap">
                <input type="checkbox" id="selectAllFilterOpts" checked>
                <label for="selectAllFilterOpts" style="font-weight:700; cursor:pointer;">Select All</label>
            </div>
            <div class="filter-options-list"></div>
            <div class="filter-popover-ftr">
                <button type="button" class="btn-clear">Clear Filter</button>
                <div style="display:flex; gap:8px;">
                    <button type="button" class="btn-cancel">Cancel</button>
                    <button type="button" class="btn-apply">Apply</button>
                </div>
            </div>
        `;
        document.body.appendChild(popover);

        const searchInput = popover.querySelector('.filter-search');
        const optionsList = popover.querySelector('.filter-options-list');
        const selectAllCheckbox = popover.querySelector('#selectAllFilterOpts');
        const clearBtn = popover.querySelector('.btn-clear');
        const cancelBtn = popover.querySelector('.btn-cancel');
        const applyBtn = popover.querySelector('.btn-apply');

        let currentColumnIndex = null;
        let currentFilterBtn = null;

        // Add filter icon to each headers (except checkbox / action column)
        ths.forEach((th, idx) => {
            const label = th.innerText.trim();
            if (!label || label === 'Action' || label === 'Actions' || th.querySelector('input[type="checkbox"]')) {
                return;
            }

            th.style.position = 'relative';
            th.style.paddingRight = '32px';

            const btn = document.createElement('span');
            btn.className = 'th-filter-btn';
            btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:12px; height:12px;"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>`;
            
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                // Real <td> position = header index + however many extra
                // leading cells (like an unlabeled checkbox column) exist
                // in the body rows but not in the header row.
                openFilterDropdown(idx + colOffset, btn);
            });
            th.appendChild(btn);
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!popover.contains(e.target) && !e.target.closest('.th-filter-btn')) {
                popover.style.display = 'none';
            }
        });

        function openFilterDropdown(colIdx, btn) {
            currentColumnIndex = colIdx;
            currentFilterBtn = btn;

            // Extract all unique values from this column (across all rows)
            const uniqueValues = new Set();
            rows.forEach(r => {
                const td = r.cells[colIdx];
                if (td) {
                    uniqueValues.add(td.innerText.trim());
                }
            });

            const sortedValues = Array.from(uniqueValues).sort(new Intl.Collator(undefined, {numeric: true, sensitivity: 'base'}).compare);

            // Render option items
            optionsList.innerHTML = '';
            sortedValues.forEach(val => {
                const cleanVal = val || '(Blank)';
                const isChecked = activeFilters[colIdx] ? activeFilters[colIdx].has(val) : true;
                
                const item = document.createElement('div');
                item.className = 'filter-opt-item';
                item.innerHTML = `
                    <input type="checkbox" value="${val.replace(/"/g, '&quot;')}" ${isChecked ? 'checked' : ''}>
                    <span>${cleanVal}</span>
                `;
                item.addEventListener('click', function(e) {
                    if (e.target.tagName !== 'INPUT') {
                        const cb = item.querySelector('input');
                        cb.checked = !cb.checked;
                        cb.dispatchEvent(new Event('change'));
                    }
                });
                optionsList.appendChild(item);
            });

            // Reset search input
            searchInput.value = '';
            selectAllCheckbox.checked = activeFilters[colIdx] ? (activeFilters[colIdx].size === sortedValues.length) : true;

            // Position and show popover
            const rect = btn.getBoundingClientRect();
            popover.style.display = 'block';
            popover.style.left = Math.min(window.innerWidth - 240, rect.left) + 'px';
            popover.style.top = (rect.bottom + window.scrollY + 6) + 'px';
        }

        // Live Search items
        searchInput.addEventListener('input', function() {
            const query = searchInput.value.toLowerCase();
            const items = optionsList.querySelectorAll('.filter-opt-item');
            items.forEach(item => {
                const text = item.querySelector('span').innerText.toLowerCase();
                if (text.includes(query)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        });

        // Toggle Select All
        selectAllCheckbox.addEventListener('change', function() {
            const checkboxes = optionsList.querySelectorAll('.filter-opt-item input[type="checkbox"]');
            checkboxes.forEach(cb => {
                if (cb.closest('.filter-opt-item').style.display !== 'none') {
                    cb.checked = selectAllCheckbox.checked;
                }
            });
        });

        // Clear button action
        clearBtn.addEventListener('click', function() {
            if (currentColumnIndex !== null) {
                delete activeFilters[currentColumnIndex];
                currentFilterBtn.classList.remove('active-filter');
                applyActiveFilters();
                popover.style.display = 'none';
            }
        });

        // Cancel button action
        cancelBtn.addEventListener('click', function() {
            popover.style.display = 'none';
        });

        // Apply button action
        applyBtn.addEventListener('click', function() {
            if (currentColumnIndex === null) return;

            const selected = new Set();
            const checkboxes = optionsList.querySelectorAll('.filter-opt-item input[type="checkbox"]');
            checkboxes.forEach(cb => {
                if (cb.checked) selected.add(cb.value);
            });

            // Get total unique values count
            const allItemsCount = checkboxes.length;

            if (selected.size === allItemsCount) {
                // All values are selected, no active filter needed for this column
                delete activeFilters[currentColumnIndex];
                currentFilterBtn.classList.remove('active-filter');
            } else {
                activeFilters[currentColumnIndex] = selected;
                currentFilterBtn.classList.add('active-filter');
            }

            applyActiveFilters();
            popover.style.display = 'none';
        });

        function applyActiveFilters() {
            rows.forEach(r => {
                let showRow = true;

                // A row must satisfy all active filters across all columns
                for (const colIdx in activeFilters) {
                    const selectedSet = activeFilters[colIdx];
                    const cellVal = r.cells[colIdx] ? r.cells[colIdx].innerText.trim() : '';
                    if (!selectedSet.has(cellVal)) {
                        showRow = false;
                        break;
                    }
                }

                r.style.display = showRow ? 'table-row' : 'none';

                // Keep nested item sub-table rows in sync with their parent data row
                const next = r.nextElementSibling;
                if (next && next.classList.contains('sub-table-row')) {
                    next.style.display = showRow ? 'table-row' : 'none';
                }
            });
        }
    });
})();