@extends('layouts.app')

@section('title', 'Purchase Bills – Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-shopping-cart-simple" style="color: #2563eb;"></i>
        <span>Purchase Bills</span>
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('purchase-new') }}" class="sw-btn-purch">
        <i class="ph-bold ph-plus"></i>
        <span>New Purchase</span>
    </a>
@endsection

@php
    $totalPurch = (float) $totalAmount;
    $totalPaid = (float) $purchases->sum('paid_amount');
    $totalDue = (float) $purchases->sum(function($p) {
        return max(0, (float)$p->total_amount - (float)$p->paid_amount);
    });
    $totalCount = $purchases->count();
    $paidCount = $purchases->filter(fn($p) => ((float)$p->total_amount - (float)$p->paid_amount) <= 0.005)->count();
    $unpaidCount = $purchases->filter(fn($p) => ((float)$p->total_amount - (float)$p->paid_amount) > 0.005 && (float)$p->paid_amount <= 0.005)->count();
    $partialCount = $purchases->filter(fn($p) => (float)$p->paid_amount > 0.005 && ((float)$p->total_amount - (float)$p->paid_amount) > 0.005)->count();
@endphp

@push('head')
<style>
    /* ── PAGE LAYOUT ──────────────────────────────────────────────── */
    .purch-page-wrap {
        padding: 24px 28px 120px;
        max-width: 1360px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .purch-page-wrap {
            padding: 16px 14px 110px;
        }
    }

    /* ── HEADER ROW ───────────────────────────────────────────────── */
    .purch-header-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 22px;
    }
    .purch-title-block h1 {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 4px 0;
        letter-spacing: -0.5px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .purch-title-block p {
        font-size: 13px;
        color: #64748b;
        margin: 0;
        font-weight: 500;
    }

    .sw-btn-purch {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color: #ffffff !important;
        border-radius: 12px;
        font-size: 13.5px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35);
        transition: all 0.2s ease;
        border: none;
        cursor: pointer;
    }
    .sw-btn-purch:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(37, 99, 235, 0.45);
        color: #ffffff;
    }

    /* ── METRICS KPI SUMMARY ROW ──────────────────────────────────── */
    .purch-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 1024px) {
        .purch-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 600px) {
        .purch-kpi-grid { grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 16px; }
    }

    .purch-kpi-card {
        background: #ffffff;
        border-radius: 18px;
        padding: 18px 20px;
        border: 1px solid rgba(226, 232, 240, 0.85);
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .purch-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px -4px rgba(15, 23, 42, 0.08);
    }
    @media (max-width: 600px) {
        .purch-kpi-card { padding: 14px; border-radius: 14px; }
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
    @media (max-width: 600px) {
        .kpi-label { font-size: 11px; }
    }
    .kpi-icon-pill {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }
    @media (max-width: 600px) {
        .kpi-icon-pill { width: 30px; height: 30px; font-size: 15px; }
    }

    .kpi-value {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 4px;
        letter-spacing: -0.5px;
        line-height: 1.2;
    }
    @media (max-width: 600px) {
        .kpi-value { font-size: 18px; }
    }

    .kpi-sub {
        font-size: 12px;
        color: #94a3b8;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    @media (max-width: 600px) {
        .kpi-sub { font-size: 10.5px; }
    }

    .kpi-purch .kpi-icon-pill { background: #eff6ff; color: #2563eb; }
    .kpi-paid .kpi-icon-pill { background: #ecfdf5; color: #059669; }
    .kpi-due .kpi-icon-pill { background: #fef2f2; color: #dc2626; }
    .kpi-count .kpi-icon-pill { background: #fff7ed; color: #ea580c; }

    /* ── FILTER TOOLBAR ───────────────────────────────────────────── */
    .purch-toolbar {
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
        .purch-toolbar { padding: 14px; border-radius: 14px; gap: 12px; }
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
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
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
    .purch-table-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid rgba(226, 232, 240, 0.85);
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    @media (max-width: 768px) {
        .purch-table-card { display: none !important; }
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

    .party-cell { display: flex; align-items: center; gap: 12px; }
    .party-avatar {
        width: 36px; height: 36px; border-radius: 10px;
        background: linear-gradient(135deg, #eff6ff, #dbeafe);
        color: #2563eb; display: flex; align-items: center; justify-content: center;
        font-weight: 800; font-size: 13px; flex-shrink: 0;
    }
    .inv-chip {
        display: inline-flex; align-items: center; gap: 5px; font-family: monospace;
        font-weight: 700; font-size: 12.5px; color: #0f172a; background: #f8fafc;
        padding: 4px 8px; border-radius: 8px; border: 1px solid #e2e8f0;
    }

    .badge-status {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 800;
        text-transform: uppercase;
    }
    .badge-status.paid { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
    .badge-status.partial { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .badge-status.unpaid { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }

    .action-btn-group { display: inline-flex; align-items: center; gap: 6px; }
    .action-btn {
        width: 32px; height: 32px; border-radius: 8px; display: flex;
        align-items: center; justify-content: center; border: 1px solid #e2e8f0;
        background: #ffffff; color: #64748b; font-size: 15px; cursor: pointer;
        text-decoration: none; transition: all 0.15s ease;
    }
    .action-btn:hover { background: #f8fafc; color: #0f172a; }
    .action-btn.edit:hover { color: #2563eb; background: #eff6ff; }
    .action-btn.delete:hover { color: #dc2626; background: #fef2f2; }

    /* ── MOBILE CARDS VIEW ────────────────────────────────────────── */
    .purch-mobile-list {
        display: none;
        flex-direction: column;
        gap: 12px;
    }
    @media (max-width: 768px) {
        .purch-mobile-list { display: flex !important; }
    }

    .purch-mob-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid rgba(226, 232, 240, 0.9);
        box-shadow: 0 4px 14px -2px rgba(15, 23, 42, 0.04);
        padding: 16px;
    }
    .mob-card-head {
        display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;
    }
    .mob-party-row {
        display: flex; align-items: center; gap: 12px; margin-bottom: 14px;
    }
    .mob-party-avatar {
        width: 40px; height: 40px; border-radius: 12px;
        background: linear-gradient(135deg, #eff6ff, #dbeafe);
        color: #2563eb; display: flex; align-items: center; justify-content: center;
        font-size: 15px; font-weight: 800; flex-shrink: 0;
    }
    .mob-party-info h3 {
        font-size: 15px; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;
    }
    .mob-party-info span { font-size: 11.5px; color: #64748b; font-weight: 600; }

    .mob-finance-strip {
        display: grid; grid-template-columns: 1fr 1fr 1fr;
        background: #f8fafc; border-radius: 12px; padding: 10px 12px;
        margin-bottom: 14px; border: 1px solid #f1f5f9; text-align: center;
    }
    .mob-fin-col { display: flex; flex-direction: column; gap: 2px; }
    .mob-fin-col:not(:last-child) { border-right: 1px solid #e2e8f0; }
    .mob-fin-label { font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; }
    .mob-fin-val { font-size: 13.5px; font-weight: 800; color: #0f172a; }

    .mob-action-row {
        display: flex; align-items: center; gap: 8px; border-top: 1px solid #f1f5f9; padding-top: 12px;
    }
    .mob-act-btn {
        flex: 1; display: inline-flex; align-items: center; justify-content: center;
        gap: 6px; padding: 8px 10px; border-radius: 10px; font-size: 12px; font-weight: 700;
        text-decoration: none; border: 1px solid #e2e8f0; background: #ffffff; color: #334155;
    }
    .mob-act-btn.primary { background: #f8fafc; color: #2563eb; border-color: #bfdbfe; }
    .mob-act-btn.del { flex: 0 0 36px; color: #dc2626; border-color: #fecaca; }

    /* Mobile FAB */
    .mobile-fab-btn { display: none; }
    @media (max-width: 768px) {
        .mobile-fab-btn {
            display: flex; position: fixed; bottom: 24px; right: 20px;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff !important; padding: 12px 20px; border-radius: 30px;
            font-size: 14px; font-weight: 800; align-items: center; gap: 8px;
            box-shadow: 0 6px 24px rgba(37, 99, 235, 0.45); text-decoration: none; z-index: 999;
        }
    }

    .sw-empty-state {
        text-align: center; padding: 60px 20px; background: #ffffff;
        border-radius: 18px; border: 1px dashed #cbd5e1;
    }
    .sw-empty-icon {
        width: 64px; height: 64px; border-radius: 20px; background: #eff6ff;
        color: #2563eb; display: inline-flex; align-items: center; justify-content: center;
        font-size: 32px; margin-bottom: 16px;
    }
</style>
@endpush

@section('content')
<div class="purch-page-wrap">

    {{-- ── 1. Page Header & Action ─────────────────────────────────── --}}
    <div class="purch-header-row">
        <div class="purch-title-block">
            <h1>
                <i class="ph-bold ph-shopping-bag" style="color: #2563eb;"></i>
                Purchase Bills
            </h1>
            <p>Manage and track all supplier invoices, raw materials, and purchases</p>
        </div>
        <div>
            <a href="{{ route('purchase-new') }}" class="sw-btn-purch">
                <i class="ph-bold ph-plus-circle" style="font-size: 18px;"></i>
                <span>Add Purchase Bill</span>
            </a>
        </div>
    </div>

    {{-- ── 2. KPI Summary Metrics ──────────────────────────────────── --}}
    <div class="purch-kpi-grid">
        <div class="purch-kpi-card kpi-purch">
            <div class="kpi-top">
                <span class="kpi-label">Total Purchases</span>
                <div class="kpi-icon-pill">
                    <i class="ph-bold ph-shopping-cart-simple"></i>
                </div>
            </div>
            <div class="kpi-value">₹{{ number_format($totalPurch, 2) }}</div>
            <div class="kpi-sub">
                <span>{{ $totalCount }} {{ $totalCount === 1 ? 'Bill' : 'Bills' }}</span>
                &bull;
                <span style="color:#2563eb;">Total Billed</span>
            </div>
        </div>

        <div class="purch-kpi-card kpi-paid">
            <div class="kpi-top">
                <span class="kpi-label">Amount Paid Out</span>
                <div class="kpi-icon-pill">
                    <i class="ph-bold ph-check-circle"></i>
                </div>
            </div>
            <div class="kpi-value" style="color: #059669;">₹{{ number_format($totalPaid, 2) }}</div>
            <div class="kpi-sub">
                <span style="color:#059669; font-weight:700;">{{ $paidCount }} Paid</span>
                &bull;
                <span>Settled with Vendor</span>
            </div>
        </div>

        <div class="purch-kpi-card kpi-due">
            <div class="kpi-top">
                <span class="kpi-label">Payable / Due</span>
                <div class="kpi-icon-pill">
                    <i class="ph-bold ph-clock-countdown"></i>
                </div>
            </div>
            <div class="kpi-value" style="color: {{ $totalDue > 0 ? '#dc2626' : '#64748b' }};">
                ₹{{ number_format($totalDue, 2) }}
            </div>
            <div class="kpi-sub">
                <span style="color: #dc2626; font-weight: 700;">{{ $unpaidCount }} Unpaid</span>
                &bull;
                <span>{{ $partialCount }} Partial</span>
            </div>
        </div>

        <div class="purch-kpi-card kpi-count">
            <div class="kpi-top">
                <span class="kpi-label">Total Bills</span>
                <div class="kpi-icon-pill">
                    <i class="ph-bold ph-files"></i>
                </div>
            </div>
            <div class="kpi-value" style="color: #ea580c;">{{ $totalCount }}</div>
            <div class="kpi-sub">
                <span>In Selected Period</span>
            </div>
        </div>
    </div>

    {{-- ── 3. Filter & Search Toolbar ─────────────────────────────── --}}
    <div class="purch-toolbar">
        <form method="GET" action="{{ route('purchase-bills-list') }}" id="filterForm">
            <div class="toolbar-row-top">
                <div class="search-input-wrap">
                    <i class="ph-bold ph-magnifying-glass search-icon"></i>
                    <input type="text" id="purchSearchInput" class="search-input" placeholder="Search supplier name, bill #..." autocomplete="off">
                </div>

                @if($userCompanies->count() > 1)
                <select name="firm" class="filter-select" onchange="document.getElementById('filterForm').submit()">
                    <option value="all" {{ $firm === 'all' ? 'selected' : '' }}>🏢 All Firms ({{ $userCompanies->count() }})</option>
                    @foreach($userCompanies as $co)
                        <option value="{{ $co->id }}" {{ $firm == $co->id ? 'selected' : '' }}>{{ $co->company_name }}</option>
                    @endforeach
                </select>
                @endif

                <select name="range" class="filter-select" onchange="document.getElementById('filterForm').submit()">
                    @foreach(['this_month' => '📅 This Month', 'last_month' => '📅 Last Month', 'this_quarter' => '📅 This Quarter', 'this_year' => '📅 This Year', 'custom' => '📅 Custom Range'] as $v => $l)
                        <option value="{{ $v }}" {{ $range === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>

                @if($range === 'custom')
                <div style="display:flex; align-items:center; gap:8px;">
                    <input type="date" name="from" value="{{ $from }}" class="filter-select" style="padding:7px 10px;">
                    <span style="color:#94a3b8; font-weight:700;">to</span>
                    <input type="date" name="to" value="{{ $to }}" class="filter-select" style="padding:7px 10px;">
                    <button type="submit" style="padding:8px 14px; background:#0f172a; color:#fff; border:none; border-radius:10px; font-weight:700; cursor:pointer;">Apply</button>
                </div>
                @endif
            </div>
        </form>

        <div class="status-tabs-row">
            <button type="button" class="status-tab active" data-filter="all">
                <span>All Bills</span>
                <span class="tab-badge">{{ $totalCount }}</span>
            </button>
            <button type="button" class="status-tab" data-filter="paid">
                <span style="color:#10b981;">●</span>
                <span>Fully Paid</span>
                <span class="tab-badge">{{ $paidCount }}</span>
            </button>
            <button type="button" class="status-tab" data-filter="partial">
                <span style="color:#f59e0b;">●</span>
                <span>Partially Paid</span>
                <span class="tab-badge">{{ $partialCount }}</span>
            </button>
            <button type="button" class="status-tab" data-filter="unpaid">
                <span style="color:#ef4444;">●</span>
                <span>Unpaid / Due</span>
                <span class="tab-badge">{{ $unpaidCount }}</span>
            </button>
        </div>
    </div>

    {{-- ── 4. Desktop Table View ───────────────────────────────────── --}}
    <div class="purch-table-card">
        <table class="sw-data-table" id="purchTable">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">#</th>
                    <th>Bill Number</th>
                    <th>Supplier / Vendor</th>
                    <th style="text-align: center;">Bill Date</th>
                    <th style="text-align: right;">Total Amount</th>
                    <th style="text-align: right;">Paid</th>
                    <th style="text-align: right;">Balance Due</th>
                    <th style="text-align: center;">Status</th>
                    <th style="text-align: center; width: 100px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $i => $p)
                    @php
                        $due = max(0, (float)$p->total_amount - (float)$p->paid_amount);
                        $statusClass = $due <= 0.005 ? 'paid' : ((float)$p->paid_amount > 0.005 ? 'partial' : 'unpaid');
                        $statusLabel = $due <= 0.005 ? 'Paid' : ((float)$p->paid_amount > 0.005 ? 'Partial' : 'Unpaid');
                        $statusIcon = $due <= 0.005 ? 'ph-bold ph-check' : ((float)$p->paid_amount > 0.005 ? 'ph-bold ph-clock' : 'ph-bold ph-warning-circle');
                        
                        $partyName = $p->party?->party_name ?? 'Cash Vendor';
                        $initials = strtoupper(substr($partyName, 0, 2));
                    @endphp
                    <tr class="purch-row" 
                        data-status="{{ $statusClass }}" 
                        data-search="{{ strtolower($partyName . ' ' . $p->bill_number) }}"
                        onclick="location.href='{{ route('purchase-new') }}?id={{ $p->id }}'">
                        
                        <td style="text-align: center; color: #94a3b8; font-weight: 600;">{{ $i + 1 }}</td>

                        <td>
                            <div class="inv-chip">
                                <i class="ph-bold ph-file-text" style="color: #2563eb;"></i>
                                {{ $p->bill_number ?: '—' }}
                            </div>
                        </td>

                        <td>
                            <div class="party-cell">
                                <div class="party-avatar">{{ $initials }}</div>
                                <span style="font-weight: 700; color: #0f172a;">{{ $partyName }}</span>
                            </div>
                        </td>

                        <td style="text-align: center; color: #64748b; font-weight: 600;">
                            {{ \Carbon\Carbon::parse($p->bill_date)->format('d M Y') }}
                        </td>

                        <td style="text-align: right; font-weight: 800; font-size: 14px; color: #0f172a;">
                            ₹{{ number_format($p->total_amount, 2) }}
                        </td>

                        <td style="text-align: right; color: #059669; font-weight: 700;">
                            ₹{{ number_format($p->paid_amount, 2) }}
                        </td>

                        <td style="text-align: right; font-weight: 800; color: {{ $due > 0.005 ? '#dc2626' : '#94a3b8' }};">
                            {{ $due > 0.005 ? '₹' . number_format($due, 2) : '—' }}
                        </td>

                        <td style="text-align: center;">
                            <span class="badge-status {{ $statusClass }}">
                                <i class="{{ $statusIcon }}"></i> {{ $statusLabel }}
                            </span>
                        </td>

                        <td style="text-align: center;" onclick="event.stopPropagation()">
                            <div class="action-btn-group">
                                <a href="{{ route('purchase-new') }}?id={{ $p->id }}" class="action-btn edit" title="Edit Purchase Bill">
                                    <i class="ph-bold ph-pencil-simple"></i>
                                </a>
                                <button type="button" onclick="confirmDelete({{ $p->id }}, 'purchase')" class="action-btn delete" title="Delete Bill">
                                    <i class="ph-bold ph-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="padding: 0;">
                            <div class="sw-empty-state">
                                <div class="sw-empty-icon">
                                    <i class="ph-bold ph-shopping-bag"></i>
                                </div>
                                <h3 style="font-size:18px; font-weight:800; color:#0f172a; margin:0 0 6px 0;">No Purchase Bills Found</h3>
                                <p style="font-size:13.5px; color:#64748b; margin:0 0 20px 0;">No vendor bills recorded in this period.</p>
                                <a href="{{ route('purchase-new') }}" class="sw-btn-purch" style="display:inline-flex; margin:0 auto;">
                                    <i class="ph-bold ph-plus-circle"></i> Add First Bill
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ── 5. Mobile Cards View ─────────────────────────────────────── --}}
    <div class="purch-mobile-list" id="purchMobileList">
        @forelse($purchases as $p)
            @php
                $due = max(0, (float)$p->total_amount - (float)$p->paid_amount);
                $statusClass = $due <= 0.005 ? 'paid' : ((float)$p->paid_amount > 0.005 ? 'partial' : 'unpaid');
                $statusLabel = $due <= 0.005 ? 'Paid' : ((float)$p->paid_amount > 0.005 ? 'Partial' : 'Unpaid');
                $statusIcon = $due <= 0.005 ? 'ph-bold ph-check' : ((float)$p->paid_amount > 0.005 ? 'ph-bold ph-clock' : 'ph-bold ph-warning-circle');
                
                $partyName = $p->party?->party_name ?? 'Cash Vendor';
                $initials = strtoupper(substr($partyName, 0, 2));
            @endphp
            <div class="purch-mob-card purch-row"
                 data-status="{{ $statusClass }}"
                 data-search="{{ strtolower($partyName . ' ' . $p->bill_number) }}"
                 onclick="location.href='{{ route('purchase-new') }}?id={{ $p->id }}'">
                
                <div class="mob-card-head">
                    <div class="inv-chip">
                        <i class="ph-bold ph-file-text" style="color: #2563eb;"></i>
                        <span>{{ $p->bill_number ?: '—' }}</span>
                    </div>
                    <span class="badge-status {{ $statusClass }}">
                        <i class="{{ $statusIcon }}"></i> {{ $statusLabel }}
                    </span>
                </div>

                <div class="mob-party-row">
                    <div class="mob-party-avatar">{{ $initials }}</div>
                    <div class="mob-party-info">
                        <h3>{{ $partyName }}</h3>
                        <span><i class="ph-bold ph-calendar-blank"></i> {{ \Carbon\Carbon::parse($p->bill_date)->format('d M Y') }}</span>
                    </div>
                </div>

                <div class="mob-finance-strip">
                    <div class="mob-fin-col">
                        <span class="mob-fin-label">Total</span>
                        <span class="mob-fin-val">₹{{ number_format($p->total_amount, 2) }}</span>
                    </div>
                    <div class="mob-fin-col">
                        <span class="mob-fin-label">Paid</span>
                        <span class="mob-fin-val" style="color: #059669;">₹{{ number_format($p->paid_amount, 2) }}</span>
                    </div>
                    <div class="mob-fin-col">
                        <span class="mob-fin-label">Due</span>
                        <span class="mob-fin-val" style="color: {{ $due > 0.005 ? '#dc2626' : '#94a3b8' }};">
                            {{ $due > 0.005 ? '₹' . number_format($due, 2) : '₹0.00' }}
                        </span>
                    </div>
                </div>

                <div class="mob-action-row" onclick="event.stopPropagation()">
                    <a href="{{ route('purchase-new') }}?id={{ $p->id }}" class="mob-act-btn primary">
                        <i class="ph-bold ph-pencil-simple"></i> Edit Bill
                    </a>
                    <button type="button" onclick="confirmDelete({{ $p->id }}, 'purchase')" class="mob-act-btn del" title="Delete">
                        <i class="ph-bold ph-trash"></i>
                    </button>
                </div>
            </div>
        @empty
            <div class="sw-empty-state">
                <div class="sw-empty-icon">
                    <i class="ph-bold ph-shopping-bag"></i>
                </div>
                <h3 style="font-size:18px; font-weight:800; color:#0f172a; margin:0 0 6px 0;">No Purchase Bills</h3>
                <p style="font-size:13.5px; color:#64748b; margin:0 0 16px 0;">No bills found for this time period.</p>
                <a href="{{ route('purchase-new') }}" class="sw-btn-purch" style="display:inline-flex; margin:0 auto;">
                    <i class="ph-bold ph-plus-circle"></i> Add Bill
                </a>
            </div>
        @endforelse
    </div>

    {{-- ── 6. Mobile Floating Action Button (FAB) ──────────────────── --}}
    <a href="{{ route('purchase-new') }}" class="mobile-fab-btn" title="Add Purchase Bill">
        <i class="ph-bold ph-plus" style="font-size: 20px;"></i>
        <span>New Bill</span>
    </a>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('purchSearchInput');
    var statusTabs = document.querySelectorAll('.status-tab');
    var rows = document.querySelectorAll('.purch-row');

    var currentSearch = '';
    var currentStatus = 'all';

    function filterPurchases() {
        rows.forEach(function (row) {
            var searchData = (row.getAttribute('data-search') || '').toLowerCase();
            var statusData = row.getAttribute('data-status') || 'unpaid';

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
            filterPurchases();
        });
    }

    statusTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            statusTabs.forEach(function (t) { t.classList.remove('active'); });
            this.classList.add('active');
            currentStatus = this.getAttribute('data-filter') || 'all';
            filterPurchases();
        });
    });
});

function confirmDelete(id, module) {
    if (!confirm('Are you sure you want to delete this purchase bill? This cannot be undone.')) return;
    fetch('/delete-record', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
        body: JSON.stringify({ id: id, module: module })
    }).then(function (r) { return r.json(); }).then(function (d) {
        if (d.success) {
            location.reload();
        } else {
            alert(d.error || 'Delete failed');
        }
    }).catch(function () {
        alert('An error occurred while deleting.');
    });
}
</script>
@endpush
