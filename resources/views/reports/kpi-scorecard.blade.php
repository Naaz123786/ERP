@extends('layouts.app')

@section('title', 'KPI Executive Scorecard — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-speedometer" style="color: #C7FF2E;"></i> Monthly KPI Scorecard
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
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .kpi-card {
        background: #fff;
        border: 1px solid var(--border, #F7F7F1);
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(10,10,10,0.02);
        position: relative;
    }
    .kpi-title {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        color: #5B626B;
        letter-spacing: .5px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .kpi-val {
        font-size: 24px;
        font-weight: 800;
        color: #0A0A0A;
        margin-top: 6px;
    }
    .kpi-sub {
        font-size: 12px;
        margin-top: 6px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .badge-growth-up {
        background: #dcfce7;
        color: #15803d;
        padding: 2px 8px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 11.5px;
    }
    .badge-growth-down {
        background: #F7F7F1;
        color: #b91c1c;
        padding: 2px 8px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 11.5px;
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
                <h1 style="font-size: 22px; font-weight: 800; color: #0A0A0A; margin: 0;">Monthly Executive Scorecard</h1>
                <p style="font-size: 13px; color: #5B626B; margin: 2px 0 0;">Key performance indicators, MoM sales growth, cash flow, and executive analytics for {{ \Carbon\Carbon::parse($month.'-01')->format('F Y') }}.</p>
            </div>

            <form method="GET" action="{{ route('kpi-scorecard') }}" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <label style="font-size: 13px; font-weight: 700; color: #5B626B;">Select Month:</label>
                <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" style="padding: 8px 12px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px; font-weight: 600; background: #fff; color: #0A0A0A;">

                <button type="button" onclick="window.print()" style="padding: 8px 14px; background: #F7F7F1; color: #5B626B; border: 1px solid #C9D0D6; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="ph ph-printer"></i> Print
                </button>
            </form>
        </div>

        <!-- Top Row KPIs -->
        <div class="kpi-grid">
            <div class="kpi-card" style="border-top: 4px solid #8DBA12;">
                <div class="kpi-title">
                    <span>Monthly Sales</span>
                    <i class="ph ph-trend-up" style="font-size: 18px; color: #0A0A0A;"></i>
                </div>
                <div class="kpi-val">₹{{ number_format($currSales, 2) }}</div>
                <div class="kpi-sub">
                    <span class="{{ $salesGrowth >= 0 ? 'badge-growth-up' : 'badge-growth-down' }}">
                        <i class="ph {{ $salesGrowth >= 0 ? 'ph-arrow-up-right' : 'ph-arrow-down-right' }}"></i>
                        {{ number_format(abs($salesGrowth), 1) }}% MoM
                    </span>
                    <span style="color: #5B626B;">vs ₹{{ number_format($prevSales, 0) }} prev mo.</span>
                </div>
            </div>

            <div class="kpi-card" style="border-top: 4px solid #10b981;">
                <div class="kpi-title">
                    <span>Gross Margin</span>
                    <i class="ph ph-chart-pie-slice" style="font-size: 18px; color: #10b981;"></i>
                </div>
                <div class="kpi-val">₹{{ number_format($grossMarginAmt, 2) }}</div>
                <div class="kpi-sub" style="color: #15803d;">
                    <span style="font-weight: 800; font-size: 14px;">{{ number_format($grossMarginPct, 1) }}%</span>
                    <span style="color: #5B626B;">margin on revenue</span>
                </div>
            </div>

            <div class="kpi-card" style="border-top: 4px solid #8DBA12;">
                <div class="kpi-title">
                    <span>Net Operating Profit</span>
                    <i class="ph ph-wallet" style="font-size: 18px; color: #C7FF2E;"></i>
                </div>
                <div class="kpi-val" style="color: {{ $netMarginAmt >= 0 ? '#0f172a' : '#ef4444' }};">
                    ₹{{ number_format($netMarginAmt, 2) }}
                </div>
                <div class="kpi-sub" style="color: {{ $netMarginPct >= 0 ? '#15803d' : '#b91c1c' }};">
                    <span style="font-weight: 800; font-size: 14px;">{{ number_format($netMarginPct, 1) }}%</span>
                    <span style="color: #5B626B;">net margin after expenses</span>
                </div>
            </div>

            <div class="kpi-card" style="border-top: 4px solid #06b6d4;">
                <div class="kpi-title">
                    <span>Invoices Issued</span>
                    <i class="ph ph-receipt" style="font-size: 18px; color: #06b6d4;"></i>
                </div>
                <div class="kpi-val">{{ number_format($currSalesCount) }}</div>
                <div class="kpi-sub" style="color: #5B626B;">
                    <span>Avg Ticket: <strong>₹{{ $currSalesCount > 0 ? number_format($currSales / $currSalesCount, 0) : 0 }}</strong></span>
                </div>
            </div>
        </div>

        <!-- Operational Health & Cash Flow -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; margin-bottom: 24px;">
            <!-- Purchases & Expenses -->
            <div class="rep-card" style="margin-bottom: 0;">
                <div class="rep-card-header">
                    <span><i class="ph ph-arrows-down-up" style="color: #f59e0b;"></i> Cost &amp; Expense Breakdown</span>
                </div>
                <div style="padding: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #F7F7F1;">
                        <div>
                            <div style="font-weight: 700; color: #0A0A0A; font-size: 13.5px;">Purchases (Direct COGS)</div>
                            <div style="font-size: 12px; color: #5B626B;">Material &amp; stock procurement bills</div>
                        </div>
                        <div style="font-size: 15px; font-weight: 800; color: #0A0A0A;">
                            ₹{{ number_format($currPurchases, 2) }}
                        </div>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #F7F7F1;">
                        <div>
                            <div style="font-weight: 700; color: #0A0A0A; font-size: 13.5px;">Operating Expenses</div>
                            <div style="font-size: 12px; color: #5B626B;">Utilities, rent, travel, and miscellaneous</div>
                        </div>
                        <div style="font-size: 15px; font-weight: 800; color: #ef4444;">
                            ₹{{ number_format($currExpenses, 2) }}
                        </div>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 0 4px; font-weight: 800; color: #0A0A0A;">
                        <div>Total Outgoings</div>
                        <div style="font-size: 16px;">₹{{ number_format($currPurchases + $currExpenses, 2) }}</div>
                    </div>
                </div>
            </div>

            <!-- Cash Inflow vs Outflow -->
            <div class="rep-card" style="margin-bottom: 0;">
                <div class="rep-card-header">
                    <span><i class="ph ph-bank" style="color: #10b981;"></i> Cash Flow Metrics</span>
                </div>
                <div style="padding: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #F7F7F1;">
                        <div>
                            <div style="font-weight: 700; color: #0A0A0A; font-size: 13.5px;">Payments Received (Inflow)</div>
                            <div style="font-size: 12px; color: #5B626B;">Collections from customers &amp; cash sales</div>
                        </div>
                        <div style="font-size: 15px; font-weight: 800; color: #16a34a;">
                            + ₹{{ number_format($cashInflow, 2) }}
                        </div>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #F7F7F1;">
                        <div>
                            <div style="font-weight: 700; color: #0A0A0A; font-size: 13.5px;">Payments Made (Outflow)</div>
                            <div style="font-size: 12px; color: #5B626B;">Vendor payments &amp; cash settlements</div>
                        </div>
                        <div style="font-size: 15px; font-weight: 800; color: #ef4444;">
                            - ₹{{ number_format($cashOutflow, 2) }}
                        </div>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 0 4px; font-weight: 800; color: {{ ($cashInflow - $cashOutflow) >= 0 ? '#16a34a' : '#ef4444' }};">
                        <div>Net Cash Position</div>
                        <div style="font-size: 16px;">
                            {{ ($cashInflow - $cashOutflow) >= 0 ? '+' : '' }}₹{{ number_format($cashInflow - $cashOutflow, 2) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2 Column: Top Products & Top Customers -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 24px;">
            <!-- Top 5 Products -->
            <div class="rep-card">
                <div class="rep-card-header">
                    <span><i class="ph ph-medal" style="color: #f59e0b;"></i> Top 5 Products by Revenue</span>
                </div>
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Product Name</th>
                            <th style="text-align: right;">Units Sold</th>
                            <th style="text-align: right;">Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topItems as $i => $item)
                        <tr>
                            <td style="color: #5B626B; font-weight: 600;">{{ $i + 1 }}</td>
                            <td style="font-weight: 700; color: #0A0A0A;">{{ $item->item_name }}</td>
                            <td style="text-align: right; color: #5B626B;">{{ number_format($item->total_qty) }}</td>
                            <td style="text-align: right; font-weight: 800; color: #0A0A0A;">₹{{ number_format($item->total_revenue, 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 32px; color: #5B626B;">No product sales recorded this month.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Top 5 Customers -->
            <div class="rep-card">
                <div class="rep-card-header">
                    <span><i class="ph ph-crown" style="color: #C7FF2E;"></i> Top 5 Customers by Revenue</span>
                </div>
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Customer Name</th>
                            <th style="text-align: right;">Invoices</th>
                            <th style="text-align: right;">Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topCustomers as $i => $cust)
                        <tr>
                            <td style="color: #5B626B; font-weight: 600;">{{ $i + 1 }}</td>
                            <td style="font-weight: 700; color: #0A0A0A;">{{ $cust->customer_name }}</td>
                            <td style="text-align: right; color: #5B626B;">{{ number_format($cust->total_bills) }}</td>
                            <td style="text-align: right; font-weight: 800; color: #0A0A0A;">₹{{ number_format($cust->total_amount, 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 32px; color: #5B626B;">No customer sales recorded this month.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection
