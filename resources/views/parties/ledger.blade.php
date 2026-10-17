@extends('layouts.app', ['activePage' => 'partydetails'])

@section('title', 'Party Ledger Statement — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-book-open" style="color: #6366f1;"></i> Party Ledger Statement
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('parties') }}" style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;background:#f1f5f9;color:#475569;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;">
        <i class="ph ph-arrow-left"></i> Back to Parties
    </a>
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
        max-width: 1100px;
        margin: 0 auto;
        box-sizing: border-box;
    }

    .rep-card {
        background: #fff;
        border: 1px solid var(--border, #e2e8f0);
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(20,40,80,.05);
        overflow: hidden;
        margin-bottom: 24px;
        padding: 24px;
    }

    .metric-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    .metric-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 16px;
    }
    .metric-title {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }
    .metric-value {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
    }

    .rep-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }
    .rep-table th {
        background: #f8fafc;
        color: #475569;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 0.5px;
        padding: 12px 16px;
        text-align: left;
        border-bottom: 1px solid #e2e8f0;
    }
    .rep-table td {
        padding: 12px 16px;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
    }
    .rep-table tr:hover td {
        background: #f8fafc;
    }

    .form-input {
        padding: 9px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        outline: none;
        background: #fff;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">
        
        <!-- Filter Card -->
        <div class="rep-card">
            <form method="GET" action="{{ route('party-ledger') }}" style="display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end;">
                <div style="flex:1; min-width:240px;">
                    <label style="display:block; font-size:12px; font-weight:700; color:#475569; margin-bottom:6px; text-transform:uppercase;">Select Party</label>
                    <select name="party_id" class="form-input" style="width:100%;" onchange="this.form.submit()">
                        @foreach($parties as $p)
                            <option value="{{ $p->id }}" {{ ($selectedParty && $selectedParty->id == $p->id) ? 'selected' : '' }}>
                                {{ $p->party_name }} {{ $p->phone_number ? '('.$p->phone_number.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#475569; margin-bottom:6px; text-transform:uppercase;">From Date</label>
                    <input type="date" name="from" value="{{ $from }}" class="form-input">
                </div>

                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#475569; margin-bottom:6px; text-transform:uppercase;">To Date</label>
                    <input type="date" name="to" value="{{ $to }}" class="form-input">
                </div>

                <button type="submit" style="padding:10px 20px; background:#6366f1; color:#fff; border:none; border-radius:8px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                    <i class="ph ph-funnel"></i> Apply Filter
                </button>
            </form>
        </div>

        @if($selectedParty)
            <!-- Party Summary Header -->
            <div class="metric-grid">
                <div class="metric-box">
                    <div class="metric-title">Opening Balance</div>
                    <div class="metric-value">₹{{ number_format($openingBalance, 2) }}</div>
                </div>

                <div class="metric-box">
                    <div class="metric-title">Total Debit (Sales/Out)</div>
                    <div class="metric-value" style="color:#ef4444;">₹{{ number_format($totalDebit, 2) }}</div>
                </div>

                <div class="metric-box">
                    <div class="metric-title">Total Credit (Paid/Purch)</div>
                    <div class="metric-value" style="color:#10b981;">₹{{ number_format($totalCredit, 2) }}</div>
                </div>

                <div class="metric-box" style="background: #eef2ff; border-color: #c7d2fe;">
                    <div class="metric-title" style="color: #4338ca;">Closing Balance</div>
                    <div class="metric-value" style="color: #3730a3;">₹{{ number_format($closingBalance, 2) }}</div>
                </div>
            </div>

            <!-- Ledger Table -->
            <div class="rep-card" style="padding:0;">
                <div style="padding: 16px 24px; border-bottom: 1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="margin:0; font-size:16px; font-weight:700; color:#0f172a;">
                        Statement for {{ $selectedParty->party_name }}
                    </h3>
                    <span style="font-size:13px; color:#64748b;">Period: {{ \Carbon\Carbon::parse($from)->format('d M Y') }} to {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span>
                </div>

                <div style="overflow-x:auto;">
                    <table class="rep-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Voucher / Ref No.</th>
                                <th>Transaction Type</th>
                                <th style="text-align:right;">Debit (₹)</th>
                                <th style="text-align:right;">Credit (₹)</th>
                                <th style="text-align:right;">Running Balance (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="background:#f8fafc; font-weight:600;">
                                <td colspan="3">Opening Balance (as of {{ \Carbon\Carbon::parse($from)->format('d M Y') }})</td>
                                <td style="text-align:right;">-</td>
                                <td style="text-align:right;">-</td>
                                <td style="text-align:right;">₹{{ number_format($openingBalance, 2) }}</td>
                            </tr>
                            @forelse($transactions as $tx)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($tx['date'])->format('d M Y') }}</td>
                                    <td style="font-family:monospace; font-weight:600;">{{ $tx['voucher_no'] }}</td>
                                    <td>
                                        <span style="padding:4px 8px; border-radius:6px; font-size:12px; font-weight:600; 
                                            background: {{ $tx['debit'] > 0 ? '#fee2e2' : '#dcfce7' }};
                                            color: {{ $tx['debit'] > 0 ? '#b91c1c' : '#15803d' }};">
                                            {{ $tx['type'] }}
                                        </span>
                                    </td>
                                    <td style="text-align:right; color: {{ $tx['debit'] > 0 ? '#ef4444' : '#94a3b8' }}; font-weight:600;">
                                        {{ $tx['debit'] > 0 ? '₹'.number_format($tx['debit'], 2) : '-' }}
                                    </td>
                                    <td style="text-align:right; color: {{ $tx['credit'] > 0 ? '#10b981' : '#94a3b8' }}; font-weight:600;">
                                        {{ $tx['credit'] > 0 ? '₹'.number_format($tx['credit'], 2) : '-' }}
                                    </td>
                                    <td style="text-align:right; font-weight:700;">
                                        ₹{{ number_format($tx['running_balance'], 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align:center; padding:32px; color:#64748b;">
                                        No transactions recorded for this party within the selected date range.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="rep-card" style="text-align:center; padding:48px; color:#64748b;">
                <i class="ph ph-users" style="font-size:48px; color:#cbd5e1; margin-bottom:12px; display:block;"></i>
                <h3>No Party Selected or Found</h3>
                <p>Please create or select a party from the dropdown above to view their statement of ledger accounts.</p>
            </div>
        @endif

    </div>
</div>
@endsection
