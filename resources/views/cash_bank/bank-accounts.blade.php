@extends('layouts.app')

@section('title', 'Bank Accounts — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-bank" style="color: #2563eb;"></i>
        <span>Bank Accounts &amp; Payment Types</span>
    </div>
@endsection

@section('topbar-actions')
    <button type="button" class="btn-topbar-add" onclick="openAccountModal()">
        <i class="ph-bold ph-plus"></i> Add Bank Account
    </button>
@endsection

@push('head')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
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

    .bank-page-container {
        padding: 24px 28px 120px;
        max-width: 1200px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .bank-page-container {
            padding: 14px 14px 110px !important;
        }
    }

    /* Top Bar */
    .bank-header-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 24px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .bank-header-strip h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.5px;
    }

    /* KPI Summary Row */
    .bank-kpi-row {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 768px) {
        .bank-kpi-row {
            grid-template-columns: 1fr;
            gap: 12px;
        }
    }
    .bank-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .bank-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .bank-kpi-icon.blue { background: #eff6ff; color: #2563eb; }
    .bank-kpi-icon.green { background: #f0fdf4; color: #16a34a; }
    .bank-kpi-icon.purple { background: #f3e8ff; color: #7c3aed; }

    /* Account Neo-Bank Cards Grid */
    .acct-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 20px;
        margin-bottom: 28px;
    }
    @media (max-width: 768px) {
        .acct-grid {
            grid-template-columns: 1fr;
            gap: 14px;
        }
    }

    .acct-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border: 1.5px solid #e2e8f0;
        border-radius: 16px;
        padding: 22px 24px;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        position: relative;
        overflow: hidden;
    }
    .acct-card:hover {
        border-color: #2563eb;
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(37, 99, 235, 0.1);
    }
    .acct-card.is-primary-card {
        border-color: #fde047;
        background: linear-gradient(135deg, #fffefb 0%, #fefce8 100%);
    }

    .acct-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
    }
    .acct-brand-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .acct-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        background: #eff6ff;
        color: #2563eb;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }
    .acct-name {
        font-weight: 800;
        font-size: 15px;
        color: #0f172a;
    }
    .acct-holder {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 1px;
    }

    .acct-bal-box {
        margin: 14px 0 16px;
    }
    .acct-bal-lbl {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .acct-bal {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        margin-top: 2px;
    }

    .acct-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 14px;
        border-top: 1px dashed #e2e8f0;
        flex-wrap: wrap;
        gap: 8px;
    }
    .acct-num-pill {
        font-family: monospace;
        font-size: 12.5px;
        font-weight: 700;
        color: #475569;
        letter-spacing: 1px;
    }

    .badge-primary-acc {
        font-size: 11px;
        color: #854d0e;
        font-weight: 800;
        background: #fef9c3;
        border: 1px solid #fef08a;
        border-radius: 20px;
        padding: 3px 10px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .badge-upi-ready {
        font-size: 11px;
        color: #166534;
        font-weight: 800;
        background: #dcfce7;
        border: 1px solid #bbf7d0;
        border-radius: 20px;
        padding: 3px 10px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    /* Topbar Add Button */
    .btn-topbar-add {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 18px;
        background: #2563eb;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25);
        transition: all 0.15s ease;
    }
    .btn-topbar-add:hover {
        background: #1d4ed8;
    }

    /* Empty Hero State */
    .bank-empty-hero {
        text-align: center;
        padding: 50px 20px;
        background: #ffffff;
        border: 1.5px dashed #cbd5e1;
        border-radius: 18px;
    }
    .bank-hero-icon {
        width: 68px;
        height: 68px;
        background: #eff6ff;
        color: #2563eb;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        margin-bottom: 16px;
    }
    .bank-hero-title {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 6px 0;
    }
    .bank-hero-sub {
        font-size: 13px;
        color: #64748b;
        max-width: 500px;
        margin: 0 auto 24px;
        line-height: 1.5;
    }

    .bank-feature-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-top: 36px;
        text-align: left;
    }
    @media (max-width: 768px) {
        .bank-feature-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }
    }
    .bank-feature-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 18px;
    }
    .bank-feature-title {
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 4px;
    }
    .bank-feature-sub {
        font-size: 12px;
        color: #64748b;
        line-height: 1.4;
    }

    /* Mobile FAB */
    .mobile-fab-btn {
        display: none;
    }
    @media (max-width: 768px) {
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
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff;
            font-size: 24px;
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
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
    .form-input {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 14px;
        border: 1.5px solid #e2e8f0;
        border-radius: 9px;
        font-size: 13.5px;
        color: #0f172a;
        background: #fff;
        outline: none;
        transition: border-color 0.15s ease;
    }
    .form-input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
    .input-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }
    .validation-icon {
        position: absolute;
        right: 12px;
        font-size: 14px;
        font-weight: 800;
        display: none;
    }
    .form-group.valid .validation-icon.icon-valid {
        display: block;
        color: #16a34a;
    }
    .form-group.invalid .validation-icon.icon-invalid {
        display: block;
        color: #dc2626;
    }
    .form-group.invalid .form-input {
        border-color: #f87171 !important;
        background-color: #fef2f2 !important;
    }
    .form-group.valid .form-input {
        border-color: #4ade80 !important;
    }
    .validation-msg {
        font-size: 11px;
        color: #dc2626;
        margin-top: 4px;
        display: none;
        font-weight: 600;
    }
    .form-group.invalid .validation-msg {
        display: block;
    }

    .req-details-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 16px;
    }
    .req-box-title {
        font-size: 11px;
        font-weight: 800;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 12px;
    }
    .upi-box {
        background: #fff;
        border: 1.5px dashed #cbd5e1;
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 16px;
        display: flex;
        gap: 16px;
        align-items: center;
    }
    .qr-preview-box {
        width: 96px;
        height: 96px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fafafa;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        color: #94a3b8;
        font-weight: 600;
        flex-shrink: 0;
        text-align: center;
        padding: 4px;
    }
    .primary-banner {
        background: #fffbeb;
        border: 1px solid #fef08a;
        border-radius: 12px;
        padding: 12px 16px;
        margin-bottom: 16px;
    }
    .modal-ftr {
        padding: 16px 24px;
        background: #fafafa;
        border-top: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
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
        background: #2563eb;
        color: #fff;
        border: none;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25);
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="bank-page-container">

        @if(session('success'))
            <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 18px; border-radius: 10px; font-size: 13.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="ph-bold ph-check-circle" style="font-size: 18px;"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- Top Navigation Header --}}
        <div class="bank-header-strip">
            <div>
                <a href="{{ route('cash-bank') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 6px;">
                    <i class="ph-bold ph-arrow-left"></i> Cash &amp; Bank Hub
                </a>
                <h1>
                    Bank Accounts
                    <span style="display:none;">Bank Accounts &amp; Payment Types</span>
                </h1>
            </div>

            @if(isset($accounts) && count($accounts) > 0)
                <button type="button" class="btn-topbar-add" onclick="openAccountModal()">
                    <i class="ph-bold ph-plus"></i> Add Bank Account
                </button>
            @endif
        </div>

        @if(isset($accounts) && count($accounts) > 0)
            @php
                $totalBankBalance = $accounts->sum('opening_balance');
                $primaryAccount = $accounts->firstWhere('is_primary', 1);
            @endphp

            {{-- KPI Summary Row --}}
            <div class="bank-kpi-row">
                <div class="bank-kpi-card">
                    <div class="bank-kpi-icon blue">
                        <i class="ph-bold ph-bank"></i>
                    </div>
                    <div>
                        <div style="font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Bank Balance</div>
                        <div style="font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 2px;">
                            ₹{{ number_format($totalBankBalance, 2) }}
                        </div>
                    </div>
                </div>

                <div class="bank-kpi-card">
                    <div class="bank-kpi-icon purple">
                        <i class="ph-bold ph-credit-card"></i>
                    </div>
                    <div>
                        <div style="font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Configured Accounts</div>
                        <div style="font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 2px;">
                            {{ $accounts->count() }} Accounts
                        </div>
                    </div>
                </div>

                <div class="bank-kpi-card">
                    <div class="bank-kpi-icon green">
                        <i class="ph-bold ph-star"></i>
                    </div>
                    <div>
                        <div style="font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Primary Invoice Account</div>
                        <div style="font-size: 16px; font-weight: 800; color: #0f172a; margin-top: 2px; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                            {{ $primaryAccount ? $primaryAccount->type_name : 'None Selected' }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Neo-Bank Accounts Grid --}}
            <div class="acct-grid">
                @foreach($accounts as $b)
                    <div class="acct-card {{ !empty($b->is_primary) ? 'is-primary-card' : '' }}" onclick="editAccountModal({{ json_encode($b) }})">
                        <div class="acct-card-top">
                            <div class="acct-brand-left">
                                <div class="acct-icon">
                                    <i class="ph-bold ph-bank"></i>
                                </div>
                                <div>
                                    <div class="acct-name">{{ $b->type_name }}</div>
                                    <div class="acct-holder">{{ $b->account_holder_name ?? 'Registered Business Account' }}</div>
                                </div>
                            </div>
                            <div>
                                <i class="ph-bold ph-pencil-simple" style="color: #94a3b8; font-size: 16px;"></i>
                            </div>
                        </div>

                        <div class="acct-bal-box">
                            <div class="acct-bal-lbl">Available Balance</div>
                            <div class="acct-bal">₹{{ number_format($b->opening_balance, 2) }}</div>
                        </div>

                        <div class="acct-card-footer">
                            <div class="acct-num-pill">
                                @if(!empty($b->account_number))
                                    •••• •••• {{ substr($b->account_number, -4) }}
                                    <span style="display:none;">{{ $b->account_number }}</span>
                                @else
                                    <span>No A/C #</span>
                                @endif
                            </div>

                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                @if(!empty($b->is_primary))
                                    <span class="badge-primary-acc">
                                        ⭐ Primary
                                    </span>
                                @endif
                                @if(!empty($b->upi_id))
                                    <span class="badge-upi-ready">
                                        <i class="ph-bold ph-qr-code"></i> UPI QR
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            {{-- Empty Hero State --}}
            <div class="bank-empty-hero">
                <div class="bank-hero-icon">
                    <i class="ph-bold ph-bank"></i>
                </div>
                <h2 class="bank-hero-title">Manage Multiple Bank Accounts</h2>
                <p class="bank-hero-sub">Add your commercial bank accounts to track UPI, Net Banking, and Card deposits separately from Cash. QR codes will automatically render on your invoices!</p>
                <button type="button" class="btn-topbar-add" onclick="openAccountModal()">
                    <i class="ph-bold ph-plus"></i> Add Your First Bank Account
                </button>

                <div class="bank-feature-grid">
                    <div class="bank-feature-card">
                        <div class="bank-feature-title">
                            <i class="ph-bold ph-printer" style="color: #2563eb;"></i> Bank Details on Invoices
                        </div>
                        <div class="bank-feature-sub">Print account details & IFSC directly on invoices for instant NEFT/RTGS/IMPS payments.</div>
                    </div>
                    <div class="bank-feature-card">
                        <div class="bank-feature-title">
                            <i class="ph-bold ph-credit-card" style="color: #16a34a;"></i> Multiple Payment Methods
                        </div>
                        <div class="bank-feature-sub">Categorize payments received across Banks, UPI, Cash, and Cheques with 100% reconciliation.</div>
                    </div>
                    <div class="bank-feature-card">
                        <div class="bank-feature-title">
                            <i class="ph-bold ph-qr-code" style="color: #7c3aed;"></i> Dynamic UPI QR Code
                        </div>
                        <div class="bank-feature-sub">Print UPI dynamic QR codes on bills so clients can simply scan and pay via PhonePe, GPay, or Paytm.</div>
                    </div>
                </div>
            </div>
        @endif

    </div>

    {{-- Mobile FAB --}}
    <button type="button" class="mobile-fab-btn" onclick="openAccountModal()" title="Add Bank Account">
        <i class="ph-bold ph-plus"></i>
    </button>
</div>

{{-- Add / Edit Bank Account Modal --}}
<div id="accountModalBackdrop" class="modal-backdrop">
    <div class="modal-box">
        <div class="modal-hdr">
            <h3 id="modalTitle">Add Bank Account</h3>
            <button type="button" onclick="closeAccountModal()">&times;</button>
        </div>

        <form method="POST" action="{{ route('save-bank-account') }}" id="accountForm" onsubmit="return handleAccountFormSubmit(event)">
            @csrf
            <input type="hidden" name="id" id="modalAccountId" value="">

            <div class="modal-bdy">
                <div class="form-group">
                    <label class="form-label">Account Display Name <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="type_name" id="modalTypeName" required placeholder="e.g. HDFC Current A/c, ICICI Corporate" class="form-input" oninput="updateQrPreview()">
                </div>

                {{-- Bank Details Box --}}
                <div class="req-details-box">
                    <div class="req-box-title">Bank Details (Required for Invoicing)</div>

                    <div class="form-group">
                        <label class="form-label">Account Holder Name <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="account_holder_name" id="modalHolder" placeholder="Name registered with bank" class="form-input" oninput="updateQrPreview()">
                    </div>

                    <div class="form-group" id="acctNumGroup">
                        <label class="form-label">Account Number <span style="color: #ef4444;">*</span></label>
                        <div class="input-wrap">
                            <input type="text" name="account_number" id="modalAccNum" placeholder="Enter bank account number" class="form-input" oninput="validateAccountNumber()">
                        </div>
                    </div>

                    <div class="form-group" id="acctConfirmGroup">
                        <label class="form-label">Confirm Account Number <span style="color: #ef4444;">*</span></label>
                        <div class="input-wrap">
                            <input type="password" id="modalConfirmAccNum" placeholder="Re-enter account number" class="form-input" oninput="validateAccountNumber()">
                            <span class="validation-icon icon-valid">✓</span>
                            <span class="validation-icon icon-invalid">✗</span>
                        </div>
                        <div class="validation-msg">Account numbers do not match!</div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;" id="ifscGroup">
                        <label class="form-label">IFSC Code <span style="color: #ef4444;">*</span></label>
                        <div class="input-wrap">
                            <input type="text" name="ifsc_code" id="modalIfsc" placeholder="e.g. HDFC0001234" class="form-input" style="text-transform: uppercase;" oninput="validateIFSC(this)">
                            <span class="validation-icon icon-valid">✓</span>
                            <span class="validation-icon icon-invalid">✗</span>
                        </div>
                        <div class="validation-msg">Invalid IFSC format (e.g. 4 letters, zero, 6 characters).</div>
                    </div>
                </div>

                {{-- UPI QR Box --}}
                <div class="upi-box">
                    <div style="flex: 1;">
                        <div class="form-group" style="margin-bottom: 6px;">
                            <label class="form-label">UPI ID / VPA (Optional)</label>
                            <input type="text" name="upi_id" id="modalUpiId" placeholder="e.g. company@okhdfcbank" class="form-input" oninput="updateQrPreview()">
                        </div>
                        <div style="font-size: 11px; color: #64748b; line-height: 1.4;">
                            Enter UPI ID to auto-generate a scannable payment QR code on invoices.
                        </div>
                        <div class="qr-status waiting" id="qrStatus" style="font-size: 11.5px; font-weight: 700; margin-top: 6px; color: #64748b;">Enter UPI ID to generate</div>
                    </div>
                    <div class="qr-preview-box" id="qrPreviewBox">
                        No QR yet
                    </div>
                </div>

                {{-- Set as Primary Account --}}
                <div class="primary-banner">
                    <label style="display: flex; align-items: flex-start; gap: 8px; font-size: 13px; font-weight: 700; color: #854d0e; cursor: pointer;">
                        <input type="checkbox" name="is_primary" id="modalIsPrimary" value="1" style="margin-top: 3px;">
                        <div>
                            ⭐ Set as Primary Account
                            <div style="font-size: 11.5px; font-weight: 500; color: #b45309;">QR code and bank details of this account will print on invoices.</div>
                        </div>
                    </label>
                </div>

                {{-- Opening Balance & Date --}}
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label">Opening Balance (₹)</label>
                        <input type="number" step="0.01" name="opening_balance" id="modalOpeningBal" value="0" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">As of Date</label>
                        <input type="date" name="as_of_date" id="modalBalDate" value="{{ date('Y-m-d') }}" class="form-input">
                    </div>
                </div>
            </div>

            <div class="modal-ftr">
                <button type="button" id="btnDelete" onclick="deleteAccount()" style="display: none; padding: 8px 18px; background: #fff; border: 1px solid #fca5a5; color: #dc2626; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer;">
                    <i class="ph-bold ph-trash"></i> Delete
                </button>
                <div style="display: flex; gap: 10px; margin-left: auto;">
                    <button type="button" class="btn-modal-cancel" onclick="closeAccountModal()">Cancel</button>
                    <button type="submit" class="btn-modal-save">Save Account</button>
                </div>
            </div>
        </form>
    </div>
</div>

<form id="deleteAccountForm" method="POST" action="" style="display:none;">
    @csrf
    @method('DELETE')
</form>

<script>
function openAccountModal() {
    document.getElementById('modalTitle').textContent = 'Add Bank Account';
    document.getElementById('modalAccountId').value = '';
    document.getElementById('modalTypeName').value = '';
    document.getElementById('modalHolder').value = '';
    document.getElementById('modalAccNum').value = '';
    document.getElementById('modalConfirmAccNum').value = '';
    document.getElementById('modalIfsc').value = '';
    document.getElementById('modalUpiId').value = '';
    document.getElementById('modalOpeningBal').value = '0';
    document.getElementById('modalBalDate').value = '{{ date('Y-m-d') }}';
    document.getElementById('modalIsPrimary').checked = false;

    document.getElementById('btnDelete').style.display = 'none';
    document.querySelectorAll('.form-group').forEach(el => el.classList.remove('valid', 'invalid'));
    updateQrPreview();

    document.getElementById('accountModalBackdrop').classList.add('show');
}

function editAccountModal(acc) {
    document.getElementById('modalTitle').textContent = 'Edit Bank Account';
    document.getElementById('modalAccountId').value = acc.id;
    document.getElementById('modalTypeName').value = acc.type_name || '';
    document.getElementById('modalHolder').value = acc.account_holder_name || '';
    document.getElementById('modalAccNum').value = acc.account_number || '';
    document.getElementById('modalConfirmAccNum').value = acc.account_number || '';
    document.getElementById('modalIfsc').value = acc.ifsc_code || '';
    document.getElementById('modalUpiId').value = acc.upi_id || '';
    document.getElementById('modalOpeningBal').value = acc.opening_balance || '0';
    document.getElementById('modalBalDate').value = acc.opening_balance_date || '{{ date('Y-m-d') }}';
    document.getElementById('modalIsPrimary').checked = !!acc.is_primary;

    document.getElementById('btnDelete').style.display = 'block';
    document.querySelectorAll('.form-group').forEach(el => el.classList.remove('valid', 'invalid'));

    validateAccountNumber();
    validateIFSC(document.getElementById('modalIfsc'));
    updateQrPreview();

    document.getElementById('accountModalBackdrop').classList.add('show');
}

function closeAccountModal() {
    document.getElementById('accountModalBackdrop').classList.remove('show');
}

function updateQrPreview() {
    const upiId = document.getElementById('modalUpiId').value.trim();
    const holderName = document.getElementById('modalHolder').value.trim() || document.getElementById('modalTypeName').value.trim() || 'Merchant';
    const box = document.getElementById('qrPreviewBox');
    const status = document.getElementById('qrStatus');
    const upiPattern = /^[\w.\-]{2,}@[\w.\-]{2,}$/;

    if (!upiId || !upiPattern.test(upiId)) {
        box.innerHTML = 'No QR yet';
        status.textContent = upiId ? "Invalid UPI ID format" : 'Enter UPI ID to generate';
        status.style.color = '#64748b';
        return;
    }

    const upiUri = `upi://pay?pa=${encodeURIComponent(upiId)}&pn=${encodeURIComponent(holderName)}&cu=INR`;
    box.innerHTML = '';
    new QRCode(box, { text: upiUri, width: 88, height: 88, correctLevel: QRCode.CorrectLevel.M });

    status.textContent = 'UPI QR ready for invoices';
    status.style.color = '#16a34a';
}

function validateAccountNumber() {
    const num = document.getElementById('modalAccNum').value.trim();
    const confirmNum = document.getElementById('modalConfirmAccNum').value.trim();
    const group = document.getElementById('acctConfirmGroup');

    if (num.length === 0 && confirmNum.length === 0) {
        group.classList.remove('valid', 'invalid');
        return;
    }

    if (num === confirmNum && num.length > 0) {
        group.classList.remove('invalid');
        group.classList.add('valid');
    } else {
        group.classList.remove('valid');
        group.classList.add('invalid');
    }
}

function validateIFSC(input) {
    input.value = input.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    const ifsc = input.value;
    const group = document.getElementById('ifscGroup');
    const ifscRegex = /^[A-Z]{4}0[A-Z0-9]{6}$/;

    if (ifsc.length === 0) {
        group.classList.remove('valid', 'invalid');
        return;
    }

    if (ifsc.length === 11 && ifscRegex.test(ifsc)) {
        group.classList.remove('invalid');
        group.classList.add('valid');
    } else {
        group.classList.remove('valid');
        group.classList.add('invalid');
    }
}

function deleteAccount() {
    const id = document.getElementById('modalAccountId').value;
    if (!id) return;
    if (confirm('Are you sure you want to delete this bank account?')) {
        const form = document.getElementById('deleteAccountForm');
        form.action = `/delete-bank-account/${id}`;
        form.submit();
    }
}

function handleAccountFormSubmit(e) {
    const name = document.getElementById('modalTypeName').value.trim();
    if (!name) {
        alert('Please enter an account display name.');
        document.getElementById('modalTypeName').focus();
        return false;
    }

    const holder = document.getElementById('modalHolder').value.trim();
    if (!holder) {
        alert('Please enter the Account Holder Name.');
        document.getElementById('modalHolder').focus();
        return false;
    }

    const acctNum = document.getElementById('modalAccNum').value.trim();
    const confirmNum = document.getElementById('modalConfirmAccNum').value.trim();

    if (!acctNum) {
        alert('Please enter the Bank Account Number.');
        document.getElementById('modalAccNum').focus();
        return false;
    }

    if (acctNum !== confirmNum) {
        alert('Account numbers do not match! Please confirm the account number.');
        document.getElementById('modalConfirmAccNum').focus();
        return false;
    }

    const ifsc = document.getElementById('modalIfsc').value.trim();
    const ifscRegex = /^[A-Z]{4}0[A-Z0-9]{6}$/;

    if (!ifsc) {
        alert('Please enter the IFSC Code.');
        document.getElementById('modalIfsc').focus();
        return false;
    }

    if (!ifscRegex.test(ifsc)) {
        alert('Please enter a valid 11-digit IFSC code (e.g., HDFC0001234).');
        document.getElementById('modalIfsc').focus();
        return false;
    }

    const upiId = document.getElementById('modalUpiId').value.trim();
    const upiPattern = /^[\w.\-]{2,}@[\w.\-]{2,}$/;
    if (upiId && !upiPattern.test(upiId)) {
        alert('Please enter a valid UPI ID, or leave it blank.');
        document.getElementById('modalUpiId').focus();
        return false;
    }

    if (document.getElementById('modalIsPrimary').checked) {
        const ok = confirm('This will make "' + name + '" the Primary account. Its QR code and bank details will now print on all new invoices, replacing whichever account was primary before.\n\nContinue?');
        if (!ok) return false;
    }

    return true;
}

@if(request()->has('add'))
    window.addEventListener('DOMContentLoaded', openAccountModal);
@endif
</script>
@endsection
