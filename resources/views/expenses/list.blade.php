@extends('layouts.app', ['activePage' => 'expenses'])

@section('title', 'Expenses Register — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-receipt" style="color: #ef4444;"></i>
        <span>Expenses & Vouchers</span>
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('expense-new') }}{{ $selectedCategoryId ? '?category=' . $selectedCategoryId : '' }}" class="btn-topbar-add">
        <i class="ph-bold ph-plus"></i> Add Expense
    </a>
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

    .expenses-page-wrapper {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        height: calc(100vh - 60px);
        overflow: hidden;
    }

    /* ── TOP KPI HEADER BAR ────────────────────────────────────────── */
    .exp-kpi-strip {
        padding: 16px 24px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        flex-shrink: 0;
    }
    @media (max-width: 900px) {
        .exp-kpi-strip {
            grid-template-columns: repeat(2, 1fr);
            padding: 12px 16px;
            gap: 10px;
        }
    }
    @media (max-width: 480px) {
        .exp-kpi-strip {
            grid-template-columns: 1fr;
        }
    }

    .exp-kpi-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .exp-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        flex-shrink: 0;
    }
    .exp-kpi-icon.red { background: #fee2e2; color: #dc2626; }
    .exp-kpi-icon.blue { background: #e0f2fe; color: #0284c7; }
    .exp-kpi-icon.purple { background: #f3e8ff; color: #9333ea; }
    .exp-kpi-icon.amber { background: #fef3c7; color: #d97706; }

    .exp-kpi-val {
        font-size: 17px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .exp-kpi-lbl {
        font-size: 11.5px;
        font-weight: 600;
        color: #64748b;
        margin-top: 2px;
    }

    /* ── MASTER-DETAIL SPLIT VIEW ──────────────────────────────────── */
    .exp-body-container {
        flex: 1 1 auto;
        display: flex;
        overflow: hidden;
    }

    /* Left Categories Sidebar */
    .exp-category-sidebar {
        width: 300px;
        min-width: 260px;
        background: #ffffff;
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
    }
    .exp-cat-header {
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .exp-cat-header span {
        font-size: 12px;
        font-weight: 800;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .exp-cat-list {
        flex: 1;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }
    .exp-cat-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 18px;
        border-bottom: 1px solid #f8fafc;
        text-decoration: none;
        transition: all 0.15s ease;
        border-left: 3px solid transparent;
    }
    .exp-cat-item:hover {
        background: #f8fafc;
    }
    .exp-cat-item.active {
        background: #f0fdf4;
        border-left-color: #16a34a;
    }
    .exp-cat-name {
        font-size: 13px;
        font-weight: 600;
        color: #1e293b;
    }
    .exp-cat-item.active .exp-cat-name {
        font-weight: 800;
        color: #15803d;
    }
    .exp-cat-badge {
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
    }
    .exp-cat-item.active .exp-cat-badge {
        color: #16a34a;
    }

    /* Right Expenses Content */
    .exp-content-pane {
        flex: 1;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: #f8fafc;
    }

    /* Content Toolbar */
    .exp-content-toolbar {
        padding: 14px 24px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }
    .exp-toolbar-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .exp-category-title {
        font-size: 17px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }
    .exp-category-pill {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 6px;
        background: #fee2e2;
        color: #b91c1c;
        font-size: 12px;
        font-weight: 800;
    }

    .exp-search-input-box {
        position: relative;
        width: 240px;
    }
    .exp-search-input-box i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 15px;
    }
    .exp-search-input {
        width: 100%;
        padding: 7px 12px 7px 32px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 12.5px;
        outline: none;
        background: #f8fafc;
        box-sizing: border-box;
    }
    .exp-search-input:focus {
        border-color: #ef4444;
        background: #ffffff;
    }

    /* Expenses Table Container */
    .exp-table-scroll {
        flex: 1;
        overflow-y: auto;
        padding: 20px 24px 60px;
        -webkit-overflow-scrolling: touch;
    }
    @media (max-width: 768px) {
        .exp-table-scroll {
            padding: 12px 14px 90px;
        }
    }

    .exp-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }

    .exp-desktop-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    .exp-desktop-table th {
        background: #f8fafc;
        padding: 12px 16px;
        font-size: 11.5px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    .exp-desktop-table td {
        padding: 13px 16px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        color: #1e293b;
        vertical-align: middle;
    }
    .exp-desktop-table tr:hover td {
        background: #fcfdfe;
    }

    .badge-payment {
        display: inline-flex;
        align-items: center;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        background: #f1f5f9;
        color: #475569;
    }
    .badge-payment.cash { background: #dcfce7; color: #166534; }
    .badge-payment.bank { background: #e0f2fe; color: #075985; }
    .badge-payment.upi { background: #f3e8ff; color: #6b21a8; }

    /* Topbar Add Button */
    .btn-topbar-add {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 16px;
        background: #0f172a;
        color: #ffffff;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.15);
        transition: all 0.15s ease;
    }
    .btn-topbar-add:hover {
        background: #1e293b;
        color: #fff;
    }

    /* ── MOBILE ADAPTATIONS ────────────────────────────────────────── */
    .mob-category-scroll {
        display: none;
    }
    .mob-expense-cards-list {
        display: none;
    }
    .mobile-fab-btn {
        display: none;
    }

    @media (max-width: 768px) {
        .expenses-page-wrapper {
            height: auto !important;
            min-height: 100% !important;
            overflow: visible !important;
        }
        .exp-body-container {
            overflow: visible !important;
            display: flex !important;
            flex-direction: column !important;
        }
        .exp-table-scroll {
            overflow: visible !important;
            padding: 12px 14px 100px !important;
        }
        .exp-category-sidebar {
            display: none !important;
        }
        .exp-desktop-table-wrapper {
            display: none !important;
        }

        /* Show Mobile Category Chips */
        .mob-category-scroll {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding: 10px 14px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        .mob-category-scroll::-webkit-scrollbar {
            display: none;
        }
        .mob-cat-chip {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            background: #f1f5f9;
            color: #475569;
            text-decoration: none;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid #e2e8f0;
        }
        .mob-cat-chip.active {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }

        .mob-expense-cards-list {
            display: flex !important;
            flex-direction: column;
            gap: 10px;
        }

        .mob-exp-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            text-decoration: none;
            color: inherit;
            display: block;
            transition: transform 0.15s ease;
        }
        .mob-exp-card:active {
            transform: scale(0.99);
            background: #f8fafc;
        }

        .mob-exp-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .mob-exp-title {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
        }
        .mob-exp-amount {
            font-size: 15px;
            font-weight: 800;
            color: #dc2626;
        }

        .mob-exp-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 11.5px;
            color: #64748b;
        }

        /* Mobile FAB Button */
        .mobile-fab-btn {
            display: flex !important;
            align-items: center;
            justify-content: center;
            position: fixed;
            bottom: 24px;
            right: 20px;
            width: 54px;
            height: 54px;
            border-radius: 28px;
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: #ffffff;
            font-size: 24px;
            box-shadow: 0 6px 20px rgba(220, 38, 38, 0.4);
            text-decoration: none;
            z-index: 99;
            transition: all 0.2s ease;
        }
        .mobile-fab-btn:active {
            transform: scale(0.94);
        }
    }
</style>
@endpush

@section('content')
<div class="expenses-page-wrapper">

    {{-- Top KPI Strip --}}
    <div class="exp-kpi-strip">
        <div class="exp-kpi-card">
            <div class="exp-kpi-icon red">
                <i class="ph-bold ph-receipt"></i>
            </div>
            <div>
                <div class="exp-kpi-val">₹{{ number_format($totalExpenses, 2) }}</div>
                <div class="exp-kpi-lbl">Current Category Total</div>
            </div>
        </div>

        <div class="exp-kpi-card">
            <div class="exp-kpi-icon blue">
                <i class="ph-bold ph-folders"></i>
            </div>
            <div>
                <div class="exp-kpi-val">{{ $categories->count() }}</div>
                <div class="exp-kpi-lbl">Active Categories</div>
            </div>
        </div>

        <div class="exp-kpi-card">
            <div class="exp-kpi-icon purple">
                <i class="ph-bold ph-file-text"></i>
            </div>
            <div>
                <div class="exp-kpi-val">{{ $expenses->count() }}</div>
                <div class="exp-kpi-lbl">Vouchers Recorded</div>
            </div>
        </div>

        <div class="exp-kpi-card">
            <div class="exp-kpi-icon amber">
                <i class="ph-bold ph-tag"></i>
            </div>
            <div>
                <div class="exp-kpi-val" style="font-size: 15px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 140px;">
                    {{ $selectedCategory ? $selectedCategory->category_name : 'All' }}
                </div>
                <div class="exp-kpi-lbl">Selected Category</div>
            </div>
        </div>
    </div>

    {{-- Mobile Category Chips Bar --}}
    <div class="mob-category-scroll">
        @foreach($categories as $cat)
            <a href="{{ route('expenses-list') }}?category={{ $cat->id }}&firm={{ $firm }}" class="mob-cat-chip {{ $cat->id == $selectedCategoryId ? 'active' : '' }}">
                <span>{{ $cat->category_name }}</span>
                <span style="opacity: 0.8; font-size: 11px;">₹{{ number_format($cat->expenses_sum_total_amount ?? 0, 0) }}</span>
            </a>
        @endforeach
    </div>

    {{-- Master-Detail Main View --}}
    <div class="exp-body-container">

        {{-- Left: Category List (Desktop) --}}
        <div class="exp-category-sidebar">
            <div class="exp-cat-header">
                <span>Expense Categories</span>
                <span style="font-size: 11px; background: #f1f5f9; padding: 2px 8px; border-radius: 10px; color: #64748b; font-weight: 700;">
                    {{ $categories->count() }}
                </span>
            </div>

            <div class="exp-cat-list">
                @forelse($categories as $cat)
                    <a href="{{ route('expenses-list') }}?category={{ $cat->id }}&firm={{ $firm }}" class="exp-cat-item {{ $cat->id == $selectedCategoryId ? 'active' : '' }}">
                        <div class="exp-cat-name">{{ $cat->category_name }}</div>
                        <div class="exp-cat-badge">₹{{ number_format($cat->expenses_sum_total_amount ?? 0, 0) }}</div>
                    </a>
                @empty
                    <div style="padding: 28px; text-align: center; color: #94a3b8; font-size: 13px;">
                        No expense categories found.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Right: Expenses List View --}}
        <div class="exp-content-pane">

            {{-- Content Toolbar --}}
            <div class="exp-content-toolbar">
                <div class="exp-toolbar-left">
                    <h2 class="exp-category-title">{{ $selectedCategory ? $selectedCategory->category_name : 'Expenses' }}</h2>
                    @if($selectedCategory)
                        <div class="exp-category-pill">
                            ₹{{ number_format($totalExpenses, 2) }}
                        </div>
                    @endif
                </div>

                <div style="display: flex; align-items: center; gap: 10px;">
                    <div class="exp-search-input-box">
                        <i class="ph-bold ph-magnifying-glass"></i>
                        <input type="text" id="expenseSearchInput" class="exp-search-input" placeholder="Search vouchers..." onkeyup="filterExpenses()">
                    </div>
                    <a href="{{ route('expense-new') }}{{ $selectedCategoryId ? '?category=' . $selectedCategoryId : '' }}" class="btn-topbar-add" style="display: inline-flex;">
                        <i class="ph-bold ph-plus"></i> New Expense
                    </a>
                </div>
            </div>

            {{-- Scrollable Expenses View --}}
            <div class="exp-table-scroll">
                @if($selectedCategory)

                    {{-- Desktop Table View --}}
                    <div class="exp-table-card exp-desktop-table-wrapper">
                        <table class="exp-desktop-table" id="desktopExpenseTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Voucher / Ref #</th>
                                    <th>Description / Payee</th>
                                    <th>Payment Mode</th>
                                    <th style="text-align: right;">Amount</th>
                                    <th style="text-align: center; width: 80px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($expenses as $exp)
                                    <tr class="exp-data-row" onclick="location.href='{{ route('expense-new') }}?id={{ $exp->id }}'" style="cursor: pointer;">
                                        <td style="font-weight: 700; color: #475569;">
                                            {{ \Carbon\Carbon::parse($exp->expense_date)->format('d M Y') }}
                                        </td>
                                        <td style="font-weight: 800; color: #0f172a;">
                                            #{{ $exp->expense_no ?? $exp->id }}
                                        </td>
                                        <td>
                                            <div style="font-weight: 700; color: #0f172a;">
                                                {{ $exp->party?->party_name ?? $exp->notes ?? 'Expense Voucher' }}
                                            </div>
                                            @if($exp->description && $exp->description !== $exp->notes)
                                                <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">{{ Str::limit($exp->description, 45) }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $pm = strtolower($exp->payment_type ?? 'cash');
                                                $pmClass = str_contains($pm, 'bank') ? 'bank' : (str_contains($pm, 'upi') ? 'upi' : 'cash');
                                            @endphp
                                            <span class="badge-payment {{ $pmClass }}">
                                                {{ $exp->payment_type ?? 'Cash' }}
                                            </span>
                                        </td>
                                        <td style="text-align: right; font-weight: 800; color: #dc2626; font-size: 14px;">
                                            ₹{{ number_format($exp->total_amount, 2) }}
                                        </td>
                                        <td style="text-align: center;">
                                            <a href="{{ route('expense-new') }}?id={{ $exp->id }}" style="color: #6366f1; font-size: 16px; text-decoration: none;" title="Edit Voucher">
                                                <i class="ph-bold ph-pencil-simple"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" style="padding: 40px; text-align: center; color: #94a3b8;">
                                            <i class="ph-bold ph-receipt" style="font-size: 32px; display: block; margin-bottom: 8px;"></i>
                                            No expenses recorded in this category yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Cards View --}}
                    <div class="mob-expense-cards-list" id="mobileExpenseCards">
                        @forelse($expenses as $exp)
                            <a href="{{ route('expense-new') }}?id={{ $exp->id }}" class="mob-exp-card exp-card-item">
                                <div class="mob-exp-top">
                                    <div>
                                        <div class="mob-exp-title">
                                            {{ $exp->party?->party_name ?? $exp->notes ?? 'Expense Voucher' }}
                                        </div>
                                        <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">
                                            #{{ $exp->expense_no ?? $exp->id }} · {{ \Carbon\Carbon::parse($exp->expense_date)->format('d M Y') }}
                                        </div>
                                    </div>
                                    <div class="mob-exp-amount">
                                        ₹{{ number_format($exp->total_amount, 2) }}
                                    </div>
                                </div>
                                <div class="mob-exp-meta">
                                    <span class="badge-payment">
                                        {{ $exp->payment_type ?? 'Cash' }}
                                    </span>
                                    <span style="color: #6366f1; font-weight: 700;">Edit →</span>
                                </div>
                            </a>
                        @empty
                            <div style="padding: 40px 20px; text-align: center; color: #94a3b8; background: #fff; border-radius: 12px; border: 1px solid #e2e8f0;">
                                <i class="ph-bold ph-receipt" style="font-size: 32px; display: block; margin-bottom: 8px;"></i>
                                No expenses in this category.
                            </div>
                        @endforelse
                    </div>

                @else
                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 300px; color: #94a3b8;">
                        <i class="ph-bold ph-folder-open" style="font-size: 40px; margin-bottom: 12px; color: #cbd5e1;"></i>
                        <p style="font-size: 14px; font-weight: 600;">Select a category to view and record expenses.</p>
                    </div>
                @endif
            </div>

        </div>

    </div>

    {{-- Mobile Floating Action Button --}}
    <a href="{{ route('expense-new') }}{{ $selectedCategoryId ? '?category=' . $selectedCategoryId : '' }}" class="mobile-fab-btn" title="Add Expense">
        <i class="ph-bold ph-plus"></i>
    </a>

</div>

<script>
function filterExpenses() {
    const q = document.getElementById('expenseSearchInput').value.toLowerCase();
    
    // Desktop rows
    const rows = document.querySelectorAll('.exp-data-row');
    rows.forEach(r => {
        const text = r.textContent.toLowerCase();
        r.style.display = text.includes(q) ? '' : 'none';
    });

    // Mobile cards
    const cards = document.querySelectorAll('.exp-card-item');
    cards.forEach(c => {
        const text = c.textContent.toLowerCase();
        c.style.display = text.includes(q) ? '' : 'none';
    });
}
</script>
@endsection
