@extends('layouts.app')

@section('title', 'Loan & Credit Accounts — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-hand-coins" style="color: #ea580c;"></i> Loan &amp; Credit Accounts
    </div>
@endsection

@section('topbar-actions')
    <button type="button" class="btn-topbar-loan" onclick="openLoanModal()">
        <i class="ph-bold ph-plus"></i> Add Loan Account
    </button>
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

    .loan-container {
        padding: 24px 28px 120px;
        max-width: 1250px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .loan-container {
            padding: 14px 14px 110px !important;
        }
    }

    /* Top Strip */
    .loan-top-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 24px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .loan-top-strip h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.5px;
    }

    .btn-topbar-loan {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 18px;
        background: #ea580c;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(234, 88, 12, 0.25);
        transition: all 0.15s ease;
    }
    .btn-topbar-loan:hover {
        background: #c2410c;
    }

    /* KPI Summary Row */
    .loan-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 768px) {
        .loan-kpi-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }
    }

    .loan-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .loan-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .loan-kpi-icon.orange { background: #fff7ed; color: #ea580c; }
    .loan-kpi-icon.red { background: #fee2e2; color: #dc2626; }
    .loan-kpi-icon.blue { background: #eff6ff; color: #2563eb; }

    .loan-kpi-val {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .loan-kpi-lbl {
        font-size: 11.5px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 3px;
    }

    /* Filter & Search Toolbar */
    .loan-toolbar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px 14px 0 0;
        padding: 14px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }
    .loan-search-box {
        position: relative;
        width: 320px;
    }
    .loan-search-box i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 16px;
    }
    .loan-search-input {
        width: 100%;
        padding: 8px 12px 8px 36px;
        border: 1.5px solid #e2e8f0;
        border-radius: 9px;
        font-size: 13px;
        outline: none;
        background: #f8fafc;
        box-sizing: border-box;
    }
    .loan-search-input:focus {
        border-color: #ea580c;
        background: #fff;
    }

    /* Main Table Container Card */
    .loan-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: none;
        border-radius: 0 0 14px 14px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
        margin-bottom: 24px;
    }

    .loan-desktop-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    .loan-desktop-table th {
        background: #f8fafc;
        padding: 12px 18px;
        font-size: 11.5px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    .loan-desktop-table td {
        padding: 13px 18px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        color: #1e293b;
        vertical-align: middle;
    }
    .loan-desktop-table tr:hover td {
        background: #fcfdfe;
    }

    /* ── MOBILE ADAPTATIONS ────────────────────────────────────────── */
    .mob-loan-list {
        display: none;
    }
    .mobile-fab-btn {
        display: none;
    }

    @media (max-width: 768px) {
        .loan-desktop-table-wrapper {
            display: none !important;
        }
        .loan-toolbar {
            border-radius: 14px;
            margin-bottom: 14px;
        }
        .loan-search-box {
            width: 100%;
        }
        .loan-table-card {
            background: transparent;
            border: none;
            box-shadow: none;
        }
        .mob-loan-list {
            display: flex !important;
            flex-direction: column;
            gap: 12px;
        }
        .mob-loan-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }
        .mob-loan-card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .mob-loan-title {
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
        }
        .mob-loan-lender {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
            margin-top: 2px;
        }
        .mob-loan-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px dashed #f1f5f9;
        }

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
            background: linear-gradient(135deg, #ea580c 0%, #c2410c 100%);
            color: #ffffff;
            font-size: 24px;
            box-shadow: 0 6px 20px rgba(234, 88, 12, 0.4);
            border: none;
            cursor: pointer;
            z-index: 99;
        }
    }

    /* ── MODAL DIALOG ────────────────────────────────────────────── */
    .modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(5px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
        opacity: 0;
        visibility: hidden;
        transition: all 0.2s ease;
        padding: 16px;
    }
    .modal-backdrop.show {
        opacity: 1;
        visibility: visible;
    }
    .modal-box {
        background: #ffffff;
        border-radius: 18px;
        width: 100%;
        max-width: 580px;
        overflow: hidden;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        max-height: 92vh;
        display: flex;
        flex-direction: column;
    }
    .modal-hdr {
        padding: 18px 24px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .modal-hdr h3 {
        margin: 0;
        font-size: 17px;
        font-weight: 800;
        color: #0f172a;
    }
    .modal-hdr button {
        background: none;
        border: none;
        font-size: 22px;
        color: #94a3b8;
        cursor: pointer;
    }
    .modal-bdy {
        padding: 22px 24px;
        overflow-y: auto !important;
        flex: 1 1 auto;
        -webkit-overflow-scrolling: touch;
    }
    .form-group {
        margin-bottom: 14px;
    }
    .form-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .form-input-custom {
        width: 100%;
        box-sizing: border-box;
        padding: 9px 13px;
        border: 1.5px solid #e2e8f0;
        border-radius: 9px;
        font-size: 13px;
        color: #0f172a;
        background: #fff;
        outline: none;
        transition: border-color 0.15s ease;
    }
    .form-input-custom:focus {
        border-color: #ea580c;
        box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.12);
    }

    .modal-ftr {
        padding: 16px 24px;
        background: #fafafa;
        border-top: 1px solid #f1f5f9;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    .btn-modal-cancel {
        padding: 9px 18px;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        color: #475569;
        cursor: pointer;
    }
    .btn-modal-save {
        padding: 9px 24px;
        background: #ea580c;
        color: #fff;
        border: none;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(234, 88, 12, 0.25);
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="loan-container">

        @if(session('success'))
            <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 18px; border-radius: 10px; font-size: 13.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="ph-bold ph-check-circle" style="font-size: 18px;"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- Top Navigation Header --}}
        <div class="loan-top-strip">
            <div>
                <a href="{{ route('cash-bank') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 6px;">
                    <i class="ph-bold ph-arrow-left"></i> Cash &amp; Bank Hub
                </a>
                <h1>Loan Accounts</h1>
            </div>

            <button type="button" class="btn-topbar-loan" onclick="openLoanModal()">
                <i class="ph-bold ph-plus"></i> Add Loan Account
            </button>
        </div>

        @if(count($loans) == 0 && empty($search))
            {{-- Empty Hero State --}}
            <div style="text-align: center; padding: 50px 20px; background: #ffffff; border: 1.5px dashed #cbd5e1; border-radius: 18px;">
                <div style="width: 68px; height: 68px; background: #fff7ed; color: #ea580c; border-radius: 16px; display: inline-flex; align-items: center; justify-content: center; font-size: 32px; margin-bottom: 16px;">
                    <i class="ph-bold ph-hand-coins"></i>
                </div>
                <h2 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0;">Manage Your Loan Accounts</h2>
                <p style="font-size: 13px; color: #64748b; margin: 0 auto 24px; max-width: 480px;">Track business term loans, working capital limits, monthly EMIs, and outstanding liabilities in one place.</p>
                <button type="button" class="btn-topbar-loan" onclick="openLoanModal()">
                    <i class="ph-bold ph-plus"></i> Add Your First Loan Account
                </button>
            </div>
        @else
            {{-- KPI Summary Row --}}
            <div class="loan-kpi-grid">
                <div class="loan-kpi-card">
                    <div class="loan-kpi-icon orange">
                        <i class="ph-bold ph-hand-coins"></i>
                    </div>
                    <div>
                        <div class="loan-kpi-val">{{ $totalLoans }}</div>
                        <div class="loan-kpi-lbl">Active Loan Facilities</div>
                    </div>
                </div>

                <div class="loan-kpi-card">
                    <div class="loan-kpi-icon red">
                        <i class="ph-bold ph-scales"></i>
                    </div>
                    <div>
                        <div class="loan-kpi-val" style="color: #dc2626;">₹{{ number_format($totalBalance, 2) }}</div>
                        <div class="loan-kpi-lbl">Total Outstanding Debt</div>
                    </div>
                </div>

                <div class="loan-kpi-card">
                    <div class="loan-kpi-icon blue">
                        <i class="ph-bold ph-bank"></i>
                    </div>
                    <div>
                        <div class="loan-kpi-val">{{ $lendersCount }} Banks</div>
                        <div class="loan-kpi-lbl">Lending Institutions</div>
                    </div>
                </div>
            </div>

            {{-- Filter & Search Toolbar --}}
            <div class="loan-toolbar">
                <div style="font-size: 15px; font-weight: 800; color: #0f172a;">
                    Registered Facilities ({{ count($loans) }})
                </div>

                <form method="GET" action="{{ route('loan-accounts-list') }}" style="display: flex; align-items: center; gap: 8px;">
                    <div class="loan-search-box">
                        <i class="ph-bold ph-magnifying-glass"></i>
                        <input type="text" name="search" value="{{ $search }}" class="loan-search-input" placeholder="Search account name, lender, or A/C #...">
                    </div>
                    <button type="submit" style="padding: 8px 14px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; border-radius: 9px; font-weight: 700; font-size: 13px; cursor: pointer;">
                        Search
                    </button>
                    @if(!empty($search))
                        <a href="{{ route('loan-accounts-list') }}" style="font-size: 12.5px; color: #ef4444; text-decoration: none; font-weight: 700; margin-left: 4px;">Clear</a>
                    @endif
                </form>
            </div>

            {{-- Main Table / Card Container --}}
            <div class="loan-table-card">

                {{-- Desktop Table View --}}
                <div class="loan-desktop-table-wrapper">
                    <table class="loan-desktop-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Account Name</th>
                                <th>Lender Bank</th>
                                <th>Account #</th>
                                <th style="text-align: center;">Interest Rate</th>
                                <th style="text-align: center;">Tenure</th>
                                <th style="text-align: right;">Current Outstanding</th>
                                <th style="text-align: right; width: 140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($loans as $index => $loan)
                                <tr>
                                    <td style="color: #94a3b8; font-weight: 700;">{{ $index + 1 }}</td>
                                    <td style="font-weight: 800; color: #0f172a;">
                                        {{ $loan->account_name }}
                                        @if($loan->description)
                                            <div style="font-size: 11.5px; color: #64748b; font-weight: 500; margin-top: 1px;">{{ $loan->description }}</div>
                                        @endif
                                    </td>
                                    <td style="color: #334155; font-weight: 600;">{{ $loan->lender_bank ?: '—' }}</td>
                                    <td style="font-family: monospace; font-size: 12.5px; color: #64748b;">{{ $loan->account_number ?: '—' }}</td>
                                    <td style="text-align: center;">
                                        <span style="background: #f1f5f9; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700; color: #475569;">
                                            {{ $loan->interest_rate ?: 'N/A' }}
                                        </span>
                                    </td>
                                    <td style="text-align: center; color: #475569; font-weight: 600;">
                                        {{ $loan->term_duration_months ? $loan->term_duration_months . ' Mo' : '—' }}
                                    </td>
                                    <td style="text-align: right; font-weight: 800; color: #dc2626; font-size: 14px;">
                                        ₹{{ number_format($loan->current_balance, 2) }}
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: inline-flex; align-items: center; gap: 6px;">
                                            <button type="button" onclick="editLoanModal({{ json_encode($loan) }})" style="padding: 5px 10px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="ph-bold ph-pencil"></i> Edit
                                            </button>
                                            <form action="{{ route('delete-loan-account', $loan->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to remove this loan account?');" style="display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" style="padding: 5px 8px; background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer;" title="Delete">
                                                    <i class="ph-bold ph-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 48px; color: #94a3b8;">
                                        No loan accounts found matching your query.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Card List --}}
                <div class="mob-loan-list">
                    @forelse($loans as $loan)
                        <div class="mob-loan-card">
                            <div class="mob-loan-card-top">
                                <div>
                                    <div class="mob-loan-title">{{ $loan->account_name }}</div>
                                    <div class="mob-loan-lender">{{ $loan->lender_bank ?: 'Lender Not Specified' }}</div>
                                </div>
                                <div style="font-size: 15px; font-weight: 800; color: #dc2626;">
                                    ₹{{ number_format($loan->current_balance, 2) }}
                                </div>
                            </div>
                            <div class="mob-loan-meta">
                                <div>
                                    @if($loan->account_number)
                                        <span style="font-family: monospace;">A/C: {{ $loan->account_number }}</span> ·
                                    @endif
                                    <span>Rate: {{ $loan->interest_rate ?: 'N/A' }}</span>
                                </div>
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <button type="button" onclick="editLoanModal({{ json_encode($loan) }})" style="padding: 4px 8px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 11px; font-weight: 700;">
                                        Edit
                                    </button>
                                    <form action="{{ route('delete-loan-account', $loan->id) }}" method="POST" onsubmit="return confirm('Remove this loan account?');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" style="padding: 4px 6px; background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; border-radius: 6px; font-size: 11px; font-weight: 700;">
                                            ✕
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div style="padding: 40px 20px; text-align: center; color: #94a3b8; background: #fff; border-radius: 12px; border: 1px solid #e2e8f0;">
                            No loan accounts recorded yet.
                        </div>
                    @endforelse
                </div>

            </div>
        @endif

    </div>

    {{-- Mobile Floating Action Button --}}
    <button type="button" class="mobile-fab-btn" onclick="openLoanModal()" title="Add Loan Account">
        <i class="ph-bold ph-plus"></i>
    </button>
</div>

{{-- Add / Edit Loan Account Modal --}}
<div id="loanModalBackdrop" class="modal-backdrop">
    <div class="modal-box">
        <div class="modal-hdr">
            <h3 id="modalLoanTitle">Add Loan Account</h3>
            <button type="button" onclick="closeLoanModal()">&times;</button>
        </div>

        <form method="POST" action="{{ route('save-loan-account') }}" id="loanForm">
            @csrf
            <input type="hidden" name="id" id="modalLoanId" value="">

            <div class="modal-bdy">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label">Account Name <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="account_name" id="modalLoanName" required placeholder="e.g. Business Term Loan - HDFC" class="form-input-custom">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Lender Bank <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="lender_bank" id="modalLender" placeholder="e.g. HDFC Bank Ltd" class="form-input-custom">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group" id="loanAcctNumGroup">
                        <label class="form-label">Loan Account # <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="account_number" id="modalLoanAcc" placeholder="Loan account number" oninput="validateLoanAccountNumber()" class="form-input-custom">
                    </div>
                    <div class="form-group" id="loanAcctConfirmGroup">
                        <label class="form-label">Confirm Account # <span style="color: #ef4444;">*</span></label>
                        <input type="password" id="modalLoanAccConfirm" placeholder="Re-enter account number" oninput="validateLoanAccountNumber()" class="form-input-custom">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label">Current Balance (₹) <span style="color: #ef4444;">*</span></label>
                        <input type="number" step="0.01" name="current_balance" id="modalLoanBalance" required placeholder="0.00" class="form-input-custom">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Balance as of Date</label>
                        <input type="date" name="balance_as_of" id="modalLoanAsOf" value="{{ date('Y-m-d') }}" class="form-input-custom">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label">Description / Remarks</label>
                        <input type="text" name="description" id="modalLoanDesc" placeholder="e.g. Auto-EMI on 10th" class="form-input-custom">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Loan Received In</label>
                        <select name="loan_received_in" id="modalLoanReceivedIn" class="form-input-custom">
                            <option value="Cash">Cash</option>
                            @if(isset($bankAccounts))
                                @foreach($bankAccounts as $accName)
                                    <option value="{{ $accName }}">{{ $accName }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>

                <div style="border-top: 1px dashed #e2e8f0; margin: 4px 0 14px; padding-top: 14px;">
                    <div style="font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">Loan Terms (Optional)</div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label">Interest Rate (% p.a.)</label>
                        <input type="text" name="interest_rate" id="modalLoanRate" placeholder="e.g. 9.25%" class="form-input-custom">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tenure (Months)</label>
                        <input type="number" name="term_duration_months" id="modalLoanMonths" placeholder="e.g. 48" class="form-input-custom">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Processing Fee</label>
                        <input type="text" name="processing_fee" id="modalLoanFee" placeholder="e.g. ₹5,000" class="form-input-custom">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Processing Fee Paid From</label>
                        <select name="processing_fee_paid_from" id="modalLoanFeePaidFrom" class="form-input-custom">
                            <option value="Cash">Cash</option>
                            @if(isset($bankAccounts))
                                @foreach($bankAccounts as $accName)
                                    <option value="{{ $accName }}">{{ $accName }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>
            </div>

            <div class="modal-ftr">
                <button type="button" class="btn-modal-cancel" onclick="closeLoanModal()">Cancel</button>
                <button type="submit" class="btn-modal-save">Save Loan Account</button>
            </div>
        </form>
    </div>
</div>

<script>
function openLoanModal() {
    document.getElementById('modalLoanTitle').textContent = 'Add Loan Account';
    document.getElementById('modalLoanId').value = '';
    document.getElementById('modalLoanName').value = '';
    document.getElementById('modalLender').value = '';
    document.getElementById('modalLoanAcc').value = '';
    if (document.getElementById('modalLoanAccConfirm')) document.getElementById('modalLoanAccConfirm').value = '';
    document.getElementById('modalLoanBalance').value = '';
    document.getElementById('modalLoanAsOf').value = '{{ date('Y-m-d') }}';
    document.getElementById('modalLoanRate').value = '';
    document.getElementById('modalLoanMonths').value = '';
    document.getElementById('modalLoanFee').value = '';
    document.getElementById('modalLoanDesc').value = '';
    if (document.getElementById('modalLoanReceivedIn')) document.getElementById('modalLoanReceivedIn').value = 'Cash';
    if (document.getElementById('modalLoanFeePaidFrom')) document.getElementById('modalLoanFeePaidFrom').value = 'Cash';

    document.getElementById('loanModalBackdrop').classList.add('show');
}

function editLoanModal(loan) {
    document.getElementById('modalLoanTitle').textContent = 'Edit Loan Account';
    document.getElementById('modalLoanId').value = loan.id;
    document.getElementById('modalLoanName').value = loan.account_name || '';
    document.getElementById('modalLender').value = loan.lender_bank || '';
    document.getElementById('modalLoanAcc').value = loan.account_number || '';
    if (document.getElementById('modalLoanAccConfirm')) document.getElementById('modalLoanAccConfirm').value = loan.account_number || '';
    document.getElementById('modalLoanBalance').value = loan.current_balance || '';
    document.getElementById('modalLoanAsOf').value = loan.balance_as_of || '{{ date('Y-m-d') }}';
    document.getElementById('modalLoanRate').value = loan.interest_rate || '';
    document.getElementById('modalLoanMonths').value = loan.term_duration_months || '';
    document.getElementById('modalLoanFee').value = loan.processing_fee || '';
    document.getElementById('modalLoanDesc').value = loan.description || '';
    if (document.getElementById('modalLoanReceivedIn')) document.getElementById('modalLoanReceivedIn').value = loan.loan_received_in || 'Cash';
    if (document.getElementById('modalLoanFeePaidFrom')) document.getElementById('modalLoanFeePaidFrom').value = loan.processing_fee_paid_from || 'Cash';

    document.getElementById('loanModalBackdrop').classList.add('show');
}

function closeLoanModal() {
    document.getElementById('loanModalBackdrop').classList.remove('show');
}

function validateLoanAccountNumber() {
    const num = document.getElementById('modalLoanAcc').value.trim();
    const confirmInput = document.getElementById('modalLoanAccConfirm');
    if (!confirmInput) return;
    const confirmNum = confirmInput.value.trim();

    if (num.length > 0 && confirmNum.length > 0) {
        if (num === confirmNum) {
            confirmInput.style.borderColor = '#16a34a';
            confirmInput.style.backgroundColor = '#f0fdf4';
        } else {
            confirmInput.style.borderColor = '#dc2626';
            confirmInput.style.backgroundColor = '#fef2f2';
        }
    } else {
        confirmInput.style.borderColor = '#e2e8f0';
        confirmInput.style.backgroundColor = '#fff';
    }
}

@if(request()->has('add'))
    window.addEventListener('DOMContentLoaded', openLoanModal);
@endif
</script>
@endsection
