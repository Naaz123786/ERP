@extends('layouts.app')

@section('title', 'Salesman Master & Field Agents — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-map-pin-line" style="color: #2563eb;"></i>
        <span>Salesman Master</span>
    </div>
@endsection

@section('topbar-actions')
    <div style="display: flex; align-items: center; gap: 8px;">
        <a href="{{ route('salesmen-tracking') }}" class="btn-topbar-sec">
            <i class="ph-bold ph-map-trifold"></i> Live Map
        </a>
        <button type="button" onclick="openAddModal()" class="btn-topbar-add">
            <i class="ph-bold ph-plus-circle"></i> Add Salesman
        </button>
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

    .sm-container {
        padding: 24px 28px 120px;
        max-width: 1250px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .sm-container {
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

    /* Top Strip */
    .sm-top-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 22px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .sm-top-strip h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.4px;
    }
    .sm-top-strip p {
        font-size: 13px;
        color: #64748b;
        margin: 4px 0 0;
    }

    .btn-topbar-sec {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #bfdbfe;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .btn-topbar-sec:hover {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .btn-topbar-add {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        background: #2563eb;
        color: #ffffff;
        border-radius: 9px;
        border: none;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        transition: all 0.15s ease;
    }
    .btn-topbar-add:hover {
        background: #1d4ed8;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.3);
    }

    /* KPI Grid */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 22px;
    }
    @media (max-width: 992px) {
        .kpi-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
    }
    @media (max-width: 500px) {
        .kpi-grid {
            grid-template-columns: 1fr;
            gap: 10px;
        }
    }

    .kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        transition: transform 0.15s, box-shadow 0.15s;
    }
    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.06);
    }
    .kpi-icon-wrap {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .kpi-content {
        min-width: 0;
    }
    .kpi-label {
        font-size: 11px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .kpi-value {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin-top: 2px;
        letter-spacing: -0.5px;
        line-height: 1.1;
    }

    /* Filter Card */
    .sm-filter-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px 18px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.02);
    }
    .sm-filter-form {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }
    .sm-search-input-wrap {
        position: relative;
        flex: 1;
        min-width: 260px;
        max-width: 400px;
    }
    .sm-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 16px;
    }
    .sm-search-input {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 14px 10px 38px;
        border: 1.5px solid #cbd5e1;
        border-radius: 9px;
        font-size: 13.5px;
        outline: none;
        background: #ffffff;
        color: #0f172a;
        transition: all 0.15s ease;
    }
    .sm-search-input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .sm-status-select {
        padding: 9px 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        background: #fff;
        color: #334155;
        outline: none;
        cursor: pointer;
    }
    .sm-status-select:focus {
        border-color: #2563eb;
    }

    /* Table Container */
    .rep-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    }
    .rep-card-header {
        padding: 16px 20px;
        background: #ffffff;
        border-bottom: 1px solid #edf2f7;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .rep-card-title {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .rep-tbl {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }
    .rep-tbl th {
        background: #f8fafc;
        padding: 12px 18px;
        font-weight: 800;
        color: #64748b;
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    .rep-tbl td {
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
        vertical-align: middle;
    }
    .rep-tbl tr:hover td {
        background: #f8fbff;
    }

    /* Agent Identity */
    .agent-id-cell {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .agent-avatar {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: #fff;
        font-size: 14px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .agent-name {
        font-size: 14.5px;
        font-weight: 800;
        color: #0f172a;
    }
    .agent-phone-sub {
        font-size: 12px;
        color: #64748b;
        margin-top: 1px;
    }

    .pin-badge {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-weight: 700;
        font-size: 13px;
        color: #2563eb;
        background: #eff6ff;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid #bfdbfe;
        display: inline-block;
    }

    .badge-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11.5px;
        font-weight: 700;
    }
    .badge-active {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #86efac;
    }
    .badge-inactive {
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #cbd5e1;
    }

    /* Action Buttons in Table */
    .tbl-action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .tbl-btn-map {
        background: #eff6ff;
        color: #2563eb;
        border-color: #bfdbfe;
    }
    .tbl-btn-map:hover {
        background: #dbeafe;
    }
    .tbl-btn-device {
        background: #f0fdf4;
        color: #16a34a;
        border-color: #bbf7d0;
    }
    .tbl-btn-device:hover {
        background: #dcfce7;
    }
    .tbl-btn-edit {
        background: #ffffff;
        color: #475569;
        border-color: #cbd5e1;
    }
    .tbl-btn-edit:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .tbl-btn-del {
        background: #fff1f2;
        color: #e11d48;
        border-color: #fecdd3;
    }
    .tbl-btn-del:hover {
        background: #ffe4e6;
    }

    /* Mobile Cards Feed (Hidden on Desktop) */
    .sm-mobile-feed {
        display: none;
    }
    .sm-desktop-wrap {
        display: block;
    }

    @media (max-width: 768px) {
        .sm-desktop-wrap {
            display: none;
        }
        .sm-mobile-feed {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .sm-card-mobile {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }
        .sm-card-mobile-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }
        .sm-card-mobile-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 14px 0;
            padding: 12px;
            background: #f8fafc;
            border-radius: 10px;
            border: 1px solid #edf2f7;
        }
        .sm-card-mobile-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            padding-top: 8px;
            border-top: 1px solid #f1f5f9;
        }
        .sm-card-mobile-actions .tbl-action-btn {
            height: 40px;
            font-size: 13px;
        }
    }

    /* Floating Action Button (FAB) on Mobile */
    .sm-mobile-fab {
        display: none;
        position: fixed;
        bottom: 74px;
        right: 18px;
        z-index: 100;
        background: #2563eb;
        color: #fff;
        width: 54px;
        height: 54px;
        border-radius: 50%;
        box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
        align-items: center;
        justify-content: center;
        font-size: 24px;
        border: none;
        cursor: pointer;
    }
    @media (max-width: 768px) {
        .sm-mobile-fab {
            display: flex;
        }
    }

    /* Modals */
    .modal-overlay {
        display: none;
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(4px);
        z-index: 1100;
        align-items: center;
        justify-content: center;
        padding: 16px;
        box-sizing: border-box;
    }
    .modal-card {
        background: #ffffff;
        width: 100%;
        max-width: 480px;
        border-radius: 16px;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    }
    .modal-hd {
        padding: 18px 22px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .modal-hd h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .modal-close-btn {
        background: transparent;
        border: none;
        font-size: 20px;
        color: #64748b;
        cursor: pointer;
        padding: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .modal-close-btn:hover {
        color: #0f172a;
    }
    .modal-body {
        padding: 22px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .modal-ft {
        padding: 16px 22px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    .modal-input {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 9px;
        font-size: 13.5px;
        outline: none;
        color: #0f172a;
        background: #fff;
    }
    .modal-input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="sm-container">

        @if(session('success'))
            <div style="background: #f0fdf4; border: 1px solid #86efac; color: #15803d; padding: 12px 18px; border-radius: 10px; font-size: 13.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="ph-fill ph-check-circle" style="font-size: 20px;"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- Top Navigation & Header --}}
        <div class="sm-top-strip">
            <div>
                <a href="{{ route('module.hub', 'salesman') }}" class="desktop-back-nav">
                    <i class="ph-bold ph-arrow-left"></i> Salesman Tracking Hub
                </a>
                <h1>Salesman Master &amp; Field Agents</h1>
                <p>Manage your on-field representatives, device authentication PINs, and live GPS route logs.</p>
            </div>

            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <a href="{{ route('salesmen-tracking') }}" class="btn-topbar-sec">
                    <i class="ph-bold ph-map-trifold"></i> Live GPS Tracking Map
                </a>
                <button type="button" onclick="openAddModal()" class="btn-topbar-add">
                    <i class="ph-bold ph-plus-circle"></i> + Add Salesman
                </button>
            </div>
        </div>

        {{-- Summary KPIs --}}
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon-wrap" style="background: #eff6ff; color: #2563eb;">
                    <i class="ph-duotone ph-users-three"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-label">Total Salesmen</div>
                    <div class="kpi-value">{{ $totalCount }}</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon-wrap" style="background: #f0fdf4; color: #16a34a;">
                    <i class="ph-duotone ph-user-check"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-label">Active Agents</div>
                    <div class="kpi-value" style="color: #16a34a;">{{ $activeCount }}</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon-wrap" style="background: #faf5ff; color: #9333ea;">
                    <i class="ph-duotone ph-navigation-arrow"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-label">Live Tracked Today</div>
                    <div class="kpi-value" style="color: #9333ea;">{{ $liveTodayCount }}</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon-wrap" style="background: #f8fafc; color: #64748b;">
                    <i class="ph-duotone ph-user-minus"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-label">Inactive Agents</div>
                    <div class="kpi-value" style="color: #64748b;">{{ $inactiveCount }}</div>
                </div>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="sm-filter-card">
            <form method="GET" action="{{ route('salesmen-master') }}" class="sm-filter-form">
                <div style="display: flex; align-items: center; gap: 10px; flex: 1; flex-wrap: wrap;">
                    <div class="sm-search-input-wrap">
                        <i class="ph ph-magnifying-glass sm-search-icon"></i>
                        <input type="text" name="search" value="{{ $search }}" class="sm-search-input" placeholder="Search by name, phone or PIN...">
                    </div>
                    
                    <select name="status" onchange="this.form.submit()" class="sm-status-select">
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Status</option>
                        <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active Only</option>
                        <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
                    </select>

                    <button type="submit" style="padding: 9px 16px; background: #f1f5f9; color: #334155; border: 1.5px solid #cbd5e1; border-radius: 9px; font-weight: 700; font-size: 13px; cursor: pointer;">
                        Search
                    </button>
                    @if($search !== '' || $status !== 'all')
                        <a href="{{ route('salesmen-master') }}" style="font-size: 13px; color: #ef4444; text-decoration: none; font-weight: 700;">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Desktop Table View --}}
        <div class="sm-desktop-wrap rep-card">
            <div class="rep-card-header">
                <div class="rep-card-title">
                    <i class="ph-bold ph-identification-card" style="color: #2563eb;"></i>
                    <span>Registered Field Agents ({{ $salesmen->count() }})</span>
                </div>
                <span style="font-size: 12px; color: #64748b; font-weight: 600;">Real-time GPS status</span>
            </div>

            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Salesman Name</th>
                            <th>Mobile Number</th>
                            <th>Device PIN Code</th>
                            <th>Status</th>
                            <th>Latest Location Ping</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($salesmen as $index => $sm)
                        @php
                            $initials = strtoupper(substr($sm->name, 0, 2));
                        @endphp
                        <tr>
                            <td style="color: #94a3b8; font-weight: 700;">{{ $index + 1 }}</td>
                            <td>
                                <div class="agent-id-cell">
                                    <div class="agent-avatar">{{ $initials }}</div>
                                    <div>
                                        <div class="agent-name">{{ $sm->name }}</div>
                                        <div class="agent-phone-sub">Field Rep #{{ $sm->id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td style="font-weight: 600; color: #334155;">
                                @if($sm->phone)
                                    <a href="tel:{{ $sm->phone }}" style="color: #0f172a; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                        <i class="ph-bold ph-phone" style="color: #2563eb; font-size: 13px;"></i> {{ $sm->phone }}
                                    </a>
                                @else
                                    <span style="color: #94a3b8;">—</span>
                                @endif
                            </td>
                            <td>
                                @if($sm->pin_code)
                                    <span class="pin-badge">{{ $sm->pin_code }}</span>
                                @else
                                    <span style="color: #94a3b8;">—</span>
                                @endif
                            </td>
                            <td>
                                @if($sm->status === 'active')
                                    <span class="badge-status badge-active">
                                        <i class="ph-fill ph-circle" style="font-size: 7px;"></i> Active
                                    </span>
                                @else
                                    <span class="badge-status badge-inactive">
                                        <i class="ph-fill ph-circle" style="font-size: 7px;"></i> Inactive
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($sm->latestLocation)
                                    <div style="font-size: 12.5px; color: #0f172a; font-weight: 700; display: flex; align-items: center; gap: 5px;">
                                        <i class="ph-fill ph-broadcast" style="color: #16a34a; font-size: 13px;"></i>
                                        <span>{{ $sm->latestLocation->status ?: 'Active' }}</span>
                                        <span style="font-size: 11.5px; color: #64748b; font-weight: 500;">({{ \Carbon\Carbon::parse($sm->latestLocation->tracked_at)->diffForHumans() }})</span>
                                    </div>
                                    <div style="font-size: 11px; color: #64748b; font-family: monospace; margin-top: 2px;">
                                        {{ number_format($sm->latestLocation->lat, 4) }}, {{ number_format($sm->latestLocation->lng, 4) }}
                                    </div>
                                @else
                                    <span style="color: #94a3b8; font-size: 12px;">No GPS ping recorded</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <a href="{{ route('salesmen-tracking', ['salesman_id' => $sm->id]) }}" class="tbl-action-btn tbl-btn-map" title="View GPS Path on Map">
                                        <i class="ph-bold ph-map-trifold"></i> Map
                                    </a>
                                    <a href="{{ route('salesman-device', ['id' => $sm->id]) }}" target="_blank" class="tbl-action-btn tbl-btn-device" title="Open Agent Tracker Screen">
                                        <i class="ph-bold ph-device-mobile"></i> Device
                                    </a>
                                    <button type="button" onclick="openEditModal({{ json_encode($sm) }})" class="tbl-action-btn tbl-btn-edit" title="Edit Salesman">
                                        <i class="ph-bold ph-pencil-simple"></i>
                                    </button>
                                    <form method="POST" action="{{ route('salesmen.delete', $sm->id) }}" onsubmit="return confirm('Delete salesman \'{{ $sm->name }}\' and all tracking logs?');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tbl-action-btn tbl-btn-del" title="Delete Salesman">
                                            <i class="ph-bold ph-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 56px 20px; color: #94a3b8;">
                                <i class="ph-duotone ph-users" style="font-size: 42px; display: block; margin-bottom: 10px; color: #cbd5e1;"></i>
                                <div style="font-size: 15px; font-weight: 700; color: #475569;">No salesmen registered yet</div>
                                <div style="font-size: 12.5px; color: #94a3b8; margin-top: 4px;">Click "+ Add Salesman" to create your first agent and issue a login PIN.</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Mobile Cards Feed --}}
        <div class="sm-mobile-feed">
            @forelse($salesmen as $sm)
            @php
                $initials = strtoupper(substr($sm->name, 0, 2));
            @endphp
            <div class="sm-card-mobile">
                <div class="sm-card-mobile-top">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="agent-avatar">{{ $initials }}</div>
                        <div>
                            <div class="agent-name">{{ $sm->name }}</div>
                            <div class="agent-phone-sub">Field Rep #{{ $sm->id }}</div>
                        </div>
                    </div>
                    @if($sm->status === 'active')
                        <span class="badge-status badge-active">
                            <i class="ph-fill ph-circle" style="font-size: 7px;"></i> Active
                        </span>
                    @else
                        <span class="badge-status badge-inactive">
                            <i class="ph-fill ph-circle" style="font-size: 7px;"></i> Inactive
                        </span>
                    @endif
                </div>

                <div class="sm-card-mobile-info">
                    <div>
                        <div style="font-size: 10.5px; font-weight: 800; color: #64748b; text-transform: uppercase;">Mobile Phone</div>
                        <div style="font-size: 13px; font-weight: 700; color: #0f172a; margin-top: 2px;">
                            @if($sm->phone)
                                <a href="tel:{{ $sm->phone }}" style="color: #2563eb; text-decoration: none;">{{ $sm->phone }}</a>
                            @else
                                <span style="color: #94a3b8;">—</span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 10.5px; font-weight: 800; color: #64748b; text-transform: uppercase;">Device PIN</div>
                        <div style="margin-top: 2px;">
                            @if($sm->pin_code)
                                <span class="pin-badge">{{ $sm->pin_code }}</span>
                            @else
                                <span style="color: #94a3b8; font-size: 13px;">—</span>
                            @endif
                        </div>
                    </div>
                    <div style="grid-column: span 2;">
                        <div style="font-size: 10.5px; font-weight: 800; color: #64748b; text-transform: uppercase;">GPS Location Ping</div>
                        <div style="font-size: 12px; font-weight: 600; color: #0f172a; margin-top: 2px;">
                            @if($sm->latestLocation)
                                <span style="color: #16a34a; font-weight: 700;">{{ $sm->latestLocation->status ?: 'Active' }}</span>
                                ({{ \Carbon\Carbon::parse($sm->latestLocation->tracked_at)->diffForHumans() }})
                            @else
                                <span style="color: #94a3b8;">No GPS ping recorded</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="sm-card-mobile-actions">
                    <a href="{{ route('salesmen-tracking', ['salesman_id' => $sm->id]) }}" class="tbl-action-btn tbl-btn-map">
                        <i class="ph-bold ph-map-trifold"></i> Live Map
                    </a>
                    <a href="{{ route('salesman-device', ['id' => $sm->id]) }}" target="_blank" class="tbl-action-btn tbl-btn-device">
                        <i class="ph-bold ph-device-mobile"></i> Device
                    </a>
                    <button type="button" onclick="openEditModal({{ json_encode($sm) }})" class="tbl-action-btn tbl-btn-edit">
                        <i class="ph-bold ph-pencil-simple"></i> Edit
                    </button>
                    <form method="POST" action="{{ route('salesmen.delete', $sm->id) }}" onsubmit="return confirm('Delete salesman \'{{ $sm->name }}\'?');" style="display: contents;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="tbl-action-btn tbl-btn-del">
                            <i class="ph-bold ph-trash"></i> Delete
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 40px 20px; text-align: center; color: #94a3b8;">
                <i class="ph-duotone ph-users" style="font-size: 38px; display: block; margin-bottom: 8px; color: #cbd5e1;"></i>
                <div style="font-size: 15px; font-weight: 700; color: #475569;">No salesmen found</div>
                <div style="font-size: 12.5px; color: #94a3b8; margin-top: 4px;">Tap the + button to add a field salesman.</div>
            </div>
            @endforelse
        </div>

    </div>
</div>

{{-- Mobile Floating Action Button --}}
<button type="button" class="sm-mobile-fab" onclick="openAddModal()" title="Add Salesman">
    <i class="ph-bold ph-plus"></i>
</button>

{{-- Add Salesman Modal --}}
<div id="addModal" class="modal-overlay">
    <div class="modal-card">
        <form method="POST" action="{{ route('salesmen.store') }}">
            @csrf
            <div class="modal-hd">
                <h3><i class="ph-bold ph-user-plus" style="color: #2563eb;"></i> Add New Salesman</h3>
                <button type="button" onclick="closeAddModal()" class="modal-close-btn">&times;</button>
            </div>
            <div class="modal-body">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 800; color: #475569; margin-bottom: 6px; text-transform: uppercase;">Full Name *</label>
                    <input type="text" name="name" required placeholder="e.g. Rahul Sharma" class="modal-input">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 800; color: #475569; margin-bottom: 6px; text-transform: uppercase;">Mobile Phone Number</label>
                    <input type="text" name="phone" placeholder="e.g. 9876543210" class="modal-input">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 800; color: #475569; margin-bottom: 6px; text-transform: uppercase;">Device PIN Code (for field tracker login)</label>
                    <input type="text" name="pin_code" placeholder="e.g. 1234" maxlength="10" class="modal-input">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 800; color: #475569; margin-bottom: 6px; text-transform: uppercase;">Status</label>
                    <select name="status" class="modal-input" style="cursor: pointer;">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-ft">
                <button type="button" onclick="closeAddModal()" style="padding: 10px 18px; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 9px; font-size: 13.5px; font-weight: 700; color: #475569; cursor: pointer;">Cancel</button>
                <button type="submit" style="padding: 10px 22px; background: #2563eb; color: #fff; border: none; border-radius: 9px; font-size: 13.5px; font-weight: 700; cursor: pointer; box-shadow: 0 4px 12px rgba(37,99,235,0.25);">Save Salesman</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Salesman Modal --}}
<div id="editModal" class="modal-overlay">
    <div class="modal-card">
        <form id="editForm" method="POST" action="">
            @csrf
            <div class="modal-hd">
                <h3><i class="ph-bold ph-pencil-simple" style="color: #2563eb;"></i> Edit Salesman</h3>
                <button type="button" onclick="closeEditModal()" class="modal-close-btn">&times;</button>
            </div>
            <div class="modal-body">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 800; color: #475569; margin-bottom: 6px; text-transform: uppercase;">Full Name *</label>
                    <input type="text" id="edit_name" name="name" required class="modal-input">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 800; color: #475569; margin-bottom: 6px; text-transform: uppercase;">Mobile Phone Number</label>
                    <input type="text" id="edit_phone" name="phone" class="modal-input">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 800; color: #475569; margin-bottom: 6px; text-transform: uppercase;">Device PIN Code</label>
                    <input type="text" id="edit_pin_code" name="pin_code" maxlength="10" class="modal-input">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 800; color: #475569; margin-bottom: 6px; text-transform: uppercase;">Status</label>
                    <select id="edit_status" name="status" class="modal-input" style="cursor: pointer;">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-ft">
                <button type="button" onclick="closeEditModal()" style="padding: 10px 18px; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 9px; font-size: 13.5px; font-weight: 700; color: #475569; cursor: pointer;">Cancel</button>
                <button type="submit" style="padding: 10px 22px; background: #2563eb; color: #fff; border: none; border-radius: 9px; font-size: 13.5px; font-weight: 700; cursor: pointer; box-shadow: 0 4px 12px rgba(37,99,235,0.25);">Update Salesman</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddModal() {
        document.getElementById('addModal').style.display = 'flex';
    }
    function closeAddModal() {
        document.getElementById('addModal').style.display = 'none';
    }

    function openEditModal(salesman) {
        document.getElementById('edit_name').value = salesman.name || '';
        document.getElementById('edit_phone').value = salesman.phone || '';
        document.getElementById('edit_pin_code').value = salesman.pin_code || '';
        document.getElementById('edit_status').value = salesman.status || 'active';
        document.getElementById('editForm').action = '{{ url("salesmen") }}/' + salesman.id + '/update';
        document.getElementById('editModal').style.display = 'flex';
    }
    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
    }

    window.onclick = function(event) {
        if (event.target === document.getElementById('addModal')) closeAddModal();
        if (event.target === document.getElementById('editModal')) closeEditModal();
    };
</script>
@endsection
