@extends('layouts.app')

@section('title', 'Employee Advances Report — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-chart-bar" style="color: #0A0A0A;"></i> Employee Advances Statement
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
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        <!-- Header Actions & Filters -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
            <div>
                <a href="{{ route('advances-list') }}" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #5B626B; display: inline-flex; align-items: center; gap: 4px; margin-bottom: 4px;">
                    <i class="ph ph-arrow-left"></i> Back to Advances
                </a>
                <h1 style="font-size: 22px; font-weight: 800; color: #0A0A0A; margin: 0;">Employee Advances &amp; Recoveries Statement</h1>
                <p style="font-size: 13px; color: #5B626B; margin: 2px 0 0;">Employee-wise consolidated summary of advances, total recovered, and outstanding balance.</p>
            </div>

            <form method="GET" action="{{ route('advance-report') }}" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <select name="range" onchange="this.form.submit()" style="padding: 8px 12px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px; font-weight: 600; background: #fff; color: #5B626B;">
                    <option value="this_month" {{ $range == 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_month" {{ $range == 'last_month' ? 'selected' : '' }}>Last Month</option>
                    <option value="this_year" {{ $range == 'this_year' ? 'selected' : '' }}>This Year</option>
                </select>

                <select name="employee_id" onchange="this.form.submit()" style="padding: 8px 12px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px; font-weight: 600; background: #fff; color: #5B626B;">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ $employeeId == $emp->id ? 'selected' : '' }}>
                            {{ $emp->employee_name }}
                        </option>
                    @endforeach
                </select>

                <button type="button" onclick="window.print()" style="padding: 8px 14px; background: #F7F7F1; color: #5B626B; border: 1px solid #C9D0D6; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="ph ph-printer"></i> Print
                </button>
            </form>
        </div>

        <!-- Summary Totals -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
            <div class="rep-card" style="padding: 18px 20px; margin-bottom: 0;">
                <div style="font-size: 12px; font-weight: 700; color: #5B626B; text-transform: uppercase;">Total Advances Issued</div>
                <div style="font-size: 22px; font-weight: 800; color: #0A0A0A; margin-top: 4px;">
                    ₹{{ number_format($reportData->sum('total_given'), 2) }}
                </div>
            </div>

            <div class="rep-card" style="padding: 18px 20px; margin-bottom: 0;">
                <div style="font-size: 12px; font-weight: 700; color: #5B626B; text-transform: uppercase;">Total Recovered</div>
                <div style="font-size: 22px; font-weight: 800; color: #16a34a; margin-top: 4px;">
                    ₹{{ number_format($reportData->sum('total_recovered'), 2) }}
                </div>
            </div>

            <div class="rep-card" style="padding: 18px 20px; margin-bottom: 0;">
                <div style="font-size: 12px; font-weight: 700; color: #5B626B; text-transform: uppercase;">Total Outstanding</div>
                <div style="font-size: 22px; font-weight: 800; color: #ef4444; margin-top: 4px;">
                    ₹{{ number_format($reportData->sum('total_pending'), 2) }}
                </div>
            </div>
        </div>

        <!-- Report Table -->
        <div class="rep-card">
            <div class="rep-card-header">
                <span><i class="ph ph-users"></i> Staff Advance Balances ({{ $reportData->count() }} Employees)</span>
                <span style="font-size: 12px; color: #5B626B; font-weight: 600;">Period: {{ \Carbon\Carbon::parse($from)->format('d M Y') }} - {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span>
            </div>

            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Employee Name</th>
                            <th>Designation</th>
                            <th>Phone</th>
                            <th style="text-align: center;">Vouchers</th>
                            <th style="text-align: right;">Total Given</th>
                            <th style="text-align: right;">Total Recovered</th>
                            <th style="text-align: right;">Remaining Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reportData as $i => $row)
                        <tr>
                            <td style="color: #5B626B; font-weight: 600;">{{ $i + 1 }}</td>
                            <td style="font-weight: 700; color: #0A0A0A;">{{ $row->employee_name }}</td>
                            <td style="color: #5B626B;">{{ $row->designation ?: '—' }}</td>
                            <td style="color: #5B626B;">{{ $row->phone_number ?: '—' }}</td>
                            <td style="text-align: center; font-weight: 600; color: #0A0A0A;">{{ $row->advance_count }}</td>
                            <td style="text-align: right; font-weight: 700; color: #0A0A0A;">₹{{ number_format($row->total_given, 2) }}</td>
                            <td style="text-align: right; font-weight: 700; color: #16a34a;">₹{{ number_format($row->total_recovered, 2) }}</td>
                            <td style="text-align: right; font-weight: 800; color: {{ $row->total_pending > 0 ? '#ef4444' : '#16a34a' }};">
                                ₹{{ number_format(max(0, $row->total_pending), 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px; color: #5B626B;">
                                No employee advance records found for this period.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection
