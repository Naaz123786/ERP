@extends('layouts.app')

@section('title', ($sale ? 'Edit' : 'New') . ' Sale Invoice — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-receipt" style="color: #ea580c;"></i>
        <span>{{ $sale ? 'Edit Sale Invoice' : 'New Sale Invoice' }}</span>
    </div>
@endsection

@push('head')
<style>
    html body .app .main {
        height: 100vh;
        display: flex;
        flex-direction: column;
        overflow: hidden !important;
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

    .report-container {
        padding: 24px 28px 120px;
        max-width: 1300px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .report-container {
            padding: 14px 12px 110px !important;
        }
    }

    /* ── CARD SURFACES ────────────────────────────────────────────── */
    .inv-main-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 20px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04), 0 2px 6px -1px rgba(15, 23, 42, 0.02);
        padding: 26px 28px;
    }
    @media (max-width: 768px) {
        .inv-main-card {
            padding: 16px 14px;
            border-radius: 16px;
        }
    }

    /* ── HEADER ROW ───────────────────────────────────────────────── */
    .inv-header-flex {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 22px;
    }
    .inv-header-title {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .inv-header-title h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.5px;
    }
    .inv-badge-type {
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        padding: 4px 10px;
        border-radius: 20px;
        background: #fff7ed;
        color: #ea580c;
        border: 1px solid #ffedd5;
    }

    /* ── MODE SWITCH TOGGLE (Cash / Credit) ───────────────────────── */
    .sale-mode-segmented {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 12px;
        gap: 4px;
        user-select: none;
    }
    .sale-mode-opt {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
        color: #64748b;
    }
    .sale-mode-opt.active.credit {
        background: #ffffff;
        color: #2563eb;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.15);
    }
    .sale-mode-opt.active.cash {
        background: #ffffff;
        color: #16a34a;
        box-shadow: 0 2px 8px rgba(22, 163, 74, 0.15);
    }

    /* ── META GRID (Customer & Invoice Details) ───────────────────── */
    .inv-meta-grid {
        display: grid;
        grid-template-columns: 1.35fr 1fr;
        gap: 20px;
        margin-bottom: 24px;
        background: #f8fafc;
        padding: 20px;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
    }
    @media (max-width: 900px) {
        .inv-meta-grid {
            grid-template-columns: 1fr;
            padding: 16px;
            gap: 16px;
        }
    }

    .inv-customer-col {
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 14px;
    }
    @media (max-width: 600px) {
        .inv-customer-col {
            grid-template-columns: 1fr;
            gap: 10px;
        }
    }

    .inv-meta-col {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .inv-meta-field-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    @media (max-width: 600px) {
        .inv-meta-field-row {
            flex-direction: column;
            align-items: stretch;
            gap: 4px;
        }
    }

    .inv-label {
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 6px;
        display: block;
    }

    .inv-input, .inv-select, .inv-textarea {
        width: 100%;
        box-sizing: border-box;
        padding: 9px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        font-size: 13.5px;
        color: #0f172a;
        background: #ffffff;
        outline: none;
        transition: all 0.15s ease;
    }
    .inv-input:focus, .inv-select:focus, .inv-textarea:focus {
        border-color: #ea580c;
        box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.12);
        background: #ffffff;
    }

    /* ── ITEMS TABLE ──────────────────────────────────────────────── */
    .inv-tbl-wrap {
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
        margin-bottom: 16px;
        background: #ffffff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.02);
    }
    .inv-tbl {
        width: 100%;
        min-width: 760px;
        border-collapse: collapse;
        font-size: 13px;
    }
    .inv-tbl th {
        background: #f8fafc;
        color: #475569;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 12px 10px;
        border-bottom: 1.5px solid #e2e8f0;
        text-align: left;
    }
    .inv-tbl td {
        padding: 10px 8px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
    }
    .inv-tbl tbody tr:hover td {
        background: #fdfdfd;
    }

    /* Swipe hint on mobile */
    .mobile-scroll-hint {
        display: none;
        font-size: 11.5px;
        color: #64748b;
        font-weight: 600;
        margin-bottom: 6px;
        align-items: center;
        gap: 6px;
    }
    @media (max-width: 768px) {
        .mobile-scroll-hint { display: flex; }
    }

    /* Table Summary Strip */
    .inv-table-summary-strip {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 24px;
        padding: 12px 18px;
        background: #f8fafc;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
    }
    .add-row-btn {
        background: none;
        border: none;
        color: #ea580c;
        font-weight: 800;
        font-size: 13.5px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 8px;
        background: #fff7ed;
        border: 1px solid #ffedd5;
        transition: all 0.15s ease;
    }
    .add-row-btn:hover {
        background: #ea580c;
        color: #ffffff;
    }
    .inv-live-totals-pills {
        display: flex;
        gap: 16px;
        font-size: 13px;
        font-weight: 700;
        color: #334155;
        flex-wrap: wrap;
    }

    /* ── FOOTER 3-COLUMN SECTION ──────────────────────────────────── */
    .inv-footer-grid {
        display: grid;
        grid-template-columns: 1fr 1fr 1.1fr;
        gap: 20px;
        margin-bottom: 24px;
    }
    @media (max-width: 1024px) {
        .inv-footer-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }
    }

    .inv-footer-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
    }

    .btn-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-badge:hover, .btn-badge.active {
        background: #fff7ed;
        border-color: #fdba74;
        color: #ea580c;
    }

    /* Total Calculations Box */
    .inv-calc-box {
        background: linear-gradient(135deg, #ffffff, #f8fafc);
        border: 1.5px solid #e2e8f0;
        border-radius: 16px;
        padding: 18px 20px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
    }
    .calc-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13.5px;
    }

    /* ── ACTION BAR (Bottom) ──────────────────────────────────────── */
    .inv-action-bar {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        margin-top: 24px;
        padding-top: 20px;
        border-top: 1px solid #e2e8f0;
    }
    @media (max-width: 768px) {
        .inv-action-bar {
            flex-direction: column;
            gap: 10px;
        }
        .inv-action-bar button, .inv-action-bar a {
            width: 100% !important;
            justify-content: center;
        }
    }

    .btn-save-inv {
        padding: 12px 32px;
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        color: #ffffff;
        border: none;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 16px rgba(234, 88, 12, 0.35);
        transition: all 0.2s ease;
    }
    .btn-save-inv:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 22px rgba(234, 88, 12, 0.45);
    }
    .btn-save-inv:active {
        transform: translateY(0);
    }

    .btn-print-inv {
        padding: 12px 22px;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        <!-- Top Breadcrumb & Actions (Desktop only) -->
        <div class="header-flex-row" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
                    <i class="ph-bold ph-receipt" style="color: #ea580c;"></i>
                    Sale &gt; {{ $sale ? 'Edit Invoice' : 'New Invoice' }}
                </h1>
                <a href="{{ route('dashboard') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; color: #475569; text-decoration: none; font-size: 12.5px; font-weight: 700;">
                    <i class="ph ph-arrow-left"></i> Dashboard
                </a>
            </div>
            <div>
                <a href="{{ route('sales-list') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; color: #0f172a; text-decoration: none; font-size: 13px; font-weight: 700;">
                    <i class="ph ph-arrow-left"></i> Back to List
                </a>
            </div>
        </div>

        @if($errors->any())
            <div style="background: #fef2f2; border: 1px solid #fca5a5; color: #dc2626; padding: 12px 16px; border-radius: 12px; font-size: 13.5px; font-weight: 600; margin-bottom: 20px;">
                <ul style="margin: 0; padding-left: 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="inv-main-card">
            <form id="sale-form" action="{{ route('sale-invoice.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if($sale && !$duplicate)
                    <input type="hidden" name="sale_id" value="{{ $sale->id }}">
                @endif

                <!-- ── 1. Top Bar: Sale Mode Toggle ────────────────────────── -->
                <div class="inv-header-flex">
                    <div class="inv-header-title">
                        <span class="inv-badge-type">{{ $sale ? 'EDITING BILL' : 'NEW BILLING' }}</span>
                        <div class="sale-mode-segmented">
                            <div class="sale-mode-opt credit {{ old('payment_type', ($sale && $sale->payment_type == 'Cash') ? 'Cash' : 'Credit') == 'Credit' ? 'active' : '' }}" onclick="selectSaleMode('Credit')">
                                <i class="ph-bold ph-credit-card"></i>
                                <span>Credit Sale</span>
                            </div>
                            <div class="sale-mode-opt cash {{ old('payment_type', ($sale && $sale->payment_type == 'Cash') ? 'Cash' : 'Credit') == 'Cash' ? 'active' : '' }}" onclick="selectSaleMode('Cash')">
                                <i class="ph-bold ph-money"></i>
                                <span>Cash Sale</span>
                            </div>
                        </div>
                        <input type="hidden" name="payment_type" id="payment_type_input" value="{{ old('payment_type', $sale ? $sale->payment_type : 'Credit') }}">
                        <input type="hidden" name="is_cash" id="is_cash_hidden" value="{{ old('is_cash', ($sale && $sale->payment_type == 'Cash')) ? '1' : '0' }}">
                    </div>
                </div>

                <!-- ── 2. Customer & Invoice Meta Grid ─────────────────────── -->
                <div class="inv-meta-grid">
                    
                    <!-- Left: Customer Information -->
                    <div>
                        <div class="inv-customer-col">
                            <div>
                                <label class="inv-label">Customer / Party Name <span style="color: #ef4444;">*</span></label>
                                <input type="text" name="party_name" id="party_name_input" list="parties_list" placeholder="Search by Customer Name" value="{{ old('party_name', $sale && $sale->party ? $sale->party->party_name : '') }}" required class="inv-input" onchange="autoFillPhone(this)">
                                <datalist id="parties_list">
                                    @foreach($parties as $p)
                                        <option value="{{ $p->party_name }}" data-phone="{{ $p->phone_number }}" data-id="{{ $p->id }}">{{ $p->phone_number ? $p->phone_number : '' }}</option>
                                    @endforeach
                                </datalist>
                                <input type="hidden" name="party_id" id="party_id_hidden" value="{{ old('party_id', $sale ? $sale->party_id : '') }}">
                            </div>
                            <div>
                                <label class="inv-label">Phone Number</label>
                                <input type="text" name="phone_no" id="phone_no_input" placeholder="10-digit phone" value="{{ old('phone_no', $sale ? $sale->phone_no : '') }}" class="inv-input">
                            </div>
                        </div>
                    </div>

                    <!-- Right: Invoice Metadata -->
                    <div class="inv-meta-col">
                        <div class="inv-meta-field-row">
                            <label class="inv-label" style="margin: 0;">Invoice Number</label>
                            <input type="text" name="invoice_number" value="{{ old('invoice_number', $sale ? ($duplicate ? '25' : $sale->invoice_number) : '25') }}" required class="inv-input" style="max-width: 200px; font-weight: 800; color: #ea580c; text-align: right;">
                        </div>
                        <div class="inv-meta-field-row">
                            <label class="inv-label" style="margin: 0;">Invoice Date</label>
                            <input type="date" name="invoice_date" value="{{ old('invoice_date', $sale ? $sale->invoice_date : date('Y-m-d')) }}" required class="inv-input" style="max-width: 200px; text-align: right;">
                        </div>
                        <div class="inv-meta-field-row">
                            <label class="inv-label" style="margin: 0;">State of Supply</label>
                            <select name="state_of_supply" class="inv-select" style="max-width: 200px;">
                                <option value="">Select State</option>
                                <option value="36-TELANGANA" selected>36-TELANGANA</option>
                                <option value="07-DELHI">07-DELHI</option>
                                <option value="27-MAHARASHTRA">27-MAHARASHTRA</option>
                                <option value="33-TAMIL NADU">33-TAMIL NADU</option>
                                <option value="29-KARNATAKA">29-KARNATAKA</option>
                                <option value="24-GUJARAT">24-GUJARAT</option>
                                <option value="09-UTTAR PRADESH">09-UTTAR PRADESH</option>
                                <option value="19-WEST BENGAL">19-WEST BENGAL</option>
                                <option value="08-RAJASTHAN">08-RAJASTHAN</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- ── 3. Line Items Table ─────────────────────────────────── -->
                <div class="mobile-scroll-hint">
                    <i class="ph-bold ph-arrows-left-right"></i>
                    <span>Swipe horizontally on table to edit all item columns</span>
                </div>

                <div class="inv-tbl-wrap">
                    <table class="inv-tbl" id="itemsTable">
                        <thead>
                            <tr>
                                <th style="width: 36px; text-align: center;">#</th>
                                <th>Item Description</th>
                                <th style="width: 85px;">Qty</th>
                                <th style="width: 105px;">Unit</th>
                                <th style="width: 115px;">Price / Unit</th>
                                <th style="width: 95px;">Discount</th>
                                <th style="width: 100px;">GST Tax</th>
                                <th style="width: 110px; text-align: right;">Total Amount</th>
                                <th style="width: 36px; text-align: center;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($sale && $sale->items->isNotEmpty())
                                @foreach($sale->items as $idx => $it)
                                    <tr class="item-row">
                                        <td style="text-align: center; font-weight: 700; color: #94a3b8; padding-top: 14px;" class="row-num">{{ $idx + 1 }}</td>
                                        <td>
                                            <input type="text" name="item_name[]" value="{{ $it->item_name }}" placeholder="Product or service name" required class="inv-input">
                                        </td>
                                        <td>
                                            <input type="number" step="0.001" name="qty[]" value="{{ $it->quantity }}" oninput="recalc()" required class="inv-input">
                                        </td>
                                        <td>
                                            <select name="unit[]" class="inv-select">
                                                <option value="BAGS" {{ ($it->unit == 'BAGS') ? 'selected' : '' }}>BAGS</option>
                                                <option value="PCS" {{ ($it->unit == 'PCS') ? 'selected' : '' }}>PCS</option>
                                                <option value="KG" {{ ($it->unit == 'KG') ? 'selected' : '' }}>KG</option>
                                                <option value="BOX" {{ ($it->unit == 'BOX') ? 'selected' : '' }}>BOX</option>
                                                <option value="MTR" {{ ($it->unit == 'MTR') ? 'selected' : '' }}>MTR</option>
                                                <option value="LTR" {{ ($it->unit == 'LTR') ? 'selected' : '' }}>LTR</option>
                                                <option value="NOS" {{ ($it->unit == 'NOS') ? 'selected' : '' }}>NOS</option>
                                                <option value="SET" {{ ($it->unit == 'SET') ? 'selected' : '' }}>SET</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="price_per_unit[]" value="{{ $it->rate }}" oninput="recalc()" required class="inv-input">
                                            <div style="font-size: 10.5px; margin-top: 4px;">
                                                <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #ea580c; text-decoration: none; font-weight: 700;">Without Tax</a>
                                                <input type="hidden" name="tax_type[]" value="without_tax">
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="discount[]" value="{{ $it->discount_amount ?? 0 }}" oninput="recalc()" class="inv-input">
                                        </td>
                                        <td>
                                            <select name="tax[]" onchange="recalc()" class="inv-select">
                                                <option value="0" {{ ($it->gst_rate == 0) ? 'selected' : '' }}>0% (None)</option>
                                                <option value="5" {{ ($it->gst_rate == 5) ? 'selected' : '' }}>5%</option>
                                                <option value="12" {{ ($it->gst_rate == 12) ? 'selected' : '' }}>12%</option>
                                                <option value="18" {{ ($it->gst_rate == 18) ? 'selected' : '' }}>18%</option>
                                                <option value="28" {{ ($it->gst_rate == 28) ? 'selected' : '' }}>28%</option>
                                            </select>
                                        </td>
                                        <td style="text-align: right; font-weight: 800; color: #0f172a; padding-top: 14px;">
                                            <span class="row-amt">0.00</span>
                                        </td>
                                        <td style="text-align: center; padding-top: 12px;">
                                            <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 18px;" title="Remove row">
                                                <i class="ph-bold ph-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr class="item-row">
                                    <td style="text-align: center; font-weight: 700; color: #94a3b8; padding-top: 14px;" class="row-num">1</td>
                                    <td>
                                        <input type="text" name="item_name[]" placeholder="Product or service name" required class="inv-input">
                                    </td>
                                    <td>
                                        <input type="number" step="0.001" name="qty[]" value="1" oninput="recalc()" required class="inv-input">
                                    </td>
                                    <td>
                                        <select name="unit[]" class="inv-select">
                                            <option value="PCS" selected>PCS</option>
                                            <option value="BAGS">BAGS</option>
                                            <option value="KG">KG</option>
                                            <option value="BOX">BOX</option>
                                            <option value="MTR">MTR</option>
                                            <option value="LTR">LTR</option>
                                            <option value="NOS">NOS</option>
                                            <option value="SET">SET</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="price_per_unit[]" value="0" oninput="recalc()" required class="inv-input">
                                        <div style="font-size: 10.5px; margin-top: 4px;">
                                            <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #ea580c; text-decoration: none; font-weight: 700;">Without Tax</a>
                                            <input type="hidden" name="tax_type[]" value="without_tax">
                                        </div>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="discount[]" value="0" oninput="recalc()" class="inv-input">
                                    </td>
                                    <td>
                                        <select name="tax[]" onchange="recalc()" class="inv-select">
                                            <option value="0" selected>0% (None)</option>
                                            <option value="5">5%</option>
                                            <option value="12">12%</option>
                                            <option value="18">18%</option>
                                            <option value="28">28%</option>
                                        </select>
                                    </td>
                                    <td style="text-align: right; font-weight: 800; color: #0f172a; padding-top: 14px;">
                                        <span class="row-amt">0.00</span>
                                    </td>
                                    <td style="text-align: center; padding-top: 12px;">
                                        <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 18px;" title="Remove row">
                                            <i class="ph-bold ph-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                <!-- Table Bottom Row -->
                <div class="inv-table-summary-strip">
                    <button type="button" onclick="addRow()" class="add-row-btn">
                        <i class="ph-bold ph-plus-circle" style="font-size: 17px;"></i>
                        <span>Add Line Item</span>
                    </button>
                    <div class="inv-live-totals-pills">
                        <span>Items: <strong id="lbl_total_qty">0</strong></span>
                        <span>Discount: <strong id="lbl_total_discount">₹0.00</strong></span>
                        <span>Tax: <strong id="lbl_total_tax">₹0.00</strong></span>
                        <span>Subtotal: <strong id="lbl_total_amount" style="color: #ea580c;">₹0.00</strong></span>
                    </div>
                </div>

                <!-- ── 4. Footer 3-Column Section ──────────────────────────── -->
                <div class="inv-footer-grid">
                    
                    <!-- Col 1: Terms & Conditions -->
                    <div class="inv-footer-box">
                        <label class="inv-label">Terms &amp; Notes</label>
                        <select class="inv-select" style="margin-bottom: 8px;" onchange="applyTermsPreset(this)">
                            <option value="">Select standard terms...</option>
                            <option value="1">Payment due within 30 days of invoice date.</option>
                            <option value="2">Goods once sold will not be returned or exchanged.</option>
                            <option value="3">Interest @18% p.a. will be levied on delayed payments.</option>
                        </select>
                        <textarea name="terms_conditions" id="terms_input" rows="3" class="inv-textarea" placeholder="Add terms or notes for the customer">{{ old('terms_conditions', $sale ? $sale->terms_conditions : '') }}</textarea>
                        
                        <div style="display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap;">
                            <button type="button" class="btn-badge" onclick="toggleBadge(this, 'warranty')">
                                <i class="ph-bold ph-shield-check"></i> Warranty
                            </button>
                            <button type="button" class="btn-badge" onclick="toggleBadge(this, 'guarantee')">
                                <i class="ph-bold ph-certificate"></i> Guarantee
                            </button>
                            <input type="hidden" name="warranty_years" id="warranty_input" value="0">
                            <input type="hidden" name="guarantee_years" id="guarantee_input" value="0">
                        </div>
                    </div>

                    <!-- Col 2: Payment Details & Attachments -->
                    <div class="inv-footer-box">
                        <label class="inv-label">Payment Mode</label>
                        <select name="payment_type_select" id="payment_type_select" class="inv-select" onchange="syncPaymentSelect(this.value)" style="margin-bottom: 12px;">
                            <option value="Credit" selected>Credit (Pay Later)</option>
                            <option value="Cash">Cash in Hand</option>
                            <option value="UPI / Online">UPI / QR Payment</option>
                            <option value="Bank Transfer">Bank Transfer (NEFT/RTGS)</option>
                            <option value="Cheque">Bank Cheque</option>
                        </select>

                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <button type="button" class="btn-badge" onclick="toggleBox('desc_box')">
                                <i class="ph-bold ph-note-pencil"></i> Add Internal Remarks
                            </button>
                            <div id="desc_box" style="display: none;">
                                <textarea name="description" rows="2" class="inv-textarea" placeholder="Remarks (internal purpose only)...">{{ old('description', $sale ? $sale->description : '') }}</textarea>
                            </div>

                            <button type="button" class="btn-badge" onclick="toggleBox('img_box')">
                                <i class="ph-bold ph-camera"></i> Attach Receipt / Photo
                            </button>
                            <div id="img_box" style="display: none;">
                                <input type="file" name="image" accept="image/*" class="inv-input">
                            </div>

                            <button type="button" class="btn-badge" onclick="toggleBox('doc_box')">
                                <i class="ph-bold ph-paperclip"></i> Attach Document (PDF)
                            </button>
                            <div id="doc_box" style="display: none;">
                                <input type="file" name="document" accept=".pdf,.doc,.docx" class="inv-input">
                            </div>
                        </div>
                    </div>

                    <!-- Col 3: Grand Calculation Card -->
                    <div class="inv-calc-box">
                        <div class="calc-row">
                            <label style="display: flex; align-items: center; gap: 6px; font-weight: 700; cursor: pointer; color: #475569;">
                                <input type="checkbox" id="chk_round" onchange="recalc()"> Round Off
                            </label>
                            <input type="number" step="0.01" name="round_off" id="val_round" value="0" oninput="recalc()" class="inv-input" style="width: 110px; text-align: right; padding: 6px 8px;">
                        </div>

                        <div class="calc-row" style="border-top: 1px solid #e2e8f0; padding-top: 10px;">
                            <span style="font-size: 16px; font-weight: 800; color: #0f172a;">Grand Total</span>
                            <input type="number" step="0.01" name="total_amount" id="val_total" value="0" readonly class="inv-input" style="width: 140px; text-align: right; font-size: 19px; font-weight: 900; color: #ea580c; border-color: #fdba74; background: #fff7ed;">
                        </div>

                        <div class="calc-row">
                            <label style="display: flex; align-items: center; gap: 6px; font-weight: 700; cursor: pointer; color: #059669;">
                                <input type="checkbox" id="chk_received" onchange="toggleReceived(this)"> Paid Now
                            </label>
                            <input type="number" step="0.01" name="paid_amount" id="val_paid" value="0" oninput="recalc()" class="inv-input" style="width: 140px; text-align: right; font-weight: 700; color: #059669; border-color: #a7f3d0;">
                        </div>

                        <div class="calc-row" style="border-top: 1px dashed #cbd5e1; padding-top: 10px;">
                            <span style="font-size: 13.5px; font-weight: 700; color: #64748b;">Remaining Due</span>
                            <span id="val_balance" style="font-size: 17px; font-weight: 900; color: #2563eb;">₹0.00</span>
                        </div>

                        <input type="hidden" name="discount_total" id="val_discount_total" value="0">
                        <input type="hidden" name="tax_total" id="val_tax_total" value="0">
                    </div>
                </div>

                <!-- ── 5. Action Buttons Bottom Bar ────────────────────────── -->
                <div class="inv-action-bar">
                    <button type="button" onclick="window.print()" class="btn-print-inv">
                        <i class="ph-bold ph-printer"></i>
                        <span>Print Bill</span>
                    </button>
                    <button type="submit" class="btn-save-inv">
                        <i class="ph-bold ph-check-circle" style="font-size: 18px;"></i>
                        <span>{{ $sale ? 'Update Sale Invoice' : 'Save & Generate Invoice' }}</span>
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
function selectSaleMode(mode) {
    document.querySelectorAll('.sale-mode-opt').forEach(el => el.classList.remove('active'));
    if (mode === 'Credit') {
        document.querySelector('.sale-mode-opt.credit').classList.add('active');
        document.getElementById('payment_type_input').value = 'Credit';
        document.getElementById('is_cash_hidden').value = '0';
        document.getElementById('payment_type_select').value = 'Credit';
    } else {
        document.querySelector('.sale-mode-opt.cash').classList.add('active');
        document.getElementById('payment_type_input').value = 'Cash';
        document.getElementById('is_cash_hidden').value = '1';
        document.getElementById('payment_type_select').value = 'Cash';
    }
}

function syncPaymentSelect(val) {
    document.getElementById('payment_type_input').value = val;
    if (val === 'Cash') {
        selectSaleMode('Cash');
    } else {
        selectSaleMode('Credit');
    }
}

function autoFillPhone(input) {
    const val = input.value;
    const list = document.getElementById('parties_list');
    for (let opt of list.options) {
        if (opt.value === val) {
            if (opt.dataset.phone) document.getElementById('phone_no_input').value = opt.dataset.phone;
            if (opt.dataset.id) document.getElementById('party_id_hidden').value = opt.dataset.id;
            break;
        }
    }
}

function toggleTaxType(link) {
    const hidden = link.nextElementSibling;
    if (hidden.value === 'without_tax') {
        hidden.value = 'with_tax';
        link.innerText = 'With Tax';
    } else {
        hidden.value = 'without_tax';
        link.innerText = 'Without Tax';
    }
    recalc();
}

function toggleBadge(btn, type) {
    btn.classList.toggle('active');
    const input = document.getElementById(type + '_input');
    if (input) input.value = btn.classList.contains('active') ? 1 : 0;
}

function toggleBox(boxId) {
    const box = document.getElementById(boxId);
    if (box) box.style.display = (box.style.display === 'none') ? 'block' : 'none';
}

function toggleReceived(chk) {
    const paidInput = document.getElementById('val_paid');
    const totalVal = parseFloat(document.getElementById('val_total').value || 0);
    if (chk.checked) {
        paidInput.value = totalVal.toFixed(2);
    } else {
        paidInput.value = 0;
    }
    recalc();
}

function applyTermsPreset(sel) {
    const txt = sel.options[sel.selectedIndex]?.text || '';
    if (sel.value) document.getElementById('terms_input').value = txt;
}

function addRow() {
    const tbody = document.querySelector('#itemsTable tbody');
    const rows = tbody.querySelectorAll('tr.item-row');
    const num = rows.length + 1;
    const tr = document.createElement('tr');
    tr.className = 'item-row';
    tr.innerHTML = `
        <td style="text-align: center; font-weight: 700; color: #94a3b8; padding-top: 14px;" class="row-num">${num}</td>
        <td><input type="text" name="item_name[]" placeholder="Product or service name" required class="inv-input"></td>
        <td><input type="number" step="0.001" name="qty[]" value="1" oninput="recalc()" required class="inv-input"></td>
        <td>
            <select name="unit[]" class="inv-select">
                <option value="PCS" selected>PCS</option>
                <option value="BAGS">BAGS</option>
                <option value="KG">KG</option>
                <option value="BOX">BOX</option>
                <option value="MTR">MTR</option>
                <option value="LTR">LTR</option>
                <option value="NOS">NOS</option>
                <option value="SET">SET</option>
            </select>
        </td>
        <td>
            <input type="number" step="0.01" name="price_per_unit[]" value="0" oninput="recalc()" required class="inv-input">
            <div style="font-size: 10.5px; margin-top: 4px;">
                <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #ea580c; text-decoration: none; font-weight: 700;">Without Tax</a>
                <input type="hidden" name="tax_type[]" value="without_tax">
            </div>
        </td>
        <td><input type="number" step="0.01" name="discount[]" value="0" oninput="recalc()" class="inv-input"></td>
        <td>
            <select name="tax[]" onchange="recalc()" class="inv-select">
                <option value="0" selected>0% (None)</option>
                <option value="5">5%</option>
                <option value="12">12%</option>
                <option value="18">18%</option>
                <option value="28">28%</option>
            </select>
        </td>
        <td style="text-align: right; font-weight: 800; color: #0f172a; padding-top: 14px;"><span class="row-amt">0.00</span></td>
        <td style="text-align: center; padding-top: 12px;">
            <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 18px;" title="Remove row">
                <i class="ph-bold ph-trash"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
    recalc();
}

function removeRow(btn) {
    const tbody = document.querySelector('#itemsTable tbody');
    if (tbody.querySelectorAll('tr.item-row').length > 1) {
        btn.closest('tr').remove();
        updateRowNumbers();
        recalc();
    }
}

function updateRowNumbers() {
    document.querySelectorAll('#itemsTable tbody tr.item-row').forEach((row, i) => {
        const span = row.querySelector('.row-num');
        if (span) span.innerText = (i + 1);
    });
}

function recalc() {
    let totQty = 0, totDisc = 0, totTax = 0, grossAmount = 0;

    document.querySelectorAll('#itemsTable tbody tr.item-row').forEach(row => {
        const qty   = parseFloat(row.querySelector('input[name="qty[]"]')?.value || 0);
        const price = parseFloat(row.querySelector('input[name="price_per_unit[]"]')?.value || 0);
        const disc  = parseFloat(row.querySelector('input[name="discount[]"]')?.value || 0);
        const gst   = parseFloat(row.querySelector('select[name="tax[]"]')?.value || 0);
        const tType = row.querySelector('input[name="tax_type[]"]')?.value || 'without_tax';

        let lineBase = qty * price;
        let lineDisc = disc;
        let afterDisc = Math.max(0, lineBase - lineDisc);

        let lineTax = 0;
        let rowAmt  = 0;

        if (tType === 'with_tax') {
            rowAmt  = afterDisc;
            lineTax = afterDisc - (afterDisc / (1 + (gst / 100)));
        } else {
            lineTax = afterDisc * (gst / 100);
            rowAmt  = afterDisc + lineTax;
        }

        totQty   += qty;
        totDisc  += lineDisc;
        totTax   += lineTax;
        grossAmount += rowAmt;

        const amtSpan = row.querySelector('.row-amt');
        if (amtSpan) amtSpan.innerText = rowAmt.toFixed(2);
    });

    const roundChk = document.getElementById('chk_round');
    let roundVal   = parseFloat(document.getElementById('val_round').value || 0);
    if (roundChk && roundChk.checked && roundVal === 0) {
        const rounded = Math.round(grossAmount);
        roundVal = rounded - grossAmount;
        document.getElementById('val_round').value = roundVal.toFixed(2);
    } else if (roundChk && !roundChk.checked) {
        roundVal = 0;
        document.getElementById('val_round').value = 0;
    }

    const finalTotal = Math.max(0, grossAmount + roundVal);
    const paidVal    = parseFloat(document.getElementById('val_paid').value || 0);
    const balance    = Math.max(0, finalTotal - paidVal);

    document.getElementById('lbl_total_qty').innerText      = totQty;
    document.getElementById('lbl_total_discount').innerText = '₹' + totDisc.toFixed(2);
    document.getElementById('lbl_total_tax').innerText      = '₹' + totTax.toFixed(2);
    document.getElementById('lbl_total_amount').innerText   = '₹' + grossAmount.toFixed(2);

    document.getElementById('val_total').value          = finalTotal.toFixed(2);
    document.getElementById('val_discount_total').value = totDisc.toFixed(2);
    document.getElementById('val_tax_total').value      = totTax.toFixed(2);
    document.getElementById('val_balance').innerText    = '₹' + balance.toFixed(2);
}

document.addEventListener('DOMContentLoaded', recalc);
</script>
@endsection
