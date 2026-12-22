@extends('layouts.app')

@section('title', 'Multi-Currency Settings — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-currency-circle-dollar" style="color: #0d9488;"></i> Multi-Currency Management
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
            <h1 style="font-size: 22px; font-weight: 800; color: #0A0A0A; margin: 0;">Multi-Currency Configuration</h1>
            <p style="font-size: 13px; color: #5B626B; margin: 2px 0 0;">Manage base business currency, exchange rates, and international invoicing options.</p>
        </div>

        <div class="rep-card">
            <div style="padding: 24px; border-bottom: 1px solid #F7F7F1; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="font-size: 16px; font-weight: 800; color: #0A0A0A; margin: 0;">Enabled Currencies</h3>
                    <p style="font-size: 12.5px; color: #5B626B; margin: 2px 0 0;">Automatic exchange rate calculation for cross-border transactions.</p>
                </div>
                <button type="button" style="padding: 8px 16px; background: #0d9488; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 800; cursor: pointer; box-shadow: 0 2px 8px rgba(13,148,136,.25);">
                    <i class="ph ph-plus"></i> Add Currency
                </button>
            </div>

            <table style="width: 100%; border-collapse: collapse; font-size: 13.5px; text-align: left;">
                <thead>
                    <tr style="background: #F7F7F1; border-bottom: 1px solid #F7F7F1; color: #5B626B; font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">
                        <th style="padding: 14px 18px;">Currency</th>
                        <th style="padding: 14px 18px;">Code</th>
                        <th style="padding: 14px 18px;">Symbol</th>
                        <th style="padding: 14px 18px; text-align: right;">Exchange Rate (to INR)</th>
                        <th style="padding: 14px 18px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($currencies as $c)
                        <tr style="border-bottom: 1px solid #F7F7F1;">
                            <td style="padding: 14px 18px; font-weight: 700; color: #0A0A0A;">{{ $c['name'] }}</td>
                            <td style="padding: 14px 18px; color: #5B626B; font-weight: 700;">{{ $c['code'] }}</td>
                            <td style="padding: 14px 18px; color: #5B626B;">{{ $c['symbol'] }}</td>
                            <td style="padding: 14px 18px; text-align: right; font-weight: 700; color: #0d9488;">₹{{ number_format($c['rate'], 2) }}</td>
                            <td style="padding: 14px 18px; text-align: center;">
                                @if($c['is_default'])
                                    <span style="padding: 4px 10px; background: #ccfbf1; color: #0f766e; border-radius: 20px; font-size: 12px; font-weight: 800;">Base Currency</span>
                                @else
                                    <span style="padding: 4px 10px; background: #F7F7F1; color: #5B626B; border-radius: 20px; font-size: 12px; font-weight: 700;">Active</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    </div>
</div>
@endsection
