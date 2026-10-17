@extends('layouts.app')

@section('title', 'Sale Invoices – Successworks')

@section('topbar-title')
    <div class="sw-title-wrap">
        <i class="ph-bold ph-receipt" style="color: #ea580c;"></i>
        <span>Sale Invoices</span>
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('sale-invoice-new') }}" class="sw-btn-primary">
        <i class="ph-bold ph-plus"></i>
        <span>New Invoice</span>
    </a>
@endsection

@php
    $totalSales = (float) $totalOrdersAmount;
    $totalPaid = (float) $invoices->sum('paid_amount');
    $totalDue = (float) $invoices->sum(function($inv) {
        return max(0, (float)$inv->total_amount - (float)$inv->paid_amount);
    });
    $totalCount = $invoices->count();
    $paidCount = $invoices->filter(fn($i) => ((float)$i->total_amount - (float)$i->paid_amount) <= 0.005)->count();
    $unpaidCount = $invoices->filter(fn($i) => ((float)$i->total_amount - (float)$i->paid_amount) > 0.005 && (float)$i->paid_amount <= 0.005)->count();
    $partialCount = $invoices->filter(fn($i) => (float)$i->paid_amount > 0.005 && ((float)$i->total_amount - (float)$i->paid_amount) > 0.005)->count();
    $collectionRate = $totalSales > 0 ? round(($totalPaid / $totalSales) * 100) : 0;
@endphp

@push('head')
<style>
    /* ── PAGE LAYOUT & CONTAINERS ─────────────────────────────────── */
    .sales-page-wrap {
        padding: 24px 28px 120px;
        max-width: 1360px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .sales-page-wrap {
            padding: 16px 14px 110px;
        }
    }

    /* ── HEADER BANNER ────────────────────────────────────────────── */
    .sales-header-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 22px;
    }
    .sales-title-block h1 {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 4px 0;
        letter-spacing: -0.5px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .sales-title-block p {
        font-size: 13px;
        color: #64748b;
        margin: 0;
        font-weight: 500;
    }

    .sw-btn-primary {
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
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        border: none;
        cursor: pointer;
    }
    .sw-btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(234, 88, 12, 0.45);
        color: #ffffff;
    }
    .sw-btn-primary:active {
        transform: translateY(0);
    }

    /* ── METRICS KPI SUMMARY ROW ──────────────────────────────────── */
    .sales-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 1024px) {
        .sales-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 600px) {
        .sales-kpi-grid {
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 16px;
        }
    }

    .sales-kpi-card {
        background: #ffffff;
        border-radius: 18px;
        padding: 18px 20px;
        border: 1px solid rgba(226, 232, 240, 0.85);
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.04), 0 2px 4px -2px rgba(15, 23, 42, 0.02);
        position: relative;
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .sales-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px -4px rgba(15, 23, 42, 0.08);
    }
    @media (max-width: 600px) {
        .sales-kpi-card {
            padding: 14px;
            border-radius: 14px;
        }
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

    /* Card Themes */
    .kpi-total .kpi-icon-pill { background: #fff7ed; color: #ea580c; }
    .kpi-paid .kpi-icon-pill { background: #ecfdf5; color: #059669; }
    .kpi-due .kpi-icon-pill { background: #fef2f2; color: #dc2626; }
    .kpi-rate .kpi-icon-pill { background: #eff6ff; color: #2563eb; }

    /* Progress bar */
    .kpi-progress-bar {
        width: 100%;
        height: 5px;
        background: #f1f5f9;
        border-radius: 10px;
        overflow: hidden;
        margin-top: 8px;
    }
    .kpi-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #10b981, #059669);
        border-radius: 10px;
        transition: width 0.4s ease;
    }

    /* ── FILTER & SEARCH TOOLBAR ──────────────────────────────────── */
    .sales-toolbar {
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
        .sales-toolbar {
            padding: 14px;
            border-radius: 14px;
            gap: 12px;
        }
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
        border-color: #f97316;
        box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.12);
    }
    .search-clear-btn {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        font-size: 14px;
        display: none;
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
        transition: all 0.2s ease;
    }
    .filter-select:focus {
        border-color: #f97316;
        background: #fff;
    }

    .date-inputs-row {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .date-input {
        padding: 8px 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-size: 12.5px;
        color: #334155;
    }
    .btn-apply-filter {
        padding: 8px 16px;
        background: #0f172a;
        color: #fff;
        border: none;
        border-radius: 10px;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
    }

    /* Status Filter Chips */
    .status-tabs-row {
        display: flex;
        align-items: center;
        gap: 8px;
        overflow-x: auto;
        padding-bottom: 2px;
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
        user-select: none;
    }
    .status-tab:hover {
        background: #e2e8f0;
        color: #1e293b;
    }
    .status-tab.active {
        background: #0f172a;
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.2);
    }
    .status-tab .tab-badge {
        font-size: 11px;
        padding: 1px 7px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.2);
    }
    .status-tab:not(.active) .tab-badge {
        background: #cbd5e1;
        color: #334155;
    }

    /* ── DESKTOP TABLE VIEW ───────────────────────────────────────── */
    .sales-table-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid rgba(226, 232, 240, 0.85);
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    @media (max-width: 768px) {
        .sales-table-card {
            display: none !important;
        }
    }

    .sw-data-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 13px;
    }
    .sw-data-table thead tr {
        background: #f8fafc;
        border-bottom: 1.5px solid #e2e8f0;
    }
    .sw-data-table th {
        padding: 14px 18px;
        text-align: left;
        font-size: 11px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        border-bottom: 1.5px solid #e2e8f0;
    }
    .sw-data-table td {
        padding: 14px 18px;
        color: #334155;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        transition: background 0.15s ease;
    }
    .sw-data-table tbody tr {
        cursor: pointer;
    }
    .sw-data-table tbody tr:hover td {
        background: #fafafa;
    }
    .sw-data-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* Party cell with avatar */
    .party-cell {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .party-avatar {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: linear-gradient(135deg, #eff6ff, #dbeafe);
        color: #2563eb;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 13px;
        flex-shrink: 0;
    }
    .party-name-wrap {
        display: flex;
        flex-direction: column;
    }
    .party-title {
        font-weight: 700;
        color: #0f172a;
        font-size: 13.5px;
    }
    .party-subtext {
        font-size: 11.5px;
        color: #94a3b8;
    }

    /* Invoice number chip */
    .inv-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-family: monospace;
        font-weight: 700;
        font-size: 12.5px;
        color: #0f172a;
        background: #f8fafc;
        padding: 4px 8px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }

    /* Status Pills */
    .badge-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .badge-status.paid {
        background: #ecfdf5;
        color: #059669;
        border: 1px solid #a7f3d0;
    }
    .badge-status.partial {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .badge-status.unpaid {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }
    .badge-status i {
        font-size: 12px;
    }

    .badge-shared {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f0fdf4;
        color: #16a34a;
        border: 1px solid #bbf7d0;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 10px;
        font-weight: 800;
        margin-left: 6px;
    }

    /* Action Buttons */
    .action-btn-group {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .action-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #64748b;
        font-size: 15px;
        cursor: pointer;
        transition: all 0.15s ease;
        text-decoration: none;
    }
    .action-btn:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    .action-btn.edit:hover { color: #2563eb; background: #eff6ff; border-color: #bfdbfe; }
    .action-btn.print:hover { color: #059669; background: #ecfdf5; border-color: #a7f3d0; }
    .action-btn.whatsapp:hover { color: #16a34a; background: #f0fdf4; border-color: #bbf7d0; }
    .action-btn.delete:hover { color: #dc2626; background: #fef2f2; border-color: #fecaca; }

    /* ── MOBILE CARDS VIEW ────────────────────────────────────────── */
    .sales-mobile-list {
        display: none;
        flex-direction: column;
        gap: 12px;
    }
    @media (max-width: 768px) {
        .sales-mobile-list {
            display: flex !important;
        }
    }

    .sales-mob-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid rgba(226, 232, 240, 0.9);
        box-shadow: 0 4px 14px -2px rgba(15, 23, 42, 0.04);
        padding: 16px;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .sales-mob-card:active {
        transform: scale(0.99);
    }

    .mob-card-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }
    .mob-inv-num {
        font-family: monospace;
        font-weight: 800;
        font-size: 13.5px;
        color: #0f172a;
        background: #f8fafc;
        padding: 4px 10px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .mob-party-row {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 14px;
    }
    .mob-party-avatar {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: linear-gradient(135deg, #fff7ed, #ffedd5);
        color: #ea580c;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        font-weight: 800;
        flex-shrink: 0;
    }
    .mob-party-info h3 {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.25;
    }
    .mob-party-info span {
        font-size: 11.5px;
        color: #64748b;
        font-weight: 600;
    }

    /* Financial Strip */
    .mob-finance-strip {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        background: #f8fafc;
        border-radius: 12px;
        padding: 10px 12px;
        margin-bottom: 14px;
        border: 1px solid #f1f5f9;
        text-align: center;
    }
    .mob-fin-col {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .mob-fin-col:not(:last-child) {
        border-right: 1px solid #e2e8f0;
    }
    .mob-fin-label {
        font-size: 10.5px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
    }
    .mob-fin-val {
        font-size: 13.5px;
        font-weight: 800;
        color: #0f172a;
    }

    /* Mobile Action Strip */
    .mob-action-row {
        display: flex;
        align-items: center;
        gap: 8px;
        border-top: 1px solid #f1f5f9;
        padding-top: 12px;
    }
    .mob-act-btn {
        flex: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 10px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        transition: all 0.15s ease;
    }
    .mob-act-btn:active {
        background: #f1f5f9;
    }
    .mob-act-btn.primary {
        background: #f8fafc;
        color: #2563eb;
        border-color: #bfdbfe;
    }
    .mob-act-btn.wa {
        color: #16a34a;
        background: #f0fdf4;
        border-color: #bbf7d0;
    }
    .mob-act-btn.del {
        flex: 0 0 36px;
        color: #dc2626;
        border-color: #fecaca;
    }

    /* Mobile Sticky Floating Action Button (FAB) */
    .mobile-fab-btn {
        display: none;
    }
    @media (max-width: 768px) {
        .mobile-fab-btn {
            display: flex;
            position: fixed;
            bottom: 24px;
            right: 20px;
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            color: #ffffff !important;
            padding: 12px 20px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 800;
            align-items: center;
            gap: 8px;
            box-shadow: 0 6px 24px rgba(234, 88, 12, 0.45);
            text-decoration: none;
            z-index: 999;
            transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .mobile-fab-btn:active {
            transform: scale(0.92);
        }
    }

    /* Empty State */
    .sw-empty-state {
        text-align: center;
        padding: 60px 20px;
        background: #ffffff;
        border-radius: 18px;
        border: 1px dashed #cbd5e1;
    }
    .sw-empty-icon {
        width: 64px;
        height: 64px;
        border-radius: 20px;
        background: #fff7ed;
        color: #ea580c;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        margin-bottom: 16px;
    }
    .sw-empty-title {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 6px;
    }
    .sw-empty-desc {
        font-size: 13.5px;
        color: #64748b;
        margin-bottom: 20px;
        max-width: 400px;
        margin-left: auto;
        margin-right: auto;
    }
</style>
@endpush

@section('content')
<div class="sales-page-wrap">

    {{-- ── 1. Page Header & Quick Action ───────────────────────────── --}}
    <div class="sales-header-row">
        <div class="sales-title-block">
            <h1>
                <i class="ph-bold ph-receipt" style="color: #ea580c;"></i>
                Sale Invoices
            </h1>
            <p>Manage, track, and print all GST and Non-GST sales invoices</p>
        </div>
        <div>
            <a href="{{ route('sale-invoice-new') }}" class="sw-btn-primary">
                <i class="ph-bold ph-plus-circle" style="font-size: 18px;"></i>
                <span>Create New Invoice</span>
            </a>
        </div>
    </div>

    {{-- ── 2. High-Level Metrics Row ────────────────────────────────── --}}
    <div class="sales-kpi-grid">
        <div class="sales-kpi-card kpi-total">
            <div class="kpi-top">
                <span class="kpi-label">Total Sales</span>
                <div class="kpi-icon-pill">
                    <i class="ph-bold ph-currency-inr"></i>
                </div>
            </div>
            <div class="kpi-value">₹{{ number_format($totalSales, 2) }}</div>
            <div class="kpi-sub">
                <span>{{ $totalCount }} {{ $totalCount === 1 ? 'Invoice' : 'Invoices' }}</span>
                &bull;
                <span style="color:#ea580c;">Recorded</span>
            </div>
        </div>

        <div class="sales-kpi-card kpi-paid">
            <div class="kpi-top">
                <span class="kpi-label">Received</span>
                <div class="kpi-icon-pill">
                    <i class="ph-bold ph-check-circle"></i>
                </div>
            </div>
            <div class="kpi-value" style="color: #059669;">₹{{ number_format($totalPaid, 2) }}</div>
            <div class="kpi-sub">
                <span style="color:#059669; font-weight:700;">{{ $paidCount }} Paid</span>
                &bull;
                <span>{{ $collectionRate }}% collected</span>
            </div>
            <div class="kpi-progress-bar">
                <div class="kpi-progress-fill" style="width: {{ min(100, $collectionRate) }}%;"></div>
            </div>
        </div>

        <div class="sales-kpi-card kpi-due">
            <div class="kpi-top">
                <span class="kpi-label">Pending Due</span>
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

        <div class="sales-kpi-card kpi-rate">
            <div class="kpi-top">
                <span class="kpi-label">Average Ticket</span>
                <div class="kpi-icon-pill">
                    <i class="ph-bold ph-chart-line-up"></i>
                </div>
            </div>
            <div class="kpi-value" style="color: #2563eb;">
                ₹{{ $totalCount > 0 ? number_format($totalSales / $totalCount, 0) : '0' }}
            </div>
            <div class="kpi-sub">
                <span>Per Invoice Avg</span>
            </div>
        </div>
    </div>

    {{-- ── 3. Filters & Search Toolbar ─────────────────────────────── --}}
    <div class="sales-toolbar">
        <form method="GET" action="{{ route('sales-list') }}" id="filterForm">
            <div class="toolbar-row-top">
                {{-- Live Client-Side Search Box --}}
                <div class="search-input-wrap">
                    <i class="ph-bold ph-magnifying-glass search-icon"></i>
                    <input type="text" id="liveSearchInput" class="search-input" placeholder="Search by customer name, invoice #, phone..." autocomplete="off">
                    <button type="button" id="clearSearchBtn" class="search-clear-btn" title="Clear">
                        <i class="ph-bold ph-x"></i>
                    </button>
                </div>

                {{-- Firm selector if multi-company --}}
                @if($userCompanies->count() > 1)
                <select name="firm" class="filter-select" onchange="document.getElementById('filterForm').submit()">
                    <option value="all" {{ $firm === 'all' ? 'selected' : '' }}>🏢 All Firms ({{ $userCompanies->count() }})</option>
                    @foreach($userCompanies as $co)
                        <option value="{{ $co->id }}" {{ $firm == $co->id ? 'selected' : '' }}>{{ $co->company_name }}</option>
                    @endforeach
                </select>
                @endif

                {{-- Date Range Preset --}}
                <select name="range" id="rangeSelect" class="filter-select" onchange="document.getElementById('filterForm').submit()">
                    @foreach(['this_month' => '📅 This Month', 'last_month' => '📅 Last Month', 'this_quarter' => '📅 This Quarter', 'this_year' => '📅 This Fiscal Year', 'custom' => '📅 Custom Range'] as $val => $label)
                        <option value="{{ $val }}" {{ $range === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>

                {{-- Custom Date Inputs --}}
                @if($range === 'custom')
                <div class="date-inputs-row">
                    <input type="date" name="from" value="{{ $from }}" class="date-input" title="From Date">
                    <span style="color:#94a3b8; font-weight:700;">to</span>
                    <input type="date" name="to" value="{{ $to }}" class="date-input" title="To Date">
                    <button type="submit" class="btn-apply-filter">Apply</button>
                </div>
                @endif
            </div>
        </form>

        {{-- Instant Filter Status Tabs --}}
        <div class="status-tabs-row">
            <button type="button" class="status-tab active" data-filter="all">
                <span>All Invoices</span>
                <span class="tab-badge" id="badgeAllCount">{{ $totalCount }}</span>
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

    {{-- ── 4. Desktop View Table ───────────────────────────────────── --}}
    <div class="sales-table-card">
        <table class="sw-data-table" id="salesTable">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">#</th>
                    <th>Invoice No</th>
                    <th>Customer / Party</th>
                    <th style="text-align: center;">Date</th>
                    <th style="text-align: right;">Total Amount</th>
                    <th style="text-align: right;">Paid</th>
                    <th style="text-align: right;">Balance Due</th>
                    <th style="text-align: center;">Payment Status</th>
                    <th style="text-align: center; width: 140px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $i => $inv)
                    @php
                        $due = max(0, (float)$inv->total_amount - (float)$inv->paid_amount);
                        $isShared = isset($sharedInvoices[$inv->id]);
                        $statusClass = $due <= 0.005 ? 'paid' : ((float)$inv->paid_amount > 0.005 ? 'partial' : 'unpaid');
                        $statusLabel = $due <= 0.005 ? 'Paid' : ((float)$inv->paid_amount > 0.005 ? 'Partial' : 'Unpaid');
                        $statusIcon = $due <= 0.005 ? 'ph-bold ph-check' : ((float)$inv->paid_amount > 0.005 ? 'ph-bold ph-clock' : 'ph-bold ph-warning-circle');
                        
                        $partyName = $inv->party->party_name ?? 'Cash Customer';
                        $partyPhone = $inv->party->phone_number ?? '';
                        $initials = strtoupper(substr($partyName, 0, 2));
                    @endphp
                    <tr class="invoice-row" 
                        data-status="{{ $statusClass }}" 
                        data-search="{{ strtolower($partyName . ' ' . $inv->invoice_number . ' ' . $partyPhone) }}"
                        onclick="location.href='{{ route('sale-invoice-new') }}?id={{ $inv->id }}'">
                        
                        <td style="text-align: center; color: #94a3b8; font-weight: 600;">
                            {{ $i + 1 }}
                        </td>

                        <td>
                            <div class="inv-chip">
                                <i class="ph-bold ph-file-text" style="color: #ea580c;"></i>
                                {{ $inv->invoice_number }}
                            </div>
                            @if($isShared)
                                <span class="badge-shared" title="Invoice sent via WhatsApp">
                                    <i class="ph-bold ph-whatsapp-logo"></i> SHARED
                                </span>
                            @endif
                        </td>

                        <td>
                            <div class="party-cell">
                                <div class="party-avatar">
                                    {{ $initials }}
                                </div>
                                <div class="party-name-wrap">
                                    <span class="party-title">{{ $partyName }}</span>
                                    @if(!empty($partyPhone))
                                        <span class="party-subtext"><i class="ph ph-phone"></i> {{ $partyPhone }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <td style="text-align: center; color: #64748b; font-weight: 600;">
                            {{ \Carbon\Carbon::parse($inv->invoice_date)->format('d M Y') }}
                        </td>

                        <td style="text-align: right; font-weight: 800; font-size: 14px; color: #0f172a;">
                            ₹{{ number_format($inv->total_amount, 2) }}
                        </td>

                        <td style="text-align: right; color: #059669; font-weight: 700;">
                            ₹{{ number_format($inv->paid_amount, 2) }}
                        </td>

                        <td style="text-align: right; font-weight: 800; color: {{ $due > 0.005 ? '#dc2626' : '#94a3b8' }};">
                            {{ $due > 0.005 ? '₹' . number_format($due, 2) : '—' }}
                        </td>

                        <td style="text-align: center;">
                            <span class="badge-status {{ $statusClass }}">
                                <i class="{{ $statusIcon }}"></i>
                                {{ $statusLabel }}
                            </span>
                        </td>

                        <td style="text-align: center;" onclick="event.stopPropagation()">
                            <div class="action-btn-group">
                                <a href="{{ route('sale-invoice-new') }}?id={{ $inv->id }}" class="action-btn edit" title="Edit Invoice">
                                    <i class="ph-bold ph-pencil-simple"></i>
                                </a>
                                <a href="{{ route('invoice.print') }}?id={{ $inv->id }}" target="_blank" class="action-btn print" title="Print / PDF">
                                    <i class="ph-bold ph-printer"></i>
                                </a>
                                @if(!empty($partyPhone))
                                    <a href="https://wa.me/91{{ preg_replace('/[^0-9]/', '', $partyPhone) }}?text={{ urlencode('Dear ' . $partyName . ', thank you for your business. Your Invoice #' . $inv->invoice_number . ' of amount Rs.' . number_format($inv->total_amount, 2) . ' is ready.') }}" target="_blank" class="action-btn whatsapp" title="Share via WhatsApp">
                                        <i class="ph-bold ph-whatsapp-logo"></i>
                                    </a>
                                @endif
                                <button type="button" onclick="confirmDelete({{ $inv->id }}, 'sale')" class="action-btn delete" title="Delete Invoice">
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
                                    <i class="ph-bold ph-receipt"></i>
                                </div>
                                <div class="sw-empty-title">No Invoices Found</div>
                                <p class="sw-empty-desc">There are no sales bills recorded for the selected date range. Click the button below to create your first invoice.</p>
                                <a href="{{ route('sale-invoice-new') }}" class="sw-btn-primary">
                                    <i class="ph-bold ph-plus-circle"></i>
                                    <span>Create First Invoice</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ── 5. Mobile Native Card List View ─────────────────────────── --}}
    <div class="sales-mobile-list" id="salesMobileList">
        @forelse($invoices as $inv)
            @php
                $due = max(0, (float)$inv->total_amount - (float)$inv->paid_amount);
                $isShared = isset($sharedInvoices[$inv->id]);
                $statusClass = $due <= 0.005 ? 'paid' : ((float)$inv->paid_amount > 0.005 ? 'partial' : 'unpaid');
                $statusLabel = $due <= 0.005 ? 'Paid' : ((float)$inv->paid_amount > 0.005 ? 'Partial' : 'Unpaid');
                $statusIcon = $due <= 0.005 ? 'ph-bold ph-check' : ((float)$inv->paid_amount > 0.005 ? 'ph-bold ph-clock' : 'ph-bold ph-warning-circle');
                
                $partyName = $inv->party->party_name ?? 'Cash Customer';
                $partyPhone = $inv->party->phone_number ?? '';
                $initials = strtoupper(substr($partyName, 0, 2));
            @endphp
            <div class="sales-mob-card invoice-row"
                 data-status="{{ $statusClass }}"
                 data-search="{{ strtolower($partyName . ' ' . $inv->invoice_number . ' ' . $partyPhone) }}"
                 onclick="location.href='{{ route('sale-invoice-new') }}?id={{ $inv->id }}'">
                
                {{-- Top Row: Invoice # + Status --}}
                <div class="mob-card-head">
                    <div class="mob-inv-num">
                        <i class="ph-bold ph-file-text" style="color: #ea580c;"></i>
                        <span>{{ $inv->invoice_number }}</span>
                        @if($isShared)
                            <span class="badge-shared"><i class="ph-bold ph-whatsapp-logo"></i></span>
                        @endif
                    </div>
                    <span class="badge-status {{ $statusClass }}">
                        <i class="{{ $statusIcon }}"></i>
                        {{ $statusLabel }}
                    </span>
                </div>

                {{-- Middle Row: Party Info --}}
                <div class="mob-party-row">
                    <div class="mob-party-avatar">
                        {{ $initials }}
                    </div>
                    <div class="mob-party-info">
                        <h3>{{ $partyName }}</h3>
                        <span>
                            <i class="ph-bold ph-calendar-blank"></i>
                            {{ \Carbon\Carbon::parse($inv->invoice_date)->format('d M Y') }}
                            @if(!empty($partyPhone))
                                &bull; <i class="ph ph-phone"></i> {{ $partyPhone }}
                            @endif
                        </span>
                    </div>
                </div>

                {{-- Financial Metrics 3-Col Strip --}}
                <div class="mob-finance-strip">
                    <div class="mob-fin-col">
                        <span class="mob-fin-label">Total</span>
                        <span class="mob-fin-val">₹{{ number_format($inv->total_amount, 2) }}</span>
                    </div>
                    <div class="mob-fin-col">
                        <span class="mob-fin-label">Paid</span>
                        <span class="mob-fin-val" style="color: #059669;">₹{{ number_format($inv->paid_amount, 2) }}</span>
                    </div>
                    <div class="mob-fin-col">
                        <span class="mob-fin-label">Due</span>
                        <span class="mob-fin-val" style="color: {{ $due > 0.005 ? '#dc2626' : '#94a3b8' }};">
                            {{ $due > 0.005 ? '₹' . number_format($due, 2) : '₹0.00' }}
                        </span>
                    </div>
                </div>

                {{-- Mobile Action Buttons Strip --}}
                <div class="mob-action-row" onclick="event.stopPropagation()">
                    <a href="{{ route('sale-invoice-new') }}?id={{ $inv->id }}" class="mob-act-btn primary">
                        <i class="ph-bold ph-pencil-simple"></i> Edit
                    </a>
                    <a href="{{ route('invoice.print') }}?id={{ $inv->id }}" target="_blank" class="mob-act-btn">
                        <i class="ph-bold ph-printer"></i> Print
                    </a>
                    @if(!empty($partyPhone))
                        <a href="https://wa.me/91{{ preg_replace('/[^0-9]/', '', $partyPhone) }}?text={{ urlencode('Dear ' . $partyName . ', your invoice #' . $inv->invoice_number . ' of Rs.' . number_format($inv->total_amount, 2) . ' is generated.') }}" target="_blank" class="mob-act-btn wa">
                            <i class="ph-bold ph-whatsapp-logo"></i> Share
                        </a>
                    @endif
                    <button type="button" onclick="confirmDelete({{ $inv->id }}, 'sale')" class="mob-act-btn del" title="Delete">
                        <i class="ph-bold ph-trash"></i>
                    </button>
                </div>
            </div>
        @empty
            <div class="sw-empty-state">
                <div class="sw-empty-icon">
                    <i class="ph-bold ph-receipt"></i>
                </div>
                <div class="sw-empty-title">No Invoices Found</div>
                <p class="sw-empty-desc">There are no sales bills recorded for this time period.</p>
                <a href="{{ route('sale-invoice-new') }}" class="sw-btn-primary" style="margin: 0 auto; display: inline-flex;">
                    <i class="ph-bold ph-plus-circle"></i>
                    <span>Create Invoice</span>
                </a>
            </div>
        @endforelse
    </div>

    {{-- ── 6. Mobile Floating Action Button (FAB) ──────────────────── --}}
    <a href="{{ route('sale-invoice-new') }}" class="mobile-fab-btn" title="Create New Invoice">
        <i class="ph-bold ph-plus" style="font-size: 20px;"></i>
        <span>New Bill</span>
    </a>

</div>
@endsection

@push('scripts')
<script>
    // ── Instant Live Search & Status Tab Filtering ─────────────────
    document.addEventListener('DOMContentLoaded', function () {
        var searchInput = document.getElementById('liveSearchInput');
        var clearBtn = document.getElementById('clearSearchBtn');
        var statusTabs = document.querySelectorAll('.status-tab');
        var rows = document.querySelectorAll('.invoice-row');
        
        var currentSearch = '';
        var currentStatus = 'all';

        function filterInvoices() {
            var visibleCount = 0;
            rows.forEach(function (row) {
                var matchesSearch = !currentSearch || (row.getAttribute('data-search') || '').indexOf(currentSearch) !== -1;
                var matchesStatus = currentStatus === 'all' || row.getAttribute('data-status') === currentStatus;
                
                if (matchesSearch && matchesStatus) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            if (clearBtn) {
                clearBtn.style.display = currentSearch ? 'block' : 'none';
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                currentSearch = this.value.trim().toLowerCase();
                filterInvoices();
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                currentSearch = '';
                filterInvoices();
                searchInput.focus();
            });
        }

        statusTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                statusTabs.forEach(function (t) { t.classList.remove('active'); });
                this.classList.add('active');
                currentStatus = this.getAttribute('data-filter') || 'all';
                filterInvoices();
            });
        });
    });

    // ── Delete Confirmation ────────────────────────────────────────
    function confirmDelete(id, module) {
        if (!confirm('Are you sure you want to delete this invoice? This action cannot be undone.')) return;
        fetch('/delete-record', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
            body: JSON.stringify({ id: id, module: module })
        }).then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) {
                location.reload();
            } else {
                alert(d.error || 'Failed to delete record');
            }
        }).catch(function () {
            alert('A network error occurred while deleting.');
        });
    }
</script>
@endpush
