@extends('layouts.app')

@section('title', 'Customer & Vendor Aging Report — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-hourglass-high" style="color: #ef4444;"></i> Customer &amp; Vendor Aging Report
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

        {{-- TAB SWITCHER --}}
        <div style="display: flex; gap: 8px; margin-bottom: 20px;">
            <button type="button" class="tab-btn active" id="tabCust" onclick="switchAgingTab('cust')">
                <i class="ph ph-users"></i> Customer Aging (Receivables)
            </button>
            <button type="button" class="tab-btn" id="tabVend" onclick="switchAgingTab('vend')">
                <i class="ph ph-storefront"></i> Vendor Aging (Payables)
            </button>
        </div>

        {{-- CUSTOMER AGING SECTION --}}
        <div id="custSection" class="rep-card">
            <div class="rep-card-header">
                <span>Customer Overdue Dues by Age Bracket</span>
                <span style="color: #15803d; font-weight: 800;">Total Outstanding: ₹{{ number_format($totCustTotal, 2) }}</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th>Customer Name</th>
                            <th>Phone</th>
                            <th style="text-align: right;">0–30 Days</th>
                            <th style="text-align: right;">31–60 Days</th>
                            <th style="text-align: right;">61–90 Days</th>
                            <th style="text-align: right; color: #dc2626;">90+ Days</th>
                            <th style="text-align: right;">Total Due (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customerAging as $c)
                            <tr>
                                <td style="font-weight: 700; color: #0A0A0A;">{{ $c['party_name'] }}</td>
                                <td style="color: #5B626B;">{{ $c['phone_number'] ?: '—' }}</td>
                                <td style="text-align: right; font-weight: 600;">{{ $c['b0_30'] > 0 ? ('₹' . number_format($c['b0_30'], 2)) : '—' }}</td>
                                <td style="text-align: right; font-weight: 600; color: #0A0A0A;">{{ $c['b31_60'] > 0 ? ('₹' . number_format($c['b31_60'], 2)) : '—' }}</td>
                                <td style="text-align: right; font-weight: 600; color: #0A0A0A;">{{ $c['b61_90'] > 0 ? ('₹' . number_format($c['b61_90'], 2)) : '—' }}</td>
                                <td style="text-align: right; font-weight: 700; color: #dc2626;">{{ $c['b90_plus'] > 0 ? ('₹' . number_format($c['b90_plus'], 2)) : '—' }}</td>
                                <td style="text-align: right; font-weight: 800; color: #0A0A0A;">₹{{ number_format($c['total'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 40px; text-align: center; color: #5B626B;">No customers currently have overdue balances.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(!empty($customerAging))
                    <tfoot>
                        <tr style="background: #F7F7F1; font-weight: 800; border-top: 2px solid var(--border, #C9D0D6);">
                            <td colspan="2">Total Receivables</td>
                            <td style="text-align: right;">₹{{ number_format($totCust0_30, 2) }}</td>
                            <td style="text-align: right; color: #0A0A0A;">₹{{ number_format($totCust31_60, 2) }}</td>
                            <td style="text-align: right; color: #0A0A0A;">₹{{ number_format($totCust61_90, 2) }}</td>
                            <td style="text-align: right; color: #dc2626;">₹{{ number_format($totCust90Plus, 2) }}</td>
                            <td style="text-align: right; color: #0A0A0A;">₹{{ number_format($totCustTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

        {{-- VENDOR AGING SECTION --}}
        <div id="vendSection" class="rep-card" style="display: none;">
            <div class="rep-card-header">
                <span>Vendor Outstanding Payables by Age Bracket</span>
                <span style="color: #dc2626; font-weight: 800;">Total Payables: ₹{{ number_format($totVendTotal, 2) }}</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th>Supplier Name</th>
                            <th>Phone</th>
                            <th style="text-align: right;">0–30 Days</th>
                            <th style="text-align: right;">31–60 Days</th>
                            <th style="text-align: right;">61–90 Days</th>
                            <th style="text-align: right; color: #dc2626;">90+ Days</th>
                            <th style="text-align: right;">Total Due (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vendorAging as $v)
                            <tr>
                                <td style="font-weight: 700; color: #0A0A0A;">{{ $v['party_name'] }}</td>
                                <td style="color: #5B626B;">{{ $v['phone_number'] ?: '—' }}</td>
                                <td style="text-align: right; font-weight: 600;">{{ $v['b0_30'] > 0 ? ('₹' . number_format($v['b0_30'], 2)) : '—' }}</td>
                                <td style="text-align: right; font-weight: 600; color: #0A0A0A;">{{ $v['b31_60'] > 0 ? ('₹' . number_format($v['b31_60'], 2)) : '—' }}</td>
                                <td style="text-align: right; font-weight: 600; color: #0A0A0A;">{{ $v['b61_90'] > 0 ? ('₹' . number_format($v['b61_90'], 2)) : '—' }}</td>
                                <td style="text-align: right; font-weight: 700; color: #dc2626;">{{ $v['b90_plus'] > 0 ? ('₹' . number_format($v['b90_plus'], 2)) : '—' }}</td>
                                <td style="text-align: right; font-weight: 800; color: #0A0A0A;">₹{{ number_format($v['total'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 40px; text-align: center; color: #5B626B;">No supplier payables currently overdue.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(!empty($vendorAging))
                    <tfoot>
                        <tr style="background: #F7F7F1; font-weight: 800; border-top: 2px solid var(--border, #C9D0D6);">
                            <td colspan="2">Total Payables</td>
                            <td style="text-align: right;">₹{{ number_format($totVend0_30, 2) }}</td>
                            <td style="text-align: right; color: #0A0A0A;">₹{{ number_format($totVend31_60, 2) }}</td>
                            <td style="text-align: right; color: #0A0A0A;">₹{{ number_format($totVend61_90, 2) }}</td>
                            <td style="text-align: right; color: #dc2626;">₹{{ number_format($totVend90Plus, 2) }}</td>
                            <td style="text-align: right; color: #0A0A0A;">₹{{ number_format($totVendTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function switchAgingTab(tab) {
    const tab1 = document.getElementById('tabCust');
    const tab2 = document.getElementById('tabVend');
    const sec1 = document.getElementById('custSection');
    const sec2 = document.getElementById('vendSection');

    if (tab === 'cust') {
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
