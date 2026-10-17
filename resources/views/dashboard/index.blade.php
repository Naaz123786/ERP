@extends('layouts.app')

@section('title', 'Executive Dashboard — ' . ($companyName ?? 'Successworks'))

@php
    $istNow  = new \DateTime('now', new \DateTimeZone('Asia/Kolkata'));
    $istHour = (int) $istNow->format('H');
    if      ($istHour < 12) $greeting = 'Good Morning';
    elseif  ($istHour < 16) $greeting = 'Good Afternoon';
    else                    $greeting = 'Good Evening';

    $isCoPortal = (session('portal_type', 'company') === 'company');
@endphp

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
        padding: 24px 28px 100px;
        max-width: 1200px;
        margin: 0 auto;
        box-sizing: border-box;
    }



    /* 🚀 CLAY HERO EXECUTIVE COMMAND BANNER */
    .db-hero-banner {
        background: linear-gradient(135deg, #f97316 0%, #ea580c 55%, #c2410c 100%);
        border-radius: 28px;
        padding: 28px 32px;
        color: #fff;
        margin-bottom: 24px;
        box-shadow:
            8px 10px 32px rgba(249,115,22,0.30),
            0 4px 12px rgba(0,0,0,0.08),
            inset 0 2px 0 rgba(255,255,255,0.18);
        position: relative;
        overflow: hidden;
    }
    .db-hero-banner::before {
        content: '';
        position: absolute;
        top: -60px; right: -60px;
        width: 260px; height: 260px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255,255,255,0.22) 0%, rgba(255,255,255,0) 70%);
        pointer-events: none;
    }
    .db-hero-banner::after {
        content: '';
        position: absolute;
        bottom: -80px; left: 20%;
        width: 300px; height: 200px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0) 70%);
        pointer-events: none;
    }

    .hero-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 24px;
        position: relative;
        z-index: 2;
    }

    .brand-group {
        display: flex;
        align-items: center;
        gap: 16px;
    }
    .brand-logo {
        width: 56px;
        height: 56px;
        border-radius: 16px;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        font-weight: 900;
        color: #ea580c;
        box-shadow: 0 4px 14px rgba(0,0,0,0.15);
        overflow: hidden;
    }
    .brand-logo img { width: 100%; height: 100%; object-fit: contain; padding: 4px; }

    .brand-info h2 {
        font-size: 22px;
        font-weight: 900;
        margin: 0;
        color: #fff;
        letter-spacing: -0.5px;
    }
    .brand-info p {
        font-size: 12px;
        color: #94a3b8;
        margin: 2px 0 0 0;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .hero-quick-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .hero-btn {
        padding: 10px 20px;
        border-radius: 16px;
        font-size: 13.5px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
        box-shadow: 0 4px 14px rgba(0,0,0,0.15), inset 0 1px 0 rgba(255,255,255,0.2);
    }
    .hero-btn:hover { transform: translateY(-3px); box-shadow: 0 8px 22px rgba(0,0,0,0.22), inset 0 1px 0 rgba(255,255,255,0.2); }
    .hero-btn-red { background: #ef4444; color: #fff; }
    .hero-btn-blue { background: #2563eb; color: #fff; }
    .hero-btn-dark { background: rgba(255,255,255,0.15); color: #fff; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2); }

    .hero-stats-row {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        position: relative;
        z-index: 2;
    }
    .hero-stat-box {
        background: rgba(255, 255, 255, 0.08);
        backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 14px;
        padding: 16px 20px;
    }
    .hero-stat-lbl {
        font-size: 11px;
        font-weight: 700;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }
    .hero-stat-val {
        font-size: 22px;
        font-weight: 900;
        color: #fff;
    }

    /* 🚀 CLAY DISTINCT METRIC CARDS */
    .metric-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 18px;
        margin-bottom: 24px;
    }
    .rep-card {
        background: #fff;
        border: 1.5px solid rgba(249,115,22,0.12);
        border-radius: 22px;
        box-shadow:
            6px 6px 18px rgba(217,119,6,0.12),
            0 2px 6px rgba(0,0,0,0.03),
            inset 0 2px 0 rgba(255,255,255,0.9);
        padding: 22px;
        position: relative;
        overflow: hidden;
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }
    .rep-card:hover {
        transform: translateY(-5px);
        box-shadow:
            8px 10px 28px rgba(217,119,6,0.18),
            0 4px 12px rgba(0,0,0,0.05),
            inset 0 2px 0 rgba(255,255,255,0.9);
    }
    .rep-card-accent {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
        border-radius: 22px 22px 0 0;
    }

    .card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
    }
    .card-title {
        font-size: 11.5px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .card-icon-box {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .card-val {
        font-size: 26px;
        font-weight: 900;
        color: #0f172a;
        margin-bottom: 6px;
        letter-spacing: -0.5px;
    }
    .card-sub {
        font-size: 12px;
        color: #64748b;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .grid-2 {
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 20px;
        margin-bottom: 24px;
    }
    @media (max-width: 900px) {
        .grid-2 { grid-template-columns: 1fr; }
        .hero-stats-row { grid-template-columns: 1fr; }
    }

    .list-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .list-row:last-child { border-bottom: none; }

    /* 🚀 MOBILE ONLY ACTION & PARENT MODULES GRIDS */
    .sw-action-section, .mob-nav-accordion-sec, .mob-parent-grid-sec {
        display: none !important; /* Hidden on Desktop / Large screens */
        margin-bottom: 24px;
    }
    .sw-section-hdr {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        letter-spacing: -0.2px;
    }
    .sw-grid-action {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
    }

    /* Clay Quick Action Cards */
    .sw-act-card {
        background: #ffffff;
        border: 1.5px solid rgba(249,115,22,0.14);
        border-radius: 20px;
        padding: 14px 6px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        box-shadow:
            4px 5px 14px rgba(217,119,6,0.12),
            inset 0 1px 0 rgba(255,255,255,0.9);
        transition: all 0.22s cubic-bezier(0.34, 1.56, 0.64, 1);
        cursor: pointer;
        -webkit-tap-highlight-color: transparent;
        text-align: center;
    }
    .sw-act-card:hover {
        transform: translateY(-4px) scale(1.02);
        box-shadow:
            6px 8px 22px rgba(217,119,6,0.18),
            inset 0 1px 0 rgba(255,255,255,0.9);
        border-color: rgba(249,115,22,0.28);
    }
    .sw-act-card:active {
        transform: scale(0.95);
        box-shadow: 2px 2px 8px rgba(217,119,6,0.10), inset 0 1px 0 rgba(255,255,255,0.9);
    }

    .sw-act-icon {
        width: 46px;
        height: 46px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        margin-bottom: 8px;
        transition: transform 0.2s ease;
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.08), inset 0 -1px 0 rgba(0,0,0,0.04);
    }
    .sw-act-card:hover .sw-act-icon {
        transform: scale(1.1) rotate(-3deg);
    }

    /* 📱 STRICT MOBILE OVERRIDES */
    @media (max-width: 768px) {
        html, body, .app, .main {
            overflow-x: hidden !important;
            max-width: 100vw !important;
            width: 100% !important;
            touch-action: pan-y !important;
        }

        ::-webkit-scrollbar {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
        }

        .reports-scroll-wrapper {
            overflow-x: hidden !important;
            width: 100% !important;
            max-width: 100vw !important;
            scrollbar-width: none !important;
            -ms-overflow-style: none !important;
        }

        .report-container {
            padding: 10px 8px 90px !important;
            width: 100% !important;
            max-width: 100vw !important;
            box-sizing: border-box !important;
            overflow-x: hidden !important;
        }

        .sw-action-section {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
            overflow: hidden !important;
            margin-bottom: 14px !important;
        }

        .sw-grid-action {
            display: grid !important;
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 8px !important;
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
        }

        .sw-act-card {
            min-width: 0 !important;
            width: 100% !important;
            box-sizing: border-box !important;
            padding: 10px 2px !important;
            border-radius: 18px !important;
            overflow: hidden !important;
            box-shadow: 3px 4px 10px rgba(217,119,6,0.12), inset 0 1px 0 rgba(255,255,255,0.9) !important;
        }

        .sw-act-icon {
            width: 38px !important;
            height: 38px !important;
            font-size: 17px !important;
            margin-bottom: 5px !important;
            border-radius: 12px !important;
        }

        .sw-act-lbl {
            font-size: 9.5px !important;
            font-weight: 700 !important;
            line-height: 1.15 !important;
            word-break: break-word !important;
            overflow-wrap: anywhere !important;
            white-space: normal !important;
            width: 100% !important;
            text-align: center !important;
            color: #2d1a0e !important;
        }

        /* Hide desktop cards on mobile */
        .db-hero-banner, .metric-grid, .grid-2 {
            display: none !important;
        }

        /* 📱 PHONE VIEW 4-ICONS-PER-ROW PARENT MODULES GRID & GLASS DROPDOWN */
        .mob-parent-grid-sec {
            display: block !important;
            width: 100% !important;
            box-sizing: border-box !important;
            margin-bottom: 24px !important;
        }

        .mob-parent-hdr {
            font-size: 14px;
            font-weight: 800;
            color: #2d1a0e;
            margin: 14px 0 10px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            letter-spacing: -0.2px;
        }

        /* Exactly 4 icons in one line */
        .mob-parent-grid {
            display: grid !important;
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 8px !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        /* Parent Icon Card (Clay / Glass button) */
        .mob-pcard {
            background: #ffffff;
            border: 1.5px solid rgba(249, 115, 22, 0.14);
            border-radius: 18px;
            padding: 10px 2px 8px 2px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
            text-align: center;
            text-decoration: none !important;
            color: inherit !important;
            box-shadow: 3px 4px 12px rgba(217, 119, 6, 0.10), inset 0 1px 0 rgba(255, 255, 255, 0.9);
            transition: all 0.22s cubic-bezier(0.34, 1.56, 0.64, 1);
            user-select: none;
            position: relative;
        }

        .mob-pcard:active {
            transform: scale(0.94);
        }

        /* Active / Open state for clicked parent icon */
        .mob-pcard.is-active {
            background: linear-gradient(145deg, #fff3e8, #ffe7d1) !important;
            border-color: #f97316 !important;
            box-shadow: 0 0 0 2px rgba(249, 115, 22, 0.35), 0 6px 16px rgba(249, 115, 22, 0.22), inset 0 1px 0 rgba(255, 255, 255, 1) !important;
            transform: translateY(-2px);
        }

        .mob-picon {
            width: 40px;
            height: 40px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 5px;
            transition: transform 0.2s ease;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.06);
        }

        .mob-pcard.is-active .mob-picon {
            transform: scale(1.12);
        }

        .mob-plabel {
            font-size: 10px;
            font-weight: 700;
            line-height: 1.15;
            color: #2d1a0e;
            width: 100%;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            padding: 0 2px;
        }

        .mob-pcard.is-active .mob-plabel {
            color: #ea580c;
            font-weight: 800;
        }

        /* Indicator triangle for active parent icon */
        .mob-pcard.is-active::after {
            content: '';
            position: absolute;
            bottom: -6px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 0;
            border-left: 6px solid transparent;
            border-right: 6px solid transparent;
            border-top: 6px solid #f97316;
            z-index: 5;
        }

        /* ════════════════════════════════════════
           🔮 FROSTED GLASS DROPDOWN PANEL
           ════════════════════════════════════════ */
        .mob-glass-panel {
            display: none;
            margin-top: 14px;
            width: 100%;
            box-sizing: border-box;
            border-radius: 22px;
            /* Pure Frosted Glassmorphism */
            background: rgba(255, 255, 255, 0.88) !important;
            backdrop-filter: blur(20px) saturate(180%) !important;
            -webkit-backdrop-filter: blur(20px) saturate(180%) !important;
            border: 1.5px solid rgba(249, 115, 22, 0.25) !important;
            box-shadow:
                0 16px 40px rgba(217, 119, 6, 0.16),
                0 4px 12px rgba(0, 0, 0, 0.05),
                inset 0 1px 1px rgba(255, 255, 255, 0.95) !important;
            padding: 14px 12px 16px 12px;
            animation: glassDropIn 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            overflow: hidden;
        }

        @keyframes glassDropIn {
            from {
                opacity: 0;
                transform: translateY(-8px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .mob-glass-hd {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 10px;
            margin-bottom: 12px;
            border-bottom: 1.5px solid rgba(249, 115, 22, 0.15);
        }

        .mob-glass-title-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .mob-glass-icon {
            width: 34px;
            height: 34px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            color: #fff;
            background: linear-gradient(135deg, #fb923c, #f97316);
            box-shadow: 0 3px 8px rgba(249, 115, 22, 0.3);
        }

        .mob-glass-title {
            font-size: 14px;
            font-weight: 800;
            color: #2d1a0e;
            line-height: 1.2;
        }

        .mob-glass-sub {
            font-size: 10.5px;
            color: #9a7860;
            font-weight: 600;
        }

        .mob-glass-close {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 1px solid rgba(249, 115, 22, 0.2);
            background: rgba(255, 255, 255, 0.85);
            color: #9a7860;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .mob-glass-close:hover, .mob-glass-close:active {
            background: #fee2e2;
            color: #ef4444;
            border-color: #fca5a5;
        }

        /* 2-column Glass Tiles Grid */
        .mob-glass-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        /* Glass Child Tile */
        .mob-gtile {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 9px 8px;
            border-radius: 14px;
            text-decoration: none;
            color: #2d1a0e;
            font-size: 12px;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.75);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1.2px solid rgba(249, 115, 22, 0.16);
            box-shadow: 2px 2px 8px rgba(217, 119, 6, 0.06), inset 0 1px 0 rgba(255, 255, 255, 0.9);
            transition: all 0.18s ease;
            -webkit-tap-highlight-color: transparent;
        }

        .mob-gtile:active {
            background: #fff3e8;
            border-color: #f97316;
            transform: scale(0.97);
        }

        .mob-gtile-icon {
            font-size: 17px;
            flex-shrink: 0;
        }

        .mob-gtile-label {
            flex: 1;
            line-height: 1.2;
            word-break: break-word;
            font-size: 11.5px;
        }
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        <!-- ⚡ SWIPE-STYLE "CREATE" QUICK ACTION GRID -->
        <div class="sw-action-section">
            <div class="sw-section-hdr">
                <span>Quick Actions</span>
            </div>
            <div class="sw-grid-action">
                <a href="{{ route('sale-invoice-new') }}" class="sw-act-card">
                    <div class="sw-act-icon" style="background: #fff7ed; color: #ea580c;">
                        <i class="ph-fill ph-receipt"></i>
                    </div>
                    <span class="sw-act-lbl">Invoice</span>
                </a>
                <a href="{{ route('purchase-new') }}" class="sw-act-card">
                    <div class="sw-act-icon" style="background: #f0fdf4; color: #16a34a;">
                        <i class="ph-fill ph-shopping-bag"></i>
                    </div>
                    <span class="sw-act-lbl">Purchase</span>
                </a>
                <a href="{{ route('estimate-new') }}" class="sw-act-card">
                    <div class="sw-act-icon" style="background: #f0f9ff; color: #0284c7;">
                        <i class="ph-fill ph-chat-circle-text"></i>
                    </div>
                    <span class="sw-act-lbl">Quotation</span>
                </a>
                <a href="{{ route('delivery-challan-new') }}" class="sw-act-card">
                    <div class="sw-act-icon" style="background: #f5f3ff; color: #7c3aed;">
                        <i class="ph-fill ph-truck"></i>
                    </div>
                    <span class="sw-act-lbl">Delivery Challan</span>
                </a>
            </div>
        </div>

        <!-- 📱 PHONE VIEW 4-ICONS-PER-ROW PARENT MODULES GRID & GLASS DROPDOWN -->
        <div class="mob-parent-grid-sec">
            <div class="mob-parent-hdr">
                <span><i class="ph-fill ph-squares-four" style="color:#f97316; font-size:16px;"></i> All Business Modules</span>
                <span style="font-size:11px; color:#9a7860; font-weight:700;">Tap icon to open</span>
            </div>

            <!-- Exactly 4 parent icons in one line (16 modules in 4 clean rows of 4) -->
            <div class="mob-parent-grid">
                <!-- 1. Sale -->
                <a href="{{ url('hub/sales') }}" class="mob-pcard" data-cat="sales">
                    <div class="mob-picon" style="background: #fff7ed; color: #ea580c;">
                        <i class="ph-fill ph-receipt"></i>
                    </div>
                    <span class="mob-plabel">Sale</span>
                </a>

                <!-- 2. Purchase -->
                <a href="{{ url('hub/purchase') }}" class="mob-pcard" data-cat="purchase">
                    <div class="mob-picon" style="background: #f0fdf4; color: #16a34a;">
                        <i class="ph-fill ph-shopping-bag"></i>
                    </div>
                    <span class="mob-plabel">Purchase</span>
                </a>

                <!-- 3. Parties -->
                <a href="{{ url('hub/parties') }}" class="mob-pcard" data-cat="parties">
                    <div class="mob-picon" style="background: #fdf4ff; color: #c026d3;">
                        <i class="ph-fill ph-users-three"></i>
                    </div>
                    <span class="mob-plabel">Parties</span>
                </a>

                <!-- 4. Items & Inventory -->
                <a href="{{ url('hub/inventory') }}" class="mob-pcard" data-cat="inventory">
                    <div class="mob-picon" style="background: #fff7ed; color: #f97316;">
                        <i class="ph-fill ph-cube"></i>
                    </div>
                    <span class="mob-plabel">Inventory</span>
                </a>

                <!-- 5. Cash & Bank (Separated) -->
                <a href="{{ url('hub/cash-bank') }}" class="mob-pcard" data-cat="cash_bank">
                    <div class="mob-picon" style="background: #f0fdfa; color: #0d9488;">
                        <i class="ph-fill ph-bank"></i>
                    </div>
                    <span class="mob-plabel">Cash &amp; Bank</span>
                </a>

                <!-- 6. Expenses (Separated) -->
                <a href="{{ url('hub/expenses') }}" class="mob-pcard" data-cat="expenses">
                    <div class="mob-picon" style="background: #fef2f2; color: #ef4444;">
                        <i class="ph-fill ph-coins"></i>
                    </div>
                    <span class="mob-plabel">Expenses</span>
                </a>

                <!-- 7. Staff & Salary (Separated) -->
                <a href="{{ url('hub/staff') }}" class="mob-pcard" data-cat="staff">
                    <div class="mob-picon" style="background: #f5f3ff; color: #8b5cf6;">
                        <i class="ph-fill ph-identification-card"></i>
                    </div>
                    <span class="mob-plabel">Staff &amp; Salary</span>
                </a>

                <!-- 8. Salesman Tracking (Separated) -->
                <a href="{{ url('hub/salesman') }}" class="mob-pcard" data-cat="salesman">
                    <div class="mob-picon" style="background: #eff6ff; color: #2563eb;">
                        <i class="ph-fill ph-map-pin"></i>
                    </div>
                    <span class="mob-plabel">Salesman</span>
                </a>

                <!-- 9. Product Costing (Separated) -->
                <a href="{{ url('hub/costing') }}" class="mob-pcard" data-cat="costing">
                    <div class="mob-picon" style="background: #fefce8; color: #ca8a04;">
                        <i class="ph-fill ph-calculator"></i>
                    </div>
                    <span class="mob-plabel">Costing</span>
                </a>

                <!-- 10. Production (Separated) -->
                <a href="{{ url('hub/production') }}" class="mob-pcard" data-cat="production">
                    <div class="mob-picon" style="background: #fffbeb; color: #d97706;">
                        <i class="ph-fill ph-factory"></i>
                    </div>
                    <span class="mob-plabel">Production</span>
                </a>

                <!-- 11. Reports & Accounts -->
                <a href="{{ url('hub/reports') }}" class="mob-pcard" data-cat="reports">
                    <div class="mob-picon" style="background: #f0f9ff; color: #0284c7;">
                        <i class="ph-fill ph-chart-pie-slice"></i>
                    </div>
                    <span class="mob-plabel">Reports</span>
                </a>

                <!-- 12. Day Book -->
                <a href="{{ url('hub/daybook') }}" class="mob-pcard" data-cat="daybook">
                    <div class="mob-picon" style="background: #eef2ff; color: #6366f1;">
                        <i class="ph-fill ph-notebook"></i>
                    </div>
                    <span class="mob-plabel">Day Book</span>
                </a>

                <!-- 13. WhatsApp Connect -->
                <a href="{{ url('hub/whatsapp') }}" class="mob-pcard" data-cat="whatsapp">
                    <div class="mob-picon" style="background: #f0fdf4; color: #25d366;">
                        <i class="ph-fill ph-whatsapp-logo"></i>
                    </div>
                    <span class="mob-plabel">WhatsApp</span>
                </a>

                <!-- 14. Backup & Restore (Separated) -->
                <a href="{{ url('hub/backup') }}" class="mob-pcard" data-cat="backup">
                    <div class="mob-picon" style="background: #ecfeff; color: #06b6d4;">
                        <i class="ph-fill ph-cloud-arrow-up"></i>
                    </div>
                    <span class="mob-plabel">Backup</span>
                </a>

                <!-- 15. Settings -->
                <a href="{{ url('hub/settings') }}" class="mob-pcard" data-cat="settings">
                    <div class="mob-picon" style="background: #f8fafc; color: #475569;">
                        <i class="ph-fill ph-gear-six"></i>
                    </div>
                    <span class="mob-plabel">Settings</span>
                </a>

                <!-- 16. Technical Support -->
                <a href="{{ url('technical') }}" class="mob-pcard" data-cat="support">
                    <div class="mob-picon" style="background: #fff1f2; color: #e11d48;">
                        <i class="ph-fill ph-headset"></i>
                    </div>
                    <span class="mob-plabel">Support</span>
                </a>

                <!-- 17. Plans & Pricing -->
                <a href="{{ url('plans-pricing') }}" class="mob-pcard" data-cat="pricing">
                    <div class="mob-picon" style="background: #fffbeb; color: #d97706;">
                        <i class="ph-fill ph-crown"></i>
                    </div>
                    <span class="mob-plabel">Plans</span>
                </a>

                <!-- 18. Contact Us -->
                <a href="{{ url('contact') }}" class="mob-pcard" data-cat="contact">
                    <div class="mob-picon" style="background: #f0fdf4; color: #16a34a;">
                        <i class="ph-fill ph-chat-circle-dots"></i>
                    </div>
                    <span class="mob-plabel">Contact Us</span>
                </a>

                <!-- 19. Refer & Earn -->
                <a href="{{ url('refer-and-earn') }}" class="mob-pcard" data-cat="refer">
                    <div class="mob-picon" style="background: #fdf2f8; color: #db2777;">
                        <i class="ph-fill ph-gift"></i>
                    </div>
                    <span class="mob-plabel">Referral</span>
                </a>

                <!-- 20. Logout -->
                <a href="{{ url('logout') }}" onclick="return confirm('Are you sure you want to log out?');" class="mob-pcard" data-cat="logout">
                    <div class="mob-picon" style="background: #fef2f2; color: #dc2626;">
                        <i class="ph-fill ph-sign-out"></i>
                    </div>
                    <span class="mob-plabel">Logout</span>
                </a>
            </div>



            <!-- Hidden templates for all 16 separate module options -->
            <div style="display:none;" id="glassTemplates">
                <!-- 1. Sale -->
                <div id="gtpl-sales" data-title="Sale" data-sub="Invoices, Orders, Quotes & Challans" data-icon="ph-fill ph-receipt" data-color="#ea580c">
                    <a href="{{ route('sale-invoice-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-plus-circle mob-gtile-icon" style="color:#ea580c;"></i>
                        <span class="mob-gtile-label">New Sale Invoice</span>
                    </a>
                    <a href="{{ route('sales-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-receipt mob-gtile-icon" style="color:#2563eb;"></i>
                        <span class="mob-gtile-label">Sale Invoices List</span>
                    </a>
                    <a href="{{ route('estimate-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-chat-circle-text mob-gtile-icon" style="color:#0284c7;"></i>
                        <span class="mob-gtile-label">New Quotation</span>
                    </a>
                    <a href="{{ route('estimates-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-files mob-gtile-icon" style="color:#0284c7;"></i>
                        <span class="mob-gtile-label">Quotations List</span>
                    </a>
                    <a href="{{ route('sale-order-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-clipboard-text mob-gtile-icon" style="color:#f97316;"></i>
                        <span class="mob-gtile-label">New Sale Order</span>
                    </a>
                    <a href="{{ route('sale-orders-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-clipboard mob-gtile-icon" style="color:#f97316;"></i>
                        <span class="mob-gtile-label">Sale Orders List</span>
                    </a>
                    <a href="{{ route('delivery-challan-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-truck mob-gtile-icon" style="color:#7c3aed;"></i>
                        <span class="mob-gtile-label">New Delivery Challan</span>
                    </a>
                    <a href="{{ route('delivery-challans-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-tray mob-gtile-icon" style="color:#7c3aed;"></i>
                        <span class="mob-gtile-label">Challans List</span>
                    </a>
                    <a href="{{ route('credit-note-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-arrow-circle-down mob-gtile-icon" style="color:#dc2626;"></i>
                        <span class="mob-gtile-label">Sale Return / Credit</span>
                    </a>
                    <a href="{{ route('credit-notes-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-file-minus mob-gtile-icon" style="color:#dc2626;"></i>
                        <span class="mob-gtile-label">Credit Notes List</span>
                    </a>
                    <a href="{{ route('proforma-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-file-text mob-gtile-icon" style="color:#059669;"></i>
                        <span class="mob-gtile-label">New Proforma</span>
                    </a>
                    <a href="{{ route('proformas-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-folder-open mob-gtile-icon" style="color:#059669;"></i>
                        <span class="mob-gtile-label">Proformas List</span>
                    </a>
                </div>

                <!-- 2. Purchase -->
                <div id="gtpl-purchase" data-title="Purchase" data-sub="Bills, Orders & Debit Notes" data-icon="ph-fill ph-shopping-bag" data-color="#16a34a">
                    <a href="{{ route('purchase-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-plus-circle mob-gtile-icon" style="color:#16a34a;"></i>
                        <span class="mob-gtile-label">New Purchase Bill</span>
                    </a>
                    <a href="{{ route('purchase-bills-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-shopping-bag mob-gtile-icon" style="color:#16a34a;"></i>
                        <span class="mob-gtile-label">Purchase Bills List</span>
                    </a>
                    <a href="{{ route('purchase-order-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-note-pencil mob-gtile-icon" style="color:#0d9488;"></i>
                        <span class="mob-gtile-label">New Purchase Order</span>
                    </a>
                    <a href="{{ route('purchase-orders-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-clipboard mob-gtile-icon" style="color:#0d9488;"></i>
                        <span class="mob-gtile-label">Purchase Orders</span>
                    </a>
                    <a href="{{ route('debit-note-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-arrow-circle-up mob-gtile-icon" style="color:#dc2626;"></i>
                        <span class="mob-gtile-label">Purchase Return / Debit</span>
                    </a>
                    <a href="{{ route('debit-notes-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-file-arrow-up mob-gtile-icon" style="color:#dc2626;"></i>
                        <span class="mob-gtile-label">Debit Notes List</span>
                    </a>
                </div>

                <!-- 3. Parties -->
                <div id="gtpl-parties" data-title="Parties" data-sub="Customers, Vendors & Risk Score" data-icon="ph-fill ph-users-three" data-color="#c026d3">
                    <a href="{{ route('parties') }}" class="mob-gtile">
                        <i class="ph-fill ph-users-three mob-gtile-icon" style="color:#c026d3;"></i>
                        <span class="mob-gtile-label">Party Details Master</span>
                    </a>
                    <a href="{{ url('parties') }}?action=add" class="mob-gtile">
                        <i class="ph-fill ph-user-plus mob-gtile-icon" style="color:#16a34a;"></i>
                        <span class="mob-gtile-label">Add New Party</span>
                    </a>
                    <a href="{{ url('party-ledger') }}" class="mob-gtile">
                        <i class="ph-fill ph-book-open-text mob-gtile-icon" style="color:#6d28d9;"></i>
                        <span class="mob-gtile-label">Party Ledger Statement</span>
                    </a>
                    <a href="{{ url('customer-credit-score') }}" class="mob-gtile">
                        <i class="ph-fill ph-gauge mob-gtile-icon" style="color:#2563eb;"></i>
                        <span class="mob-gtile-label">Customer Credit Rating</span>
                    </a>
                </div>

                <!-- 4. Items & Inventory -->
                <div id="gtpl-inventory" data-title="Items & Inventory" data-sub="Products, Stock Movement & AI" data-icon="ph-fill ph-cube" data-color="#ea580c">
                    <a href="{{ route('items') }}" class="mob-gtile">
                        <i class="ph-fill ph-cube mob-gtile-icon" style="color:#ea580c;"></i>
                        <span class="mob-gtile-label">Inventory Items Master</span>
                    </a>
                    <a href="{{ route('item-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-plus-circle mob-gtile-icon" style="color:#16a34a;"></i>
                        <span class="mob-gtile-label">Add New Item</span>
                    </a>
                    <a href="{{ url('stock-ledger') }}" class="mob-gtile">
                        <i class="ph-fill ph-arrows-left-right mob-gtile-icon" style="color:#d97706;"></i>
                        <span class="mob-gtile-label">Stock Movement Ledger</span>
                    </a>
                    <a href="{{ route('ai-demand-forecasting') }}" class="mob-gtile">
                        <i class="ph-fill ph-trend-up mob-gtile-icon" style="color:#6366f1;"></i>
                        <span class="mob-gtile-label">AI Demand Forecasting</span>
                    </a>
                    <a href="{{ url('items-import') }}" class="mob-gtile">
                        <i class="ph-fill ph-file-arrow-up mob-gtile-icon" style="color:#059669;"></i>
                        <span class="mob-gtile-label">Excel Items Import</span>
                    </a>
                </div>

                <!-- 5. Cash & Bank (100% Separate) -->
                <div id="gtpl-cash_bank" data-title="Cash & Bank" data-sub="Accounts, Cash, Cheques & Loans" data-icon="ph-fill ph-bank" data-color="#0d9488">
                    <a href="{{ route('bank-accounts-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-bank mob-gtile-icon" style="color:#0d9488;"></i>
                        <span class="mob-gtile-label">Bank Accounts</span>
                    </a>
                    <a href="{{ url('bank-accounts-list') }}?add=1" class="mob-gtile">
                        <i class="ph-fill ph-plus-circle mob-gtile-icon" style="color:#10b981;"></i>
                        <span class="mob-gtile-label">Add Bank Account</span>
                    </a>
                    <a href="{{ route('cash-in-hand') }}" class="mob-gtile">
                        <i class="ph-fill ph-wallet mob-gtile-icon" style="color:#16a34a;"></i>
                        <span class="mob-gtile-label">Cash In Hand</span>
                    </a>
                    <a href="{{ route('cheques-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-money mob-gtile-icon" style="color:#d97706;"></i>
                        <span class="mob-gtile-label">Cheques Register</span>
                    </a>
                    <a href="{{ route('loan-accounts-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-credit-card mob-gtile-icon" style="color:#dc2626;"></i>
                        <span class="mob-gtile-label">Loan Accounts</span>
                    </a>
                    <a href="{{ route('payment-in-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-arrow-down-left mob-gtile-icon" style="color:#10b981;"></i>
                        <span class="mob-gtile-label">Payment-In</span>
                    </a>
                    <a href="{{ route('payments-in-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-list-checks mob-gtile-icon" style="color:#10b981;"></i>
                        <span class="mob-gtile-label">Payments-In List</span>
                    </a>
                    <a href="{{ route('payment-out-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-arrow-up-right mob-gtile-icon" style="color:#ef4444;"></i>
                        <span class="mob-gtile-label">Payment-Out</span>
                    </a>
                    <a href="{{ route('payment-out-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-list-dashes mob-gtile-icon" style="color:#ef4444;"></i>
                        <span class="mob-gtile-label">Payments-Out List</span>
                    </a>
                </div>

                <!-- 6. Expenses (100% Separate) -->
                <div id="gtpl-expenses" data-title="Expenses" data-sub="Company expenses & vouchers" data-icon="ph-fill ph-coins" data-color="#ef4444">
                    <a href="{{ route('expense-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-plus-circle mob-gtile-icon" style="color:#ef4444;"></i>
                        <span class="mob-gtile-label">New Expense</span>
                    </a>
                    <a href="{{ route('expenses-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-tag mob-gtile-icon" style="color:#ef4444;"></i>
                        <span class="mob-gtile-label">Expenses List</span>
                    </a>
                </div>

                <!-- 7. Staff & Salary (100% Separate) -->
                <div id="gtpl-staff" data-title="Staff & Salary" data-sub="Employees, Attendance, Payroll & Advance" data-icon="ph-fill ph-identification-card" data-color="#8b5cf6">
                    <a href="{{ route('employees-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-identification-card mob-gtile-icon" style="color:#8b5cf6;"></i>
                        <span class="mob-gtile-label">Employees Master</span>
                    </a>
                    <a href="{{ route('employee-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-user-plus mob-gtile-icon" style="color:#10b981;"></i>
                        <span class="mob-gtile-label">Add New Employee</span>
                    </a>
                    <a href="{{ route('attendance') }}" class="mob-gtile">
                        <i class="ph-fill ph-calendar-check mob-gtile-icon" style="color:#059669;"></i>
                        <span class="mob-gtile-label">Attendance Register</span>
                    </a>
                    <a href="{{ route('salary-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-currency-inr mob-gtile-icon" style="color:#8b5cf6;"></i>
                        <span class="mob-gtile-label">Salary / Payroll</span>
                    </a>
                    <a href="{{ route('advances-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-hand-coins mob-gtile-icon" style="color:#d97706;"></i>
                        <span class="mob-gtile-label">Employee Advances</span>
                    </a>
                    <a href="{{ route('advance-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-plus-circle mob-gtile-icon" style="color:#d97706;"></i>
                        <span class="mob-gtile-label">Add Advance</span>
                    </a>
                </div>

                <!-- 8. Salesman Tracking (100% Separate) -->
                <div id="gtpl-salesman" data-title="Salesman Tracking" data-sub="Field agents, Live tracking & Orders" data-icon="ph-fill ph-map-pin" data-color="#2563eb">
                    <a href="{{ url('salesmen-master') }}" class="mob-gtile">
                        <i class="ph-fill ph-map-pin mob-gtile-icon" style="color:#2563eb;"></i>
                        <span class="mob-gtile-label">Salesmen Directory</span>
                    </a>
                    <a href="{{ url('salesmen-master') }}?action=add" class="mob-gtile">
                        <i class="ph-fill ph-user-plus mob-gtile-icon" style="color:#16a34a;"></i>
                        <span class="mob-gtile-label">Add New Salesman</span>
                    </a>
                    <a href="{{ url('salesmen-master') }}" class="mob-gtile">
                        <i class="ph-fill ph-navigation-arrow mob-gtile-icon" style="color:#ea580c;"></i>
                        <span class="mob-gtile-label">Live GPS Tracking</span>
                    </a>
                    <a href="{{ route('sale-order-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-receipt mob-gtile-icon" style="color:#7c3aed;"></i>
                        <span class="mob-gtile-label">Book Salesman Order</span>
                    </a>
                </div>

                <!-- 9. Product Costing (100% Separate) -->
                <div id="gtpl-costing" data-title="Product Costing" data-sub="Add Costing, BOM & Product Margins" data-icon="ph-fill ph-calculator" data-color="#ca8a04">
                    <a href="{{ url('product-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-calculator mob-gtile-icon" style="color:#ca8a04;"></i>
                        <span class="mob-gtile-label">Add Product Costing</span>
                    </a>
                    <a href="{{ url('product-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-cube mob-gtile-icon" style="color:#ea580c;"></i>
                        <span class="mob-gtile-label">Product Manufacturing</span>
                    </a>
                </div>

                <!-- 10. Production (100% Separate) -->
                <div id="gtpl-production" data-title="Production" data-sub="Departments, Batches & Logs" data-icon="ph-fill ph-factory" data-color="#d97706">
                    <a href="{{ route('production-new') }}" class="mob-gtile">
                        <i class="ph-fill ph-plus-circle mob-gtile-icon" style="color:#d97706;"></i>
                        <span class="mob-gtile-label">New Production Entry</span>
                    </a>
                    <a href="{{ route('production-list') }}" class="mob-gtile">
                        <i class="ph-fill ph-factory mob-gtile-icon" style="color:#d97706;"></i>
                        <span class="mob-gtile-label">Production Log</span>
                    </a>
                    <a href="javascript:void(0);" onclick="window.openQuickAddDeptModal ? window.openQuickAddDeptModal() : null;" class="mob-gtile">
                        <i class="ph-fill ph-buildings mob-gtile-icon" style="color:#2563eb;"></i>
                        <span class="mob-gtile-label">+ Add Department</span>
                    </a>
                </div>

                <!-- 11. Reports & Accounting -->
                <div id="gtpl-reports" data-title="Reports & Accounting" data-sub="P&L, Balance Sheet, GST & Aging" data-icon="ph-fill ph-chart-pie-slice" data-color="#0284c7">
                    <a href="{{ url('reports') }}" class="mob-gtile">
                        <i class="ph-fill ph-chart-pie-slice mob-gtile-icon" style="color:#0284c7;"></i>
                        <span class="mob-gtile-label">All Reports Hub</span>
                    </a>
                    <a href="{{ route('trial-balance-pl') }}" class="mob-gtile">
                        <i class="ph-fill ph-scales mob-gtile-icon" style="color:#7c3aed;"></i>
                        <span class="mob-gtile-label">Trial Balance &amp; P&amp;L</span>
                    </a>
                    <a href="{{ route('gst-return-summary') }}" class="mob-gtile">
                        <i class="ph-fill ph-seal-percent mob-gtile-icon" style="color:#eab308;"></i>
                        <span class="mob-gtile-label">GSTR-1 &amp; 3B Summary</span>
                    </a>
                    <a href="{{ route('aging-report') }}" class="mob-gtile">
                        <i class="ph-fill ph-hourglass-medium mob-gtile-icon" style="color:#ef4444;"></i>
                        <span class="mob-gtile-label">Customer &amp; Vendor Aging</span>
                    </a>
                    <a href="{{ route('item-profit-report') }}" class="mob-gtile">
                        <i class="ph-fill ph-coins mob-gtile-icon" style="color:#10b981;"></i>
                        <span class="mob-gtile-label">Item Profit &amp; Margins</span>
                    </a>
                    <a href="{{ route('kpi-scorecard') }}" class="mob-gtile">
                        <i class="ph-fill ph-target mob-gtile-icon" style="color:#06b6d4;"></i>
                        <span class="mob-gtile-label">Monthly KPI Scorecard</span>
                    </a>
                </div>

                <!-- 12. Day Book -->
                <div id="gtpl-daybook" data-title="Day Book & Daily" data-sub="Daily cash flow & transactions log" data-icon="ph-fill ph-notebook" data-color="#6366f1">
                    <a href="{{ route('day-book') }}" class="mob-gtile">
                        <i class="ph-fill ph-notebook mob-gtile-icon" style="color:#6366f1;"></i>
                        <span class="mob-gtile-label">Day Book &amp; Cash Flow</span>
                    </a>
                    <a href="{{ route('cash-in-hand') }}" class="mob-gtile">
                        <i class="ph-fill ph-wallet mob-gtile-icon" style="color:#16a34a;"></i>
                        <span class="mob-gtile-label">Cash Register</span>
                    </a>
                    <a href="{{ route('transactions-all') }}" class="mob-gtile">
                        <i class="ph-fill ph-list-numbers mob-gtile-icon" style="color:#0284c7;"></i>
                        <span class="mob-gtile-label">All Transactions Log</span>
                    </a>
                </div>

                <!-- 13. WhatsApp Connect -->
                <div id="gtpl-whatsapp" data-title="WhatsApp Connect" data-sub="Instant messaging & Auto-shares" data-icon="ph-fill ph-whatsapp-logo" data-color="#25d366">
                    <a href="{{ url('whatsapp') }}" class="mob-gtile">
                        <i class="ph-fill ph-whatsapp-logo mob-gtile-icon" style="color:#25d366;"></i>
                        <span class="mob-gtile-label">WhatsApp Connect Hub</span>
                    </a>
                    <a href="{{ url('whatsapp') }}?tab=send" class="mob-gtile">
                        <i class="ph-fill ph-paper-plane-tilt mob-gtile-icon" style="color:#25d366;"></i>
                        <span class="mob-gtile-label">Send Invoice to WhatsApp</span>
                    </a>
                    <a href="{{ url('whatsapp') }}?tab=templates" class="mob-gtile">
                        <i class="ph-fill ph-chat-text mob-gtile-icon" style="color:#059669;"></i>
                        <span class="mob-gtile-label">Custom Message Templates</span>
                    </a>
                </div>

                <!-- 14. Backup & Restore (100% Separate) -->
                <div id="gtpl-backup" data-title="Backup & Restore" data-sub="Download data & restore backups" data-icon="ph-fill ph-cloud-arrow-up" data-color="#06b6d4">
                    <a href="{{ url('backup-restore') }}" class="mob-gtile">
                        <i class="ph-fill ph-cloud-arrow-up mob-gtile-icon" style="color:#06b6d4;"></i>
                        <span class="mob-gtile-label">Backup &amp; Restore Hub</span>
                    </a>
                    <a href="{{ url('backup-restore') }}?action=download" class="mob-gtile">
                        <i class="ph-fill ph-download-simple mob-gtile-icon" style="color:#10b981;"></i>
                        <span class="mob-gtile-label">Download Data Backup</span>
                    </a>
                </div>

                <!-- 15. Settings -->
                <div id="gtpl-settings" data-title="Settings" data-sub="Company configuration, units & referral" data-icon="ph-fill ph-gear-six" data-color="#475569">
                    <a href="{{ url('settings') }}" class="mob-gtile">
                        <i class="ph-fill ph-gear-six mob-gtile-icon" style="color:#475569;"></i>
                        <span class="mob-gtile-label">Company Settings</span>
                    </a>
                    <a href="{{ url('units') }}" class="mob-gtile">
                        <i class="ph-fill ph-ruler mob-gtile-icon" style="color:#ea580c;"></i>
                        <span class="mob-gtile-label">Units of Measure</span>
                    </a>
                </div>

                <!-- 16. Technical Support (Only Technical Support) -->
                <div id="gtpl-support" data-title="Technical Support" data-sub="Direct technical & engineer assistance" data-icon="ph-fill ph-headset" data-color="#e11d48">
                    <a href="{{ url('technical') }}" class="mob-gtile">
                        <i class="ph-fill ph-headset mob-gtile-icon" style="color:#e11d48;"></i>
                        <span class="mob-gtile-label">Technical Support Page</span>
                    </a>
                    <a href="javascript:void(0);" onclick="window.openTechSupportModal ? window.openTechSupportModal() : null;" class="mob-gtile">
                        <i class="ph-fill ph-phone-call mob-gtile-icon" style="color:#2563eb;"></i>
                        <span class="mob-gtile-label">Instant Support Engineer</span>
                    </a>
                </div>

                <!-- 17. Plans & Pricing -->
                <div id="gtpl-pricing" data-title="Plans &amp; Pricing" data-sub="Subscription tiers & upgrades" data-icon="ph-fill ph-crown" data-color="#d97706">
                    <a href="{{ url('plans-pricing') }}" class="mob-gtile">
                        <i class="ph-fill ph-crown mob-gtile-icon" style="color:#d97706;"></i>
                        <span class="mob-gtile-label">Plans &amp; Pricing Hub</span>
                    </a>
                    <a href="{{ url('plans-pricing') }}#upgrade" class="mob-gtile">
                        <i class="ph-fill ph-sparkle mob-gtile-icon" style="color:#ec4899;"></i>
                        <span class="mob-gtile-label">Upgrade License</span>
                    </a>
                </div>

                <!-- 18. Contact Us -->
                <div id="gtpl-contact" data-title="Contact Us" data-sub="Customer inquiries & helpdesk" data-icon="ph-fill ph-chat-circle-dots" data-color="#16a34a">
                    <a href="{{ url('contact') }}" class="mob-gtile">
                        <i class="ph-fill ph-chat-circle-dots mob-gtile-icon" style="color:#16a34a;"></i>
                        <span class="mob-gtile-label">Contact Us Desk</span>
                    </a>
                    <a href="{{ url('contact') }}#inquiry" class="mob-gtile">
                        <i class="ph-fill ph-phone-call mob-gtile-icon" style="color:#0284c7;"></i>
                        <span class="mob-gtile-label">Customer Support Details</span>
                    </a>
                </div>

                <!-- 19. Refer & Earn -->
                <div id="gtpl-refer" data-title="Refer &amp; Earn" data-sub="Invite friends & earn rewards" data-icon="ph-fill ph-gift" data-color="#db2777">
                    <a href="{{ url('refer-and-earn') }}" class="mob-gtile">
                        <i class="ph-fill ph-gift mob-gtile-icon" style="color:#db2777;"></i>
                        <span class="mob-gtile-label">Referral Program Hub</span>
                    </a>
                </div>

                <!-- 20. Logout -->
                <div id="gtpl-logout" data-title="Sign Out" data-sub="Securely exit your session" data-icon="ph-fill ph-sign-out" data-color="#dc2626">
                    <a href="{{ url('logout') }}" onclick="return confirm('Are you sure you want to log out?');" class="mob-gtile" style="background:#fee2e2; border-color:#fca5a5;">
                        <i class="ph-fill ph-sign-out mob-gtile-icon" style="color:#dc2626;"></i>
                        <span class="mob-gtile-label" style="color:#b91c1c; font-weight:800;">Log Out Now</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 🚀 EXECUTIVE HERO COMMAND BANNER -->
        <div class="db-hero-banner">
            <div class="hero-top">
                <div class="brand-group">
                    <div class="brand-logo notranslate" translate="no">
                        @if(!empty($companyLogo))
                            <img src="{{ asset($companyLogo) }}" alt="{{ $companyName }}">
                        @else
                            {{ strtoupper(substr($companyName ?? 'C', 0, 1)) }}
                        @endif
                    </div>
                    <div class="brand-info">
                        <p>{{ $greeting }} &bull; {{ $istNow->format('D, d M Y') }}</p>
                        <h2 class="notranslate" translate="no">{{ $companyName }}</h2>
                    </div>
                </div>

                <div class="hero-quick-actions">
                    <a href="{{ route('sale-invoice-new') }}" class="hero-btn hero-btn-red" title="ALT + S">
                        <i class="ph ph-receipt"></i> + New Sale
                    </a>
                    <a href="{{ route('purchase-new') }}" class="hero-btn hero-btn-blue" title="ALT + P">
                        <i class="ph ph-shopping-cart"></i> + New Purchase
                    </a>
                    <a href="{{ route('refer-and-earn') }}" class="hero-btn hero-btn-dark">
                        <i class="ph ph-gift" style="color:#fbbf24;"></i> Refer &amp; Earn
                    </a>
                </div>
            </div>

            <div class="hero-stats-row">
                <div class="hero-stat-box">
                    <div class="hero-stat-lbl">Total Receivables (Debtors)</div>
                    <div class="hero-stat-val" style="color:#4ade80;">₹{{ number_format($totalReceivable, 2) }}</div>
                </div>

                <div class="hero-stat-box">
                    <div class="hero-stat-lbl">Total Payables (Creditors)</div>
                    <div class="hero-stat-val" style="color:#f87171;">₹{{ number_format($totalPayable, 2) }}</div>
                </div>

                <div class="hero-stat-box">
                    <div class="hero-stat-lbl">Cash &amp; Bank Live Balance</div>
                    <div class="hero-stat-val" style="color:#93c5fd;">₹{{ number_format($totalCashBank, 2) }}</div>
                </div>
            </div>
        </div>

        <!-- 🚀 KPI METRIC CARDS -->
        <div class="metric-grid">
            
            <!-- Monthly Sales Card -->
            <div class="rep-card">
                <div class="rep-card-accent" style="background:#f97316;"></div>
                <div class="card-top">
                    <span class="card-title">Monthly Sales</span>
                    <div class="card-icon-box" style="background:#fff7ed; color:#ea580c;">
                        <i class="ph ph-trend-up"></i>
                    </div>
                </div>
                <div class="card-val">₹{{ number_format($totalSaleThisMonth, 2) }}</div>
                <div class="card-sub">
                    @if(!is_null($saleTrendPct))
                        <span style="color: {{ $saleTrendPct >= 0 ? '#10b981' : '#ef4444' }}; font-weight:700;">
                            <i class="ph ph-caret-{{ $saleTrendPct >= 0 ? 'up' : 'down' }}"></i> {{ number_format(abs($saleTrendPct), 1) }}%
                        </span> vs last month
                    @else
                        Current Month Volume
                    @endif
                </div>
            </div>

            <!-- Monthly Purchases Card -->
            <div class="rep-card">
                <div class="rep-card-accent" style="background:#06b6d4;"></div>
                <div class="card-top">
                    <span class="card-title">Monthly Purchases</span>
                    <div class="card-icon-box" style="background:#ecfdff; color:#0891b2;">
                        <i class="ph ph-shopping-bag"></i>
                    </div>
                </div>
                <div class="card-val">₹{{ number_format($totalPurchaseThisMonth, 2) }}</div>
                <div class="card-sub">Total Raw & Goods Purchased</div>
            </div>

            <!-- Operating Expenses Card -->
            <div class="rep-card">
                <div class="rep-card-accent" style="background:#ef4444;"></div>
                <div class="card-top">
                    <span class="card-title">Operating Expenses</span>
                    <div class="card-icon-box" style="background:#fef2f2; color:#ef4444;">
                        <i class="ph ph-receipt"></i>
                    </div>
                </div>
                <div class="card-val">₹{{ number_format($totalExpenses, 2) }}</div>
                <div class="card-sub">{{ $expenseCount }} logged expense entries</div>
            </div>

            <!-- Salary & Payroll Due Card -->
            <div class="rep-card">
                <div class="rep-card-accent" style="background:#8b5cf6;"></div>
                <div class="card-top">
                    <span class="card-title">Pending Salary Due</span>
                    <div class="card-icon-box" style="background:#f3e8ff; color:#8b5cf6;">
                        <i class="ph ph-users"></i>
                    </div>
                </div>
                <div class="card-val">₹{{ number_format($totalSalaryDue, 2) }}</div>
                <div class="card-sub">{{ $totalActiveEmployees }} Active Employees</div>
            </div>

        </div>

        <!-- 🚀 ANALYTICS & DEBTORS/CREDITORS -->
        <div class="grid-2">
            
            <!-- Daily Sales Analytics Chart -->
            <div class="rep-card" style="padding:24px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <h3 style="margin:0; font-size:16px; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:8px;">
                        <i class="ph ph-chart-line-up" style="color:#2563eb;"></i> Daily Revenue Velocity
                    </h3>
                    <span style="font-size:12px; font-weight:700; color:#64748b;">{{ now()->format('F Y') }}</span>
                </div>

                <div style="height:260px; position:relative;">
                    <canvas id="salesVelocityChart"></canvas>
                </div>
            </div>

            <!-- Top Debtors (Who owe me) -->
            <div class="rep-card" style="padding:24px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <h3 style="margin:0; font-size:15px; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:8px;">
                        <i class="ph ph-arrow-down-left" style="color:#10b981;"></i> Top Debtors (Receivables)
                    </h3>
                    <a href="{{ route('parties') }}" style="font-size:12px; font-weight:700; color:#2563eb; text-decoration:none;">View All</a>
                </div>

                @forelse($topDebtors as $d)
                    <div class="list-row">
                        <div>
                            <div style="font-weight:700; color:#0f172a;">{{ $d['party_name'] }}</div>
                            <div style="font-size:11px; color:#64748b;">Customer</div>
                        </div>
                        <div style="font-weight:800; color:#10b981; font-size:14px;">
                            ₹{{ number_format($d['due'], 2) }}
                        </div>
                    </div>
                @empty
                    <div style="text-align:center; padding:32px; color:#94a3b8; font-size:13px;">
                        No outstanding customer receivables.
                    </div>
                @endforelse
            </div>

        </div>

        <!-- 🚀 LOW STOCK & RECENT AUDIT FEED -->
        <div class="grid-2">
            
            <!-- Low Stock Inventory Alerts -->
            <div class="rep-card" style="padding:24px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <h3 style="margin:0; font-size:15px; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:8px;">
                        <i class="ph ph-warning" style="color:#ef4444;"></i> Low Stock Alerts
                    </h3>
                    <a href="{{ route('items') }}" style="font-size:12px; font-weight:700; color:#2563eb; text-decoration:none;">Manage Stock</a>
                </div>

                @forelse($lowStockItems as $item)
                    <div class="list-row">
                        <div>
                            <div style="font-weight:700; color:#0f172a;">{{ $item['name'] }}</div>
                            <div style="font-size:11px; color:#ef4444; font-weight:600;">Min Threshold: {{ $item['min'] }} {{ $item['unit'] }}</div>
                        </div>
                        <div style="font-weight:800; color:#dc2626; font-size:14px;">
                            {{ $item['current'] }} {{ $item['unit'] }} left
                        </div>
                    </div>
                @empty
                    <div style="text-align:center; padding:32px; color:#10b981; font-size:13px; font-weight:600;">
                        <i class="ph ph-check-circle" style="font-size:24px; display:block; margin-bottom:6px;"></i> All inventory levels are healthy!
                    </div>
                @endforelse
            </div>

            <!-- Recent Activity Audit Feed -->
            <div class="rep-card" style="padding:24px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <h3 style="margin:0; font-size:15px; font-weight:800; color:#0f172a; display:flex; align-items:center; gap:8px;">
                        <i class="ph ph-clock-counter-clockwise" style="color:#6366f1;"></i> Recent Activity Log
                    </h3>
                    <a href="{{ route('transactions-all') }}" style="font-size:12px; font-weight:700; color:#2563eb; text-decoration:none;">Audit Feed</a>
                </div>

                @forelse($recentActivity as $act)
                    <div class="list-row">
                        <div>
                            <div style="font-weight:700; color:#0f172a; font-size:13px;">
                                {{ $act['label'] }} #{{ $act['ref_no'] ?? $act['date'] }}
                            </div>
                            <div style="font-size:11px; color:#64748b;">
                                {{ $act['party_name'] ?? 'Cash Entry' }}
                            </div>
                        </div>
                        <div style="font-weight:800; font-size:13.5px; color: {{ in_array($act['type'], ['sale', 'payment_in']) ? '#10b981' : '#ef4444' }};">
                            ₹{{ number_format($act['amt'], 2) }}
                        </div>
                    </div>
                @empty
                    <div style="text-align:center; padding:32px; color:#94a3b8; font-size:13px;">
                        No recent activity logged yet.
                    </div>
                @endforelse
            </div>

        </div>

    </div>
</div>

<script>
let currentActiveCat = null;

function toggleMobGlass(catKey, cardEl) {
    const panel = document.getElementById('mobGlassPanel');
    const content = document.getElementById('mobGlassContent');
    const iconEl = document.getElementById('mobGlassIcon');
    const titleEl = document.getElementById('mobGlassTitle');
    const subEl = document.getElementById('mobGlassSub');
    const template = document.getElementById('gtpl-' + catKey);

    if (!panel || !template) return;

    // Toggle close if tapping the currently active category
    if (currentActiveCat === catKey && panel.style.display === 'block') {
        closeMobGlass();
        return;
    }

    // Update active highlight on 4-in-a-row parent cards
    document.querySelectorAll('.mob-pcard').forEach(c => c.classList.remove('is-active'));
    if (cardEl) {
        cardEl.classList.add('is-active');
    }
    currentActiveCat = catKey;

    // Load category details from template
    const title = template.getAttribute('data-title') || 'Category';
    const sub = template.getAttribute('data-sub') || 'Select an option';
    const iconClass = template.getAttribute('data-icon') || 'ph-fill ph-squares-four';
    const color = template.getAttribute('data-color') || '#ea580c';

    titleEl.textContent = title;
    subEl.textContent = sub;
    iconEl.innerHTML = '<i class="' + iconClass + '"></i>';
    iconEl.style.background = 'linear-gradient(135deg, ' + color + ', #f97316)';

    // Inject child links
    content.innerHTML = template.innerHTML;

    // Display frosted glass panel
    panel.style.display = 'block';

    // Smooth scroll into view
    setTimeout(() => {
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }, 40);
}

function closeMobGlass() {
    const panel = document.getElementById('mobGlassPanel');
    if (panel) {
        panel.style.display = 'none';
    }
    document.querySelectorAll('.mob-pcard').forEach(c => c.classList.remove('is-active'));
    currentActiveCat = null;
}

document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('salesVelocityChart');
    if (!ctx) return;

    const labels = {!! json_encode($chartLabels ?? []) !!};
    const data   = {!! json_encode($chartData ?? []) !!};

    const gradient = ctx.getContext('2d').createLinearGradient(0, 0, 0, 260);
    gradient.addColorStop(0, 'rgba(37, 99, 235, 0.25)');
    gradient.addColorStop(1, 'rgba(37, 99, 235, 0.0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Sales Revenue (₹)',
                data: data,
                borderColor: '#2563eb',
                borderWidth: 3,
                backgroundColor: gradient,
                fill: true,
                tension: 0.35,
                pointBackgroundColor: '#2563eb',
                pointRadius: 3,
                pointHoverRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' Sales: ₹' + context.parsed.y.toLocaleString('en-IN');
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { font: { family: 'Plus Jakarta Sans', size: 11 }, color: '#64748b' }
                },
                y: {
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        font: { family: 'Plus Jakarta Sans', size: 11 },
                        color: '#64748b',
                        callback: function(val) { return '₹' + val.toLocaleString('en-IN'); }
                    }
                }
            }
        }
    });
});
</script>
@endsection
