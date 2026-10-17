@extends('layouts.app')

@section('title', ($purchase ? 'Edit' : 'New') . ' Purchase Bill — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-shopping-cart-simple" style="color: #2563eb;"></i>
        <span>{{ $purchase ? 'Edit Purchase Bill' : 'New Purchase Bill' }}</span>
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
    .pur-main-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 20px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04), 0 2px 6px -1px rgba(15, 23, 42, 0.02);
        padding: 26px 28px;
    }
    @media (max-width: 768px) {
        .pur-main-card {
            padding: 16px 14px;
            border-radius: 16px;
        }
    }

    /* ── HEADER ROW ───────────────────────────────────────────────── */
    .pur-header-flex {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 22px;
    }
    .pur-badge-type {
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        padding: 4px 10px;
        border-radius: 20px;
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #dbeafe;
    }

    /* ── META GRID (Supplier & Bill Details) ──────────────────────── */
    .pur-meta-grid {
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
        .pur-meta-grid {
            grid-template-columns: 1fr;
            padding: 16px;
            gap: 16px;
        }
    }

    .pur-supplier-col {
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 14px;
    }
    @media (max-width: 600px) {
        .pur-supplier-col {
            grid-template-columns: 1fr;
            gap: 10px;
        }
    }

    .pur-meta-col {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .pur-meta-field-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    @media (max-width: 600px) {
        .pur-meta-field-row {
            flex-direction: column;
            align-items: stretch;
            gap: 4px;
        }
    }

    .pur-label {
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 6px;
        display: block;
    }

    .pur-input, .pur-select, .pur-textarea {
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
    .pur-input:focus, .pur-select:focus, .pur-textarea:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        background: #ffffff;
    }

    /* ── ITEMS TABLE ──────────────────────────────────────────────── */
    .pur-tbl-wrap {
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
        margin-bottom: 16px;
        background: #ffffff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.02);
    }
    .pur-tbl {
        width: 100%;
        min-width: 760px;
        border-collapse: collapse;
        font-size: 13px;
    }
    .pur-tbl th {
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
    .pur-tbl td {
        padding: 10px 8px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
    }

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

    .pur-table-summary-strip {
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
        color: #2563eb;
        font-weight: 800;
        font-size: 13.5px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 8px;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        transition: all 0.15s ease;
    }
    .add-row-btn:hover {
        background: #2563eb;
        color: #ffffff;
    }
    .pur-live-totals-pills {
        display: flex;
        gap: 16px;
        font-size: 13px;
        font-weight: 700;
        color: #334155;
        flex-wrap: wrap;
    }

    /* ── FOOTER 3-COLUMN SECTION ──────────────────────────────────── */
    .pur-footer-grid {
        display: grid;
        grid-template-columns: 1fr 1fr 1.1fr;
        gap: 20px;
        margin-bottom: 24px;
    }
    @media (max-width: 1024px) {
        .pur-footer-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }
    }

    .pur-footer-box {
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
        background: #eff6ff;
        border-color: #93c5fd;
        color: #2563eb;
    }

    .pur-calc-box {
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

    /* ── ACTION BAR ───────────────────────────────────────────────── */
    .pur-action-bar {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        margin-top: 24px;
        padding-top: 20px;
        border-top: 1px solid #e2e8f0;
    }
    @media (max-width: 768px) {
        .pur-action-bar {
            flex-direction: column;
            gap: 10px;
        }
        .pur-action-bar button, .pur-action-bar a {
            width: 100% !important;
            justify-content: center;
        }
    }

    .btn-save-pur {
        padding: 12px 32px;
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color: #ffffff;
        border: none;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 16px rgba(37, 99, 235, 0.35);
        transition: all 0.2s ease;
    }
    .btn-save-pur:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 22px rgba(37, 99, 235, 0.45);
    }
    .btn-save-pur:active { transform: translateY(0); }

    .btn-print-pur {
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

        <!-- Top Breadcrumb & Action Row (Desktop) -->
        <div class="header-flex-row" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
                    <i class="ph-bold ph-shopping-cart-simple" style="color: #2563eb;"></i>
                    Purchase &gt; {{ $purchase ? 'Edit Bill' : 'New Purchase Bill' }}
                </h1>
                <a href="{{ route('dashboard') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; color: #475569; text-decoration: none; font-size: 12.5px; font-weight: 700;">
                    <i class="ph ph-arrow-left"></i> Dashboard
                </a>
            </div>
            <div>
                <a href="{{ route('purchase-bills-list') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; color: #0f172a; text-decoration: none; font-size: 13px; font-weight: 700;">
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

        <div class="pur-main-card">
            <form id="purchase-form" action="{{ route('purchase.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="save_action" id="save_action" value="save">
                @if($purchase && !$duplicate)
                    <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">
                @endif

                <!-- ── 1. Top Bar ──────────────────────────────────────────── -->
                <div class="pur-header-flex">
                    <span class="pur-badge-type">{{ $purchase ? 'EDITING BILL' : 'NEW PURCHASE ENTRY' }}</span>
                </div>

                <!-- ── 2. Supplier & Bill Metadata Grid ────────────────────── -->
                <div class="pur-meta-grid">
                    
                    <!-- Left: Supplier Info -->
                    <div>
                        <div class="pur-supplier-col">
                            <div>
                                <label class="pur-label">Supplier / Vendor Name <span style="color: #ef4444;">*</span></label>
                                <input type="text" name="party_name" id="party_name_input" list="parties_list" placeholder="Search by Supplier Name" value="{{ $purchase && $purchase->party ? $purchase->party->party_name : '' }}" required class="pur-input" onchange="autoFillPhone(this)">
                                <datalist id="parties_list">
                                    @foreach($parties as $p)
                                        <option value="{{ $p->party_name }}" data-phone="{{ $p->phone_number }}" data-id="{{ $p->id }}">{{ $p->phone_number ? $p->phone_number : '' }}</option>
                                    @endforeach
                                </datalist>
                                <input type="hidden" name="party_id" id="party_id_hidden" value="{{ $purchase ? $purchase->party_id : '' }}">
                            </div>
                            <div>
                                <label class="pur-label">Phone Number</label>
                                <input type="text" name="phone_no" id="phone_no_input" placeholder="Supplier contact" value="{{ $purchase ? $purchase->phone_no : '' }}" class="pur-input">
                            </div>
                        </div>
                    </div>

                    <!-- Right: Bill Metadata -->
                    <div class="pur-meta-col">
                        <div class="pur-meta-field-row">
                            <label class="pur-label" style="margin: 0;">Bill Number</label>
                            <input type="text" name="bill_number" value="{{ $purchase ? $purchase->bill_number : '3' }}" required class="pur-input" style="max-width: 200px; font-weight: 800; color: #2563eb; text-align: right;">
                        </div>
                        <div class="pur-meta-field-row">
                            <label class="pur-label" style="margin: 0;">Bill Date</label>
                            <input type="date" name="bill_date" value="{{ $purchase ? $purchase->bill_date : date('Y-m-d') }}" required class="pur-input" style="max-width: 200px; text-align: right;">
                        </div>
                        <div class="pur-meta-field-row">
                            <label class="pur-label" style="margin: 0;">State of Supply</label>
                            <select name="state_of_supply" class="pur-select" style="max-width: 200px;">
                                <option value="" {{ ($purchase && !$purchase->state_of_supply) ? 'selected' : '' }}>Select State</option>
                                <option value="36-TELANGANA" {{ ($purchase && $purchase->state_of_supply == '36-TELANGANA') ? 'selected' : '' }}>36-TELANGANA</option>
                                <option value="07-DELHI" {{ ($purchase && $purchase->state_of_supply == '07-DELHI') ? 'selected' : '' }}>07-DELHI</option>
                                <option value="27-MAHARASHTRA" {{ ($purchase && $purchase->state_of_supply == '27-MAHARASHTRA') ? 'selected' : '' }}>27-MAHARASHTRA</option>
                                <option value="33-TAMIL NADU" {{ ($purchase && $purchase->state_of_supply == '33-TAMIL NADU') ? 'selected' : '' }}>33-TAMIL NADU</option>
                                <option value="29-KARNATAKA" {{ ($purchase && $purchase->state_of_supply == '29-KARNATAKA') ? 'selected' : '' }}>29-KARNATAKA</option>
                                <option value="24-GUJARAT" {{ ($purchase && $purchase->state_of_supply == '24-GUJARAT') ? 'selected' : '' }}>24-GUJARAT</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- ── 3. Line Items Table ─────────────────────────────────── -->
                <div class="mobile-scroll-hint">
                    <i class="ph-bold ph-arrows-left-right"></i>
                    <span>Swipe horizontally on table to edit all item columns</span>
                </div>

                <div class="pur-tbl-wrap">
                    <table class="pur-tbl" id="purItemsTable">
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
                            @if($purchase && $purchase->items->isNotEmpty())
                                @foreach($purchase->items as $idx => $it)
                                    <tr class="item-row">
                                        <td style="text-align: center; font-weight: 700; color: #94a3b8; padding-top: 14px;" class="row-num">{{ $idx + 1 }}</td>
                                        <td>
                                            <input type="text" name="item_name[]" value="{{ $it->item_name }}" placeholder="Item name" required class="pur-input">
                                        </td>
                                        <td>
                                            <input type="number" step="0.001" name="qty[]" value="{{ $it->qty }}" oninput="recalc()" required class="pur-input">
                                        </td>
                                        <td>
                                            <select name="unit[]" class="pur-select">
                                                <option value="BAGS" {{ $it->unit == 'BAGS' ? 'selected' : '' }}>BAGS</option>
                                                <option value="PCS" {{ $it->unit == 'PCS' ? 'selected' : '' }}>PCS</option>
                                                <option value="KG" {{ $it->unit == 'KG' ? 'selected' : '' }}>KG</option>
                                                <option value="BOX" {{ $it->unit == 'BOX' ? 'selected' : '' }}>BOX</option>
                                                <option value="MTR" {{ $it->unit == 'MTR' ? 'selected' : '' }}>MTR</option>
                                                <option value="LTR" {{ $it->unit == 'LTR' ? 'selected' : '' }}>LTR</option>
                                                <option value="NOS" {{ $it->unit == 'NOS' ? 'selected' : '' }}>NOS</option>
                                                <option value="SET" {{ $it->unit == 'SET' ? 'selected' : '' }}>SET</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="price_per_unit[]" value="{{ $it->price_per_unit }}" oninput="recalc()" required class="pur-input">
                                            <div style="font-size: 10.5px; margin-top: 4px;">
                                                <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #2563eb; text-decoration: none; font-weight: 700;">Without Tax</a>
                                                <input type="hidden" name="tax_type[]" value="without_tax">
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="discount[]" value="{{ $it->discount_amount ?? 0 }}" oninput="recalc()" class="pur-input">
                                        </td>
                                        <td>
                                            <select name="tax[]" onchange="recalc()" class="pur-select">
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
                                        <input type="text" name="item_name[]" placeholder="Item name" required class="pur-input">
                                    </td>
                                    <td>
                                        <input type="number" step="0.001" name="qty[]" value="1" oninput="recalc()" required class="pur-input">
                                    </td>
                                    <td>
                                        <select name="unit[]" class="pur-select">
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
                                        <input type="number" step="0.01" name="price_per_unit[]" value="0" oninput="recalc()" required class="pur-input">
                                        <div style="font-size: 10.5px; margin-top: 4px;">
                                            <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #2563eb; text-decoration: none; font-weight: 700;">Without Tax</a>
                                            <input type="hidden" name="tax_type[]" value="without_tax">
                                        </div>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="discount[]" value="0" oninput="recalc()" class="pur-input">
                                    </td>
                                    <td>
                                        <select name="tax[]" onchange="recalc()" class="pur-select">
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

                <!-- Table Summary Strip -->
                <div class="pur-table-summary-strip">
                    <button type="button" onclick="addRow()" class="add-row-btn">
                        <i class="ph-bold ph-plus-circle" style="font-size: 17px;"></i>
                        <span>Add Item</span>
                    </button>
                    <div class="pur-live-totals-pills">
                        <span>Items: <strong id="lbl_total_qty">0</strong></span>
                        <span>Discount: <strong id="lbl_total_discount">₹0.00</strong></span>
                        <span>Tax: <strong id="lbl_total_tax">₹0.00</strong></span>
                        <span>Subtotal: <strong id="lbl_total_amount" style="color: #2563eb;">₹0.00</strong></span>
                    </div>
                </div>

                <!-- ── 4. Footer 3-Column Section ──────────────────────────── -->
                <div class="pur-footer-grid">
                    
                    <!-- Col 1: Terms & Notes -->
                    <div class="pur-footer-box">
                        <label class="pur-label">Notes &amp; Delivery Terms</label>
                        <select class="pur-select" style="margin-bottom: 8px;" onchange="applyTermsPreset(this)">
                            <option value="">Select standard note...</option>
                            <option value="1">Payment scheduled within 30 days of goods receipt.</option>
                            <option value="2">Goods subject to physical inspection upon arrival.</option>
                        </select>
                        <textarea name="notes" id="terms_input" rows="3" class="pur-textarea" placeholder="Enter terms or vendor remarks">{{ $purchase ? $purchase->notes : '' }}</textarea>
                    </div>

                    <!-- Col 2: Payment Mode & Attachments -->
                    <div class="pur-footer-box">
                        <label class="pur-label">Payment Mode</label>
                        <select name="payment_type" id="payment_type_select" class="pur-select" style="margin-bottom: 12px;">
                            <option value="Credit" {{ ($purchase && $purchase->payment_type == 'Credit') ? 'selected' : '' }}>Credit (Pending)</option>
                            <option value="Cash" {{ ($purchase && $purchase->payment_type == 'Cash') ? 'selected' : '' }}>Cash</option>
                            <option value="Bank" {{ ($purchase && $purchase->payment_type == 'Bank') ? 'selected' : '' }}>Bank Transfer / NEFT</option>
                            <option value="UPI" {{ ($purchase && $purchase->payment_type == 'UPI') ? 'selected' : '' }}>UPI / QR</option>
                            <option value="Cheque" {{ ($purchase && $purchase->payment_type == 'Cheque') ? 'selected' : '' }}>Cheque</option>
                        </select>

                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <button type="button" class="btn-badge" onclick="toggleBox('desc_box')">
                                <i class="ph-bold ph-note-pencil"></i> Add Description
                            </button>
                            <div id="desc_box" style="display: none;">
                                <textarea name="description" rows="2" class="pur-textarea" placeholder="Add internal description...">{{ $purchase ? $purchase->description : '' }}</textarea>
                            </div>

                            <button type="button" class="btn-badge" onclick="toggleBox('img_box')">
                                <i class="ph-bold ph-camera"></i> Attach Vendor Bill Photo
                            </button>
                            <div id="img_box" style="display: none;">
                                <input type="file" name="image" accept="image/*" class="pur-input">
                            </div>

                            <button type="button" class="btn-badge" onclick="toggleBox('doc_box')">
                                <i class="ph-bold ph-paperclip"></i> Attach Document (PDF)
                            </button>
                            <div id="doc_box" style="display: none;">
                                <input type="file" name="document" accept=".pdf,.doc,.docx" class="pur-input">
                            </div>
                        </div>
                    </div>

                    <!-- Col 3: Grand Calculation Card -->
                    <div class="pur-calc-box">
                        <div class="calc-row">
                            <label style="display: flex; align-items: center; gap: 6px; font-weight: 700; cursor: pointer; color: #475569;">
                                <input type="checkbox" id="chk_round" onchange="recalc()"> Round Off
                            </label>
                            <input type="number" step="0.01" name="round_off" id="val_round" value="{{ $purchase ? $purchase->round_off : 0 }}" oninput="recalc()" class="pur-input" style="width: 110px; text-align: right; padding: 6px 8px;">
                        </div>

                        <div class="calc-row" style="border-top: 1px solid #e2e8f0; padding-top: 10px;">
                            <span style="font-size: 16px; font-weight: 800; color: #0f172a;">Grand Total</span>
                            <input type="number" step="0.01" name="total_amount" id="val_total" value="{{ $purchase ? $purchase->total_amount : 0 }}" readonly class="pur-input" style="width: 140px; text-align: right; font-size: 19px; font-weight: 900; color: #2563eb; border-color: #bfdbfe; background: #eff6ff;">
                        </div>

                        <div class="calc-row">
                            <label style="display: flex; align-items: center; gap: 6px; font-weight: 700; cursor: pointer; color: #059669;">
                                <input type="checkbox" id="chk_paid" onchange="togglePaidInput(this)"> Paid Now
                            </label>
                            <input type="number" step="0.01" name="paid_amount" id="val_paid" value="{{ $purchase ? $purchase->paid_amount : 0 }}" disabled oninput="recalc()" class="pur-input" style="width: 140px; text-align: right; font-weight: 700; color: #059669; border-color: #a7f3d0;">
                        </div>

                        <div class="calc-row" style="border-top: 1px dashed #cbd5e1; padding-top: 10px;">
                            <span style="font-size: 13.5px; font-weight: 700; color: #64748b;">Balance Due</span>
                            <span id="lbl_balance" style="font-size: 17px; font-weight: 900; color: #dc2626;">₹0.00</span>
                        </div>

                        <input type="hidden" name="discount_total" id="val_discount_total" value="{{ $purchase ? $purchase->discount_total : 0 }}">
                        <input type="hidden" name="tax_total" id="val_tax_total" value="{{ $purchase ? $purchase->tax_total : 0 }}">
                    </div>
                </div>

                <!-- ── 5. Action Buttons Bottom Bar ────────────────────────── -->
                <div class="pur-action-bar">
                    <button type="button" onclick="window.print()" class="btn-print-pur">
                        <i class="ph-bold ph-printer"></i>
                        <span>Print Bill</span>
                    </button>
                    <button type="submit" onclick="document.getElementById('save_action').value='save_and_new';" class="btn-print-pur" style="background: #f8fafc; border-color: #cbd5e1; font-weight: 800;">
                        <span>Save &amp; Add New</span>
                    </button>
                    <button type="submit" onclick="document.getElementById('save_action').value='save';" class="btn-save-pur">
                        <i class="ph-bold ph-check-circle" style="font-size: 18px;"></i>
                        <span>{{ $purchase ? 'Update Purchase Bill' : 'Save Purchase Bill' }}</span>
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
function autoFillPhone(input) {
    const val = input.value;
    const list = document.getElementById('parties_list');
    for (let opt of list.options) {
        if (opt.value === val) {
            if (opt.dataset.id) document.getElementById('party_id_hidden').value = opt.dataset.id;
            if (opt.dataset.phone) document.getElementById('phone_no_input').value = opt.dataset.phone;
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

function toggleBox(boxId) {
    const box = document.getElementById(boxId);
    if (box) box.style.display = (box.style.display === 'none') ? 'block' : 'none';
}

function togglePaidInput(chk) {
    const paidInput = document.getElementById('val_paid');
    paidInput.disabled = !chk.checked;
    if (chk.checked) {
        paidInput.value = document.getElementById('val_total').value;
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
    const tbody = document.querySelector('#purItemsTable tbody');
    const rows = tbody.querySelectorAll('tr.item-row');
    const num = rows.length + 1;
    const tr = document.createElement('tr');
    tr.className = 'item-row';
    tr.innerHTML = `
        <td style="text-align: center; font-weight: 700; color: #94a3b8; padding-top: 14px;" class="row-num">${num}</td>
        <td><input type="text" name="item_name[]" placeholder="Item name" required class="pur-input"></td>
        <td><input type="number" step="0.001" name="qty[]" value="1" oninput="recalc()" required class="pur-input"></td>
        <td>
            <select name="unit[]" class="pur-select">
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
            <input type="number" step="0.01" name="price_per_unit[]" value="0" oninput="recalc()" required class="pur-input">
            <div style="font-size: 10.5px; margin-top: 4px;">
                <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #2563eb; text-decoration: none; font-weight: 700;">Without Tax</a>
                <input type="hidden" name="tax_type[]" value="without_tax">
            </div>
        </td>
        <td><input type="number" step="0.01" name="discount[]" value="0" oninput="recalc()" class="pur-input"></td>
        <td>
            <select name="tax[]" onchange="recalc()" class="pur-select">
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
    const tbody = document.querySelector('#purItemsTable tbody');
    if (tbody.querySelectorAll('tr.item-row').length > 1) {
        btn.closest('tr').remove();
        updateRowNumbers();
        recalc();
    }
}

function updateRowNumbers() {
    document.querySelectorAll('#purItemsTable tbody tr.item-row').forEach((row, i) => {
        const span = row.querySelector('.row-num');
        if (span) span.innerText = (i + 1);
    });
}

function recalc() {
    let totQty = 0, totDisc = 0, totTax = 0, grossAmount = 0;

    document.querySelectorAll('#purItemsTable tbody tr.item-row').forEach(row => {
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
    document.getElementById('lbl_balance').innerText    = '₹' + balance.toFixed(2);
}

document.addEventListener('DOMContentLoaded', function() {
    const paidVal = parseFloat(document.getElementById('val_paid').value || 0);
    if (paidVal > 0) {
        document.getElementById('chk_paid').checked = true;
        document.getElementById('val_paid').disabled = false;
    }
    recalc();
});
</script>
@endsection
