@extends('layouts.app')

@section('title', 'Item-wise Profit & Gross Margin Report — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-chart-line-up" style="color: #10b981;"></i> Item Profit &amp; Margin Report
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
        max-width: 1250px;
        margin: 0 auto;
        box-sizing: border-box;
    }

    .rep-card {
        background: #fff;
        border: 1px solid var(--border, #F7F7F1);
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(10,10,10,0.02);
        margin-bottom: 24px;
        overflow: hidden;
    }

    .rep-card-header {
        padding: 14px 20px;
        font-size: 14px;
        font-weight: 800;
        color: #0A0A0A;
        background: #F7F7F1;
        border-bottom: 1px solid var(--border, #F7F7F1);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .rep-tbl {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .rep-tbl th {
        background: #F7F7F1;
        padding: 12px 16px;
        font-weight: 700;
        color: #5B626B;
        font-size: 11.5px;
        text-transform: uppercase;
        border-bottom: 1px solid #F7F7F1;
        text-align: left;
    }
    .rep-tbl td {
        padding: 12px 16px;
        border-bottom: 1px solid #F7F7F1;
        color: #0A0A0A;
    }

    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .kpi-card {
        background: #fff;
        border: 1px solid var(--border, #F7F7F1);
        border-radius: 12px;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 2px 8px rgba(10,10,10,0.02);
    }
    .kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .kpi-title {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        color: #5B626B;
        letter-spacing: .5px;
    }
    .kpi-val {
        font-size: 20px;
        font-weight: 800;
        color: #0A0A0A;
        margin-top: 2px;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        <!-- Filter & Header Actions -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
            <div>
                <a href="{{ route('reports') }}" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #5B626B; display: inline-flex; align-items: center; gap: 4px; margin-bottom: 4px;">
                    <i class="ph ph-arrow-left"></i> Back to Reports
                </a>
                <h1 style="font-size: 22px; font-weight: 800; color: #0A0A0A; margin: 0;">Item Profitability &amp; Margins</h1>
                <p style="font-size: 13px; color: #5B626B; margin: 2px 0 0;">Track unit sales, cost of goods, gross profits and percentage margins per item.</p>
            </div>

            <form method="GET" action="{{ route('item-profit-report') }}" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search item name or code..." style="padding: 8px 14px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px; min-width: 200px;">
                <select name="range" onchange="this.form.submit()" style="padding: 8px 12px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px; font-weight: 600; background: #fff; color: #5B626B;">
                    <option value="today" {{ $range == 'today' ? 'selected' : '' }}>Today</option>
                    <option value="this_week" {{ $range == 'this_week' ? 'selected' : '' }}>This Week</option>
                    <option value="this_month" {{ $range == 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_month" {{ $range == 'last_month' ? 'selected' : '' }}>Last Month</option>
                    <option value="this_quarter" {{ $range == 'this_quarter' ? 'selected' : '' }}>This Quarter</option>
                    <option value="this_year" {{ $range == 'this_year' ? 'selected' : '' }}>This Year</option>
                    <option value="custom" {{ $range == 'custom' ? 'selected' : '' }}>Custom Date</option>
                </select>

                @if($range === 'custom')
                    <input type="date" name="from" value="{{ $from }}" style="padding: 7px 10px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px;">
                    <input type="date" name="to" value="{{ $to }}" style="padding: 7px 10px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px;">
                    <button type="submit" style="padding: 8px 14px; background: #C7FF2E; color: #0A0A0A; border: none; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer;">Apply</button>
                @endif

                <button type="button" onclick="window.print()" style="padding: 8px 14px; background: #F7F7F1; color: #5B626B; border: 1px solid #C9D0D6; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="ph ph-printer"></i> Print
                </button>
            </form>
        </div>

        <!-- Summary KPIs -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon" style="background: #EEFBC9; color: #0A0A0A;">
                    <i class="ph ph-currency-inr"></i>
                </div>
                <div>
                    <div class="kpi-title">Total Revenue</div>
                    <div class="kpi-val">₹{{ number_format($totalRevenue, 2) }}</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon" style="background: #F7F7F1; color: #ef4444;">
                    <i class="ph ph-shopping-bag"></i>
                </div>
                <div>
                    <div class="kpi-title">Cost of Goods</div>
                    <div class="kpi-val">₹{{ number_format($totalCost, 2) }}</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon" style="background: #f0fdf4; color: #16a34a;">
                    <i class="ph ph-trend-up"></i>
                </div>
                <div>
                    <div class="kpi-title">Gross Profit</div>
                    <div class="kpi-val" style="color: {{ $totalProfit >= 0 ? '#16a34a' : '#ef4444' }};">
                        ₹{{ number_format($totalProfit, 2) }}
                    </div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon" style="background: #EEFBC9; color: #0A0A0A;">
                    <i class="ph ph-percent"></i>
                </div>
                <div>
                    <div class="kpi-title">Overall Margin</div>
                    <div class="kpi-val" style="color: {{ $overallMargin >= 0 ? '#16a34a' : '#ef4444' }};">
                        {{ number_format($overallMargin, 1) }}%
                    </div>
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <div class="rep-card">
            <div class="rep-card-header">
                <span><i class="ph ph-list-dashes"></i> Products &amp; Services ({{ count($reportItems) }})</span>
                <span style="font-size: 12px; color: #5B626B; font-weight: 600;">Period: {{ \Carbon\Carbon::parse($from)->format('d M Y') }} - {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span>
            </div>

            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Item Name</th>
                            <th>Code / SKU</th>
                            <th style="text-align: center;">Unit</th>
                            <th style="text-align: right;">Qty Sold</th>
                            <th style="text-align: right;">Avg Price</th>
                            <th style="text-align: right;">Cost Rate</th>
                            <th style="text-align: right;">Revenue</th>
                            <th style="text-align: right;">Total Cost</th>
                            <th style="text-align: right;">Gross Profit</th>
                            <th style="text-align: center;">Margin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reportItems as $index => $item)
                        <tr>
                            <td style="color: #5B626B; font-weight: 600;">{{ $index + 1 }}</td>
                            <td style="font-weight: 700; color: #0A0A0A;">
                                {{ $item['item_name'] }}
                            </td>
                            <td style="color: #5B626B; font-size: 12px; font-family: monospace;">
                                {{ $item['item_code'] ?: '—' }}
                            </td>
                            <td style="text-align: center;">
                                <span style="background: #F7F7F1; padding: 2px 8px; border-radius: 4px; font-size: 11.5px; font-weight: 600; color: #5B626B;">
                                    {{ $item['unit'] }}
                                </span>
                            </td>
                            <td style="text-align: right; font-weight: 600;">
                                {{ number_format($item['qty_sold'], 2) }}
                            </td>
                            <td style="text-align: right; color: #5B626B;">
                                ₹{{ number_format($item['sale_price'], 2) }}
                            </td>
                            <td style="text-align: right; color: #5B626B;">
                                ₹{{ number_format($item['purchase_price'], 2) }}
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #0A0A0A;">
                                ₹{{ number_format($item['revenue'], 2) }}
                            </td>
                            <td style="text-align: right; color: #5B626B;">
                                ₹{{ number_format($item['cost'], 2) }}
                            </td>
                            <td style="text-align: right; font-weight: 800; color: {{ $item['profit'] >= 0 ? '#16a34a' : '#ef4444' }};">
                                ₹{{ number_format($item['profit'], 2) }}
                            </td>
                            <td style="text-align: center;">
                                <span style="display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 800; background: {{ $item['margin'] >= 20 ? '#dcfce7' : ($item['margin'] >= 0 ? '#fef9c3' : '#fee2e2') }}; color: {{ $item['margin'] >= 20 ? '#15803d' : ($item['margin'] >= 0 ? '#854d0e' : '#b91c1c') }};">
                                    {{ number_format($item['margin'], 1) }}%
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" style="text-align: center; padding: 48px; color: #5B626B;">
                                <i class="ph ph-magnifying-glass" style="font-size: 32px; display: block; margin-bottom: 8px;"></i>
                                No items or sales records found for this period.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if(count($reportItems) > 0)
                    <tfoot>
                        <tr style="background: #F7F7F1; font-weight: 800; border-top: 2px solid #C9D0D6;">
                            <td colspan="7" style="text-align: right; padding: 14px 16px; color: #0A0A0A;">TOTAL:</td>
                            <td style="text-align: right; padding: 14px 16px; color: #0A0A0A; font-size: 14px;">₹{{ number_format($totalRevenue, 2) }}</td>
                            <td style="text-align: right; padding: 14px 16px; color: #5B626B; font-size: 14px;">₹{{ number_format($totalCost, 2) }}</td>
                            <td style="text-align: right; padding: 14px 16px; color: {{ $totalProfit >= 0 ? '#16a34a' : '#ef4444' }}; font-size: 14px;">₹{{ number_format($totalProfit, 2) }}</td>
                            <td style="text-align: center; padding: 14px 16px;">
                                <span style="display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 800; background: #C7FF2E; color: #0A0A0A;">
                                    {{ number_format($overallMargin, 1) }}%
                                </span>
                            </td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

    </div>
</div>
@endsection
