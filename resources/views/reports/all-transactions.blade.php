@extends('layouts.app')

@section('title', 'All Transactions Audit Log — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-receipt" style="color: #0A0A0A;"></i> All Transactions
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

        <!-- Header Actions & Date Range -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
            <div>
                <a href="{{ route('reports') }}" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #5B626B; display: inline-flex; align-items: center; gap: 4px; margin-bottom: 4px;">
                    <i class="ph ph-arrow-left"></i> Back to Reports
                </a>
                <h1 style="font-size: 22px; font-weight: 800; color: #0A0A0A; margin: 0;">Consolidated Transactions Log</h1>
                <p style="font-size: 13px; color: #5B626B; margin: 2px 0 0;">Unified audit log of all sales, purchases, and expense vouchers.</p>
            </div>

            <form method="GET" action="{{ route('transactions-all') }}" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <select name="range" onchange="this.form.submit()" style="padding: 8px 12px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px; font-weight: 600; background: #fff; color: #5B626B;">
                    <option value="today" {{ $range == 'today' ? 'selected' : '' }}>Today</option>
                    <option value="this_week" {{ $range == 'this_week' ? 'selected' : '' }}>This Week</option>
                    <option value="this_month" {{ $range == 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_month" {{ $range == 'last_month' ? 'selected' : '' }}>Last Month</option>
                    <option value="this_quarter" {{ $range == 'this_quarter' ? 'selected' : '' }}>This Quarter</option>
                    <option value="this_year" {{ $range == 'this_year' ? 'selected' : '' }}>This Year</option>
                    <option value="custom" {{ $range == 'custom' ? 'selected' : '' }}>Custom Date</option>
                </select>

                @if($range === 'custom')
                    <input type="date" name="from" value="{{ $from }}" style="padding: 7px 10px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px;">
                    <input type="date" name="to" value="{{ $to }}" style="padding: 7px 10px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px;">
                    <button type="submit" style="padding: 8px 14px; background: #C7FF2E; color: #0A0A0A; border: none; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer;">Apply</button>
                @endif

                <button type="button" onclick="window.print()" style="padding: 8px 14px; background: #F7F7F1; color: #5B626B; border: 1px solid #C9D0D6; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="ph ph-printer"></i> Print
                </button>
            </form>
        </div>

        <!-- Summary Metric Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
            <div class="rep-card" style="padding: 18px 20px; margin-bottom: 0;">
                <div style="font-size: 12px; font-weight: 700; color: #5B626B; text-transform: uppercase;">Total Sales</div>
                <div style="font-size: 22px; font-weight: 800; color: #16a34a; margin-top: 4px;">
                    ₹{{ number_format($sales->sum('total_amount'), 2) }}
                </div>
                <div style="font-size: 12px; color: #5B626B; margin-top: 2px;">{{ $sales->count() }} Invoices</div>
            </div>

            <div class="rep-card" style="padding: 18px 20px; margin-bottom: 0;">
                <div style="font-size: 12px; font-weight: 700; color: #5B626B; text-transform: uppercase;">Total Purchases</div>
                <div style="font-size: 22px; font-weight: 800; color: #0A0A0A; margin-top: 4px;">
                    ₹{{ number_format($purchases->sum('total_amount'), 2) }}
                </div>
                <div style="font-size: 12px; color: #5B626B; margin-top: 2px;">{{ $purchases->count() }} Bills</div>
            </div>

            <div class="rep-card" style="padding: 18px 20px; margin-bottom: 0;">
                <div style="font-size: 12px; font-weight: 700; color: #5B626B; text-transform: uppercase;">Total Expenses</div>
                <div style="font-size: 22px; font-weight: 800; color: #ef4444; margin-top: 4px;">
                    ₹{{ number_format($expenses->sum('total_amount'), 2) }}
                </div>
                <div style="font-size: 12px; color: #5B626B; margin-top: 2px;">{{ $expenses->count() }} Vouchers</div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div style="background: #F7F7F1; padding: 4px; border-radius: 10px; display: inline-flex; gap: 4px; margin-bottom: 20px;">
            <button type="button" class="tab-btn active" onclick="showTab('all', this)">
                <i class="ph ph-list-numbers"></i> All ({{ $sales->count() + $purchases->count() + $expenses->count() }})
            </button>
            <button type="button" class="tab-btn" onclick="showTab('sales', this)">
                <i class="ph ph-receipt"></i> Sales ({{ $sales->count() }})
            </button>
            <button type="button" class="tab-btn" onclick="showTab('purchases', this)">
                <i class="ph ph-shopping-cart"></i> Purchases ({{ $purchases->count() }})
            </button>
            <button type="button" class="tab-btn" onclick="showTab('expenses', this)">
                <i class="ph ph-wallet"></i> Expenses ({{ $expenses->count() }})
            </button>
        </div>

        @php
            // Consolidate all for the unified tab
            $allTx = collect();
            foreach ($sales as $s) {
                $allTx->push([
                    'date'   => $s->invoice_date,
                    'type'   => 'Sale',
                    'ref'    => $s->invoice_number ?? ($s->invoice_no ?? '—'),
                    'party'  => $s->party->party_name ?? ($s->billing_name ?: ($s->customer_name ?: 'Cash Sale')),
                    'mode'   => $s->payment_type,
                    'status' => $s->status ?? ($s->total_amount <= $s->paid_amount ? 'Paid' : 'Unpaid'),
                    'amount' => $s->total_amount,
                ]);
            }
            foreach ($purchases as $p) {
                $allTx->push([
                    'date'   => $p->bill_date,
                    'type'   => 'Purchase',
                    'ref'    => $p->bill_number ?? ($p->bill_no ?? '—'),
                    'party'  => $p->party->party_name ?? 'Vendor',
                    'mode'   => $p->payment_type,
                    'status' => $p->status ?? ($p->total_amount <= $p->paid_amount ? 'Paid' : 'Unpaid'),
                    'amount' => $p->total_amount,
                ]);
            }
            foreach ($expenses as $e) {
                $allTx->push([
                    'date'   => $e->expense_date,
                    'type'   => 'Expense',
                    'ref'    => $e->expense_no ?? ($e->expense_number ?? '—'),
                    'party'  => $e->category->name ?? ($e->category_name ?? 'Expense'),
                    'mode'   => $e->payment_type,
                    'status' => 'Paid',
                    'amount' => $e->total_amount,
                ]);
            }
            $allTx = $allTx->sortByDesc('date');
        @endphp

        <!-- 1. All Transactions Tab -->
        <div id="tab-all" class="rep-card tab-content">
            <div class="rep-card-header">
                <span>All Activities</span>
                <span style="font-size: 12px; color: #5B626B; font-weight: 600;">{{ $allTx->count() }} Records</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Reference #</th>
                            <th>Party / Category</th>
                            <th>Payment Mode</th>
                            <th style="text-align: right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allTx as $tx)
                        <tr>
                            <td style="color: #5B626B;">{{ \Carbon\Carbon::parse($tx['date'])->format('d M Y') }}</td>
                            <td>
                                @if($tx['type'] === 'Sale')
                                    <span style="background: #dcfce7; color: #15803d; font-weight: 700; padding: 2px 8px; border-radius: 6px; font-size: 11.5px;">Sale</span>
                                @elseif($tx['type'] === 'Purchase')
                                    <span style="background: #EEFBC9; color: #0A0A0A; font-weight: 700; padding: 2px 8px; border-radius: 6px; font-size: 11.5px;">Purchase</span>
                                @else
                                    <span style="background: #F7F7F1; color: #b91c1c; font-weight: 700; padding: 2px 8px; border-radius: 6px; font-size: 11.5px;">Expense</span>
                                @endif
                            </td>
                            <td style="font-weight: 700; color: #0A0A0A;">{{ $tx['ref'] }}</td>
                            <td style="font-weight: 600; color: #5B626B;">{{ $tx['party'] }}</td>
                            <td style="color: #5B626B;">{{ $tx['mode'] ?: 'Cash' }}</td>
                            <td style="text-align: right; font-weight: 800; color: {{ $tx['type'] === 'Sale' ? '#16a34a' : '#0f172a' }};">
                                ₹{{ number_format($tx['amount'], 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 36px; color: #5B626B;">No transactions found in this period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. Sales Tab -->
        <div id="tab-sales" class="rep-card tab-content" style="display: none;">
            <div class="rep-card-header">
                <span>Sales Invoices</span>
                <span style="font-size: 12px; color: #5B626B; font-weight: 600;">{{ $sales->count() }} Invoices</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th>Invoice Date</th>
                            <th>Invoice #</th>
                            <th>Customer</th>
                            <th>Type</th>
                            <th style="text-align: right;">Total Amount</th>
                            <th style="text-align: right;">Paid</th>
                            <th style="text-align: right;">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sales as $s)
                        <tr>
                            <td style="color: #5B626B;">{{ \Carbon\Carbon::parse($s->invoice_date)->format('d M Y') }}</td>
                            <td style="font-weight: 700; color: #0A0A0A;">{{ $s->invoice_number ?? ($s->invoice_no ?? '—') }}</td>
                            <td style="font-weight: 600; color: #5B626B;">{{ $s->party->party_name ?? ($s->billing_name ?: ($s->customer_name ?: 'Cash Sale')) }}</td>
                            <td style="color: #5B626B;">{{ $s->payment_type }}</td>
                            <td style="text-align: right; font-weight: 800; color: #0A0A0A;">₹{{ number_format($s->total_amount, 2) }}</td>
                            <td style="text-align: right; color: #16a34a; font-weight: 700;">₹{{ number_format($s->paid_amount, 2) }}</td>
                            <td style="text-align: right; color: {{ ($s->total_amount - $s->paid_amount) > 0 ? '#ef4444' : '#64748b' }}; font-weight: 700;">
                                ₹{{ number_format(max(0, $s->total_amount - $s->paid_amount), 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 36px; color: #5B626B;">No sales found in this period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 3. Purchases Tab -->
        <div id="tab-purchases" class="rep-card tab-content" style="display: none;">
            <div class="rep-card-header">
                <span>Purchase Bills</span>
                <span style="font-size: 12px; color: #5B626B; font-weight: 600;">{{ $purchases->count() }} Bills</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th>Bill Date</th>
                            <th>Bill #</th>
                            <th>Vendor</th>
                            <th>Type</th>
                            <th style="text-align: right;">Total Amount</th>
                            <th style="text-align: right;">Paid</th>
                            <th style="text-align: right;">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $p)
                        <tr>
                            <td style="color: #5B626B;">{{ \Carbon\Carbon::parse($p->bill_date)->format('d M Y') }}</td>
                            <td style="font-weight: 700; color: #0A0A0A;">{{ $p->bill_number ?? ($p->bill_no ?? '—') }}</td>
                            <td style="font-weight: 600; color: #5B626B;">{{ $p->party->party_name ?? 'Vendor' }}</td>
                            <td style="color: #5B626B;">{{ $p->payment_type }}</td>
                            <td style="text-align: right; font-weight: 800; color: #0A0A0A;">₹{{ number_format($p->total_amount, 2) }}</td>
                            <td style="text-align: right; color: #16a34a; font-weight: 700;">₹{{ number_format($p->paid_amount, 2) }}</td>
                            <td style="text-align: right; color: {{ ($p->total_amount - $p->paid_amount) > 0 ? '#ef4444' : '#64748b' }}; font-weight: 700;">
                                ₹{{ number_format(max(0, $p->total_amount - $p->paid_amount), 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 36px; color: #5B626B;">No purchases found in this period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. Expenses Tab -->
        <div id="tab-expenses" class="rep-card tab-content" style="display: none;">
            <div class="rep-card-header">
                <span>Expense Vouchers</span>
                <span style="font-size: 12px; color: #5B626B; font-weight: 600;">{{ $expenses->count() }} Vouchers</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Voucher #</th>
                            <th>Category</th>
                            <th>Payment Mode</th>
                            <th>Description</th>
                            <th style="text-align: right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenses as $e)
                        <tr>
                            <td style="color: #5B626B;">{{ \Carbon\Carbon::parse($e->expense_date)->format('d M Y') }}</td>
                            <td style="font-weight: 700; color: #0A0A0A;">{{ $e->expense_no }}</td>
                            <td style="font-weight: 600; color: #5B626B;">{{ $e->category->name ?? ($e->category_name ?? 'Expense') }}</td>
                            <td style="color: #5B626B;">{{ $e->payment_type }}</td>
                            <td style="color: #5B626B; font-size: 12px;">{{ $e->description ?: '—' }}</td>
                            <td style="text-align: right; font-weight: 800; color: #ef4444;">₹{{ number_format($e->total_amount, 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 36px; color: #5B626B;">No expenses found in this period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
    function showTab(name, btn) {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(tc => tc.style.display = 'none');
        btn.classList.add('active');
        const target = document.getElementById('tab-' + name);
        if (target) target.style.display = 'block';
    }
</script>
@endsection
