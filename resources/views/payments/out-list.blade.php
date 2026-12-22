@extends('layouts.app')

@section('title', 'Payment-Out — Successworks')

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
        background: #F7F7F1;
    }

    .report-container {
        padding: 20px 24px 100px;
        max-width: 1200px;
        margin: 0 auto;
        box-sizing: border-box;
    }

    /* Top Bar */
    .pay-top-bar {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: space-between !important;
        margin-bottom: 16px !important;
        flex-wrap: wrap !important;
        gap: 12px !important;
    }

    .pay-top-left {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 12px !important;
    }

    .pay-screen-title {
        font-size: 20px !important;
        font-weight: 800 !important;
        color: #0A0A0A !important;
        margin: 0 !important;
    }

    .btn-dash {
        padding: 6px 14px !important;
        border-radius: 6px !important;
        border: 1px solid #C9D0D6 !important;
        background: #fff !important;
        color: #0A0A0A !important;
        font-size: 12.5px !important;
        font-weight: 700 !important;
        text-decoration: none !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 4px !important;
        box-shadow: 0 1px 2px rgba(10,10,10,0.03) !important;
    }

    .pay-top-right-group {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 12px !important;
    }

    .btn-add-primary-out {
        background: #C7FF2E !important;
        color: #0A0A0A !important;
        border: none !important;
        height: 36px !important;
        padding: 0 18px !important;
        border-radius: 8px !important;
        font-size: 13px !important;
        font-weight: 800 !important;
        text-decoration: none !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        box-shadow: 0 2px 6px rgba(10,10,10,0.15) !important;
        white-space: nowrap !important;
    }

    .pay-top-actions {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 8px !important;
    }

    .btn-icon-action {
        height: 36px !important;
        padding: 0 14px !important;
        background: #fff !important;
        border: 1px solid #C9D0D6 !important;
        color: #5B626B !important;
        border-radius: 8px !important;
        font-size: 12.5px !important;
        font-weight: 700 !important;
        cursor: pointer !important;
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        white-space: nowrap !important;
        box-shadow: 0 1px 2px rgba(10,10,10,0.02) !important;
    }

    /* Filter Bar - SINGLE HORIZONTAL ROW */
    .pay-filter-card {
        background: #fff !important;
        border: 1px solid #F7F7F1 !important;
        border-radius: 10px !important;
        padding: 10px 16px !important;
        margin-bottom: 20px !important;
        box-shadow: 0 1px 3px rgba(10,10,10,0.01) !important;
    }

    .pay-filter-form {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 10px !important;
        flex-wrap: nowrap !important;
        overflow-x: auto !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }

    .pay-filter-label {
        font-size: 13px !important;
        font-weight: 600 !important;
        color: #5B626B !important;
        white-space: nowrap !important;
        flex-shrink: 0 !important;
    }

    .pay-filter-select {
        width: auto !important;
        min-width: 130px !important;
        max-width: 180px !important;
        height: 38px !important;
        padding: 0 12px !important;
        border: 1px solid #C9D0D6 !important;
        border-radius: 8px !important;
        font-size: 13px !important;
        color: #0A0A0A !important;
        background: #fff !important;
        outline: none !important;
        flex-shrink: 0 !important;
        box-sizing: border-box !important;
        display: inline-block !important;
    }

    .pay-filter-input.date-input {
        width: 140px !important;
        height: 38px !important;
        padding: 0 10px !important;
        border: 1px solid #C9D0D6 !important;
        border-radius: 8px !important;
        font-size: 13px !important;
        color: #0A0A0A !important;
        background: #fff !important;
        outline: none !important;
        flex-shrink: 0 !important;
        box-sizing: border-box !important;
        display: inline-block !important;
    }

    .to-label {
        font-size: 12.5px !important;
        color: #5B626B !important;
        font-weight: 600 !important;
        white-space: nowrap !important;
        flex-shrink: 0 !important;
    }

    .pay-filter-input.search-input {
        flex: 1 1 auto !important;
        min-width: 180px !important;
        height: 38px !important;
        padding: 0 12px !important;
        border: 1px solid #C9D0D6 !important;
        border-radius: 8px !important;
        font-size: 13px !important;
        color: #0A0A0A !important;
        background: #fff !important;
        outline: none !important;
        box-sizing: border-box !important;
        display: inline-block !important;
    }

    /* Main Table Container */
    .pay-table-card {
        background: #fff !important;
        border: 1px solid #F7F7F1 !important;
        border-radius: 12px !important;
        box-shadow: 0 4px 16px rgba(10,10,10,0.02) !important;
        overflow: hidden !important;
        min-height: 340px !important;
        display: flex !important;
        flex-direction: column !important;
    }

    /* Empty State Styling */
    .pay-empty-state {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 60px 20px !important;
        text-align: center !important;
        flex: 1 !important;
    }

    .pay-empty-icon {
        width: 56px !important;
        height: 56px !important;
        background: #EEFBC9 !important;
        border-radius: 50% !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 28px !important;
        margin-bottom: 14px !important;
    }

    .pay-empty-title {
        font-size: 15px !important;
        font-weight: 800 !important;
        color: #0A0A0A !important;
        margin: 0 0 4px 0 !important;
    }

    .pay-empty-sub {
        font-size: 12.5px !important;
        color: #5B626B !important;
        margin: 0 0 16px 0 !important;
    }

    /* Table styling */
    .pay-table {
        width: 100% !important;
        border-collapse: collapse !important;
        font-size: 13px !important;
        text-align: left !important;
    }

    .pay-table th {
        background: #F7F7F1 !important;
        padding: 12px 16px !important;
        font-size: 11px !important;
        font-weight: 800 !important;
        color: #5B626B !important;
        text-transform: uppercase !important;
        letter-spacing: 0.5px !important;
        border-bottom: 1px solid #F7F7F1 !important;
    }

    .pay-table td {
        padding: 12px 16px !important;
        border-bottom: 1px solid #F7F7F1 !important;
        color: #5B626B !important;
    }

    .pay-card-footer {
        padding: 14px 20px !important;
        border-top: 1px solid #F7F7F1 !important;
        font-size: 13.5px !important;
        font-weight: 700 !important;
        color: #0A0A0A !important;
        background: #fff !important;
    }

    .pay-card-footer .total-val {
        color: #16a34a !important;
        font-weight: 800 !important;
    }

    .action-menu-btn {
        background: none;
        border: none;
        font-size: 18px;
        color: #5B626B;
        cursor: pointer;
        padding: 4px 8px;
        border-radius: 4px;
    }

    .action-menu-btn:hover {
        background: #F7F7F1;
        color: #0A0A0A;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        @if(session('success'))
            <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 16px; border-radius: 8px; font-size: 13.5px; font-weight: 600; margin-bottom: 16px; display: flex; align-items: center; gap: 8px;">
                <i class="ph ph-check-circle" style="font-size: 18px;"></i>
                {{ session('success') }}
            </div>
        @endif

        <!-- Top Bar -->
        <div class="pay-top-bar">
            <div class="pay-top-left">
                <h1 class="pay-screen-title">Payment-Out</h1>
                <a href="{{ route('dashboard') }}" class="btn-dash">← Dashboard</a>
            </div>

            <div class="pay-top-right-group">
                <a href="{{ route('payment-out-new') }}" class="btn-add-primary-out">
                    + Add Payment-Out
                </a>

                <div class="pay-top-actions">
                    <button type="button" class="btn-icon-action" onclick="window.print()">
                        <i class="ph ph-file-xls" style="color: #16a34a; font-size: 16px;"></i> Excel
                    </button>
                    <button type="button" class="btn-icon-action" onclick="window.print()">
                        <i class="ph ph-printer" style="font-size: 16px;"></i> Print
                    </button>
                </div>
            </div>
        </div>

        <!-- Filter Bar - Clean Single Row -->
        <div class="pay-filter-card">
            <form method="GET" action="{{ route('payment-out-list') }}" class="pay-filter-form">
                <span class="pay-filter-label">Filter by :</span>

                <select name="date_filter" class="pay-filter-select" onchange="this.form.submit()">
                    <option value="This Month" {{ ($dateFilter ?? 'This Month') == 'This Month' ? 'selected' : '' }}>This Month</option>
                    <option value="Today" {{ ($dateFilter ?? '') == 'Today' ? 'selected' : '' }}>Today</option>
                    <option value="This Week" {{ ($dateFilter ?? '') == 'This Week' ? 'selected' : '' }}>This Week</option>
                    <option value="This Quarter" {{ ($dateFilter ?? '') == 'This Quarter' ? 'selected' : '' }}>This Quarter</option>
                    <option value="This Year" {{ ($dateFilter ?? '') == 'This Year' ? 'selected' : '' }}>This Year</option>
                </select>

                <select name="firm" class="pay-filter-select" onchange="this.form.submit()">
                    @if(isset($userCompanies))
                        @foreach($userCompanies as $c)
                            <option value="{{ $c->id }}" {{ ($firm ?? '') == $c->id ? 'selected' : '' }}>
                                {{ $c->company_name }}
                            </option>
                        @endforeach
                    @else
                        <option value="all">All Firms</option>
                    @endif
                </select>

                <input type="date" name="start_date" value="{{ $startDate ?? date('Y-m-01') }}" class="pay-filter-input date-input">
                <span class="to-label">To</span>
                <input type="date" name="end_date" value="{{ $endDate ?? date('Y-m-t') }}" class="pay-filter-input date-input">

                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search Party" class="pay-filter-input search-input" oninput="this.form.submit()">
            </form>
        </div>

        <!-- Main Content Card -->
        <div class="pay-table-card">
            @if(isset($payments) && $payments->count() > 0)
                <table class="pay-table">
                    <thead>
                        <tr>
                            <th style="width: 30px;"><input type="checkbox"></th>
                            <th style="width: 40px;"># ▽</th>
                            <th>DATE ▽</th>
                            <th>RECEIPT NO. ▽</th>
                            <th>PARTY NAME ▽</th>
                            <th>TYPE ▽</th>
                            <th style="text-align: right;">PAID AMOUNT ▽</th>
                            <th style="width: 40px; text-align: center;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $idx => $p)
                            <tr style="cursor: pointer;" onclick="location.href='{{ route('payment-out-new', ['id' => $p->id]) }}'">
                                <td onclick="event.stopPropagation()"><input type="checkbox"></td>
                                <td style="color: #5B626B; font-weight: 600;">{{ $idx + 1 }}</td>
                                <td>{{ \Carbon\Carbon::parse($p->payment_date)->format('d/m/Y') }}</td>
                                <td style="font-weight: 600; color: #0A0A0A;">{{ $p->receipt_no ?? ($p->id) }}</td>
                                <td style="font-weight: 700; color: #0A0A0A;">{{ $p->party->party_name ?? '—' }}</td>
                                <td style="color: #5B626B;">{{ $p->payment_type ?? 'Cash' }}</td>
                                <td style="text-align: right; font-weight: 700; color: #0A0A0A;">
                                    ₹{{ number_format($p->total_amount ?? 0, 2) }}
                                </td>
                                <td style="text-align: center;" onclick="event.stopPropagation()">
                                    <a href="{{ route('payment-out-new', ['id' => $p->id]) }}" class="action-menu-btn" title="Edit">⋮</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="pay-card-footer">
                    Total Paid: <span class="total-val">₹{{ number_format($totalPaid ?? 0, 2) }}</span>
                </div>
                @if($payments->hasPages())
                    <div style="padding: 12px 16px;">
                        {{ $payments->links() }}
                    </div>
                @endif
            @else
                <!-- Empty State -->
                <div class="pay-empty-state">
                    <div class="pay-empty-icon">
                        <i class="ph ph-money ui-ico" aria-hidden="true"></i> 
                    </div>
                    <h3 class="pay-empty-title">No Transactions to show</h3>
                    <p class="pay-empty-sub">You haven't recorded any payments yet.</p>
                    <a href="{{ route('payment-out-new') }}" class="btn-add-primary-out">
                        + Add Payment-Out
                    </a>
                </div>
            @endif
        </div>

    </div>
</div>
@endsection
