@extends('layouts.app')

@section('title', 'AI Smart Pricing — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-sparkle" style="color: #ec4899;"></i> AI Smart Pricing & Dynamic Margins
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

    .report-container {
        padding: 24px 28px 100px;
        max-width: 1000px;
        margin: 0 auto;
        box-sizing: border-box;
    }

    .rep-card {
        background: #fff;
        border: 1px solid var(--border, #F7F7F1);
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(10,10,10,0.03);
        overflow: hidden;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        <div style="margin-bottom: 20px;">
            <h1 style="font-size: 22px; font-weight: 800; color: #0A0A0A; margin: 0;">AI Smart Pricing & Volume Discounts</h1>
            <p style="font-size: 13px; color: #5B626B; margin: 2px 0 0;">Automatic margin recommendations based on quantity ordered and customer credit tier.</p>
        </div>

        <div class="rep-card" style="padding: 28px;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0A0A0A; margin: 0 0 16px;">Active Dynamic Pricing Rules</h3>
            <table style="width: 100%; border-collapse: collapse; font-size: 13.5px; text-align: left;">
                <thead>
                    <tr style="background: #F7F7F1; border-bottom: 1px solid #F7F7F1; color: #5B626B; font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">
                        <th style="padding: 12px 16px;">Rule Name</th>
                        <th style="padding: 12px 16px;">Minimum Qty</th>
                        <th style="padding: 12px 16px; text-align: right;">Discount / Margin Adjustment</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="border-bottom: 1px solid #F7F7F1;">
                        <td style="padding: 12px 16px; font-weight: 700; color: #0A0A0A;">Bulk Wholesale Tier 1</td>
                        <td style="padding: 12px 16px; color: #5B626B;">100 units</td>
                        <td style="padding: 12px 16px; text-align: right; font-weight: 700; color: #ec4899;">5% Instant Off</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #F7F7F1;">
                        <td style="padding: 12px 16px; font-weight: 700; color: #0A0A0A;">VIP Customer Loyalty Price</td>
                        <td style="padding: 12px 16px; color: #5B626B;">1 unit</td>
                        <td style="padding: 12px 16px; text-align: right; font-weight: 700; color: #ec4899;">Special Dealer Rate</td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>
</div>
@endsection
