@extends('layouts.app')

@section('title', 'Day Book & Cash Flow — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-book-open" style="color: #8b5cf6;"></i>
        <span>Day Book &amp; Cash Flow</span>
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

    .report-container {
        padding: 24px 28px 120px;
        max-width: 1250px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .report-container {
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
        margin-bottom: 12px;
        transition: color 0.15s;
    }
    .desktop-back-nav:hover {
        color: #8b5cf6;
    }

    /* Date Controller Bar */
    .day-ctrl-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 22px;
        flex-wrap: wrap;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .day-nav-group {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .day-nav-btn {
        padding: 8px 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 9px;
        font-weight: 700;
        font-size: 13px;
        text-decoration: none;
        color: #334155;
        background: #ffffff;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s;
    }
    .day-nav-btn:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .day-date-picker {
        padding: 8px 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 9px;
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
        outline: none;
        background: #f8fafc;
    }
    .day-date-picker:focus {
        border-color: #8b5cf6;
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.12);
    }

    /* KPI Pills */
    .kpi-pills-wrap {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .kpi-pill {
        padding: 6px 14px;
        border-radius: 9px;
        font-size: 12.5px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 700;
    }

    /* Section Cards */
    .rep-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        margin-bottom: 22px;
        overflow: hidden;
    }
    .rep-card-header {
        padding: 16px 20px;
        font-size: 14.5px;
        font-weight: 800;
        color: #0f172a;
        background: #ffffff;
        border-bottom: 1px solid #edf2f7;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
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
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        {{-- Desktop Back Navigation --}}
        <a href="{{ route('module.hub', 'daybook') }}" class="desktop-back-nav">
            <i class="ph-bold ph-arrow-left"></i> Day Book &amp; Cash Flow Hub
        </a>

        {{-- Date Navigation Header & Quick Summary Bar --}}
        <div class="day-ctrl-bar">
            <div class="day-nav-group">
                <a href="{{ route('day-book') }}?date={{ \Carbon\Carbon::parse($date)->subDay()->toDateString() }}" class="day-nav-btn">
                    <i class="ph-bold ph-caret-left"></i> Previous Day
                </a>
                <input type="date" value="{{ $date }}" onchange="location.href='{{ route('day-book') }}?date='+this.value" class="day-date-picker">
                <a href="{{ route('day-book') }}?date={{ \Carbon\Carbon::parse($date)->addDay()->toDateString() }}" class="day-nav-btn">
                    Next Day <i class="ph-bold ph-caret-right"></i>
                </a>
            </div>

            {{-- Daily Summary KPIs --}}
            <div class="kpi-pills-wrap">
                <div class="kpi-pill" style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534;">
                    <span>Sales:</span>
                    <strong style="color: #15803d; font-size: 13.5px;">₹{{ number_format($totalSales, 2) }}</strong>
                </div>
                <div class="kpi-pill" style="background: #fff1f2; border: 1px solid #fecdd3; color: #991b1b;">
                    <span>Purchases:</span>
                    <strong style="color: #e11d48; font-size: 13.5px;">₹{{ number_format($totalPurchases, 2) }}</strong>
                </div>
                <div class="kpi-pill" style="background: #fffbeb; border: 1px solid #fef3c7; color: #92400e;">
                    <span>Expenses:</span>
                    <strong style="color: #d97706; font-size: 13.5px;">₹{{ number_format($totalExpenses, 2) }}</strong>
                </div>
                <div class="kpi-pill" style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af;">
                    <span>Net Inflow:</span>
                    <strong style="color: #2563eb; font-size: 13.5px;">₹{{ number_format($totalIn, 2) }}</strong>
                </div>
            </div>
        </div>

        {{-- Sections --}}
        @php
            $sections = [
                ['Sales Invoices', $sales, 'invoice_number', 'total_amount', '#16a34a', 'ph-bold ph-receipt'],
                ['Purchase Bills', $purchases, 'bill_number', 'total_amount', '#dc2626', 'ph-bold ph-shopping-cart'],
                ['Payments Received (In)', $paymentsIn, 'receipt_no', 'total_received', '#2563eb', 'ph-bold ph-arrow-down-left'],
                ['Payments Made (Out)', $paymentsOut, 'receipt_no', 'total_amount', '#7c3aed', 'ph-bold ph-arrow-up-right'],
                ['Expenses', $expenses, 'expense_no', 'total_amount', '#d97706', 'ph-bold ph-coins'],
                ['Credit Notes (Sales Returns)', $creditNotes, 'return_no', 'total_amount', '#ea580c', 'ph-bold ph-arrow-u-down-left'],
                ['Debit Notes (Purchase Returns)', $debitNotes, 'return_no', 'total_amount', '#059669', 'ph-bold ph-arrow-u-up-right'],
            ];
            $hasAnyTransactions = false;
        @endphp

        @foreach($sections as [$label, $rows, $refField, $amtField, $color, $icon])
            @if($rows->isNotEmpty())
                @php $hasAnyTransactions = true; @endphp
                <div class="rep-card">
                    <div class="rep-card-header">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <i class="{{ $icon }}" style="color: {{ $color }}; font-size: 18px;"></i>
                            <span>{{ $label }} ({{ $rows->count() }})</span>
                        </div>
                        <span style="color: {{ $color }}; font-weight: 800; font-size: 14.5px;">
                            Total: ₹{{ number_format($rows->sum($amtField), 2) }}
                        </span>
                    </div>
                    <div style="overflow-x: auto;">
                        <table class="rep-tbl">
                            <thead>
                                <tr>
                                    <th>Ref / Bill #</th>
                                    <th>Party / Beneficiary</th>
                                    <th>Payment Mode</th>
                                    <th style="text-align: right;">Amount (₹)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $r)
                                    <tr>
                                        <td style="font-weight: 800; color: #0f172a;">{{ $r->{$refField} ?: ('#' . $r->id) }}</td>
                                        <td style="color: #334155; font-weight: 600;">{{ $r->party?->party_name ?? ($r->category?->category_name ?? 'Cash / General') }}</td>
                                        <td>
                                            <span style="background: #f1f5f9; color: #475569; padding: 2px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700;">
                                                {{ ucfirst($r->payment_type ?? 'Cash') }}
                                            </span>
                                        </td>
                                        <td style="text-align: right; font-weight: 800; color: {{ $color }};">
                                            ₹{{ number_format($r->{$amtField}, 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endforeach

        @if(!$hasAnyTransactions)
            <div class="rep-card" style="padding: 60px 20px; text-align: center; color: #64748b;">
                <i class="ph-duotone ph-book-open" style="font-size: 48px; color: #cbd5e1; display: block; margin-bottom: 12px;"></i>
                <h3 style="margin: 0 0 6px 0; color: #0f172a; font-size: 17px; font-weight: 800;">No transactions recorded</h3>
                <p style="margin: 0; font-size: 13.5px; color: #64748b;">There are no recorded sales, purchases, payments, or expenses on {{ \Carbon\Carbon::parse($date)->format('d M Y') }}.</p>
            </div>
        @endif

    </div>
</div>
@endsection
