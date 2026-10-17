@extends('layouts.app')

@section('title', 'Item Master & Inventory – Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-cube" style="color: #ea580c;"></i>
        <span>Items &amp; Inventory</span>
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('item-new') }}" class="sw-btn-item">
        <i class="ph-bold ph-plus"></i>
        <span>Add Item</span>
    </a>
@endsection

@php
    $totalStockVal = $items->sum(function($it) {
        return (float)($it->stock_qty ?? 0) * (float)($it->sale_price ?? 0);
    });
    $totalCount = $items->count();
    $lowCount = $items->filter(function($it) {
        $alert = (float)($it->low_stock_alert ?? 5);
        return (float)($it->stock_qty ?? 0) <= $alert;
    })->count();
    $inStockCount = $totalCount - $lowCount;
@endphp

@push('head')
<style>
    /* ── PAGE LAYOUT ──────────────────────────────────────────────── */
    .items-page-wrap {
        padding: 24px 28px 120px;
        max-width: 1360px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .items-page-wrap { padding: 16px 14px 110px; }
    }

    /* ── HEADER ROW ───────────────────────────────────────────────── */
    .items-header-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 22px;
    }
    .items-title-block h1 {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 4px 0;
        letter-spacing: -0.5px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .items-title-block p {
        font-size: 13px;
        color: #64748b;
        margin: 0;
        font-weight: 500;
    }

    .sw-btn-item {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        color: #ffffff !important;
        border-radius: 12px;
        font-size: 13.5px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(234, 88, 12, 0.35);
        transition: all 0.2s ease;
        border: none;
        cursor: pointer;
    }
    .sw-btn-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(234, 88, 12, 0.45);
    }

    /* ── METRICS SUMMARY CARDS ────────────────────────────────────── */
    .items-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 1024px) {
        .items-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 600px) {
        .items-kpi-grid { grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 16px; }
    }

    .items-kpi-card {
        background: #ffffff;
        border-radius: 18px;
        padding: 18px 20px;
        border: 1px solid rgba(226, 232, 240, 0.85);
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .items-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px -4px rgba(15, 23, 42, 0.08);
    }
    @media (max-width: 600px) {
        .items-kpi-card { padding: 14px; border-radius: 14px; }
    }

    .kpi-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }
    .kpi-label {
        font-size: 12.5px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    @media (max-width: 600px) { .kpi-label { font-size: 11px; } }
    .kpi-icon-pill {
        width: 36px; height: 36px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 18px;
    }
    @media (max-width: 600px) { .kpi-icon-pill { width: 30px; height: 30px; font-size: 15px; } }

    .kpi-value {
        font-size: 24px; font-weight: 800; color: #0f172a;
        margin-bottom: 4px; letter-spacing: -0.5px; line-height: 1.2;
    }
    @media (max-width: 600px) { .kpi-value { font-size: 18px; } }
    .kpi-sub {
        font-size: 12px; color: #94a3b8; font-weight: 600;
        display: flex; align-items: center; gap: 6px;
    }
    @media (max-width: 600px) { .kpi-sub { font-size: 10.5px; } }

    .kpi-items .kpi-icon-pill { background: #fff7ed; color: #ea580c; }
    .kpi-stock .kpi-icon-pill { background: #ecfdf5; color: #059669; }
    .kpi-low .kpi-icon-pill { background: #fef2f2; color: #dc2626; }
    .kpi-cats .kpi-icon-pill { background: #eff6ff; color: #2563eb; }

    /* ── FILTER TOOLBAR ───────────────────────────────────────────── */
    .items-toolbar {
        background: #ffffff;
        border-radius: 18px;
        padding: 16px 20px;
        border: 1px solid rgba(226, 232, 240, 0.85);
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.03);
        margin-bottom: 22px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    @media (max-width: 768px) {
        .items-toolbar { padding: 14px; border-radius: 14px; gap: 12px; }
    }

    .toolbar-row-top {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }
    .search-input-wrap {
        position: relative;
        flex: 1;
        min-width: 240px;
    }
    .search-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 18px;
        pointer-events: none;
    }
    .search-input {
        width: 100%;
        padding: 10px 14px 10px 42px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        font-size: 13.5px;
        color: #0f172a;
        box-sizing: border-box;
        transition: all 0.2s ease;
        outline: none;
    }
    .search-input:focus {
        background: #ffffff;
        border-color: #ea580c;
        box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.12);
    }
    .filter-select {
        padding: 10px 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        outline: none;
        cursor: pointer;
    }

    /* Status Filter Chips */
    .status-tabs-row {
        display: flex;
        align-items: center;
        gap: 8px;
        overflow-x: auto;
        scrollbar-width: none;
    }
    .status-tabs-row::-webkit-scrollbar { display: none; }
    .status-tab {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 12.5px;
        font-weight: 700;
        color: #64748b;
        background: #f1f5f9;
        border: 1px solid transparent;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .status-tab:hover { background: #e2e8f0; color: #1e293b; }
    .status-tab.active {
        background: #0f172a;
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.2);
    }
    .status-tab .tab-badge {
        font-size: 11px;
        padding: 1px 7px;
        border-radius: 10px;
        background: #cbd5e1;
        color: #334155;
    }
    .status-tab.active .tab-badge {
        background: rgba(255, 255, 255, 0.2);
        color: #ffffff;
    }

    /* ── DESKTOP TABLE VIEW ───────────────────────────────────────── */
    .items-table-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid rgba(226, 232, 240, 0.85);
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    @media (max-width: 768px) {
        .items-table-card { display: none !important; }
    }

    .sw-data-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 13px;
    }
    .sw-data-table th {
        padding: 14px 18px;
        text-align: left;
        font-size: 11px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        background: #f8fafc;
        border-bottom: 1.5px solid #e2e8f0;
    }
    .sw-data-table td {
        padding: 14px 18px;
        color: #334155;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    .sw-data-table tbody tr { cursor: pointer; }
    .sw-data-table tbody tr:hover td { background: #fafafa; }
    .sw-data-table tbody tr:last-child td { border-bottom: none; }

    .item-cell { display: flex; align-items: center; gap: 12px; }
    .item-avatar {
        width: 36px; height: 36px; border-radius: 10px;
        background: linear-gradient(135deg, #fff7ed, #ffedd5);
        color: #ea580c; display: flex; align-items: center; justify-content: center;
        font-weight: 800; font-size: 15px; flex-shrink: 0;
    }
    .item-code-chip {
        display: inline-flex; align-items: center; gap: 4px; font-family: monospace;
        font-size: 11.5px; color: #64748b; background: #f8fafc;
        padding: 2px 6px; border-radius: 6px; border: 1px solid #e2e8f0;
    }
    .cat-pill {
        display: inline-flex; align-items: center; padding: 3px 8px; border-radius: 6px;
        font-size: 11px; font-weight: 700; background: #eff6ff; color: #2563eb;
    }

    .stock-badge {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 800;
    }
    .stock-badge.ok { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
    .stock-badge.low { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }

    .action-btn-group { display: inline-flex; align-items: center; gap: 6px; }
    .action-btn {
        width: 32px; height: 32px; border-radius: 8px; display: flex;
        align-items: center; justify-content: center; border: 1px solid #e2e8f0;
        background: #ffffff; color: #64748b; font-size: 15px; cursor: pointer;
        text-decoration: none; transition: all 0.15s ease;
    }
    .action-btn:hover { background: #f8fafc; color: #0f172a; }
    .action-btn.edit:hover { color: #ea580c; background: #fff7ed; }
    .action-btn.ledger:hover { color: #2563eb; background: #eff6ff; }

    /* ── MOBILE CARDS VIEW ────────────────────────────────────────── */
    .items-mobile-list {
        display: none;
        flex-direction: column;
        gap: 12px;
    }
    @media (max-width: 768px) {
        .items-mobile-list { display: flex !important; }
    }

    .items-mob-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid rgba(226, 232, 240, 0.9);
        box-shadow: 0 4px 14px -2px rgba(15, 23, 42, 0.04);
        padding: 16px;
    }
    .mob-card-head {
        display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;
    }
    .mob-item-row {
        display: flex; align-items: center; gap: 12px; margin-bottom: 14px;
    }
    .mob-item-avatar {
        width: 40px; height: 40px; border-radius: 12px;
        background: linear-gradient(135deg, #fff7ed, #ffedd5);
        color: #ea580c; display: flex; align-items: center; justify-content: center;
        font-size: 16px; font-weight: 800; flex-shrink: 0;
    }
    .mob-item-info h3 {
        font-size: 15px; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;
    }
    .mob-item-info span { font-size: 11.5px; color: #64748b; font-weight: 600; }

    .mob-price-strip {
        display: grid; grid-template-columns: 1fr 1fr 1fr;
        background: #f8fafc; border-radius: 12px; padding: 10px 12px;
        margin-bottom: 14px; border: 1px solid #f1f5f9; text-align: center;
    }
    .mob-price-col { display: flex; flex-direction: column; gap: 2px; }
    .mob-price-col:not(:last-child) { border-right: 1px solid #e2e8f0; }
    .mob-price-label { font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; }
    .mob-price-val { font-size: 13.5px; font-weight: 800; color: #0f172a; }

    .mob-action-row {
        display: flex; align-items: center; gap: 8px; border-top: 1px solid #f1f5f9; padding-top: 12px;
    }
    .mob-act-btn {
        flex: 1; display: inline-flex; align-items: center; justify-content: center;
        gap: 6px; padding: 8px 10px; border-radius: 10px; font-size: 12px; font-weight: 700;
        text-decoration: none; border: 1px solid #e2e8f0; background: #ffffff; color: #334155;
    }
    .mob-act-btn.primary { background: #fff7ed; color: #ea580c; border-color: #fed7aa; }

    .mobile-fab-btn { display: none; }
    @media (max-width: 768px) {
        .mobile-fab-btn {
            display: flex; position: fixed; bottom: 24px; right: 20px;
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            color: #ffffff !important; padding: 12px 20px; border-radius: 30px;
            font-size: 14px; font-weight: 800; align-items: center; gap: 8px;
            box-shadow: 0 6px 24px rgba(234, 88, 12, 0.45); text-decoration: none; z-index: 999;
        }
    }

    .sw-empty-state {
        text-align: center; padding: 60px 20px; background: #ffffff;
        border-radius: 18px; border: 1px dashed #cbd5e1;
    }
    .sw-empty-icon {
        width: 64px; height: 64px; border-radius: 20px; background: #fff7ed;
        color: #ea580c; display: inline-flex; align-items: center; justify-content: center;
        font-size: 32px; margin-bottom: 16px;
    }
</style>
@endpush

@section('content')
<div class="items-page-wrap">

    {{-- ── 1. Page Header & Actions ─────────────────────────────────── --}}
    <div class="items-header-row">
        <div class="items-title-block">
            <h1>
                <i class="ph-bold ph-cube" style="color: #ea580c;"></i>
                Items &amp; Inventory
            </h1>
            <p>Product catalog, stock balances, selling prices and units of measure</p>
        </div>
        <div style="display:flex; gap:10px;">
            <a href="{{ route('units') }}" class="sw-btn-item" style="background:#ffffff; color:#334155 !important; border:1px solid #cbd5e1; box-shadow:none;">
                <i class="ph-bold ph-ruler"></i>
                <span>Units</span>
            </a>
            <a href="{{ route('item-new') }}" class="sw-btn-item">
                <i class="ph-bold ph-plus-circle" style="font-size: 18px;"></i>
                <span>Add New Item</span>
            </a>
        </div>
    </div>

    {{-- ── 2. KPI Summary Metrics ──────────────────────────────────── --}}
    <div class="items-kpi-grid">
        <div class="items-kpi-card kpi-items">
            <div class="kpi-top">
                <span class="kpi-label">Total Products</span>
                <div class="kpi-icon-pill">
                    <i class="ph-bold ph-cube"></i>
                </div>
            </div>
            <div class="kpi-value">{{ $totalCount }}</div>
            <div class="kpi-sub">
                <span>In Master Catalog</span>
            </div>
        </div>

        <div class="items-kpi-card kpi-stock">
            <div class="kpi-top">
                <span class="kpi-label">Stock Value</span>
                <div class="kpi-icon-pill">
                    <i class="ph-bold ph-currency-inr"></i>
                </div>
            </div>
            <div class="kpi-value" style="color: #059669;">₹{{ number_format($totalStockVal, 2) }}</div>
            <div class="kpi-sub">
                <span>Estimated Sale Value</span>
            </div>
        </div>

        <div class="items-kpi-card kpi-low">
            <div class="kpi-top">
                <span class="kpi-label">Low Stock Alerts</span>
                <div class="kpi-icon-pill">
                    <i class="ph-bold ph-warning-octagon"></i>
                </div>
            </div>
            <div class="kpi-value" style="color: {{ $lowCount > 0 ? '#dc2626' : '#64748b' }};">
                {{ $lowCount }}
            </div>
            <div class="kpi-sub">
                <span style="color: #dc2626; font-weight:700;">Needs Reorder</span>
            </div>
        </div>

        <div class="items-kpi-card kpi-cats">
            <div class="kpi-top">
                <span class="kpi-label">Categories</span>
                <div class="kpi-icon-pill">
                    <i class="ph-bold ph-tag"></i>
                </div>
            </div>
            <div class="kpi-value" style="color: #2563eb;">{{ $categories->count() }}</div>
            <div class="kpi-sub">
                <span>Active Groups</span>
            </div>
        </div>
    </div>

    {{-- ── 3. Search & Filter Toolbar ─────────────────────────────── --}}
    <div class="items-toolbar">
        <form method="GET" action="{{ route('items') }}" id="itemsFilterForm">
            <div class="toolbar-row-top">
                <div class="search-input-wrap">
                    <i class="ph-bold ph-magnifying-glass search-icon"></i>
                    <input type="text" id="itemSearchInput" name="search" value="{{ $search }}" class="search-input" placeholder="Search product name, SKU, HSN code..." autocomplete="off">
                </div>

                <select name="category_id" class="filter-select" onchange="document.getElementById('itemsFilterForm').submit()">
                    <option value="">📂 All Categories ({{ $categories->count() }})</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $catId == $cat->id ? 'selected' : '' }}>{{ $cat->category_name }}</option>
                    @endforeach
                </select>

                @if($search || $catId)
                    <a href="{{ route('items') }}" style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 13px; font-weight: 700; color: #475569; text-decoration: none;">Clear Filter</a>
                @endif
            </div>
        </form>

        <div class="status-tabs-row">
            <button type="button" class="status-tab active" data-filter="all">
                <span>All Products</span>
                <span class="tab-badge">{{ $totalCount }}</span>
            </button>
            <button type="button" class="status-tab" data-filter="ok">
                <span style="color:#10b981;">●</span>
                <span>In Stock</span>
                <span class="tab-badge">{{ $inStockCount }}</span>
            </button>
            <button type="button" class="status-tab" data-filter="low">
                <span style="color:#ef4444;">●</span>
                <span>Low Stock</span>
                <span class="tab-badge">{{ $lowCount }}</span>
            </button>
        </div>
    </div>

    {{-- ── 4. Desktop Table View ───────────────────────────────────── --}}
    <div class="items-table-card">
        <table class="sw-data-table" id="itemsTable">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">#</th>
                    <th>Product / Item Details</th>
                    <th>SKU / Code</th>
                    <th>Category</th>
                    <th style="text-align: right;">Selling Price</th>
                    <th style="text-align: right;">Purchase Price</th>
                    <th style="text-align: right;">Stock Qty</th>
                    <th style="text-align: center;">Stock Status</th>
                    <th style="text-align: center; width: 100px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $i => $item)
                    @php
                        $alertThreshold = (float)($item->low_stock_alert ?? 5);
                        $curStock = (float)($item->stock_qty ?? 0);
                        $isLow = $curStock <= $alertThreshold;
                    @endphp
                    <tr class="item-row"
                        data-status="{{ $isLow ? 'low' : 'ok' }}"
                        data-search="{{ strtolower($item->item_name . ' ' . $item->item_code . ' ' . $item->hsn_code) }}"
                        onclick="location.href='{{ route('item-new') }}?id={{ $item->id }}'">
                        
                        <td style="text-align: center; color: #94a3b8; font-weight: 600;">{{ $i + 1 }}</td>

                        <td>
                            <div class="item-cell">
                                <div class="item-avatar">
                                    <i class="ph-bold ph-cube"></i>
                                </div>
                                <div>
                                    <span style="font-weight: 700; color: #0f172a; font-size: 13.5px; display: block;">{{ $item->item_name }}</span>
                                    <span style="font-size: 11.5px; color: #94a3b8;">Unit: {{ $item->unit ?: 'PCS' }} &bull; GST: {{ $item->tax_rate ?? 0 }}%</span>
                                </div>
                            </div>
                        </td>

                        <td>
                            <span class="item-code-chip">{{ $item->item_code ?: ($item->hsn_code ? ('HSN: ' . $item->hsn_code) : '—') }}</span>
                        </td>

                        <td>
                            <span class="cat-pill">{{ $item->category?->category_name ?? 'General' }}</span>
                        </td>

                        <td style="text-align: right; font-weight: 800; font-size: 14px; color: #0f172a;">
                            ₹{{ number_format((float)($item->sale_price ?? 0), 2) }}
                        </td>

                        <td style="text-align: right; color: #64748b; font-weight: 600;">
                            ₹{{ number_format((float)($item->purchase_price ?? 0), 2) }}
                        </td>

                        <td style="text-align: right; font-weight: 800; color: {{ $isLow ? '#dc2626' : '#0f172a' }};">
                            {{ number_format($curStock, 2) }} {{ $item->unit ?: '' }}
                        </td>

                        <td style="text-align: center;">
                            @if($isLow)
                                <span class="stock-badge low">
                                    <i class="ph-bold ph-warning-circle"></i> Low Stock
                                </span>
                            @else
                                <span class="stock-badge ok">
                                    <i class="ph-bold ph-check"></i> In Stock
                                </span>
                            @endif
                        </td>

                        <td style="text-align: center;" onclick="event.stopPropagation()">
                            <div class="action-btn-group">
                                <a href="{{ route('item-new') }}?id={{ $item->id }}" class="action-btn edit" title="Edit Item">
                                    <i class="ph-bold ph-pencil-simple"></i>
                                </a>
                                <a href="{{ route('stock-ledger') }}?item_id={{ $item->id }}" class="action-btn ledger" title="Stock Movement Ledger">
                                    <i class="ph-bold ph-arrows-left-right"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="padding: 0;">
                            <div class="sw-empty-state">
                                <div class="sw-empty-icon">
                                    <i class="ph-bold ph-cube"></i>
                                </div>
                                <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0;">No Products in Inventory</h3>
                                <p style="font-size: 13.5px; color: #64748b; margin: 0 0 20px 0;">Add your product catalog with selling prices, tax rates and opening stocks.</p>
                                <a href="{{ route('item-new') }}" class="sw-btn-item" style="display: inline-flex; margin: 0 auto;">
                                    <i class="ph-bold ph-plus-circle"></i> Add First Item
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ── 5. Mobile Cards View ─────────────────────────────────────── --}}
    <div class="items-mobile-list" id="itemsMobileList">
        @forelse($items as $item)
            @php
                $alertThreshold = (float)($item->low_stock_alert ?? 5);
                $curStock = (float)($item->stock_qty ?? 0);
                $isLow = $curStock <= $alertThreshold;
            @endphp
            <div class="items-mob-card item-row"
                 data-status="{{ $isLow ? 'low' : 'ok' }}"
                 data-search="{{ strtolower($item->item_name . ' ' . $item->item_code . ' ' . $item->hsn_code) }}"
                 onclick="location.href='{{ route('item-new') }}?id={{ $item->id }}'">
                
                <div class="mob-card-head">
                    <span class="cat-pill">{{ $item->category?->category_name ?? 'General' }}</span>
                    @if($isLow)
                        <span class="stock-badge low"><i class="ph-bold ph-warning-circle"></i> Low Stock</span>
                    @else
                        <span class="stock-badge ok"><i class="ph-bold ph-check"></i> In Stock</span>
                    @endif
                </div>

                <div class="mob-item-row">
                    <div class="mob-item-avatar">
                        <i class="ph-bold ph-cube"></i>
                    </div>
                    <div class="mob-item-info">
                        <h3>{{ $item->item_name }}</h3>
                        <span>SKU: {{ $item->item_code ?: '—' }} &bull; Unit: {{ $item->unit ?: 'PCS' }}</span>
                    </div>
                </div>

                <div class="mob-price-strip">
                    <div class="mob-price-col">
                        <span class="mob-price-label">Sale Price</span>
                        <span class="mob-price-val" style="color: #ea580c;">₹{{ number_format((float)($item->sale_price ?? 0), 2) }}</span>
                    </div>
                    <div class="mob-price-col">
                        <span class="mob-price-label">Cost Price</span>
                        <span class="mob-price-val">₹{{ number_format((float)($item->purchase_price ?? 0), 2) }}</span>
                    </div>
                    <div class="mob-price-col">
                        <span class="mob-price-label">Stock</span>
                        <span class="mob-price-val" style="color: {{ $isLow ? '#dc2626' : '#059669' }};">
                            {{ number_format($curStock, 2) }}
                        </span>
                    </div>
                </div>

                <div class="mob-action-row" onclick="event.stopPropagation()">
                    <a href="{{ route('item-new') }}?id={{ $item->id }}" class="mob-act-btn primary">
                        <i class="ph-bold ph-pencil-simple"></i> Edit Item
                    </a>
                    <a href="{{ route('stock-ledger') }}?item_id={{ $item->id }}" class="mob-act-btn">
                        <i class="ph-bold ph-arrows-left-right"></i> Ledger
                    </a>
                </div>
            </div>
        @empty
            <div class="sw-empty-state">
                <div class="sw-empty-icon">
                    <i class="ph-bold ph-cube"></i>
                </div>
                <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0;">No Products Found</h3>
                <p style="font-size: 13.5px; color: #64748b; margin: 0 0 16px 0;">Add your first inventory product.</p>
                <a href="{{ route('item-new') }}" class="sw-btn-item" style="display: inline-flex; margin: 0 auto;">
                    <i class="ph-bold ph-plus-circle"></i> Add Item
                </a>
            </div>
        @endforelse
    </div>

    {{-- ── 6. Mobile Floating Action Button (FAB) ──────────────────── --}}
    <a href="{{ route('item-new') }}" class="mobile-fab-btn" title="Add New Product">
        <i class="ph-bold ph-plus" style="font-size: 20px;"></i>
        <span>New Item</span>
    </a>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('itemSearchInput');
    var statusTabs = document.querySelectorAll('.status-tab');
    var rows = document.querySelectorAll('.item-row');

    var currentSearch = (searchInput ? searchInput.value.trim().toLowerCase() : '');
    var currentStatus = 'all';

    function filterItems() {
        rows.forEach(function (row) {
            var searchData = (row.getAttribute('data-search') || '').toLowerCase();
            var statusData = row.getAttribute('data-status') || 'ok';

            var matchesSearch = !currentSearch || searchData.indexOf(currentSearch) !== -1;
            var matchesStatus = currentStatus === 'all' || statusData === currentStatus;

            if (matchesSearch && matchesStatus) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            currentSearch = this.value.trim().toLowerCase();
            filterItems();
        });
    }

    statusTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            statusTabs.forEach(function (t) { t.classList.remove('active'); });
            this.classList.add('active');
            currentStatus = this.getAttribute('data-filter') || 'all';
            filterItems();
        });
    });
});
</script>
@endpush
