@extends('layouts.app', ['activePage' => 'partydetails'])

@section('title', 'Customer Credit Rating — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-shield-check" style="color: #0A0A0A;"></i> Customer Credit Rating & Risk Optimizer
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('parties') }}" style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;background:#F7F7F1;color:#5B626B;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;">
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
        border: 1px solid var(--border, #F7F7F1);
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(10,10,10,0.03);
        overflow: hidden;
        margin-bottom: 24px;
        padding: 24px;
    }

    .metric-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    .metric-box {
        background: #F7F7F1;
        border: 1px solid #F7F7F1;
        border-radius: 10px;
        padding: 16px;
    }
    .metric-title {
        font-size: 11px;
        font-weight: 700;
        color: #5B626B;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }
    .metric-value {
        font-size: 20px;
        font-weight: 800;
        color: #0A0A0A;
    }

    .rep-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }
    .rep-table th {
        background: #F7F7F1;
        color: #5B626B;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 0.5px;
        padding: 12px 16px;
        text-align: left;
        border-bottom: 1px solid #F7F7F1;
    }
    .rep-table td {
        padding: 14px 16px;
        border-bottom: 1px solid #F7F7F1;
        color: #0A0A0A;
    }
    .rep-table tr:hover td {
        background: #F7F7F1;
    }

    .form-input {
        padding: 9px 12px;
        border: 1px solid #C9D0D6;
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

        <!-- Top Overview Banner -->
        <div class="metric-grid">
            <div class="metric-box">
                <div class="metric-title">Total Customers Rated</div>
                <div class="metric-value">{{ $totalScored }}</div>
            </div>

            <div class="metric-box" style="background:#f0fdf4; border-color:#bbf7d0;">
                <div class="metric-title" style="color:#166534;">Average Portfolio Score</div>
                <div class="metric-value" style="color:#15803d;">{{ $avgScore }} / 850</div>
            </div>

            <div class="metric-box" style="background:#F7F7F1; border-color:#fecaca;">
                <div class="metric-title" style="color:#991b1b;">High Risk Customers</div>
                <div class="metric-value" style="color:#dc2626;">{{ $highRiskCount }}</div>
            </div>
        </div>

        <!-- Filter / Search Card -->
        <div class="rep-card" style="padding:16px 24px;">
            <form method="GET" action="{{ route('customer-credit-score') }}" style="display:flex; gap:12px; align-items:center;">
                <div style="flex:1;">
                    <input type="text" name="search" value="{{ $search }}" class="form-input" style="width:100%;" placeholder="Search customer by name or phone...">
                </div>
                <button type="submit" style="padding:10px 20px; background:#C7FF2E; color:#0A0A0A; border:none; border-radius:8px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                    <i class="ph ph-magnifying-glass"></i> Search
                </button>
            </form>
        </div>

        <!-- Customer Rating Table -->
        <div class="rep-card" style="padding:0;">
            <div style="padding: 16px 24px; border-bottom: 1px solid #F7F7F1; display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0; font-size:16px; font-weight:700; color:#0A0A0A;">
                    Customer Credit Evaluation Scoreboard
                </h3>
                <span style="font-size:12px; color:#5B626B; font-weight:600;">Scale: 300 (High Risk) - 850 (Excellent)</span>
            </div>

            <div style="overflow-x:auto;">
                <table class="rep-table">
                    <thead>
                        <tr>
                            <th>Customer Name</th>
                            <th style="text-align:center;">Credit Score</th>
                            <th>Rating Grade</th>
                            <th style="text-align:right;">Sales Vol.</th>
                            <th style="text-align:right;">Unpaid Receivables</th>
                            <th style="text-align:right;">Credit Limit</th>
                            <th>AI Recommendation</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($partyScores as $ps)
                            <tr>
                                <td>
                                    <div style="font-weight:700; color:#0A0A0A;">{{ $ps['party']->party_name }}</div>
                                    <div style="font-size:12px; color:#5B626B;">{{ $ps['party']->phone_number ?? 'No phone' }}</div>
                                </td>

                                <td style="text-align:center;">
                                    <div style="display:inline-block; padding:4px 12px; border-radius:20px; font-weight:800; font-size:15px; color:#fff; background: {{ $ps['badge_bg'] }}; min-width:50px;">
                                        {{ $ps['score'] }}
                                    </div>
                                </td>

                                <td>
                                    <span style="font-weight:700; color: {{ $ps['badge_bg'] }}; font-size:13px;">
                                        {{ $ps['grade'] }}
                                    </span>
                                </td>

                                <td style="text-align:right; font-weight:600;">
                                    ₹{{ number_format($ps['total_sales'], 2) }}
                                    <div style="font-size:11px; color:#5B626B;">{{ $ps['sales_count'] }} invoices</div>
                                </td>

                                <td style="text-align:right; font-weight:700; color: {{ $ps['receivable'] > 0 ? '#ef4444' : '#10b981' }};">
                                    ₹{{ number_format($ps['receivable'], 2) }}
                                </td>

                                <td style="text-align:right; font-weight:600;">
                                    @if($ps['limit_type'] === 'custom' && $ps['credit_limit'] > 0)
                                        ₹{{ number_format($ps['credit_limit'], 2) }}
                                    @else
                                        <span style="color:#5B626B; font-size:12px;">No Limit</span>
                                    @endif
                                </td>

                                <td style="font-size:12.5px; color:#5B626B;">
                                    {{ $ps['recommendation'] }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align:center; padding:32px; color:#5B626B;">
                                    No customer records found matching your search.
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
