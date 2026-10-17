@extends('layouts.app', ['activePage' => 'expenses'])

@section('title', ($expense ? 'Edit Expense' : 'New Expense Voucher') . ' — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-receipt" style="color: #ef4444;"></i>
        <span>{{ $expense ? 'Edit Expense Voucher #' . ($expense->expense_no ?? $expense->id) : 'Record New Expense' }}</span>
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

    .expense-form-container {
        padding: 24px 28px 120px;
        max-width: 1100px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .expense-form-container {
            padding: 14px 12px 110px !important;
        }
    }

    /* ── MAIN CARD CONTAINER ──────────────────────────────────────── */
    .expense-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 20px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04), 0 2px 6px -1px rgba(15, 23, 42, 0.02);
        padding: 28px 32px;
    }
    @media (max-width: 768px) {
        .expense-card {
            padding: 18px 16px;
            border-radius: 16px;
        }
    }

    /* ── CARD HEADER ─────────────────────────────────────────────── */
    .exp-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 20px;
        border-bottom: 1px solid #f1f5f9;
        margin-bottom: 22px;
        flex-wrap: wrap;
        gap: 12px;
    }

    .exp-title-box h1 {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.4px;
    }
    .exp-title-box p {
        font-size: 12.5px;
        color: #64748b;
        margin: 2px 0 0;
    }

    /* iOS-style toggle switch for GST */
    .gst-toggle-wrapper {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 13px;
        font-weight: 700;
        color: #334155;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 6px 14px;
        border-radius: 10px;
    }

    .switch {
        position: relative;
        display: inline-block;
        width: 42px;
        height: 22px;
    }
    .switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .slider {
        position: absolute;
        cursor: pointer;
        top: 0; left: 0; right: 0; bottom: 0;
        background-color: #cbd5e1;
        transition: .25s;
        border-radius: 22px;
    }
    .slider:before {
        position: absolute;
        content: "";
        height: 16px;
        width: 16px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .25s;
        border-radius: 50%;
        box-shadow: 0 1px 3px rgba(0,0,0,0.15);
    }
    input:checked + .slider {
        background-color: #ef4444;
    }
    input:checked + .slider:before {
        transform: translateX(20px);
    }

    /* ── FORM ELEMENTS ────────────────────────────────────────────── */
    .form-group {
        margin-bottom: 14px;
    }
    .form-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .form-input-custom {
        width: 100%;
        box-sizing: border-box;
        padding: 9px 13px;
        border: 1.5px solid #e2e8f0;
        border-radius: 9px;
        font-size: 13px;
        color: #0f172a;
        background: #ffffff;
        outline: none;
        transition: all 0.15s ease;
        font-family: inherit;
    }
    .form-input-custom:focus {
        border-color: #ef4444;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.12);
    }

    /* Meta Grid */
    .exp-meta-grid {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr;
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 768px) {
        .exp-meta-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }
    }

    /* ── LINE ITEMS TABLE WRAPPER ─────────────────────────────────── */
    .exp-tbl-wrap {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
        margin-bottom: 16px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #ffffff;
    }
    .exp-table {
        width: 100%;
        min-width: 760px;
        border-collapse: separate;
        border-spacing: 0;
    }
    .exp-table th {
        background: #f8fafc;
        padding: 11px 12px;
        font-size: 11.5px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    .exp-table td {
        padding: 10px 10px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    .exp-table tr:last-child td {
        border-bottom: none;
    }

    .btn-add-row {
        background: #fef2f2;
        border: 1px dashed #fca5a5;
        color: #dc2626;
        font-size: 12.5px;
        font-weight: 800;
        cursor: pointer;
        padding: 8px 16px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s ease;
        margin-bottom: 20px;
    }
    .btn-add-row:hover {
        background: #fee2e2;
        color: #b91c1c;
    }

    /* Live Summary Strip */
    .exp-summary-strip {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 24px;
        font-size: 13px;
        font-weight: 700;
        color: #475569;
        padding: 12px 18px;
        background: #f8fafc;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }
    .exp-summary-strip span strong {
        color: #0f172a;
        font-weight: 800;
    }

    /* ── FOOTER THREE COLUMNS ─────────────────────────────────────── */
    .exp-footer-grid {
        display: grid;
        grid-template-columns: 1fr 1.2fr 1fr;
        gap: 24px;
        padding-top: 20px;
        border-top: 1px solid #f1f5f9;
        margin-bottom: 24px;
    }
    @media (max-width: 900px) {
        .exp-footer-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }
    }

    .exp-attach-btn {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 8px;
        width: 100%;
        transition: background 0.15s ease;
    }
    .exp-attach-btn:hover {
        background: #f1f5f9;
    }

    /* Total Valuation Box */
    .exp-total-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
    }

    /* ── STICKY BOTTOM ACTIONS BAR ────────────────────────────────── */
    .exp-bottom-actions {
        position: sticky;
        bottom: 0;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border-top: 1px solid #e2e8f0;
        padding: 14px 28px;
        margin: 28px -32px -28px;
        border-bottom-left-radius: 20px;
        border-bottom-right-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        z-index: 10;
    }
    @media (max-width: 768px) {
        .exp-bottom-actions {
            margin: 20px -16px -18px;
            padding: 12px 16px;
            border-radius: 0 0 16px 16px;
        }
    }

    .btn-action-cancel {
        padding: 10px 20px;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-action-save {
        padding: 10px 28px;
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: #ffffff;
        border: none;
        border-radius: 9px;
        font-size: 13.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 14px rgba(220, 38, 38, 0.35);
        transition: all 0.2s ease;
    }
    .btn-action-save:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(220, 38, 38, 0.45);
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="expense-form-container">

        {{-- Desktop Navigation Header --}}
        <div style="margin-bottom: 18px;">
            <a href="{{ route('expenses-list') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 6px;">
                <i class="ph-bold ph-arrow-left"></i> Back to Expenses
            </a>
        </div>

        <div class="expense-card">
            <form method="POST" action="{{ route('expense.store') }}" id="expenseForm">
                @csrf
                @if($expense)
                    <input type="hidden" name="expense_id" value="{{ $expense->id }}">
                @endif

                {{-- Card Header --}}
                <div class="exp-card-header">
                    <div class="exp-title-box">
                        <h1>{{ $expense ? 'Edit Expense Voucher' : 'Record New Expense' }}</h1>
                        <p>Fill out expense details, category, line items, and payment mode.</p>
                    </div>

                    <div class="gst-toggle-wrapper">
                        <span>GST Applied</span>
                        <label class="switch">
                            <input type="checkbox" name="is_gst" id="isGstSwitch" value="1" {{ ($expense && $expense->is_gst) ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>

                {{-- Upper Metadata Grid --}}
                <div class="exp-meta-grid">
                    <div class="form-group">
                        <label class="form-label">Expense Category <span style="color: #ef4444;">*</span></label>
                        <select name="category_id" required class="form-input-custom">
                            <option value="">-- Select Expense Category --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (old('category_id', $expense ? $expense->category_id : request('category')) == $cat->id) ? 'selected' : '' }}>
                                    {{ $cat->category_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Expense / Voucher #</label>
                        <input type="text" name="expense_no" value="{{ old('expense_no', $expense ? ($expense->expense_no ?? '1') : '1') }}" class="form-input-custom" placeholder="e.g. EXP-1001">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Date <span style="color: #ef4444;">*</span></label>
                        <input type="date" name="expense_date" value="{{ old('expense_date', $expense ? ($expense->expense_date ?? date('Y-m-d')) : date('Y-m-d')) }}" required class="form-input-custom">
                    </div>
                </div>

                {{-- Line Items Table (Horizontally Scrollable on Mobile) --}}
                <div class="exp-tbl-wrap">
                    <table class="exp-table" id="itemsTable">
                        <thead>
                            <tr>
                                <th style="width: 40px; text-align: center;">#</th>
                                <th style="min-width: 200px;">Expense Item / Description</th>
                                <th style="width: 90px;">Qty</th>
                                <th style="width: 110px;">Unit</th>
                                <th style="width: 150px;">Price / Unit</th>
                                <th style="width: 140px;">Tax Rate</th>
                                <th style="width: 120px; text-align: right;">Amount (₹)</th>
                                <th style="width: 40px; text-align: center;"></th>
                            </tr>
                        </thead>
                        <tbody id="itemsBody">
                            @php
                                $existingItems = $expense && $expense->items && $expense->items->count() > 0 ? $expense->items : null;
                            @endphp

                            @if($existingItems)
                                @foreach($existingItems as $idx => $item)
                                    <tr class="item-row">
                                        <td class="row-num" style="font-size: 12.5px; font-weight: 700; color: #64748b; text-align: center;">{{ $idx + 1 }}</td>
                                        <td>
                                            <input type="text" name="items[{{ $idx }}][item_name]" value="{{ $item->item_name }}" placeholder="e.g. Printer ink, Tea/coffee, Office rent" class="form-input-custom">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="items[{{ $idx }}][qty]" value="{{ $item->qty }}" class="form-input-custom qty-input" oninput="calculateTotals()">
                                        </td>
                                        <td>
                                            <select name="items[{{ $idx }}][unit]" class="form-input-custom">
                                                <option value="NONE" {{ $item->unit == 'NONE' ? 'selected' : '' }}>NONE</option>
                                                <option value="BAGS" {{ $item->unit == 'BAGS' ? 'selected' : '' }}>BAGS</option>
                                                <option value="BOTTLES" {{ $item->unit == 'BOTTLES' ? 'selected' : '' }}>BOTTLES</option>
                                                <option value="BOX" {{ $item->unit == 'BOX' ? 'selected' : '' }}>BOX</option>
                                                <option value="BUNDLES" {{ $item->unit == 'BUNDLES' ? 'selected' : '' }}>BUNDLES</option>
                                                <option value="PCS" {{ $item->unit == 'PCS' ? 'selected' : '' }}>PCS</option>
                                                <option value="KGS" {{ $item->unit == 'KGS' ? 'selected' : '' }}>KGS</option>
                                                <option value="LTR" {{ $item->unit == 'LTR' ? 'selected' : '' }}>LTR</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="items[{{ $idx }}][price_per_unit]" value="{{ $item->price_per_unit }}" class="form-input-custom price-input" placeholder="0.00" oninput="calculateTotals()">
                                            <select name="items[{{ $idx }}][price_tax_type]" class="form-input-custom price-tax-type" style="margin-top: 4px; font-size: 11px; padding: 4px 6px;" onchange="calculateTotals()">
                                                <option value="Without Tax" {{ $item->price_tax_type == 'Without Tax' ? 'selected' : '' }}>Without Tax</option>
                                                <option value="With Tax" {{ $item->price_tax_type == 'With Tax' ? 'selected' : '' }}>With Tax</option>
                                            </select>
                                        </td>
                                        <td>
                                            <select name="items[{{ $idx }}][tax_rate]" class="form-input-custom tax-rate-select" onchange="calculateTotals()">
                                                <option value="NONE" {{ $item->tax_rate == 'NONE' ? 'selected' : '' }}>NONE (0%)</option>
                                                <option value="GST@0%" {{ $item->tax_rate == 'GST@0%' ? 'selected' : '' }}>GST @ 0%</option>
                                                <option value="GST@5%" {{ $item->tax_rate == 'GST@5%' ? 'selected' : '' }}>GST @ 5%</option>
                                                <option value="GST@12%" {{ $item->tax_rate == 'GST@12%' ? 'selected' : '' }}>GST @ 12%</option>
                                                <option value="GST@18%" {{ $item->tax_rate == 'GST@18%' ? 'selected' : '' }}>GST @ 18%</option>
                                                <option value="GST@28%" {{ $item->tax_rate == 'GST@28%' ? 'selected' : '' }}>GST @ 28%</option>
                                            </select>
                                            <div style="font-size: 11px; color: #64748b; margin-top: 4px;" class="tax-amount-label">₹0.00</div>
                                            <input type="hidden" name="items[{{ $idx }}][tax_amount]" class="tax-amount-input" value="{{ $item->tax_amount }}">
                                        </td>
                                        <td style="text-align: right; font-size: 13.5px; font-weight: 800; color: #0f172a;">
                                            <span class="row-amount-span">0.00</span>
                                            <input type="hidden" name="items[{{ $idx }}][row_amount]" class="row-amount-input" value="{{ $item->row_amount }}">
                                        </td>
                                        <td style="text-align: center;">
                                            <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; font-size: 16px; cursor: pointer;" title="Remove row">
                                                <i class="ph-bold ph-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                @for($i = 0; $i < 2; $i++)
                                    <tr class="item-row">
                                        <td class="row-num" style="font-size: 12.5px; font-weight: 700; color: #64748b; text-align: center;">{{ $i + 1 }}</td>
                                        <td>
                                            <input type="text" name="items[{{ $i }}][item_name]" placeholder="e.g. Office stationery, Taxi fare, Lunch" class="form-input-custom">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="items[{{ $i }}][qty]" value="1" class="form-input-custom qty-input" oninput="calculateTotals()">
                                        </td>
                                        <td>
                                            <select name="items[{{ $i }}][unit]" class="form-input-custom">
                                                <option value="NONE">NONE</option>
                                                <option value="BAGS">BAGS</option>
                                                <option value="BOTTLES">BOTTLES</option>
                                                <option value="BOX">BOX</option>
                                                <option value="BUNDLES">BUNDLES</option>
                                                <option value="PCS">PCS</option>
                                                <option value="KGS">KGS</option>
                                                <option value="LTR">LTR</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="items[{{ $i }}][price_per_unit]" placeholder="0.00" class="form-input-custom price-input" oninput="calculateTotals()">
                                            <select name="items[{{ $i }}][price_tax_type]" class="form-input-custom price-tax-type" style="margin-top: 4px; font-size: 11px; padding: 4px 6px;" onchange="calculateTotals()">
                                                <option value="Without Tax">Without Tax</option>
                                                <option value="With Tax">With Tax</option>
                                            </select>
                                        </td>
                                        <td>
                                            <select name="items[{{ $i }}][tax_rate]" class="form-input-custom tax-rate-select" onchange="calculateTotals()">
                                                <option value="NONE">NONE (0%)</option>
                                                <option value="GST@0%">GST @ 0%</option>
                                                <option value="GST@5%">GST @ 5%</option>
                                                <option value="GST@12%">GST @ 12%</option>
                                                <option value="GST@18%">GST @ 18%</option>
                                                <option value="GST@28%">GST @ 28%</option>
                                            </select>
                                            <div style="font-size: 11px; color: #64748b; margin-top: 4px;" class="tax-amount-label">₹0.00</div>
                                            <input type="hidden" name="items[{{ $i }}][tax_amount]" class="tax-amount-input" value="0">
                                        </td>
                                        <td style="text-align: right; font-size: 13.5px; font-weight: 800; color: #0f172a;">
                                            <span class="row-amount-span">0.00</span>
                                            <input type="hidden" name="items[{{ $i }}][row_amount]" class="row-amount-input" value="0">
                                        </td>
                                        <td style="text-align: center;">
                                            <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; font-size: 16px; cursor: pointer;" title="Remove row">
                                                <i class="ph-bold ph-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endfor
                            @endif
                        </tbody>
                    </table>
                </div>

                <button type="button" class="btn-add-row" onclick="addRow()">
                    <i class="ph-bold ph-plus"></i> Add Item Line
                </button>

                {{-- Live Summary Strip --}}
                <div class="exp-summary-strip">
                    <span>Total Items: <strong id="summaryTotalQty">0</strong></span>
                    <span>Total Tax: <strong>₹<span id="summaryTax">0.00</span></strong></span>
                    <span>Subtotal: <strong>₹<span id="summaryAmount">0.00</span></strong></span>
                </div>

                {{-- Footer Three Columns --}}
                <div class="exp-footer-grid">
                    {{-- Col 1: Payment Mode --}}
                    <div>
                        <div class="form-group">
                            <label class="form-label">Payment Mode</label>
                            <select name="payment_type" class="form-input-custom">
                                <option value="Cash" {{ (old('payment_type', $expense ? $expense->payment_type : 'Cash') == 'Cash') ? 'selected' : '' }}>Cash</option>
                                <option value="Bank Transfer" {{ (old('payment_type', $expense ? $expense->payment_type : '') == 'Bank Transfer') ? 'selected' : '' }}>Bank Transfer / NEFT</option>
                                <option value="UPI / Online" {{ (old('payment_type', $expense ? $expense->payment_type : '') == 'UPI / Online') ? 'selected' : '' }}>UPI / Online Payment</option>
                                <option value="Cheque" {{ (old('payment_type', $expense ? $expense->payment_type : '') == 'Cheque') ? 'selected' : '' }}>Cheque</option>
                            </select>
                        </div>
                    </div>

                    {{-- Col 2: Notes & Attachments --}}
                    <div>
                        <button type="button" class="exp-attach-btn" onclick="toggleInput('descBox')">
                            <i class="ph-bold ph-note-pencil"></i> Add Voucher Description / Notes
                        </button>
                        <div id="descBox" style="{{ ($expense && $expense->description) ? '' : 'display: none;' }} margin-bottom: 8px;">
                            <textarea name="description" rows="2" placeholder="Enter notes or vendor remarks..." class="form-input-custom">{{ old('description', $expense ? $expense->description : '') }}</textarea>
                        </div>

                        <button type="button" class="exp-attach-btn" onclick="toggleInput('imageBox')">
                            <i class="ph-bold ph-camera"></i> Attach Receipt Photo
                        </button>
                        <div id="imageBox" style="display: none; margin-bottom: 8px;">
                            <input type="file" name="image" class="form-input-custom" accept="image/*">
                        </div>
                    </div>

                    {{-- Col 3: Grand Total Box --}}
                    <div>
                        <div class="exp-total-box">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                                <label style="font-size: 13px; font-weight: 700; color: #475569; display: flex; align-items: center; gap: 6px; cursor: pointer;">
                                    <input type="checkbox" id="roundOffCheck" onchange="calculateTotals()"> Round Off
                                </label>
                                <input type="number" step="0.01" name="round_off" id="roundOffInput" value="{{ old('round_off', $expense ? ($expense->round_off ?? '0.00') : '0.00') }}" class="form-input-custom" style="width: 100px; text-align: right;" oninput="calculateTotals()">
                            </div>

                            <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #e2e8f0; padding-top: 12px;">
                                <label style="font-size: 15px; font-weight: 800; color: #0f172a;">Grand Total</label>
                                <div style="display: flex; align-items: center; gap: 4px;">
                                    <span style="font-weight: 800; color: #ef4444; font-size: 16px;">₹</span>
                                    <input type="number" step="0.01" name="total_amount" id="grandTotalInput" value="{{ old('total_amount', $expense ? $expense->total_amount : '0.00') }}" required class="form-input-custom" style="width: 140px; text-align: right; font-size: 16px; font-weight: 800; color: #ef4444;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Bottom Actions Bar --}}
                <div class="exp-bottom-actions">
                    <a href="{{ route('expenses-list') }}" class="btn-action-cancel">
                        <i class="ph-bold ph-x"></i> Cancel
                    </a>
                    <button type="submit" class="btn-action-save">
                        <i class="ph-bold ph-check"></i> {{ $expense ? 'Update Expense' : 'Save Expense Voucher' }}
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
let rowIndex = {{ ($existingItems && count($existingItems) > 0) ? count($existingItems) : 2 }};

function toggleInput(id) {
    const el = document.getElementById(id);
    if (el) {
        el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'block' : 'none';
    }
}

function addRow() {
    const tbody = document.getElementById('itemsBody');
    const tr = document.createElement('tr');
    tr.className = 'item-row';
    tr.innerHTML = `
        <td class="row-num" style="font-size: 12.5px; font-weight: 700; color: #64748b; text-align: center;">${tbody.children.length + 1}</td>
        <td>
            <input type="text" name="items[${rowIndex}][item_name]" placeholder="Item / expense description" class="form-input-custom">
        </td>
        <td>
            <input type="number" step="0.01" name="items[${rowIndex}][qty]" value="1" class="form-input-custom qty-input" oninput="calculateTotals()">
        </td>
        <td>
            <select name="items[${rowIndex}][unit]" class="form-input-custom">
                <option value="NONE">NONE</option>
                <option value="BAGS">BAGS</option>
                <option value="BOTTLES">BOTTLES</option>
                <option value="BOX">BOX</option>
                <option value="BUNDLES">BUNDLES</option>
                <option value="PCS">PCS</option>
                <option value="KGS">KGS</option>
                <option value="LTR">LTR</option>
            </select>
        </td>
        <td>
            <input type="number" step="0.01" name="items[${rowIndex}][price_per_unit]" placeholder="0.00" class="form-input-custom price-input" oninput="calculateTotals()">
            <select name="items[${rowIndex}][price_tax_type]" class="form-input-custom price-tax-type" style="margin-top: 4px; font-size: 11px; padding: 4px 6px;" onchange="calculateTotals()">
                <option value="Without Tax">Without Tax</option>
                <option value="With Tax">With Tax</option>
            </select>
        </td>
        <td>
            <select name="items[${rowIndex}][tax_rate]" class="form-input-custom tax-rate-select" onchange="calculateTotals()">
                <option value="NONE">NONE (0%)</option>
                <option value="GST@0%">GST @ 0%</option>
                <option value="GST@5%">GST @ 5%</option>
                <option value="GST@12%">GST @ 12%</option>
                <option value="GST@18%">GST @ 18%</option>
                <option value="GST@28%">GST @ 28%</option>
            </select>
            <div style="font-size: 11px; color: #64748b; margin-top: 4px;" class="tax-amount-label">₹0.00</div>
            <input type="hidden" name="items[${rowIndex}][tax_amount]" class="tax-amount-input" value="0">
        </td>
        <td style="text-align: right; font-size: 13.5px; font-weight: 800; color: #0f172a;">
            <span class="row-amount-span">0.00</span>
            <input type="hidden" name="items[${rowIndex}][row_amount]" class="row-amount-input" value="0">
        </td>
        <td style="text-align: center;">
            <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; font-size: 16px; cursor: pointer;" title="Remove row">
                <i class="ph-bold ph-trash"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
    rowIndex++;
    calculateTotals();
}

function removeRow(btn) {
    const row = btn.closest('tr');
    row.remove();
    updateRowNumbers();
    calculateTotals();
}

function updateRowNumbers() {
    const rows = document.querySelectorAll('#itemsBody tr');
    rows.forEach((row, idx) => {
        const numCell = row.querySelector('.row-num');
        if (numCell) numCell.textContent = idx + 1;
    });
}

function calculateTotals() {
    let totalQty = 0;
    let totalTax = 0;
    let totalAmount = 0;

    const rows = document.querySelectorAll('#itemsBody tr');
    rows.forEach(row => {
        const qty = parseFloat(row.querySelector('.qty-input')?.value || 0);
        const price = parseFloat(row.querySelector('.price-input')?.value || 0);
        const taxSel = row.querySelector('.tax-rate-select')?.value || 'NONE';
        const priceTaxType = row.querySelector('.price-tax-type')?.value || 'Without Tax';

        let taxPct = 0;
        if (taxSel.includes('5%')) taxPct = 5;
        else if (taxSel.includes('12%')) taxPct = 12;
        else if (taxSel.includes('18%')) taxPct = 18;
        else if (taxSel.includes('28%')) taxPct = 28;

        let rowTax = 0;
        let rowTotal = 0;
        const baseAmount = qty * price;

        if (priceTaxType === 'With Tax' && taxPct > 0) {
            rowTotal = baseAmount;
            rowTax = baseAmount - (baseAmount / (1 + (taxPct / 100)));
        } else {
            rowTax = baseAmount * (taxPct / 100);
            rowTotal = baseAmount + rowTax;
        }

        const taxLabel = row.querySelector('.tax-amount-label');
        if (taxLabel) taxLabel.textContent = '₹' + rowTax.toFixed(2);
        const taxInput = row.querySelector('.tax-amount-input');
        if (taxInput) taxInput.value = rowTax.toFixed(2);

        const rowAmountSpan = row.querySelector('.row-amount-span');
        if (rowAmountSpan) rowAmountSpan.textContent = rowTotal.toFixed(2);
        const rowAmountInput = row.querySelector('.row-amount-input');
        if (rowAmountInput) rowAmountInput.value = rowTotal.toFixed(2);

        totalQty += qty;
        totalTax += rowTax;
        totalAmount += rowTotal;
    });

    const sumQty = document.getElementById('summaryTotalQty');
    if (sumQty) sumQty.textContent = totalQty;
    const sumTax = document.getElementById('summaryTax');
    if (sumTax) sumTax.textContent = totalTax.toFixed(2);
    const sumAmt = document.getElementById('summaryAmount');
    if (sumAmt) sumAmt.textContent = totalAmount.toFixed(2);

    const roundOffVal = parseFloat(document.getElementById('roundOffInput')?.value || 0);
    const grandTotal = totalAmount + roundOffVal;

    const grandTotalInput = document.getElementById('grandTotalInput');
    if (grandTotalInput && (!document.activeElement || document.activeElement.id !== 'grandTotalInput')) {
        grandTotalInput.value = grandTotal.toFixed(2);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    calculateTotals();
});
</script>
@endsection
