@extends('layouts.app')
@section('title', 'Business Reports Suite – Successworks')
@section('topbar-title') Business Reports Suite @endsection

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
        box-sizing: border-box;
    }

    .catalog-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
        gap: 24px;
        width: 100%;
        padding: 24px 28px 100px;
        box-sizing: border-box;
    }

    .catalog-block {
        background: #fff;
        border: 1px solid #F7F7F1;
        border-radius: 12px;
        box-shadow: 0 4px 6px -1px rgba(10,10,10,0.01);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .catalog-hdr {
        background: #F7F7F1;
        padding: 14px 20px;
        font-size: 12.5px;
        font-weight: 800;
        color: #0A0A0A;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid #F7F7F1;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .catalog-hdr i {
        font-size: 18px;
        color: #0A0A0A;
    }

    .catalog-list {
        display: flex;
        flex-direction: column;
    }

    .catalog-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 20px;
        font-size: 13.5px;
        color: #5B626B;
        text-decoration: none;
        border-bottom: 1px solid #F7F7F1;
        font-weight: 600;
        transition: 0.2s;
    }

    .catalog-item:last-child {
        border-bottom: none;
    }

    .catalog-item:hover {
        background: #EEFBC9;
        color: #0A0A0A;
        padding-left: 24px;
    }

    .catalog-item i {
        font-size: 16px;
        opacity: 0.5;
    }

    @media screen and (max-width: 992px) {
        .reports-scroll-wrapper {
            height: calc(100vh - 110px);
        }
        .catalog-container {
            grid-template-columns: 1fr;
            gap: 16px;
            padding: 12px 12px 120px;
        }
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="catalog-container">
        <div style="grid-column: 1 / -1;">
            <a href="{{ route('module.hub', 'reports') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #5B626B; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 4px;">
                <i class="ph-bold ph-arrow-left"></i> Reports &amp; Analytics Hub
            </a>
        </div>
        
        <!-- 1. TRANSACTION REPORTS -->
        <div class="catalog-block">
            <div class="catalog-hdr"><i class="ph ph-receipt"></i> TRANSACTION REPORTS</div>
            <div class="catalog-list">
                <a href="{{ url('/reports?report=sale') }}" class="catalog-item"><span>Sale</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=purchase') }}" class="catalog-item"><span>Purchase</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ route('day-book') }}" class="catalog-item"><span>Day Book</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ route('transactions-all') }}" class="catalog-item"><span>All Transactions Analysis</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ route('trial-balance') }}" class="catalog-item"><span>Profit And Loss Statement</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=bill_wise_profit') }}" class="catalog-item"><span>Bill Wise Profit</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=cash_flow') }}" class="catalog-item"><span>Cash flow</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ route('trial-balance') }}" class="catalog-item"><span>Trial Balance Report</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=balance_sheet') }}" class="catalog-item"><span>Balance Sheet</span><i class="ph ph-caret-right"></i></a>
            </div>
        </div>

        <!-- 2. PARTY REPORTS -->
        <div class="catalog-block">
            <div class="catalog-hdr"><i class="ph ph-users"></i> PARTY REPORTS</div>
            <div class="catalog-list">
                <a href="{{ route('party-ledger') }}" class="catalog-item"><span>Party Statement</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=party_wise_profit') }}" class="catalog-item"><span>Party wise Profit & Loss</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=all_parties') }}" class="catalog-item"><span>All parties</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=party_report_by_item') }}" class="catalog-item"><span>Party Report By Item</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=sale_purchase_by_party') }}" class="catalog-item"><span>Sale Purchase By Party</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=sale_purchase_party_group') }}" class="catalog-item"><span>Sale Purchase By Party Group</span><i class="ph ph-caret-right"></i></a>
            </div>
        </div>

        <!-- 3. GST REPORTS -->
        <div class="catalog-block">
            <div class="catalog-hdr"><i class="ph ph-percent"></i> GST REPORTS</div>
            <div class="catalog-list">
                <a href="{{ url('/reports?report=gstr_1') }}" class="catalog-item"><span>GSTR 1</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=gstr_2') }}" class="catalog-item"><span>GSTR 2</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ route('gst-return') }}" class="catalog-item"><span>GSTR 3B</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=sale_summary_hsn') }}" class="catalog-item"><span>Sale Summary By HSN</span><i class="ph ph-caret-right"></i></a>
            </div>
        </div>

        <!-- 4. ITEM / STOCK REPORT -->
        <div class="catalog-block">
            <div class="catalog-hdr"><i class="ph ph-package"></i> ITEM / STOCK REPORT</div>
            <div class="catalog-list">
                <a href="{{ route('stock-ledger') }}" class="catalog-item"><span>Stock summary</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=item_report_party') }}" class="catalog-item"><span>Item Report By Party</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ route('item-profit-report') }}" class="catalog-item"><span>Item Wise Profit And Loss <small style="font-size:11px;color:#5B626B;font-weight:normal;">(Item Profit Report)</small></span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=item_category_pl') }}" class="catalog-item"><span>Item Category Wise Profit And Loss</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=low_stock') }}" class="catalog-item"><span>Low Stock Summary</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=stock_detail') }}" class="catalog-item"><span>Stock Detail</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=item_detail') }}" class="catalog-item"><span>Item Detail</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=sale_purchase_item_category') }}" class="catalog-item"><span>Sale/Purchase Report By Item Category</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=stock_summary_category') }}" class="catalog-item"><span>Stock Summary Report By Item Category</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=item_wise_discount') }}" class="catalog-item"><span>Item Wise Discount</span><i class="ph ph-caret-right"></i></a>
            </div>
        </div>

        <!-- 5. BUSINESS STATUS -->
        <div class="catalog-block">
            <div class="catalog-hdr"><i class="ph ph-trend-up"></i> BUSINESS STATUS</div>
            <div class="catalog-list">
                <a href="{{ url('/reports?report=bank_statement') }}" class="catalog-item"><span>Bank Statement</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=discount_report') }}" class="catalog-item"><span>Discount Report</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ route('cheques-list') }}" class="catalog-item"><span>Cheque Register</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ route('loan-accounts-list') }}" class="catalog-item"><span>Loan Statement</span><i class="ph ph-caret-right"></i></a>
            </div>
        </div>

        <!-- 6. TAXES -->
        <div class="catalog-block">
            <div class="catalog-hdr"><i class="ph ph-calculator"></i> TAXES</div>
            <div class="catalog-list">
                <a href="{{ url('/reports?report=gst_report') }}" class="catalog-item"><span>GST Report</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=gst_rate_report') }}" class="catalog-item"><span>GST Rate Report</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=form_27eq') }}" class="catalog-item"><span>Form No. 27EQ</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=tcs_receivable') }}" class="catalog-item"><span>TCS Receivable</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=tds_payable') }}" class="catalog-item"><span>TDS Payable</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=tds_receivable') }}" class="catalog-item"><span>TDS Receivable</span><i class="ph ph-caret-right"></i></a>
            </div>
        </div>

        <!-- 7. EXPENSE REPORT -->
        <div class="catalog-block">
            <div class="catalog-hdr"><i class="ph ph-coins"></i> EXPENSE REPORT</div>
            <div class="catalog-list">
                <a href="{{ url('/reports?report=expense_report') }}" class="catalog-item"><span>Expense</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=expense_category_report') }}" class="catalog-item"><span>Expense Category Report</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=expense_item_report') }}" class="catalog-item"><span>Expense Item Report</span><i class="ph ph-caret-right"></i></a>
            </div>
        </div>

        <!-- 8. STAFF & SALARY -->
        <div class="catalog-block">
            <div class="catalog-hdr"><i class="ph ph-identification-badge"></i> STAFF & SALARY</div>
            <div class="catalog-list">
                <a href="{{ route('attendance') }}" class="catalog-item"><span>Attendance Summary Report</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ route('salary-list') }}" class="catalog-item"><span>Payroll Disbursed Log</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ route('advances-list') }}" class="catalog-item"><span>Employee Advance — Outstanding Balance</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=employee_advance_given') }}" class="catalog-item"><span>Employee Advance — Given Log</span><i class="ph ph-caret-right"></i></a>
                <a href="{{ url('/reports?report=employee_advance_recovery') }}" class="catalog-item"><span>Employee Advance — Recovery History</span><i class="ph ph-caret-right"></i></a>
            </div>
        </div>

        <!-- 9. PRODUCTION -->
        <div class="catalog-block">
            <div class="catalog-hdr"><i class="ph ph-factory"></i> PRODUCTION</div>
            <div class="catalog-list">
                <a href="{{ route('production-list') }}" class="catalog-item"><span>Production Summary</span><i class="ph ph-caret-right"></i></a>
            </div>
        </div>

    </div>
</div>
@endsection
