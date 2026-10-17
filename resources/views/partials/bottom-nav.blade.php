<style>
/* 📱 CLAY MOBILE BOTTOM NAVIGATION BAR */
.sw-bottom-nav {
    display: none;
}

@media (max-width: 768px) {
    .sw-bottom-nav {
        display: flex !important;
        position: fixed !important;
        bottom: 0 !important;
        left: 0 !important;
        right: 0 !important;
        height: 68px !important;
        background: linear-gradient(135deg, #fff8f2, #fff3e8) !important;
        border-top: 1.5px solid rgba(249,115,22,0.14) !important;
        box-shadow: 0 -6px 24px rgba(217,119,6,0.12), inset 0 1px 0 rgba(255,255,255,0.9) !important;
        z-index: 99990 !important;
        align-items: center !important;
        justify-content: space-around !important;
        padding: 6px 8px !important;
        box-sizing: border-box !important;
    }

    .sw-bnav-item {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        flex: 1 !important;
        height: 100% !important;
        color: #9a7860 !important;
        text-decoration: none !important;
        font-size: 10.5px !important;
        font-weight: 600 !important;
        gap: 3px !important;
        transition: all 0.18s ease !important;
        background: transparent !important;
        border: none !important;
        cursor: pointer !important;
        -webkit-tap-highlight-color: transparent !important;
        border-radius: 14px !important;
        padding: 4px 8px !important;
    }

    .sw-bnav-item i {
        font-size: 22px !important;
        transition: transform 0.15s ease !important;
    }

    .sw-bnav-item:active i {
        transform: scale(0.88) !important;
    }

    .sw-bnav-item.active {
        color: #f97316 !important;
        font-weight: 800 !important;
        background: rgba(249,115,22,0.10) !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,0.8) !important;
    }

    .sw-bnav-item.active i {
        color: #f97316 !important;
    }

    /* Add bottom padding to scrollable containers on mobile */
    .reports-scroll-wrapper .report-container {
        padding-bottom: 90px !important;
    }
}
</style>

<div class="sw-bottom-nav">
    <a href="{{ url('dashboard') }}" class="sw-bnav-item {{ request()->is('dashboard') ? 'active' : '' }}">
        <i class="ph-fill ph-house-simple"></i>
        <span>Home</span>
    </a>
    <a href="{{ url('sales-list') }}" class="sw-bnav-item {{ (request()->is('sales*') || request()->is('sale*')) ? 'active' : '' }}">
        <i class="ph-fill ph-receipt"></i>
        <span>Bills</span>
    </a>
    <a href="{{ url('items') }}" class="sw-bnav-item {{ request()->is('items*') ? 'active' : '' }}">
        <i class="ph-fill ph-cube"></i>
        <span>Products</span>
    </a>
    <a href="{{ url('settings') }}" class="sw-bnav-item {{ request()->is('settings*') ? 'active' : '' }}">
        <i class="ph-fill ph-gear-six"></i>
        <span>Settings</span>
    </a>
</div>
