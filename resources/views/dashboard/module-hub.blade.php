@extends('layouts.app')

@section('title', ($moduleData['title'] ?? 'Module Hub') . ' — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #1e293b; display: flex; align-items: center; gap: 10px;">
        <i class="{{ $moduleData['icon'] ?? 'ph-fill ph-squares-four' }}" style="color: {{ $moduleData['color'] ?? '#f97316' }};"></i>
        <span>{{ $moduleData['title'] ?? 'Module Hub' }}</span>
    </div>
@endsection

@section('content')
<style>
    .hub-container {
        padding: 16px 12px 110px 12px;
        max-width: 720px;
        width: 100%;
        min-width: 0;
        margin: 0 auto;
        box-sizing: border-box;
        overflow-x: hidden;
        overflow-y: visible !important;
    }

    /* 🏷️ Claymorphic Header Banner */
    .hub-banner {
        background: #ffffff;
        border: 1.5px solid rgba(249, 115, 22, 0.16);
        border-radius: 20px;
        padding: 16px 18px;
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 18px;
        box-shadow: 4px 6px 18px rgba(217, 119, 6, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.9);
        position: relative;
        overflow: hidden;
        box-sizing: border-box;
        width: 100%;
        max-width: 100%;
        min-width: 0;
    }
    .hub-banner::after {
        content: '';
        position: absolute;
        top: -30px;
        right: -30px;
        width: 100px;
        height: 100px;
        background: radial-gradient(circle, {{ $moduleData['color'] ?? '#f97316' }}18, transparent 70%);
        border-radius: 50%;
        pointer-events: none;
    }
    .hub-banner-icon {
        width: 50px;
        height: 50px;
        border-radius: 16px;
        background: {{ $moduleData['bg'] ?? '#fff7ed' }};
        color: {{ $moduleData['color'] ?? '#f97316' }};
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        flex-shrink: 0;
        box-shadow: 3px 4px 12px {{ $moduleData['color'] ?? '#f97316' }}22, inset 0 1px 0 rgba(255, 255, 255, 0.8);
    }
    .hub-banner-content {
        flex: 1 1 auto;
        min-width: 0;
        overflow: hidden;
    }
    .hub-banner-title {
        font-size: 19px;
        font-weight: 900;
        color: #1e293b;
        margin: 0 0 3px 0;
        letter-spacing: -0.3px;
        line-height: 1.2;
        word-break: break-word;
    }
    .hub-banner-sub {
        font-size: 12.5px;
        color: #64748b;
        margin: 0;
        line-height: 1.35;
        font-weight: 500;
        word-break: break-word;
    }

    /* 📱 Subcategories Section Header */
    .hub-section-hdr {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
        padding: 0 4px;
        box-sizing: border-box;
        width: 100%;
    }
    .hub-section-title {
        font-size: 13px;
        font-weight: 800;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .hub-count-badge {
        font-size: 11px;
        font-weight: 800;
        background: #f1f5f9;
        color: #475569;
        padding: 2px 8px;
        border-radius: 10px;
    }

    /* 📋 Subcategory Card List */
    .hub-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
        width: 100%;
        box-sizing: border-box;
    }

    .hub-card {
        background: #ffffff;
        border: 1.5px solid rgba(249, 115, 22, 0.12);
        border-radius: 18px;
        padding: 13px 14px;
        display: flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        color: inherit;
        box-shadow: 3px 4px 14px rgba(217, 119, 6, 0.07), inset 0 1px 0 rgba(255, 255, 255, 0.95);
        transition: all 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
        -webkit-tap-highlight-color: transparent;
        position: relative;
        box-sizing: border-box;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow: hidden;
    }
    .hub-card:active {
        transform: scale(0.98);
        background: #fffaf5;
        border-color: rgba(249, 115, 22, 0.35);
    }

    .hub-card-icon {
        width: 42px;
        height: 42px;
        border-radius: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        flex-shrink: 0;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8);
    }

    .hub-card-body {
        flex: 1 1 auto;
        min-width: 0;
        max-width: 100%;
        overflow: hidden;
    }
    .hub-card-title-row {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 2px;
        min-width: 0;
        max-width: 100%;
        flex-wrap: wrap;
    }
    .hub-card-title {
        font-size: 14.5px;
        font-weight: 800;
        color: #1e293b;
        letter-spacing: -0.2px;
        line-height: 1.25;
        word-break: break-word;
        min-width: 0;
    }
    .hub-card-badge {
        font-size: 9.5px;
        font-weight: 800;
        padding: 1px 6px;
        border-radius: 7px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        flex-shrink: 0;
        white-space: nowrap;
    }
    .hub-card-desc {
        font-size: 12px;
        color: #64748b;
        margin: 0;
        line-height: 1.35;
        font-weight: 500;
        word-break: break-word;
    }

    .hub-card-arrow {
        color: #cbd5e1;
        font-size: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-left: auto;
        transition: transform 0.15s ease, color 0.15s ease;
    }
    .hub-card:active .hub-card-arrow {
        color: #ea580c;
        transform: translateX(3px);
    }

    /* 🔙 Bottom Back-to-Home Bar */
    .hub-bottom-back {
        margin-top: 24px;
        text-align: center;
        width: 100%;
        box-sizing: border-box;
    }
    .hub-back-home-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1.5px solid rgba(249, 115, 22, 0.20);
        padding: 10px 22px;
        border-radius: 14px;
        color: #ea580c;
        font-size: 13.5px;
        font-weight: 800;
        text-decoration: none;
        box-shadow: 2px 3px 10px rgba(217, 119, 6, 0.10);
        transition: transform 0.15s ease;
        -webkit-tap-highlight-color: transparent;
    }
    .hub-back-home-btn:active {
        transform: scale(0.95);
    }

    @media (max-width: 480px) {
        .hub-container {
            padding: 12px 10px 90px 10px;
        }
        .hub-banner {
            padding: 14px 12px;
            gap: 12px;
            border-radius: 16px;
        }
        .hub-banner-icon {
            width: 44px;
            height: 44px;
            font-size: 24px;
            border-radius: 14px;
        }
        .hub-banner-title {
            font-size: 17px;
        }
        .hub-banner-sub {
            font-size: 11.5px;
        }
        .hub-card {
            padding: 11px 12px;
            gap: 10px;
            border-radius: 16px;
        }
        .hub-card-icon {
            width: 38px;
            height: 38px;
            font-size: 19px;
            border-radius: 12px;
        }
        .hub-card-title {
            font-size: 13.5px;
        }
        .hub-card-desc {
            font-size: 11px;
        }
    }
</style>

<div class="hub-container">
    {{-- Desktop Back Navigation --}}
    <a href="{{ route('dashboard') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 12px;">
        <i class="ph-bold ph-arrow-left"></i> Back to Dashboard
    </a>

    <!-- 🏷️ Header Banner -->
    <div class="hub-banner">
        <div class="hub-banner-icon">
            <i class="{{ $moduleData['icon'] ?? 'ph-fill ph-squares-four' }}"></i>
        </div>
        <div class="hub-banner-content">
            <h1 class="hub-banner-title">{{ $moduleData['title'] ?? 'Module Hub' }}</h1>
            <p class="hub-banner-sub">{{ $moduleData['subtitle'] ?? 'Select an option to proceed' }}</p>
        </div>
    </div>

    <!-- 📱 Subcategories Section -->
    <div class="hub-section-hdr">
        <div class="hub-section-title">
            <i class="ph-fill ph-sparkle" style="color: {{ $moduleData['color'] ?? '#ea580c' }};"></i> Available Options
        </div>
        <span class="hub-count-badge">{{ count($moduleData['items'] ?? []) }} Subcategories</span>
    </div>

    <!-- 📋 List of Options -->
    <div class="hub-list">
        @foreach($moduleData['items'] ?? [] as $item)
            @php
                $itemColor = $item['color'] ?? ($moduleData['color'] ?? '#ea580c');
            @endphp
            <a href="{{ $item['url'] }}" class="hub-card">
                <div class="hub-card-icon" style="background: {{ $itemColor }}15; color: {{ $itemColor }};">
                    <i class="{{ $item['icon'] ?? 'ph-fill ph-file-text' }}"></i>
                </div>
                <div class="hub-card-body">
                    <div class="hub-card-title-row">
                        <span class="hub-card-title">{{ $item['title'] }}</span>
                        @if(!empty($item['badge']))
                            <span class="hub-card-badge" style="background: {{ $itemColor }}18; color: {{ $itemColor }};">
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </div>
                    <p class="hub-card-desc">{{ $item['desc'] ?? '' }}</p>
                </div>
                <div class="hub-card-arrow">
                    <i class="ph ph-caret-right"></i>
                </div>
            </a>
        @endforeach
    </div>

    <!-- 🔙 Back to Home Shortcut -->
    <div class="hub-bottom-back">
        <a href="{{ url('dashboard') }}" class="hub-back-home-btn">
            <i class="ph-bold ph-arrow-left"></i> Back to Homepage
        </a>
    </div>
</div>
@endsection
