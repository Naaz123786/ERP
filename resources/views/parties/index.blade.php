@extends('layouts.app')

@section('title', 'Parties & Customers – Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-users-three" style="color: #16a34a;"></i>
        <span>Parties &amp; Customers</span>
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('party-new') }}" class="sw-btn-party">
        <i class="ph-bold ph-user-plus"></i>
        <span>New Party</span>
    </a>
@endsection

@php
    $hasSelected = !empty($selectedParty);
    $selectedNet = $hasSelected ? (float)($selectedParty->net ?? 0) : 0;
    $initials = $hasSelected ? strtoupper(substr($selectedParty->party_name, 0, 2)) : 'PT';
    $receivableCount = $parties->where('net', '>', 0)->count();
    $payableCount = $parties->where('net', '<', 0)->count();
    $totalCount = $parties->count();
@endphp

@push('head')
<style>
    /* ── BASE CONTAINER ───────────────────────────────────────────── */
    .party-master-container {
        display: flex;
        height: calc(100vh - 60px);
        background: #f8fafc;
        overflow: hidden;
    }

    .sw-btn-party {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 18px;
        background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
        color: #ffffff !important;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(22, 163, 74, 0.35);
        transition: all 0.2s ease;
        border: none;
        cursor: pointer;
    }
    .sw-btn-party:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(22, 163, 74, 0.45);
    }

    /* ── LEFT SIDEBAR (Party List) ────────────────────────────────── */
    .party-sidebar {
        width: 360px;
        min-width: 320px;
        background: #ffffff;
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        z-index: 10;
        flex-shrink: 0;
    }

    /* Summary Bar */
    .party-summary-strip {
        padding: 16px;
        background: #ffffff;
        border-bottom: 1px solid #f1f5f9;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }
    .summary-stat-box {
        padding: 10px 12px;
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .summary-stat-box.receive {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
    }
    .summary-stat-box.pay {
        background: #fef2f2;
        border: 1px solid #fecaca;
    }
    .stat-label {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .summary-stat-box.receive .stat-label { color: #166534; }
    .summary-stat-box.pay .stat-label { color: #991b1b; }
    .stat-amount {
        font-size: 15px;
        font-weight: 800;
        line-height: 1.2;
    }
    .summary-stat-box.receive .stat-amount { color: #15803d; }
    .summary-stat-box.pay .stat-amount { color: #b91c1c; }

    /* Search & Filter bar */
    .party-search-bar {
        padding: 12px 16px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .party-search-input-wrap {
        position: relative;
    }
    .party-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 16px;
        pointer-events: none;
    }
    .party-search-input {
        width: 100%;
        padding: 8px 12px 8px 36px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-size: 13px;
        color: #0f172a;
        box-sizing: border-box;
        outline: none;
        transition: all 0.15s ease;
    }
    .party-search-input:focus {
        border-color: #16a34a;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12);
    }

    /* Filter Chips */
    .party-tabs-row {
        display: flex;
        gap: 6px;
        overflow-x: auto;
        scrollbar-width: none;
    }
    .party-tabs-row::-webkit-scrollbar { display: none; }
    .party-tab {
        padding: 4px 10px;
        border-radius: 16px;
        font-size: 11.5px;
        font-weight: 700;
        color: #64748b;
        background: #f1f5f9;
        border: 1px solid transparent;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .party-tab.active {
        background: #0f172a;
        color: #ffffff;
    }

    /* Party List Items */
    .party-scroll-list {
        flex: 1;
        overflow-y: auto;
        padding: 6px 0;
    }
    .party-card-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 16px;
        border-bottom: 1px solid #f8fafc;
        text-decoration: none;
        transition: background 0.15s ease;
        cursor: pointer;
    }
    .party-card-item:hover {
        background: #f8fafc;
    }
    .party-card-item.selected {
        background: #f0fdf4 !important;
        border-left: 3px solid #16a34a;
    }
    .party-item-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }
    .party-mini-avatar {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: linear-gradient(135deg, #f0fdf4, #dcfce7);
        color: #15803d;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 13px;
        flex-shrink: 0;
    }
    .party-card-item.selected .party-mini-avatar {
        background: #16a34a;
        color: #ffffff;
    }
    .party-item-info {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .party-item-name {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .party-item-phone {
        font-size: 11.5px;
        color: #94a3b8;
    }
    .party-item-balance {
        font-size: 12.5px;
        font-weight: 800;
        text-align: right;
        flex-shrink: 0;
    }

    /* ── RIGHT DETAIL CANVAS ──────────────────────────────────────── */
    .party-detail-canvas {
        flex: 1;
        overflow-y: auto;
        padding: 24px 32px 100px;
        background: #f8fafc;
    }

    .party-detail-header-card {
        background: #ffffff;
        border-radius: 20px;
        border: 1px solid rgba(226, 232, 240, 0.9);
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
        padding: 24px 28px;
        margin-bottom: 20px;
    }
    .party-hero-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 20px;
    }
    .party-hero-info {
        display: flex;
        align-items: center;
        gap: 16px;
    }
    .party-big-avatar {
        width: 60px;
        height: 60px;
        border-radius: 16px;
        background: linear-gradient(135deg, #dcfce7, #bbf7d0);
        color: #15803d;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        font-weight: 900;
        box-shadow: 0 4px 12px rgba(22, 163, 74, 0.15);
    }
    .party-hero-text h2 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 4px 0;
        letter-spacing: -0.5px;
    }
    .party-hero-meta {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 12.5px;
        color: #64748b;
        font-weight: 600;
        flex-wrap: wrap;
    }

    /* Quick Action Buttons */
    .party-action-pills {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .party-act-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
        cursor: pointer;
    }
    .party-act-btn:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .party-act-btn.primary {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #2563eb;
    }
    .party-act-btn.wa {
        background: #f0fdf4;
        border-color: #bbf7d0;
        color: #16a34a;
    }

    /* Financial Cards Grid */
    .party-stats-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
    }
    @media (max-width: 900px) {
        .party-stats-grid {
            grid-template-columns: 1fr;
        }
    }
    .party-stat-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        padding: 18px 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.02);
    }
    .stat-head {
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 8px;
    }
    .stat-val-big {
        font-size: 26px;
        font-weight: 900;
        letter-spacing: -0.5px;
    }

    /* Details Info Grid */
    .party-info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }
    @media (max-width: 900px) {
        .party-info-grid {
            grid-template-columns: 1fr;
        }
    }
    .info-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        padding: 18px 20px;
    }
    .info-card h4 {
        margin: 0 0 12px 0;
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .info-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid #f8fafc;
        font-size: 13px;
    }
    .info-row:last-child { border-bottom: none; }
    .info-label { color: #64748b; font-weight: 600; }
    .info-value { color: #0f172a; font-weight: 700; text-align: right; }

    /* ── MOBILE ADAPTATION ────────────────────────────────────────── */
    .mobile-back-to-list-bar {
        display: none;
        align-items: center;
        gap: 8px;
        padding: 12px 16px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        text-decoration: none;
        color: #0f172a;
        font-weight: 800;
        font-size: 13.5px;
    }

    @media (max-width: 768px) {
        .party-master-container {
            flex-direction: column;
            height: auto;
            min-height: calc(100vh - 60px);
        }

        /* If on mobile and a party is selected, show detail view, hide list */
        @if(request()->has('party_id'))
            .party-sidebar {
                display: none !important;
            }
            .party-detail-canvas {
                display: block !important;
                padding: 14px 12px 100px;
            }
            .mobile-back-to-list-bar {
                display: flex !important;
            }
        @else
            .party-sidebar {
                width: 100% !important;
                display: flex !important;
                border-right: none;
                height: calc(100dvh - 56px - 68px) !important;
            }
            .party-scroll-list {
                padding-bottom: 90px !important;
                -webkit-overflow-scrolling: touch;
            }
            .party-detail-canvas {
                display: none !important;
            }
        @endif
    }
</style>
@endpush

@section('content')
<div class="party-master-container">

    {{-- ── 1. Left Sidebar: Party List ─────────────────────────────── --}}
    <div class="party-sidebar">
        
        {{-- Summary Strip: To Receive / To Pay --}}
        <div class="party-summary-strip">
            <div class="summary-stat-box receive">
                <span class="stat-label">To Receive</span>
                <span class="stat-amount">₹{{ number_format($totalReceivable, 2) }}</span>
            </div>
            <div class="summary-stat-box pay">
                <span class="stat-label">To Pay</span>
                <span class="stat-amount">₹{{ number_format($totalPayable, 2) }}</span>
            </div>
        </div>

        {{-- Search & Filter Controls --}}
        <div class="party-search-bar">
            <div class="party-search-input-wrap">
                <i class="ph-bold ph-magnifying-glass party-search-icon"></i>
                <input type="text" id="partySearchInput" class="party-search-input" placeholder="Search customer, phone, GSTIN..." autocomplete="off">
            </div>

            <div class="party-tabs-row">
                <button type="button" class="party-tab active" data-filter="all">All ({{ $totalCount }})</button>
                <button type="button" class="party-tab" data-filter="receivable">Receive ({{ $receivableCount }})</button>
                <button type="button" class="party-tab" data-filter="payable">Pay ({{ $payableCount }})</button>
            </div>
        </div>

        {{-- Party List Items --}}
        <div class="party-scroll-list" id="partyListContainer">
            @forelse($parties as $p)
                @php
                    $pNet = (float)($p->net ?? 0);
                    $pType = $pNet > 0.005 ? 'receivable' : ($pNet < -0.005 ? 'payable' : 'zero');
                    $pInitials = strtoupper(substr($p->party_name, 0, 2));
                    $isSelected = ($p->id == $selectedId);
                @endphp
                <a href="{{ route('parties') }}?party_id={{ $p->id }}" 
                   class="party-card-item {{ $isSelected ? 'selected' : '' }}"
                   data-type="{{ $pType }}"
                   data-search="{{ strtolower($p->party_name . ' ' . $p->phone_number . ' ' . $p->gstin) }}">
                    
                    <div class="party-item-left">
                        <div class="party-mini-avatar">
                            {{ $pInitials }}
                        </div>
                        <div class="party-item-info">
                            <span class="party-item-name">{{ $p->party_name }}</span>
                            <span class="party-item-phone">
                                {{ $p->phone_number ? $p->phone_number : 'No Phone' }}
                            </span>
                        </div>
                    </div>

                    <div class="party-item-balance" style="color: {{ $pNet > 0.005 ? '#16a34a' : ($pNet < -0.005 ? '#ef4444' : '#94a3b8') }};">
                        @if($pNet > 0.005)
                            +₹{{ number_format($pNet, 2) }}
                        @elseif($pNet < -0.005)
                            -₹{{ number_format(abs($pNet), 2) }}
                        @else
                            ₹0.00
                        @endif
                    </div>
                </a>
            @empty
                <div style="padding: 40px 20px; text-align: center; color: #94a3b8;">
                    <i class="ph-bold ph-users-three" style="font-size: 32px; color: #cbd5e1; margin-bottom: 8px;"></i>
                    <p style="font-size: 13px; font-weight: 600; margin: 0 0 12px 0;">No parties registered yet.</p>
                    <a href="{{ route('party-new') }}" class="sw-btn-party" style="margin: 0 auto; display: inline-flex;">
                        <i class="ph-bold ph-plus"></i> Add First Party
                    </a>
                </div>
            @endforelse
        </div>
    </div>

    {{-- ── 2. Right Canvas: Selected Party Details ─────────────────── --}}
    <div class="party-detail-canvas">

        {{-- Mobile Back to List Bar --}}
        <a href="{{ route('parties') }}" class="mobile-back-to-list-bar">
            <i class="ph-bold ph-arrow-left"></i>
            <span>Back to All Parties</span>
        </a>

        @if($selectedParty)
            <!-- Party Hero Header Card -->
            <div class="party-detail-header-card">
                <div class="party-hero-row">
                    <div class="party-hero-info">
                        <div class="party-big-avatar">
                            {{ $initials }}
                        </div>
                        <div class="party-hero-text">
                            <h2>{{ $selectedParty->party_name }}</h2>
                            <div class="party-hero-meta">
                                @if(!empty($selectedParty->phone_number))
                                    <span><i class="ph-bold ph-phone" style="color: #16a34a;"></i> {{ $selectedParty->phone_number }}</span>
                                @endif
                                @if(!empty($selectedParty->gstin))
                                    <span><i class="ph-bold ph-file-text" style="color: #ea580c;"></i> GSTIN: {{ $selectedParty->gstin }}</span>
                                @endif
                                @if(!empty($selectedParty->state))
                                    <span><i class="ph-bold ph-map-pin" style="color: #2563eb;"></i> {{ $selectedParty->state }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="party-action-pills">
                        <a href="{{ route('party-new') }}?id={{ $selectedParty->id }}" class="party-act-btn">
                            <i class="ph-bold ph-pencil-simple"></i> Edit Party
                        </a>
                        <a href="{{ route('party-ledger') }}?party_id={{ $selectedParty->id }}" class="party-act-btn primary">
                            <i class="ph-bold ph-book-open"></i> Full Ledger
                        </a>
                        <a href="{{ route('customer-credit-score') }}?party_id={{ $selectedParty->id }}" class="party-act-btn">
                            <i class="ph-bold ph-gauge"></i> Credit Score
                        </a>
                        @if(!empty($selectedParty->phone_number))
                            <a href="https://wa.me/91{{ preg_replace('/[^0-9]/', '', $selectedParty->phone_number) }}?text={{ urlencode('Dear ' . $selectedParty->party_name . ', your current ledger balance with ' . session('company_name', 'us') . ' is Rs. ' . number_format(abs($selectedNet), 2) . ($selectedNet > 0 ? ' (Receivable).' : ' (Payable).')) }}" target="_blank" class="party-act-btn wa">
                                <i class="ph-bold ph-whatsapp-logo"></i> WhatsApp Reminder
                            </a>
                        @endif
                        <a href="{{ route('sale-invoice-new') }}?party_name={{ urlencode($selectedParty->party_name) }}" class="party-act-btn" style="background: #fff7ed; border-color: #fed7aa; color: #ea580c;">
                            <i class="ph-bold ph-plus-circle"></i> New Bill
                        </a>
                    </div>
                </div>
            </div>

            <!-- Financial Balance Cards -->
            <div class="party-stats-grid">
                <div class="party-stat-card">
                    <div class="stat-head">Net Ledger Balance</div>
                    <div class="stat-val-big" style="color: {{ $selectedNet > 0.005 ? '#16a34a' : ($selectedNet < -0.005 ? '#dc2626' : '#64748b') }};">
                        @if($selectedNet > 0.005)
                            ₹{{ number_format($selectedNet, 2) }}
                            <span style="font-size: 13px; font-weight: 700; color: #16a34a; background: #ecfdf5; padding: 3px 8px; border-radius: 6px; margin-left: 8px;">TO RECEIVE</span>
                        @elseif($selectedNet < -0.005)
                            ₹{{ number_format(abs($selectedNet), 2) }}
                            <span style="font-size: 13px; font-weight: 700; color: #dc2626; background: #fef2f2; padding: 3px 8px; border-radius: 6px; margin-left: 8px;">TO PAY</span>
                        @else
                            ₹0.00
                            <span style="font-size: 13px; font-weight: 700; color: #64748b; background: #f1f5f9; padding: 3px 8px; border-radius: 6px; margin-left: 8px;">SETTLED</span>
                        @endif
                    </div>
                </div>

                <div class="party-stat-card">
                    <div class="stat-head">Opening Balance &amp; Credit Limit</div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 6px;">
                        <div>
                            <span style="font-size: 11px; color: #64748b; font-weight: 700;">OPENING BALANCE</span>
                            <div style="font-size: 17px; font-weight: 800; color: #0f172a;">
                                ₹{{ number_format((float)($selectedParty->opening_balance ?? 0), 2) }}
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <span style="font-size: 11px; color: #64748b; font-weight: 700;">CREDIT LIMIT</span>
                            <div style="font-size: 17px; font-weight: 800; color: #2563eb;">
                                {{ $selectedParty->credit_limit ? '₹' . number_format($selectedParty->credit_limit, 2) : 'No Limit' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Details & Address Cards Grid -->
            <div class="party-info-grid">
                <div class="info-card">
                    <h4>Billing &amp; Tax Information</h4>
                    <div class="info-row">
                        <span class="info-label">GST Type</span>
                        <span class="info-value">{{ $selectedParty->gst_type ?: 'Regular / Consumer' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">GSTIN</span>
                        <span class="info-value">{{ $selectedParty->gstin ?: 'Not Provided' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Email</span>
                        <span class="info-value">{{ $selectedParty->email ?: '—' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">State</span>
                        <span class="info-value">{{ $selectedParty->state ?: '—' }}</span>
                    </div>
                </div>

                <div class="info-card">
                    <h4>Address Information</h4>
                    <div class="info-row">
                        <span class="info-label">Billing Address</span>
                        <span class="info-value">{{ $selectedParty->billing_address ?: 'No address specified' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">City &amp; Pincode</span>
                        <span class="info-value">{{ $selectedParty->billing_city }} {{ $selectedParty->billing_pincode ? ('- ' . $selectedParty->billing_pincode) : '' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Shipping Address</span>
                        <span class="info-value">{{ $selectedParty->shipping_address ?: 'Same as billing' }}</span>
                    </div>
                </div>
            </div>

        @else
            <!-- Empty state when no party is selected on desktop -->
            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; min-height: 400px; text-align: center; color: #94a3b8;">
                <div style="width: 70px; height: 70px; border-radius: 20px; background: #f0fdf4; color: #16a34a; display: flex; align-items: center; justify-content: center; font-size: 36px; margin-bottom: 16px;">
                    <i class="ph-bold ph-users-three"></i>
                </div>
                <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0;">Select a Party</h3>
                <p style="font-size: 13.5px; color: #64748b; max-width: 340px; margin: 0 0 20px 0;">Choose a customer or vendor from the left list to view their ledger, balance, and contact profile.</p>
                <a href="{{ route('party-new') }}" class="sw-btn-party">
                    <i class="ph-bold ph-user-plus"></i> Add New Party
                </a>
            </div>
        @endif

    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('partySearchInput');
    var tabs = document.querySelectorAll('.party-tab');
    var partyItems = document.querySelectorAll('.party-card-item');

    var currentSearch = '';
    var currentFilter = 'all';

    function filterPartyList() {
        partyItems.forEach(function (item) {
            var searchData = (item.getAttribute('data-search') || '').toLowerCase();
            var itemType = item.getAttribute('data-type') || 'zero';

            var matchesSearch = !currentSearch || searchData.indexOf(currentSearch) !== -1;
            var matchesTab = currentFilter === 'all' || itemType === currentFilter;

            if (matchesSearch && matchesTab) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            currentSearch = this.value.trim().toLowerCase();
            filterPartyList();
        });
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (t) { t.classList.remove('active'); });
            this.classList.add('active');
            currentFilter = this.getAttribute('data-filter') || 'all';
            filterPartyList();
        });
    });
});
</script>
@endpush
