<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ea580c">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <title>@yield('title', 'Successworks')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <link href="{{ asset('theme.css') }}?v={{ @filemtime(public_path('theme.css')) }}" rel="stylesheet">
    <link href="{{ asset('app-layout.css') }}?v={{ @filemtime(public_path('app-layout.css')) }}" rel="stylesheet">
    <link href="{{ asset('ui-polish.css') }}?v={{ @filemtime(public_path('ui-polish.css')) }}" rel="stylesheet">
    <link href="{{ asset('glass.css') }}?v={{ @filemtime(public_path('glass.css')) }}" rel="stylesheet">
    <link href="{{ asset('print-styles.css') }}" rel="stylesheet" media="print">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Every fetch()/XHR the old pages made to *.php now goes through Laravel, which needs the CSRF token.
        window.CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
        (function (origFetch) {
            window.fetch = function (input, init) {
                init = init || {};
                var method = (init.method || (input && input.method) || 'GET').toUpperCase();
                if (method !== 'GET' && method !== 'HEAD') {
                    var h = new Headers(init.headers || (input && input.headers) || {});
                    if (!h.has('X-CSRF-TOKEN')) h.set('X-CSRF-TOKEN', window.CSRF_TOKEN);
                    if (!h.has('X-Requested-With')) h.set('X-Requested-With', 'XMLHttpRequest');
                    init.headers = h;
                }
                return origFetch.call(this, input, init);
            };
        })(window.fetch);

        // Global robust back handler for mobile phone view
        window.handleMobileBack = function(event, fallbackUrl) {
            if (event) {
                if (typeof event.preventDefault === 'function') event.preventDefault();
                if (typeof event.stopPropagation === 'function') event.stopPropagation();
            }
            window.location.href = fallbackUrl || '{{ url("dashboard") }}';
            return false;
        };
    </script>
    @stack('head')
</head>
<body>
<div class="app">
    @include('partials.sidebar', ['activePage' => $activePage ?? ''])

    <div class="main">
        <!-- 📱 NATIVE MOBILE APP TOP BAR -->
        <style>
            .sw-mobile-app-bar { display: none; }
            @media (max-width: 768px) {
                ::-webkit-scrollbar { display: none !important; width: 0 !important; height: 0 !important; }
                html, body, .app, .main, .reports-scroll-wrapper, div, section {
                    scrollbar-width: none !important;
                    -ms-overflow-style: none !important;
                }
                .topbar { display: none !important; }
                .header-flex-row a[href*="dashboard"],
                .header-flex-row a[href*="list"],
                .header-flex-row a[href*="parties"],
                .header-flex-row a[href*="items"],
                .report-container > div:first-child a[href*="parties"],
                .report-container > div:first-child a[href*="items"],
                .report-container > div:first-child a[href*="advances"],
                .report-container > div:first-child a[href*="employees"],
                .report-container > div:first-child a[href*="production"],
                .report-container > div:first-child a[href*="costing"],
                .main a:not(.sw-mbar-back-btn):not(.hub-back-home-btn):has(i[class*="arrow-left"]) {
                    display: none !important;
                }
                .sw-mobile-app-bar {
                    display: flex !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    background: linear-gradient(135deg, #F7F7F1, #F7F7F1) !important;
                    padding: 10px 16px !important;
                    border-bottom: 1.5px solid rgba(141,186,18,0.14) !important;
                    box-shadow: 0 4px 16px rgba(10,10,10,0.04), inset 0 -1px 0 rgba(10,10,10,0.03) !important;
                    flex-shrink: 0 !important;
                    z-index: 9999 !important;
                    width: 100% !important;
                    box-sizing: border-box !important;
                    position: sticky !important;
                    top: 0 !important;
                }
                .sw-mbar-left { display: flex !important; align-items: center !important; gap: 12px !important; min-width: 0 !important; }
                .sw-mbar-menu-btn {
                    width: 38px !important; height: 38px !important; border-radius: 14px !important;
                    background: #fff !important;
                    border: 1.5px solid rgba(141,186,18,0.18) !important;
                    color: #0A0A0A !important;
                    box-shadow: 3px 3px 8px rgba(10,10,10,0.05), inset 0 1px 0 rgba(255,255,255,0.9) !important;
                    display: flex !important; align-items: center !important; justify-content: center !important;
                    font-size: 20px !important; cursor: pointer !important; -webkit-tap-highlight-color: transparent !important;
                }
                .sw-mbar-brand { display: flex !important; align-items: center !important; gap: 10px !important; min-width: 0 !important; }
                .sw-mbar-logo {
                    width: 34px !important; height: 34px !important; border-radius: 12px !important;
                    background: linear-gradient(135deg, #C7FF2E, #C7FF2E) !important;
                    color: #0A0A0A !important; display: flex !important;
                    align-items: center !important; justify-content: center !important;
                    font-weight: 900 !important; font-size: 16px !important;
                    box-shadow: 0 3px 10px rgba(10,10,10,0.11), inset 0 1px 0 rgba(255,255,255,0.25) !important;
                    flex-shrink: 0 !important;
                }
                .sw-mbar-title { font-size: 16px !important; font-weight: 800 !important; color: #0A0A0A !important; letter-spacing: -0.3px !important; white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; }
                .sw-mbar-right { display: flex !important; align-items: center !important; gap: 8px !important; flex-shrink: 0 !important; }
                .sw-mbar-icon-btn {
                    width: 36px !important; height: 36px !important; border-radius: 12px !important;
                    background: #fff !important;
                    border: 1.5px solid rgba(141,186,18,0.16) !important;
                    color: #5B626B !important;
                    box-shadow: 3px 3px 8px rgba(10,10,10,0.04), inset 0 1px 0 rgba(255,255,255,0.9) !important;
                    display: flex !important; align-items: center !important; justify-content: center !important;
                    font-size: 18px !important; text-decoration: none !important;
                }
                .sw-mbar-back-btn {
                    width: 38px !important; height: 38px !important; border-radius: 12px !important;
                    background: #fff !important;
                    border: 1.5px solid rgba(141,186,18,0.22) !important;
                    color: #0A0A0A !important;
                    box-shadow: 2px 3px 8px rgba(10,10,10,0.05), inset 0 1px 0 rgba(255,255,255,0.95) !important;
                    display: inline-flex !important; align-items: center !important; justify-content: center !important;
                    font-size: 20px !important; text-decoration: none !important; cursor: pointer !important;
                    flex-shrink: 0 !important; transition: transform 0.12s ease, background 0.12s ease !important;
                    -webkit-tap-highlight-color: transparent !important;
                    touch-action: manipulation !important;
                    user-select: none !important;
                }
                .sw-mbar-back-btn i {
                    pointer-events: none !important;
                }
                .sw-mbar-back-btn:active {
                    transform: scale(0.90) !important;
                    background: #F7F7F1 !important;
                }
            }
        </style>

        @php
            $backFallbackUrl = url('dashboard');

            // ── Tier 1: Category Hubs (Level 1) ➔ Always Back to Main Dashboard (Level 0)
            if (request()->is('hub/*')) {
                $backFallbackUrl = url('dashboard');
            }
            // ── Tier 3: New Entry & Sub-Action Pages ➔ Back to Parent List Page (Level 2)
            // Sales Level 3
            elseif (request()->is('sale-invoice-new*') || request()->is('invoice-print*') || request()->is('pos*')) {
                $backFallbackUrl = url('sales-list');
            } elseif (request()->is('estimate-new*')) {
                $backFallbackUrl = url('estimates-list');
            } elseif (request()->is('proforma-new*')) {
                $backFallbackUrl = url('proformas-list');
            } elseif (request()->is('sale-order-new*')) {
                $backFallbackUrl = url('sale-orders-list');
            } elseif (request()->is('delivery-challan-new*')) {
                $backFallbackUrl = url('delivery-challans-list');
            } elseif (request()->is('credit-note-new*')) {
                $backFallbackUrl = url('credit-notes-list');
            } elseif (request()->is('payment-in-new*')) {
                $backFallbackUrl = url('payments-in-list');
            }
            // Purchases Level 3
            elseif (request()->is('purchase-new*')) {
                $backFallbackUrl = url('purchase-bills-list');
            } elseif (request()->is('purchase-order-new*')) {
                $backFallbackUrl = url('purchase-orders-list');
            } elseif (request()->is('debit-note-new*')) {
                $backFallbackUrl = url('debit-notes-list');
            } elseif (request()->is('payment-out-new*')) {
                $backFallbackUrl = url('payment-out-list');
            }
            // Parties Level 3
            elseif (request()->is('party-new*') || request()->is('party-ledger*') || request()->is('customer-credit*')) {
                $backFallbackUrl = url('parties');
            }
            // Items Level 3
            elseif (request()->is('item-new*') || request()->is('add-item*') || request()->is('import-items*')) {
                $backFallbackUrl = url('items');
            }
            // Expenses Level 3
            elseif (request()->is('expense-new*')) {
                $backFallbackUrl = url('expenses-list');
            }
            // Staff Level 3
            elseif (request()->is('employee-new*')) {
                $backFallbackUrl = url('employees-list');
            } elseif (request()->is('advance-new*') || request()->is('advance-report*')) {
                $backFallbackUrl = url('advances-list');
            }
            // Salesman Level 3
            elseif (request()->is('salesmen-tracking*') || request()->is('salesman-device*')) {
                $backFallbackUrl = url('salesmen-master');
            }
            // Costing Level 3
            elseif (request()->is('product-costing*')) {
                $backFallbackUrl = url('product-list');
            }
            // Production Level 3
            elseif (request()->is('production-new*')) {
                $backFallbackUrl = url('production-list');
            }
            // Backup Level 3
            elseif (request()->is('backup-export*')) {
                $backFallbackUrl = url('backup-restore');
            }
            // Settings Level 3
            elseif (request()->is('multi-currency*')) {
                $backFallbackUrl = url('settings');
            }

            // ── Tier 2: List & Master Pages ➔ Back to Parent Category Hub (Level 1)
            elseif (
                request()->is('salesman*') || request()->is('salesmen*')
            ) {
                $backFallbackUrl = url('hub/salesman');
            } elseif (
                request()->is('sales-list*') || request()->is('estimates-list*') ||
                request()->is('proformas-list*') || request()->is('sale-orders-list*') ||
                request()->is('delivery-challans-list*') || request()->is('credit-notes-list*') ||
                request()->is('payments-in-list*') || request()->is('sales*') || request()->is('sale*') ||
                request()->is('estimate*') || request()->is('proforma*') || request()->is('invoice*')
            ) {
                $backFallbackUrl = url('hub/sales');
            } elseif (
                request()->is('purchase-bills-list*') || request()->is('purchase-orders-list*') ||
                request()->is('debit-notes-list*') || request()->is('payment-out-list*') ||
                request()->is('purchase*') || request()->is('debit-note*') ||
                request()->is('payment-out*') || request()->is('payments-out*')
            ) {
                $backFallbackUrl = url('hub/purchase');
            } elseif (
                request()->is('parties*') || request()->is('party*')
            ) {
                $backFallbackUrl = url('hub/parties');
            } elseif (
                request()->is('items*') || request()->is('item*') ||
                request()->is('units*') || request()->is('stock-ledger*') ||
                request()->is('ai-demand*')
            ) {
                $backFallbackUrl = url('hub/inventory');
            } elseif (
                request()->is('bank-account*') || request()->is('cash-in-hand*') ||
                request()->is('cheque*') || request()->is('loan-account*') ||
                request()->is('cash-bank*')
            ) {
                $backFallbackUrl = url('hub/cash-bank');
            } elseif (
                request()->is('expense*')
            ) {
                $backFallbackUrl = url('hub/expenses');
            } elseif (
                request()->is('employee*') || request()->is('attendance*') ||
                request()->is('salary*') || request()->is('advance*')
            ) {
                $backFallbackUrl = url('hub/staff');
            } elseif (
                request()->is('product-list*')
            ) {
                $backFallbackUrl = url('hub/costing');
            } elseif (
                request()->is('production*')
            ) {
                $backFallbackUrl = url('hub/production');
            } elseif (
                request()->is('report*') || request()->is('trial-balance*') ||
                request()->is('gst-return*') || request()->is('aging-report*') ||
                request()->is('item-profit*') || request()->is('kpi-scorecard*') ||
                request()->is('transactions*')
            ) {
                $backFallbackUrl = url('hub/reports');
            } elseif (
                request()->is('day-book*')
            ) {
                $backFallbackUrl = url('hub/daybook');
            } elseif (
                request()->is('whatsapp*')
            ) {
                $backFallbackUrl = url('hub/whatsapp');
            } elseif (
                request()->is('backup*')
            ) {
                $backFallbackUrl = url('hub/backup');
            } elseif (
                request()->is('settings*')
            ) {
                $backFallbackUrl = url('hub/settings');
            } else {
                $backFallbackUrl = url('dashboard');
            }
        @endphp

        <div class="sw-mobile-app-bar">
            <div class="sw-mbar-left">
                @if(!request()->is('dashboard') && !request()->is('/') && !request()->is('index'))
                    <a href="{{ $backFallbackUrl }}" onclick="return handleMobileBack(event, '{{ $backFallbackUrl }}');" class="sw-mbar-back-btn" title="Back" aria-label="Go Back">
                        <i class="ph-bold ph-arrow-left"></i>
                    </a>
                @endif
                <div class="sw-mbar-brand">
                    <div class="sw-mbar-logo notranslate" translate="no">
                        {{ strtoupper(substr(session('company_name', 'S'), 0, 1)) }}
                    </div>
                    <div style="display:flex; flex-direction:column; align-items:flex-start; line-height:1.2; min-width:0;">
                        <span class="sw-mbar-title notranslate" translate="no">{{ session('company_name', 'Successworks') }}</span>
                        <span style="font-size:10.5px; color:#5B626B; font-weight:600;">{{ now()->hour < 12 ? 'Good Morning' : (now()->hour < 17 ? 'Good Afternoon' : 'Good Evening') }} &bull; {{ now()->format('D, d M') }}</span>
                    </div>
                </div>
            </div>
            <div class="sw-mbar-right">
                <button type="button" class="sw-lang-btn light icon-only" onclick="SWLang.open()" title="Language" aria-label="Change language">
                    <i class="ph ph-globe-hemisphere-east"></i>
                </button>
                <a href="{{ url('refer-and-earn') }}" class="sw-mbar-icon-btn" title="Refer & Earn">
                    <i class="ph ph-gift" style="color:#ec4899;"></i>
                </a>
                <a href="{{ url('settings') }}" class="sw-mbar-icon-btn" title="Settings">
                    <i class="ph ph-gear"></i>
                </a>
            </div>
        </div>

        <div class="topbar">
            <div class="topbar-title">@yield('topbar-title')</div>
            <div class="topbar-actions">@yield('topbar-actions')</div>
        </div>

        <style>
            /* 🚀 UNIVERSAL VIEWPORT SCROLL ARCHITECTURE */
            .app-main-viewport {
                flex: 1 1 auto;
                width: 100%;
                min-width: 0;
                max-width: 100%;
                height: calc(100vh - 64px);
                overflow-y: auto !important;
                overflow-x: hidden !important;
                -webkit-overflow-scrolling: touch !important;
                box-sizing: border-box;
                display: flex;
                flex-direction: column;
            }
            .app-main-viewport > * {
                width: 100%;
                min-width: 0;
                max-width: 100%;
                box-sizing: border-box;
            }
            .app-main-viewport .reports-scroll-wrapper,
            .app-main-viewport .backup-scroll-wrapper,
            .app-main-viewport .import-scroll-wrapper {
                height: auto !important;
                min-height: 100% !important;
                overflow: visible !important;
            }
            @media (max-width: 768px) {
                .app-main-viewport {
                    height: calc(100dvh - 56px) !important;
                    padding-bottom: 84px !important; /* Space for the 68px mobile bottom navigation bar */
                    overflow-y: auto !important;
                    overflow-x: hidden !important;
                    -webkit-overflow-scrolling: touch !important;
                }
            }
        </style>

        <main class="app-main-viewport" id="appMainViewport">
            @if(session('error'))<div class="alert alert-danger m-3">{{ session('error') }}</div>@endif
            @if(session('success'))<div class="alert alert-success m-3">{{ session('success') }}</div>@endif

            @yield('content')
        </main>
    </div>
</div>

@include('partials.bottom-nav')
@include('partials.language-switcher')

@stack('scripts')
</body>
</html>
