@extends('layouts.app')

@section('title', 'Trial Balance & Profit and Loss — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-scales" style="color: #0A0A0A;"></i> Trial Balance &amp; Profit &amp; Loss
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
        max-width: 1200px;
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
        padding: 12px 18px;
        font-weight: 700;
        color: #5B626B;
        font-size: 11.5px;
        text-transform: uppercase;
        border-bottom: 1px solid #F7F7F1;
        text-align: left;
    }
    .rep-tbl td {
        padding: 12px 18px;
        border-bottom: 1px solid #F7F7F1;
        color: #0A0A0A;
    }

    .tab-btn {
        padding: 9px 18px;
        font-size: 13px;
        font-weight: 700;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        background: transparent;
        color: #5B626B;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .tab-btn.active {
        background: #C7FF2E;
        color: #0A0A0A;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        {{-- Filter Header --}}
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; background: #fff; border: 1px solid var(--border, #F7F7F1); border-radius: 12px; padding: 16px 20px; margin-bottom: 24px; flex-wrap: wrap; box-shadow: 0 2px 10px rgba(10,10,10,0.02);">
            <form method="GET" action="{{ route('trial-balance-pl') }}" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <select name="range" onchange="this.form.submit()" style="padding: 8px 14px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px; font-weight: 600; color: #0A0A0A; outline: none; background: #F7F7F1;">
                    <option value="this_month" {{ $range == 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_month" {{ $range == 'last_month' ? 'selected' : '' }}>Last Month</option>
                    <option value="this_quarter" {{ $range == 'this_quarter' ? 'selected' : '' }}>This Quarter</option>
                    <option value="this_year" {{ $range == 'this_year' ? 'selected' : '' }}>This Financial Year</option>
                    <option value="custom" {{ $range == 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                </select>

                @if($range == 'custom')
                    <input type="date" name="from" value="{{ $from }}" style="padding: 7px 12px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px; font-weight: 600;">
                    <span style="color: #5B626B; font-size: 13px;">to</span>
                    <input type="date" name="to" value="{{ $to }}" style="padding: 7px 12px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px; font-weight: 600;">
                    <button type="submit" class="btn btn-blue" style="padding: 7px 14px; background: #C7FF2E; color: #0A0A0A; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">Apply</button>
                @endif
            </form>

            <div style="font-size: 13px; font-weight: 600; color: #5B626B;">
                Period: <span style="color: #0A0A0A; font-weight: 800;">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} — {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span>
            </div>
        </div>

        {{-- TAB SWITCHER --}}
        <div style="display: flex; gap: 8px; margin-bottom: 18px;">
            <button type="button" class="tab-btn active" id="tabPl" onclick="switchReportTab('pl')">
                <i class="ph ph-chart-line-up"></i> Profit &amp; Loss Statement
            </button>
            <button type="button" class="tab-btn" id="tabTb" onclick="switchReportTab('tb')">
                <i class="ph ph-scales"></i> Trial Balance Ledger
            </button>
        </div>

        {{-- P&L SECTION --}}
        <div id="plSection" class="rep-card">
            <div class="rep-card-header">
                <span>Profit &amp; Loss Statement</span>
                <span style="font-weight: 900; color: {{ $netProfit >= 0 ? '#15803d' : '#dc2626' }};">
                    Net Result: {{ $netProfit >= 0 ? 'Profit of ' : 'Loss of ' }} ₹{{ number_format(abs($netProfit), 2) }}
                </span>
            </div>
            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th>Account Group</th>
                            <th>Particulars</th>
                            <th style="text-align: right;">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="font-weight: 700; color: #0A0A0A;">Operating Revenue</td>
                            <td>Gross Sales Account (+)</td>
                            <td style="text-align: right; font-weight: 700; color: #16a34a;">₹{{ number_format($totalSales, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700; color: #0A0A0A;">Cost of Sales</td>
                            <td>Gross Cost of Purchases (-)</td>
                            <td style="text-align: right; font-weight: 700; color: #dc2626;">₹{{ number_format($totalPurchases, 2) }}</td>
                        </tr>
                        <tr style="background: #F7F7F1;">
                            <td style="font-weight: 800; color: #0A0A0A;">Trading Margin</td>
                            <td style="font-weight: 700;">Gross Profit Margin</td>
                            <td style="text-align: right; font-weight: 800; color: {{ $grossProfit >= 0 ? '#16a34a' : '#dc2626' }};">₹{{ number_format($grossProfit, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700; color: #0A0A0A;">Operating Overhead</td>
                            <td>General &amp; Operational Expenses (-)</td>
                            <td style="text-align: right; font-weight: 700; color: #0A0A0A;">₹{{ number_format($totalExpenses, 2) }}</td>
                        </tr>
                        @if($totalSalaries > 0)
                        <tr>
                            <td style="font-weight: 700; color: #0A0A0A;">Labor Costs</td>
                            <td>Disbursed Employee Salaries (-)</td>
                            <td style="text-align: right; font-weight: 700; color: #0A0A0A;">₹{{ number_format($totalSalaries, 2) }}</td>
                        </tr>
                        @endif
                        <tr style="background: {{ $netProfit >= 0 ? '#f0fdf4' : '#fef2f2' }}; border-top: 2px solid var(--border, #F7F7F1);">
                            <td style="font-weight: 900; color: #0A0A0A; font-size: 14px;">Net Result</td>
                            <td style="font-weight: 800; color: #0A0A0A; font-size: 14px;">Calculated Net Profit / (Loss)</td>
                            <td style="text-align: right; font-weight: 900; font-size: 15px; color: {{ $netProfit >= 0 ? '#15803d' : '#b91c1c' }};">
                                ₹{{ number_format($netProfit, 2) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TRIAL BALANCE SECTION --}}
        <div id="tbSection" class="rep-card" style="display: none;">
            <div class="rep-card-header">
                <span>Trial Balance Statement</span>
                <span style="color: #0A0A0A; font-weight: 800;">Total Dr: ₹{{ number_format($drTotal, 2) }} | Total Cr: ₹{{ number_format($crTotal, 2) }}</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th>Ledger Account Head</th>
                            <th style="text-align: right;">Debit (Dr) ₹</th>
                            <th style="text-align: right;">Credit (Cr) ₹</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="font-weight: 600;">Purchase Accounts</td>
                            <td style="text-align: right; font-weight: 600;">₹{{ number_format($totalPurchases, 2) }}</td>
                            <td style="text-align: right; color: #5B626B;">—</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 600;">Direct &amp; Operational Expenses</td>
                            <td style="text-align: right; font-weight: 600;">₹{{ number_format($totalExpenses, 2) }}</td>
                            <td style="text-align: right; color: #5B626B;">—</td>
                        </tr>
                        @if($totalSalaries > 0)
                        <tr>
                            <td style="font-weight: 600;">Salaries &amp; Labor Accounts</td>
                            <td style="text-align: right; font-weight: 600;">₹{{ number_format($totalSalaries, 2) }}</td>
                            <td style="text-align: right; color: #5B626B;">—</td>
                        </tr>
                        @endif
                        <tr>
                            <td style="font-weight: 600;">Sundry Debtors (Market Receivables)</td>
                            <td style="text-align: right; font-weight: 600; color: #16a34a;">₹{{ number_format($totReceivables, 2) }}</td>
                            <td style="text-align: right; color: #5B626B;">—</td>
                        </tr>
                        @if($netCash > 0)
                        <tr>
                            <td style="font-weight: 600;">Cash &amp; Bank Balances</td>
                            <td style="text-align: right; font-weight: 600; color: #0A0A0A;">₹{{ number_format($netCash, 2) }}</td>
                            <td style="text-align: right; color: #5B626B;">—</td>
                        </tr>
                        @endif
                        <tr>
                            <td style="font-weight: 600;">Sales Accounts</td>
                            <td style="text-align: right; color: #5B626B;">—</td>
                            <td style="text-align: right; font-weight: 600;">₹{{ number_format($totalSales, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 600;">Sundry Creditors (Market Payables)</td>
                            <td style="text-align: right; color: #5B626B;">—</td>
                            <td style="text-align: right; font-weight: 600; color: #dc2626;">₹{{ number_format($totPayables, 2) }}</td>
                        </tr>
                        @if($netCash < 0)
                        <tr>
                            <td style="font-weight: 600;">Bank Overdraft / Negative Cash Balance</td>
                            <td style="text-align: right; color: #5B626B;">—</td>
                            <td style="text-align: right; font-weight: 600; color: #dc2626;">₹{{ number_format(abs($netCash), 2) }}</td>
                        </tr>
                        @endif
                        <tr style="background: #F7F7F1; border-top: 2px solid var(--border, #C9D0D6);">
                            <td style="font-weight: 900; color: #0A0A0A; font-size: 14px;">Total Ledger Balance</td>
                            <td style="text-align: right; font-weight: 900; font-size: 14px; color: #0A0A0A;">₹{{ number_format($drTotal, 2) }}</td>
                            <td style="text-align: right; font-weight: 900; font-size: 14px; color: #0A0A0A;">₹{{ number_format($crTotal, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function switchReportTab(tab) {
    const tab1 = document.getElementById('tabPl');
    const tab2 = document.getElementById('tabTb');
    const sec1 = document.getElementById('plSection');
    const sec2 = document.getElementById('tbSection');

    if (tab === 'pl') {
        tab1.classList.add('active');
        tab2.classList.remove('active');
        sec1.style.display = 'block';
        sec2.style.display = 'none';
    } else {
        tab2.classList.add('active');
        tab1.classList.remove('active');
        sec2.style.display = 'block';
        sec1.style.display = 'none';
    }
}
</script>
@endpush
