@extends('layouts.app')

@section('title', 'Product Costing & BOM Calculator — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-calculator" style="color: #2563eb;"></i>
        <span>Bill of Materials (BOM) Costing Calculator</span>
    </div>
@endsection

@section('topbar-actions')
    <div style="display: flex; align-items: center; gap: 8px;">
        <button type="button" onclick="window.print()" class="btn-topbar-print">
            <i class="ph-bold ph-printer"></i> Print
        </button>
        <a href="{{ route('product-list') }}" class="btn-topbar-back">
            <i class="ph-bold ph-arrow-left"></i> Back
        </a>
    </div>
@endsection

@push('head')
<style>
    html body .app .main {
        height: 100vh;
        display: flex;
        flex-direction: column;
        overflow: hidden !important;
        background: #f8fafc;
    }

    .reports-scroll-wrapper {
        flex: 1 1 auto;
        overflow-y: auto !important;
        overflow-x: hidden;
        padding: 0 !important;
        width: 100%;
        height: calc(100vh - 60px);
        -webkit-overflow-scrolling: touch;
    }

    .calc-container {
        padding: 24px 28px 120px;
        max-width: 1250px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .calc-container {
            padding: 14px 14px 110px !important;
        }
    }

    .desktop-back-nav {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 700;
        color: #64748b;
        text-decoration: none;
        margin-bottom: 8px;
        transition: color 0.15s;
    }
    .desktop-back-nav:hover {
        color: #2563eb;
    }

    .btn-topbar-back, .btn-topbar-print {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        background: #ffffff;
        color: #475569;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-topbar-back:hover, .btn-topbar-print:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .inv-page {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
    }
    .inv-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 20px 28px;
        border-bottom: 1px solid #edf2f7;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        flex-wrap: wrap;
        gap: 12px;
    }
    .inv-body {
        padding: 26px 28px 36px;
    }
    @media (max-width: 768px) {
        .inv-topbar { padding: 16px 18px; }
        .inv-body { padding: 18px; }
    }

    /* Product & Batch Meta Grid */
    .product-cost-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 20px;
    }
    @media (max-width: 992px) {
        .product-cost-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 560px) {
        .product-cost-grid {
            grid-template-columns: 1fr;
        }
    }

    .product-cost-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        transition: border-color 0.15s;
    }
    .product-cost-card:focus-within {
        border-color: #2563eb;
    }
    .product-cost-card label {
        display: block;
        font-size: 11px;
        font-weight: 800;
        color: #475569;
        text-transform: uppercase;
        margin-bottom: 6px;
        letter-spacing: 0.4px;
    }
    .product-cost-card input, .product-cost-card select {
        width: 100%;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 9px 12px;
        font-size: 13.5px;
        font-weight: 600;
        color: #0f172a;
        background: #fff;
        outline: none;
        box-sizing: border-box;
    }

    .costing-extra-row {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 24px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
    }
    @media (max-width: 900px) {
        .costing-extra-row {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 560px) {
        .costing-extra-row {
            grid-template-columns: 1fr;
        }
    }

    .mfg {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .mfg label {
        font-size: 10.5px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .mfg input, .mfg select {
        width: 100%;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 8px 12px;
        background: #fff;
        color: #0f172a;
        font-size: 13px;
        outline: none;
        box-sizing: border-box;
    }

    /* BOM Table Swipe Container */
    .table-responsive-wrapper {
        width: 100%;
        overflow-x: auto;
        margin-bottom: 16px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #ffffff;
    }
    table.cost-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 860px;
        font-size: 13px;
    }
    table.cost-table th {
        background: #f8fafc;
        color: #64748b;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 12px 14px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    table.cost-table td {
        padding: 10px 12px;
        border-bottom: 1px solid #f1f5f9;
        background: #fff;
        vertical-align: middle;
    }
    table.cost-table input, table.cost-table select {
        width: 100%;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 13px;
        color: #0f172a;
        box-sizing: border-box;
        outline: none;
    }
    table.cost-table input:focus, table.cost-table select:focus {
        border-color: #2563eb;
    }

    .inv-totals-row {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 24px;
        padding: 14px 18px;
        font-size: 13px;
        font-weight: 700;
        color: #475569;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        margin-top: 14px;
        flex-wrap: wrap;
    }
    .inv-totals-row span {
        color: #64748b;
    }
    .inv-totals-row span span {
        color: #0f172a;
        font-weight: 800;
        font-size: 14.5px;
    }

    /* Summary Card */
    .invoice-bottom {
        display: flex;
        justify-content: flex-end;
        margin-top: 24px;
    }
    .invoice-summary-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px;
        width: 100%;
        max-width: 400px;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    }
    .summary-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
    }
    .summary-field {
        margin-bottom: 14px;
    }
    .summary-field label {
        display: block;
        font-size: 11px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        margin-bottom: 4px;
    }
    .summary-field input {
        width: 100%;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        padding: 10px 12px;
        font-size: 14px;
        color: #0f172a;
        box-sizing: border-box;
    }
    .summary-balance {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 14px;
        border-top: 1px solid #e2e8f0;
        margin-top: 12px;
        font-weight: 700;
    }
    .summary-balance strong {
        font-size: 19px;
        font-weight: 800;
        color: #2563eb;
    }

    .item-autocomplete-dropdown {
        position: absolute;
        top: 100%;
        left: 0; right: 0;
        z-index: 1000;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.12);
        max-height: 200px;
        overflow-y: auto;
        display: none;
    }
    .item-autocomplete-row {
        padding: 9px 12px;
        cursor: pointer;
        font-size: 13px;
        border-bottom: 1px solid #f1f5f9;
    }
    .item-autocomplete-row:hover {
        background: #eff6ff;
        color: #2563eb;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="calc-container">

        {{-- Desktop Back Navigation --}}
        <a href="{{ route('product-list') }}" class="desktop-back-nav">
            <i class="ph-bold ph-arrow-left"></i> Back to Product Costing
        </a>

        <div class="inv-page">
            <div class="inv-topbar">
                <div>
                    <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
                        <i class="ph-bold ph-calculator" style="color: #2563eb;"></i>
                        Bill of Materials (BOM) Costing Calculator
                    </h1>
                    <p style="font-size: 13px; color: #64748b; margin: 4px 0 0;">Calculate production batch expenditure, ingredient ratios, and unit cost price.</p>
                </div>
                <div>
                    <button type="button" onclick="window.print()" class="btn-topbar-print">
                        <i class="ph-bold ph-printer"></i> Print Costing
                    </button>
                </div>
            </div>

            <div class="inv-body">
                <form method="POST" action="{{ route('save-costing') }}" id="costingForm">
                    @csrf
                    <input type="hidden" name="item_id" id="costProductId" value="{{ $selectedItem?->id ?? 0 }}">

                    {{-- Top 4 Cards Grid --}}
                    <div class="product-cost-grid">
                        <div class="product-cost-card" style="position: relative;">
                            <label>Department Name / Finished Good *</label>
                            <input type="text" name="item_name" id="costProductName" value="{{ $selectedItem?->item_name ?? '' }}" required placeholder="Enter or select department name" autocomplete="off" oninput="showProductDropdown(this)">
                            <div id="productDropdown" class="item-autocomplete-dropdown">
                                @foreach($allItems as $item)
                                    <div class="item-autocomplete-row" onclick="selectProduct({{ $item->id }}, '{{ addslashes($item->item_name) }}')">
                                        {{ $item->item_name }} @if($item->item_code) ({{ $item->item_code }}) @endif
                                    </div>
                                @endforeach
                                @foreach($mfgDepartments as $dept)
                                    <div class="item-autocomplete-row" onclick="selectProduct({{ $dept->id }}, '{{ addslashes($dept->department_name) }}')">
                                        [Dept] {{ $dept->department_name }}
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="product-cost-card">
                            <label>Expected Output Qty *</label>
                            <input type="number" step="0.01" min="0.01" id="outputQty" name="output_qty" value="{{ $latestCosting?->output_qty ?? 1 }}" required oninput="recalculateTotals()" style="font-weight: 800; color: #2563eb;">
                            <div style="font-size: 11.5px; color: #64748b; margin-top: 6px; font-weight: 700;">
                                Per Unit Cost: <strong id="perUnitCostDisplay" style="color: #0f172a; font-size: 13.5px;">₹0.00</strong>
                            </div>
                        </div>

                        <div class="product-cost-card">
                            <label>Costing Date *</label>
                            <input type="date" name="costing_date" id="costDate" value="{{ $latestCosting?->costing_date ?? date('Y-m-d') }}" required>
                        </div>

                        <div class="product-cost-card">
                            <label>Cost Type *</label>
                            <select name="cost_type" id="costType">
                                <option value="Manufacturing" {{ ($latestCosting?->cost_type == 'Manufacturing') ? 'selected' : '' }}>Manufacturing Cost</option>
                                <option value="Purchase" {{ ($latestCosting?->cost_type == 'Purchase') ? 'selected' : '' }}>Purchase Cost</option>
                                <option value="Overheads" {{ ($latestCosting?->cost_type == 'Overheads') ? 'selected' : '' }}>Overhead Cost</option>
                            </select>
                        </div>
                    </div>

                    {{-- Metadata Row --}}
                    <div class="costing-extra-row">
                        <div class="mfg">
                            <label>Product HSN</label>
                            <input type="text" name="hsn_code" id="costHsnInput" value="{{ $selectedItem?->hsn_code ?? '' }}" placeholder="🔍 Search HSN Code">
                        </div>

                        <div class="mfg">
                            <label>Select Unit</label>
                            <select name="unit" id="costUnitSelect">
                                @foreach(['PCS', 'KG', 'Box', 'Meter', 'Litre', 'Dozen', 'Bag'] as $u)
                                    <option value="{{ $u }}" {{ (($selectedItem?->unit ?? 'PCS') == $u) ? 'selected' : '' }}>{{ $u }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mfg">
                            <label>Category</label>
                            <select name="category" id="costCategorySelect">
                                <option value="">Select Category</option>
                                @foreach($allCategories as $cat)
                                    <option value="{{ $cat }}" {{ (($selectedItem?->category ?? '') == $cat) ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mfg">
                            <label>Product Code</label>
                            <input type="text" name="item_code" id="costItemCodeInput" value="{{ $selectedItem?->item_code ?? '' }}" placeholder="e.g. FG-101">
                        </div>
                    </div>

                    {{-- Bill of Materials Table --}}
                    <div style="font-size: 14.5px; font-weight: 800; color: #0f172a; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                        <i class="ph-bold ph-puzzle-piece" style="color: #2563eb;"></i>
                        <span>Raw Materials &amp; Ingredients Formulation</span>
                    </div>

                    <div class="table-responsive-wrapper">
                        <table class="cost-table">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">#</th>
                                    <th style="width: 32%;">Item / Raw Material</th>
                                    <th style="width: 12%;">Qty</th>
                                    <th style="width: 12%;">Unit</th>
                                    <th style="width: 14%;">Cost / Unit (₹)</th>
                                    <th style="width: 12%;">Discount (₹)</th>
                                    <th style="width: 14%;">Amount (₹)</th>
                                    <th style="width: 40px; text-align: center;"></th>
                                </tr>
                            </thead>
                            <tbody id="costItemsBody">
                                @if(isset($costingItems) && $costingItems->isNotEmpty())
                                    @foreach($costingItems as $idx => $cItem)
                                    <tr class="mat-row">
                                        <td style="color: #94a3b8; font-weight: 700;">{{ $idx + 1 }}</td>
                                        <td style="position: relative;">
                                            <input type="text" name="materials[{{ $idx }}][name]" value="{{ $cItem->item_name }}" required placeholder="Type material name..." class="row-name" autocomplete="off" oninput="searchMaterial(this)">
                                            <div class="item-autocomplete-dropdown"></div>
                                        </td>
                                        <td>
                                            <input type="number" step="0.001" min="0.001" name="materials[{{ $idx }}][qty]" value="{{ $cItem->qty }}" required class="row-qty" oninput="calculateRow(this)">
                                        </td>
                                        <td>
                                            <input type="text" name="materials[{{ $idx }}][unit]" value="{{ $cItem->unit ?: 'PCS' }}" class="row-unit">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" name="materials[{{ $idx }}][rate]" value="{{ $cItem->rate }}" required class="row-rate" oninput="calculateRow(this)">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" name="materials[{{ $idx }}][discount]" value="{{ $cItem->discount ?? 0 }}" class="row-discount" oninput="calculateRow(this)">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" name="materials[{{ $idx }}][amount]" value="{{ $cItem->amount }}" readonly class="row-amt" style="background: #f8fafc; font-weight: 800;">
                                        </td>
                                        <td style="text-align: center;">
                                            <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; font-size: 16px; cursor: pointer;">
                                                <i class="ph-bold ph-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr class="mat-row">
                                        <td style="color: #94a3b8; font-weight: 700;">1</td>
                                        <td style="position: relative;">
                                            <input type="text" name="materials[0][name]" required placeholder="Type raw material name..." class="row-name" autocomplete="off" oninput="searchMaterial(this)">
                                            <div class="item-autocomplete-dropdown"></div>
                                        </td>
                                        <td>
                                            <input type="number" step="0.001" min="0.001" name="materials[0][qty]" value="1" required class="row-qty" oninput="calculateRow(this)">
                                        </td>
                                        <td>
                                            <input type="text" name="materials[0][unit]" value="KG" class="row-unit">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" name="materials[0][rate]" value="0" required class="row-rate" oninput="calculateRow(this)">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" name="materials[0][discount]" value="0" class="row-discount" oninput="calculateRow(this)">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" name="materials[0][amount]" value="0" readonly class="row-amt" style="background: #f8fafc; font-weight: 800;">
                                        </td>
                                        <td style="text-align: center;">
                                            <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; font-size: 16px; cursor: pointer;">
                                                <i class="ph-bold ph-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                    {{-- Add Row Button --}}
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; flex-wrap: wrap; gap: 12px;">
                        <button type="button" onclick="addMaterialRow()" style="padding: 9px 16px; background: #eff6ff; color: #2563eb; border: 1.5px solid #bfdbfe; border-radius: 9px; font-weight: 700; font-size: 13px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="ph-bold ph-plus"></i> + ADD INGREDIENT ROW
                        </button>
                    </div>

                    {{-- Totals Strip --}}
                    <div class="inv-totals-row">
                        <span>Total Qty: <span id="summaryQty">0</span></span>
                        <span>Discount: <span id="summaryDiscount">₹0.00</span></span>
                        <span>Amount: <span id="summaryAmount">₹0.00</span></span>
                    </div>

                    {{-- Bottom Invoice / Costing Card --}}
                    <div class="invoice-bottom">
                        <div class="invoice-summary-card">
                            <div class="summary-row">
                                <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 700; color: #334155; cursor: pointer;">
                                    <input type="checkbox" id="roundOff" onchange="recalculateTotals()"> Round Off
                                </label>
                                <input type="number" step="0.01" id="roundOffValue" name="round_off" placeholder="0.00" value="0" oninput="recalculateTotals()" style="width: 100px; padding: 6px 10px; border: 1.5px solid #cbd5e1; border-radius: 6px; text-align: right; outline: none;">
                            </div>

                            <div class="summary-field">
                                <label>Total Batch Cost</label>
                                <input type="text" id="totalValue" readonly value="₹0.00" style="background: #f8fafc; font-weight: 800; font-size: 16px; color: #0f172a;">
                            </div>

                            <div class="summary-field">
                                <label>Received / Advance Amount</label>
                                <input type="number" step="0.01" min="0" id="receivedValue" name="received_amount" placeholder="0.00" value="0" oninput="recalculateTotals()">
                            </div>

                            <div class="summary-balance">
                                <span style="font-size: 13.5px; font-weight: 700; color: #475569;">Balance Due:</span>
                                <strong id="balanceValue">₹0.00</strong>
                            </div>
                        </div>
                    </div>

                    {{-- Form Action Buttons --}}
                    <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 28px; border-top: 1px solid #edf2f7; padding-top: 20px;">
                        <a href="{{ route('product-list') }}" style="padding: 11px 20px; background: #ffffff; color: #475569; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 13.5px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center;">
                            Cancel
                        </a>
                        <button type="submit" style="padding: 11px 26px; background: #2563eb; color: #fff; border: none; border-radius: 10px; font-size: 13.5px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(37,99,235,.25);">
                            <i class="ph-bold ph-check"></i> Save BOM Costing
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
    const RAW_MATERIALS = @json($rawMaterials);
    let rowIndex = {{ isset($costingItems) && $costingItems->count() ? $costingItems->count() : 1 }};

    function showProductDropdown(input) {
        const dd = document.getElementById('productDropdown');
        if (!dd) return;
        const query = input.value.toLowerCase().trim();
        const rows = dd.querySelectorAll('.item-autocomplete-row');
        let count = 0;
        rows.forEach(r => {
            const match = r.textContent.toLowerCase().includes(query);
            r.style.display = match ? 'block' : 'none';
            if (match) count++;
        });
        dd.style.display = count > 0 ? 'block' : 'none';
    }

    function selectProduct(id, name) {
        document.getElementById('costProductId').value = id;
        document.getElementById('costProductName').value = name;
        document.getElementById('productDropdown').style.display = 'none';
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('#costProductName') && !e.target.closest('#productDropdown')) {
            const dd = document.getElementById('productDropdown');
            if (dd) dd.style.display = 'none';
        }
        if (!e.target.closest('.row-name') && !e.target.closest('.item-autocomplete-dropdown')) {
            document.querySelectorAll('.item-autocomplete-dropdown').forEach(d => d.style.display = 'none');
        }
    });

    function addMaterialRow() {
        const tbody = document.getElementById('costItemsBody');
        const count = tbody.querySelectorAll('tr').length + 1;
        const tr = document.createElement('tr');
        tr.className = 'mat-row';
        tr.innerHTML = `
            <td style="color: #94a3b8; font-weight: 700;">${count}</td>
            <td style="position: relative;">
                <input type="text" name="materials[${rowIndex}][name]" required placeholder="Type material name..." class="row-name" autocomplete="off" oninput="searchMaterial(this)">
                <div class="item-autocomplete-dropdown"></div>
            </td>
            <td>
                <input type="number" step="0.001" min="0.001" name="materials[${rowIndex}][qty]" value="1" required class="row-qty" oninput="calculateRow(this)">
            </td>
            <td>
                <input type="text" name="materials[${rowIndex}][unit]" value="PCS" class="row-unit">
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="materials[${rowIndex}][rate]" value="0" required class="row-rate" oninput="calculateRow(this)">
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="materials[${rowIndex}][discount]" value="0" class="row-discount" oninput="calculateRow(this)">
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="materials[${rowIndex}][amount]" value="0" readonly class="row-amt" style="background: #f8fafc; font-weight: 800;">
            </td>
            <td style="text-align: center;">
                <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; font-size: 16px; cursor: pointer;">
                    <i class="ph-bold ph-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        rowIndex++;
        recalculateTotals();
    }

    function removeRow(btn) {
        const rows = document.querySelectorAll('.mat-row');
        if (rows.length > 1) {
            btn.closest('tr').remove();
            recalculateTotals();
        } else {
            alert('At least one raw material row is required.');
        }
    }

    function searchMaterial(input) {
        const td = input.parentElement;
        const dd = td.querySelector('.item-autocomplete-dropdown');
        if (!dd) return;

        const query = input.value.toLowerCase().trim();
        if (query.length === 0) {
            dd.style.display = 'none';
            return;
        }

        const matches = RAW_MATERIALS.filter(m => m.item_name.toLowerCase().includes(query));
        if (matches.length === 0) {
            dd.style.display = 'none';
            return;
        }

        dd.innerHTML = matches.slice(0, 10).map(m => `
            <div class="item-autocomplete-row" onclick="selectMaterial(this, '${addslashes(m.item_name)}', '${m.unit || 'PCS'}', ${m.purchase_price || 0})">
                ${escapeHtml(m.item_name)} (${m.unit || 'PCS'}) — ₹${parseFloat(m.purchase_price || 0).toFixed(2)}
            </div>
        `).join('');
        dd.style.display = 'block';
    }

    function selectMaterial(el, name, unit, rate) {
        const tr = el.closest('tr');
        tr.querySelector('.row-name').value = name;
        tr.querySelector('.row-unit').value = unit;
        tr.querySelector('.row-rate').value = rate;
        tr.querySelector('.item-autocomplete-dropdown').style.display = 'none';
        calculateRow(tr.querySelector('.row-qty'));
    }

    function addslashes(str) {
        return (str + '').replace(/[\\"']/g, '\\$&').replace(/\u0000/g, '\\0');
    }

    function escapeHtml(str) {
        return (str + '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function calculateRow(input) {
        const row = input.closest('tr');
        const qty = parseFloat(row.querySelector('.row-qty').value) || 0;
        const rate = parseFloat(row.querySelector('.row-rate').value) || 0;
        const discount = parseFloat(row.querySelector('.row-discount')?.value) || 0;
        const amtInput = row.querySelector('.row-amt');
        const total = Math.max(0, (qty * rate) - discount);
        amtInput.value = total.toFixed(2);
        recalculateTotals();
    }

    function recalculateTotals() {
        let totalQty = 0;
        let totalDisc = 0;
        let totalAmt = 0;

        document.querySelectorAll('.mat-row').forEach(row => {
            totalQty += parseFloat(row.querySelector('.row-qty')?.value) || 0;
            totalDisc += parseFloat(row.querySelector('.row-discount')?.value) || 0;
            totalAmt += parseFloat(row.querySelector('.row-amt')?.value) || 0;
        });

        const roundOffActive = document.getElementById('roundOff').checked;
        const roundOffVal = roundOffActive ? (parseFloat(document.getElementById('roundOffValue').value) || 0) : 0;
        const finalBatchCost = Math.max(0, totalAmt + roundOffVal);

        const outputQty = parseFloat(document.getElementById('outputQty').value) || 1;
        const perUnitCost = outputQty > 0 ? (finalBatchCost / outputQty) : 0;

        const received = parseFloat(document.getElementById('receivedValue').value) || 0;
        const balance = Math.max(0, finalBatchCost - received);

        document.getElementById('summaryQty').innerText = totalQty.toFixed(2);
        document.getElementById('summaryDiscount').innerText = '₹' + totalDisc.toFixed(2);
        document.getElementById('summaryAmount').innerText = '₹' + totalAmt.toFixed(2);

        document.getElementById('totalValue').value = '₹' + finalBatchCost.toFixed(2);
        document.getElementById('balanceValue').innerText = '₹' + balance.toFixed(2);
        document.getElementById('perUnitCostDisplay').innerText = '₹' + perUnitCost.toFixed(2);
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.mat-row').forEach(row => calculateRow(row.querySelector('.row-qty')));
        recalculateTotals();
    });
</script>
@endsection
