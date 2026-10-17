@extends('layouts.app', ['activePage' => 'items'])

@section('title', ($isEdit ? 'Edit ' . ($item->item_name ?? 'Item') : 'Add New Item') . ' — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-package" style="color: #6366f1;"></i>
        <span>{{ $isEdit ? 'Edit Item: ' . $item->item_name : 'Add New Item / Service' }}</span>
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

    .item-form-container {
        padding: 24px 28px 120px;
        max-width: 980px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .item-form-container {
            padding: 14px 12px 110px !important;
        }
    }

    /* ── FORM CONTAINER ────────────────────────────────────────────── */
    .item-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 20px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04), 0 2px 6px -1px rgba(15, 23, 42, 0.02);
        padding: 28px 32px;
    }
    @media (max-width: 768px) {
        .item-card {
            padding: 18px 16px;
            border-radius: 16px;
        }
    }

    /* ── SECTION BOXES ────────────────────────────────────────────── */
    .form-section-box {
        margin-bottom: 28px;
        padding-bottom: 24px;
        border-bottom: 1px solid #f1f5f9;
    }
    .form-section-box:last-of-type {
        border-bottom: none;
        margin-bottom: 12px;
        padding-bottom: 0;
    }

    .section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 18px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .section-head-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .section-icon-pill {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #eef2ff;
        color: #6366f1;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }
    .section-icon-pill.green {
        background: #f0fdf4;
        color: #16a34a;
    }
    .section-icon-pill.amber {
        background: #fffbeb;
        color: #d97706;
    }
    .section-head h3 {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.3px;
    }
    .section-head p {
        font-size: 12px;
        color: #64748b;
        margin: 2px 0 0;
        font-weight: 500;
    }

    /* ── TYPE TOGGLE TABS ─────────────────────────────────────────── */
    .type-segmented-toggle {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
    }
    .type-toggle-btn {
        padding: 7px 18px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #64748b;
        background: transparent;
        transition: all 0.2s ease;
    }
    .type-toggle-btn.active {
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }
    .type-toggle-btn:focus {
        outline: none;
    }

    /* ── GRID SYSTEMS ─────────────────────────────────────────────── */
    .grid-3col {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
    }
    .grid-2col {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
    }
    .grid-4col {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
    }
    @media (max-width: 900px) {
        .grid-4col {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 768px) {
        .grid-3col, .grid-2col, .grid-4col {
            grid-template-columns: 1fr !important;
            gap: 12px !important;
        }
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
    .form-control-custom {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 14px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        font-size: 13.5px;
        color: #0f172a;
        background: #ffffff;
        outline: none;
        transition: all 0.15s ease;
        font-family: inherit;
    }
    .form-control-custom:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
    }
    .form-control-custom::placeholder {
        color: #94a3b8;
    }
    select.form-control-custom {
        cursor: pointer;
    }

    /* Input with inside prefix or suffix */
    .input-addon-group {
        display: flex;
        align-items: stretch;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        background: #fff;
        overflow: hidden;
        transition: all 0.15s ease;
    }
    .input-addon-group:focus-within {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
    }
    .input-addon {
        padding: 0 12px;
        background: #f8fafc;
        border-right: 1.5px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 700;
        color: #64748b;
        user-select: none;
    }
    .input-addon.suffix {
        border-right: none;
        border-left: 1.5px solid #e2e8f0;
    }
    .input-addon-group input, .input-addon-group select {
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        flex: 1;
        padding: 10px 12px;
    }

    /* Profit Margin Banner */
    .profit-margin-banner {
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        padding: 12px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 14px;
    }
    .margin-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 800;
    }
    .margin-pill.positive {
        background: #dcfce7;
        color: #15803d;
    }
    .margin-pill.negative {
        background: #fee2e2;
        color: #b91c1c;
    }

    /* File drop preview */
    .image-upload-wrapper {
        display: flex;
        align-items: center;
        gap: 16px;
        background: #f8fafc;
        border: 1.5px dashed #cbd5e1;
        border-radius: 12px;
        padding: 12px 16px;
    }
    .image-preview-thumb {
        width: 54px;
        height: 54px;
        border-radius: 10px;
        background: #e2e8f0;
        object-fit: cover;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #94a3b8;
        font-size: 24px;
        flex-shrink: 0;
        overflow: hidden;
    }

    /* ── STICKY FOOTER ────────────────────────────────────────────── */
    .form-bottom-actions {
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
        .form-bottom-actions {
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
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-action-cancel:hover {
        background: #e2e8f0;
        color: #1e293b;
    }
    .btn-action-save {
        padding: 10px 28px;
        background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
        color: #ffffff;
        border: none;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 14px rgba(99, 102, 241, 0.3);
        transition: all 0.2s ease;
    }
    .btn-action-save:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(99, 102, 241, 0.4);
    }
    .btn-action-save:active {
        transform: translateY(0);
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="item-form-container">

        {{-- Top Navigation & Header --}}
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
            <div>
                <a href="{{ route('items') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 6px; transition: color 0.15s ease;">
                    <i class="ph-bold ph-arrow-left"></i> Back to Items List
                </a>
                <h1 style="font-size: 22px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.5px;">
                    {{ $isEdit ? 'Edit Item Details' : 'Add New Item / Product' }}
                </h1>
            </div>

            {{-- Product vs Service Segmented Switcher --}}
            <div class="type-segmented-toggle">
                <button type="button" class="type-toggle-btn {{ old('item_type', $item->item_type ?? 'product') === 'product' ? 'active' : '' }}" onclick="setItemType('product')" id="btn-type-product">
                    <i class="ph-bold ph-package"></i> Product (Goods)
                </button>
                <button type="button" class="type-toggle-btn {{ old('item_type', $item->item_type ?? 'product') === 'service' ? 'active' : '' }}" onclick="setItemType('service')" id="btn-type-service">
                    <i class="ph-bold ph-wrench"></i> Service
                </button>
            </div>
        </div>

        {{-- Form Container --}}
        <div class="item-card">
            <form method="POST" action="{{ route('item.store') }}" enctype="multipart/form-data" id="itemForm">
                @csrf
                @if($isEdit)
                    <input type="hidden" name="item_id" value="{{ $item->id }}">
                @endif
                <input type="hidden" name="item_type" id="item_type_input" value="{{ old('item_type', $item->item_type ?? 'product') }}">

                @if($errors->any())
                    <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; padding: 14px 18px; margin-bottom: 24px; color: #b91c1c; font-size: 13.5px;">
                        <div style="display: flex; align-items: center; gap: 8px; font-weight: 800; margin-bottom: 4px;">
                            <i class="ph-bold ph-warning-circle" style="font-size: 18px;"></i> Please check the required fields:
                        </div>
                        <ul style="margin: 0; padding-left: 24px;">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- SECTION 1: BASIC INFORMATION --}}
                <div class="form-section-box">
                    <div class="section-head">
                        <div class="section-head-left">
                            <div class="section-icon-pill">
                                <i class="ph-bold ph-identification-badge"></i>
                            </div>
                            <div>
                                <h3>General Information</h3>
                                <p>Provide title, category, code, and measuring unit.</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid-3col">
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Item / Service Name <span style="color: #ef4444;">*</span></label>
                            <input type="text" name="item_name" value="{{ old('item_name', $item->item_name) }}" required placeholder="e.g. Cotton T-Shirt, Premium Service" class="form-control-custom" autofocus>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Item Code / SKU / Barcode</label>
                            <input type="text" name="item_code" value="{{ old('item_code', $item->item_code) }}" placeholder="e.g. PRD-1002" class="form-control-custom">
                        </div>
                    </div>

                    <div class="grid-3col">
                        <div class="form-group">
                            <label class="form-label">Category</label>
                            <select name="category" class="form-control-custom">
                                <option value="">-- Select Category --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->category_name }}" {{ old('category', $item->category) === $cat->category_name ? 'selected' : '' }}>
                                        {{ $cat->category_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Measuring Unit</label>
                            <select name="unit" class="form-control-custom">
                                <option value="">-- Select Unit (Pcs, Box, Kg) --</option>
                                @foreach($units as $u)
                                    <option value="{{ $u->unit_name }}" {{ old('unit', $item->unit) === $u->unit_name ? 'selected' : '' }}>
                                        {{ $u->unit_name }} ({{ $u->short_name }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">HSN / SAC Code</label>
                            <input type="text" name="hsn_code" value="{{ old('hsn_code', $item->hsn_code) }}" placeholder="e.g. 6109 or 9983" class="form-control-custom">
                        </div>
                    </div>

                    <div class="grid-2col">
                        <div class="form-group">
                            <label class="form-label">Department (Optional)</label>
                            <select name="department_id" class="form-control-custom">
                                <option value="">-- Select Department --</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ (int)old('department_id', $item->department_id) === $dept->id ? 'selected' : '' }}>
                                        {{ $dept->department_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Item Image (Optional)</label>
                            <div class="image-upload-wrapper">
                                <div class="image-preview-thumb" id="imgThumbPreview">
                                    @if(!empty($item->image_path))
                                        <img src="{{ asset('storage/' . $item->image_path) }}" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                                    @else
                                        <i class="ph-bold ph-image"></i>
                                    @endif
                                </div>
                                <div style="flex: 1;">
                                    <input type="file" name="item_image" id="item_image_input" accept="image/*" class="form-control-custom" style="padding: 6px 10px; font-size: 12.5px;" onchange="previewSelectedImage(this)">
                                    <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">Supports PNG, JPG, WEBP (Max 5MB)</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SECTION 2: PRICING & TAXATION --}}
                <div class="form-section-box">
                    <div class="section-head">
                        <div class="section-head-left">
                            <div class="section-icon-pill green">
                                <i class="ph-bold ph-currency-inr"></i>
                            </div>
                            <div>
                                <h3>Pricing & Taxation</h3>
                                <p>Configure selling price, purchase costs, tax slab, and wholesale rates.</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid-3col">
                        <div class="form-group">
                            <label class="form-label">Sale Price <span style="color: #ef4444;">*</span></label>
                            <div class="input-addon-group">
                                <div class="input-addon">₹</div>
                                <input type="number" step="0.01" name="sale_price" id="sale_price" value="{{ old('sale_price', $item->sale_price) }}" placeholder="0.00" class="form-control-custom" oninput="calculateMargin()">
                                <select name="sale_price_tax_type" style="width: 120px; font-size: 12px; background: #f8fafc; border-left: 1px solid #e2e8f0;">
                                    <option value="Without Tax" {{ old('sale_price_tax_type', $item->sale_price_tax_type) === 'Without Tax' ? 'selected' : '' }}>Excl. Tax</option>
                                    <option value="With Tax" {{ old('sale_price_tax_type', $item->sale_price_tax_type) === 'With Tax' ? 'selected' : '' }}>Incl. Tax</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Purchase Price</label>
                            <div class="input-addon-group">
                                <div class="input-addon">₹</div>
                                <input type="number" step="0.01" name="purchase_price" id="purchase_price" value="{{ old('purchase_price', $item->purchase_price) }}" placeholder="0.00" class="form-control-custom" oninput="calculateMargin()">
                                <select name="purchase_price_tax_type" style="width: 120px; font-size: 12px; background: #f8fafc; border-left: 1px solid #e2e8f0;">
                                    <option value="Without Tax" {{ old('purchase_price_tax_type', $item->purchase_price_tax_type) === 'Without Tax' ? 'selected' : '' }}>Excl. Tax</option>
                                    <option value="With Tax" {{ old('purchase_price_tax_type', $item->purchase_price_tax_type) === 'With Tax' ? 'selected' : '' }}>Incl. Tax</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Tax Rate (GST)</label>
                            <select name="tax_rate" class="form-control-custom">
                                <option value="None" {{ old('tax_rate', $item->tax_rate) === 'None' ? 'selected' : '' }}>None (0%)</option>
                                <option value="GST@0%" {{ old('tax_rate', $item->tax_rate) === 'GST@0%' ? 'selected' : '' }}>GST @ 0%</option>
                                <option value="GST@5%" {{ old('tax_rate', $item->tax_rate) === 'GST@5%' ? 'selected' : '' }}>GST @ 5%</option>
                                <option value="GST@12%" {{ old('tax_rate', $item->tax_rate) === 'GST@12%' ? 'selected' : '' }}>GST @ 12%</option>
                                <option value="GST@18%" {{ old('tax_rate', $item->tax_rate) === 'GST@18%' ? 'selected' : '' }}>GST @ 18%</option>
                                <option value="GST@28%" {{ old('tax_rate', $item->tax_rate) === 'GST@28%' ? 'selected' : '' }}>GST @ 28%</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid-3col">
                        <div class="form-group">
                            <label class="form-label">Wholesale Price (Optional)</label>
                            <div class="input-addon-group">
                                <div class="input-addon">₹</div>
                                <input type="number" step="0.01" name="wholesale_price" value="{{ old('wholesale_price', $item->wholesale_price) }}" placeholder="0.00" class="form-control-custom">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Standard Sale Discount</label>
                            <div class="input-addon-group">
                                <input type="number" step="0.01" name="discount_on_sale" value="{{ old('discount_on_sale', $item->discount_on_sale) }}" placeholder="0" class="form-control-custom">
                                <select name="discount_type" style="width: 110px; font-size: 12px; background: #f8fafc; border-left: 1px solid #e2e8f0;">
                                    <option value="Percentage" {{ old('discount_type', $item->discount_type) === 'Percentage' ? 'selected' : '' }}>% Percent</option>
                                    <option value="Amount" {{ old('discount_type', $item->discount_type) === 'Amount' ? 'selected' : '' }}>₹ Flat</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group" style="display: flex; flex-direction: column; justify-content: flex-end;">
                            {{-- Dynamic Margin Indicator --}}
                            <div class="profit-margin-banner" id="marginBanner">
                                <div style="font-size: 12px; font-weight: 700; color: #475569;">
                                    <i class="ph-bold ph-chart-line-up"></i> Gross Margin:
                                </div>
                                <div class="margin-pill positive" id="marginPill">
                                    ₹0.00 (0.0%)
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- SECTION 3: STOCK & INVENTORY (Hidden if Service) --}}
                <div class="form-section-box" id="stockSectionBox" style="{{ old('item_type', $item->item_type ?? 'product') === 'service' ? 'display: none;' : '' }}">
                    <div class="section-head">
                        <div class="section-head-left">
                            <div class="section-icon-pill amber">
                                <i class="ph-bold ph-warehouse"></i>
                            </div>
                            <div>
                                <h3>Stock & Inventory Tracking</h3>
                                <p>Set starting stock, valuation price, and low inventory warning threshold.</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid-4col">
                        <div class="form-group">
                            <label class="form-label">Opening Stock Qty</label>
                            <input type="number" step="0.01" name="opening_qty" id="opening_qty" value="{{ old('opening_qty', $item->opening_qty) }}" placeholder="0" class="form-control-custom">
                        </div>

                        <div class="form-group">
                            <label class="form-label">At Price (₹/Unit)</label>
                            <div class="input-addon-group">
                                <div class="input-addon">₹</div>
                                <input type="number" step="0.01" name="at_price" value="{{ old('at_price', $item->at_price) }}" placeholder="0.00" class="form-control-custom">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">As of Date</label>
                            <input type="date" name="as_of_date" value="{{ old('as_of_date', $item->as_of_date ? \Carbon\Carbon::parse($item->as_of_date)->format('Y-m-d') : date('Y-m-d')) }}" class="form-control-custom">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Min Stock Alert Level</label>
                            <input type="number" step="0.01" name="min_stock" value="{{ old('min_stock', $item->min_stock ?? 5) }}" placeholder="5" class="form-control-custom" title="Alert will be triggered when stock falls below this quantity">
                        </div>
                    </div>

                    <div class="grid-2col">
                        <div class="form-group">
                            <label class="form-label">Warehouse / Godown / Shelf Location</label>
                            <input type="text" name="location" value="{{ old('location', $item->location) }}" placeholder="e.g. Main Godown, Rack B-3" class="form-control-custom">
                        </div>
                    </div>
                </div>

                {{-- FORM ACTIONS BOTTOM BAR --}}
                <div class="form-bottom-actions">
                    <a href="{{ route('items') }}" class="btn-action-cancel">
                        <i class="ph-bold ph-x"></i> Cancel
                    </a>
                    <button type="submit" class="btn-action-save">
                        <i class="ph-bold ph-check"></i> {{ $isEdit ? 'Update Item' : 'Save Item' }}
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
function setItemType(type) {
    const input = document.getElementById('item_type_input');
    const btnProduct = document.getElementById('btn-type-product');
    const btnService = document.getElementById('btn-type-service');
    const stockBox = document.getElementById('stockSectionBox');

    input.value = type;
    if (type === 'service') {
        btnProduct.classList.remove('active');
        btnService.classList.add('active');
        stockBox.style.display = 'none';
    } else {
        btnService.classList.remove('active');
        btnProduct.classList.add('active');
        stockBox.style.display = 'block';
    }
}

function calculateMargin() {
    const sp = parseFloat(document.getElementById('sale_price').value) || 0;
    const pp = parseFloat(document.getElementById('purchase_price').value) || 0;
    const marginPill = document.getElementById('marginPill');

    const diff = sp - pp;
    const marginPct = sp > 0 ? ((diff / sp) * 100).toFixed(1) : 0;

    if (diff >= 0) {
        marginPill.className = 'margin-pill positive';
        marginPill.innerHTML = `+₹${diff.toFixed(2)} (${marginPct}%)`;
    } else {
        marginPill.className = 'margin-pill negative';
        marginPill.innerHTML = `-₹${Math.abs(diff).toFixed(2)} (${marginPct}%)`;
    }
}

function previewSelectedImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const thumb = document.getElementById('imgThumbPreview');
            thumb.innerHTML = `<img src="${e.target.result}" style="width:100%; height:100%; object-fit:cover;">`;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    calculateMargin();
});
</script>
@endsection
