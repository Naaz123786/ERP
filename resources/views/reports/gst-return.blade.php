@extends('layouts.app')

@section('title', 'GSTR-1 & GSTR-3B Tax Return Summary — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-receipt" style="color: #eab308;"></i> GSTR-1 &amp; GSTR-3B Tax Return Summary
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
        padding: 11px 16px;
        font-weight: 700;
        color: #5B626B;
        font-size: 11.5px;
        text-transform: uppercase;
        border-bottom: 1px solid #F7F7F1;
        text-align: left;
    }
    .rep-tbl td {
        padding: 11px 16px;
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
            <form method="GET" action="{{ route('gst-return-summary') }}" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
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

        {{-- GSTR-3B KPI SUMMARY BOX --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-bottom: 24px;">
            <div class="rep-card" style="padding: 18px 20px; margin-bottom: 0;">
                <div style="font-size: 12px; font-weight: 700; color: #5B626B; text-transform: uppercase;">Total Outward Tax (Sales)</div>
                <div style="font-size: 22px; font-weight: 900; color: #15803d; margin-top: 6px;">₹{{ number_format($salesTax, 2) }}</div>
                <div style="font-size: 12px; color: #5B626B; margin-top: 4px;">Taxable Base: ₹{{ number_format($salesTaxable, 2) }}</div>
            </div>
            <div class="rep-card" style="padding: 18px 20px; margin-bottom: 0;">
                <div style="font-size: 12px; font-weight: 700; color: #5B626B; text-transform: uppercase;">Eligible Input Credit (ITC)</div>
                <div style="font-size: 22px; font-weight: 900; color: #0A0A0A; margin-top: 6px;">₹{{ number_format($purchTax, 2) }}</div>
                <div style="font-size: 12px; color: #5B626B; margin-top: 4px;">Purchases Base: ₹{{ number_format($purchTaxable, 2) }}</div>
            </div>
            <div class="rep-card" style="padding: 18px 20px; margin-bottom: 0; background: {{ $netTaxPayable > 0 ? '#fff7ed' : '#f0fdf4' }}; border-color: {{ $netTaxPayable > 0 ? '#fed7aa' : '#bbf7d0' }};">
                <div style="font-size: 12px; font-weight: 700; color: {{ $netTaxPayable > 0 ? '#9a3412' : '#166534' }}; text-transform: uppercase;">
                    {{ $netTaxPayable > 0 ? 'Net GST Payable' : 'Excess Input Credit (ITC)' }}
                </div>
                <div style="font-size: 22px; font-weight: 900; color: {{ $netTaxPayable > 0 ? '#c2410c' : '#15803d' }}; margin-top: 6px;">
                    ₹{{ number_format($netTaxPayable > 0 ? $netTaxPayable : $excessItc, 2) }}
                </div>
                <div style="font-size: 12px; color: #5B626B; margin-top: 4px;">GSTR-3B Net Liability</div>
            </div>
        </div>

        {{-- TAB SWITCHER --}}
        <div style="display: flex; gap: 8px; margin-bottom: 16px;">
            <button type="button" class="tab-btn active" id="tabGstr1" onclick="switchGstTab('gstr1')">
                <i class="ph ph-file-arrow-up"></i> GSTR-1 Sales Report ({{ $sales->count() }})
            </button>
            <button type="button" class="tab-btn" id="tabGstr2" onclick="switchGstTab('gstr2')">
                <i class="ph ph-file-arrow-down"></i> GSTR-2 Purchase ITC ({{ $purchases->count() }})
            </button>
        </div>

        {{-- GSTR-1 SECTION --}}
        <div id="gstr1Section" class="rep-card">
            <div class="rep-card-header">
                <span>GSTR-1 Outward Supplies Summary</span>
                <span style="color: #15803d; font-weight: 800;">Total Taxable: ₹{{ number_format($salesTaxable, 2) }} | Total Tax: ₹{{ number_format($salesTax, 2) }}</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th>Invoice Date</th>
                            <th>Invoice #</th>
                            <th>Customer Name</th>
                            <th>GSTIN</th>
                            <th style="text-align: right;">Taxable Amount</th>
                            <th style="text-align: right;">Tax Amount</th>
                            <th style="text-align: right;">Total Invoice Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sales as $s)
                            @php
                                $tax = (float)($s->tax_total ?? 0);
                                $tot = (float)($s->total_amount ?? 0);
                                $taxable = $tot - $tax;
                            @endphp
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($s->invoice_date)->format('d M Y') }}</td>
                                <td style="font-weight: 700; color: #0A0A0A;">{{ $s->invoice_number ?: ('INV-' . $s->id) }}</td>
                                <td style="font-weight: 600; color: #5B626B;">{{ $s->party?->party_name ?? 'Cash Customer' }}</td>
                                <td style="color: #5B626B; font-family: monospace;">{{ $s->party?->gstin ?: 'Unregistered' }}</td>
                                <td style="text-align: right; font-weight: 600;">₹{{ number_format($taxable, 2) }}</td>
                                <td style="text-align: right; font-weight: 700; color: #16a34a;">₹{{ number_format($tax, 2) }}</td>
                                <td style="text-align: right; font-weight: 800; color: #0A0A0A;">₹{{ number_format($tot, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 40px; text-align: center; color: #5B626B;">No outward sales invoices recorded in this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- GSTR-2 SECTION --}}
        <div id="gstr2Section" class="rep-card" style="display: none;">
            <div class="rep-card-header">
                <span>GSTR-2 Inward Supplies (ITC Input Credit)</span>
                <span style="color: #0A0A0A; font-weight: 800;">Total Taxable: ₹{{ number_format($purchTaxable, 2) }} | Total ITC: ₹{{ number_format($purchTax, 2) }}</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th>Bill Date</th>
                            <th>Bill #</th>
                            <th>Supplier Name</th>
                            <th>GSTIN</th>
                            <th style="text-align: right;">Taxable Amount</th>
                            <th style="text-align: right;">Input Tax (ITC)</th>
                            <th style="text-align: right;">Total Bill Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $p)
                            @php
                                $tax = (float)($p->tax_total ?? 0);
                                $tot = (float)($p->total_amount ?? 0);
                                $taxable = (float)($p->subtotal ?? ($tot - $tax));
                            @endphp
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($p->bill_date)->format('d M Y') }}</td>
                                <td style="font-weight: 700; color: #0A0A0A;">{{ $p->bill_number ?: ('BILL-' . $p->id) }}</td>
                                <td style="font-weight: 600; color: #5B626B;">{{ $p->party?->party_name ?? 'Cash Supplier' }}</td>
                                <td style="color: #5B626B; font-family: monospace;">{{ $p->party?->gstin ?: 'Unregistered' }}</td>
                                <td style="text-align: right; font-weight: 600;">₹{{ number_format($taxable, 2) }}</td>
                                <td style="text-align: right; font-weight: 700; color: #0A0A0A;">₹{{ number_format($tax, 2) }}</td>
                                <td style="text-align: right; font-weight: 800; color: #0A0A0A;">₹{{ number_format($tot, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 40px; text-align: center; color: #5B626B;">No inward purchases recorded in this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function switchGstTab(tab) {
    const tab1 = document.getElementById('tabGstr1');
    const tab2 = document.getElementById('tabGstr2');
    const sec1 = document.getElementById('gstr1Section');
    const sec2 = document.getElementById('gstr2Section');

    if (tab === 'gstr1') {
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
