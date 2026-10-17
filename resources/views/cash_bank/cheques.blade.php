@extends('layouts.app')

@section('title', 'Cheques Register — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-receipt" style="color: #6366f1;"></i>
        <span>Cheque Details &amp; Clearance</span>
    </div>
@endsection

@section('topbar-actions')
    <button type="button" class="btn-topbar-cheque" onclick="openChequeModal()">
        <i class="ph-bold ph-plus"></i> Add Cheque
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

    .cheque-container {
        padding: 24px 28px 120px;
        max-width: 1200px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .cheque-container {
            padding: 14px 14px 110px !important;
        }
    }

    /* Top Strip */
    .chq-top-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 24px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .chq-top-strip h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.5px;
    }

    .btn-topbar-cheque {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 18px;
        background: #4f46e5;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(79, 70, 229, 0.25);
        transition: all 0.15s ease;
    }
    .btn-topbar-cheque:hover {
        background: #4338ca;
    }

    /* KPI Summary Row */
    .chq-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 900px) {
        .chq-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 480px) {
        .chq-kpi-grid {
            grid-template-columns: 1fr;
        }
    }

    .chq-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .chq-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .chq-kpi-icon.indigo { background: #eef2ff; color: #4f46e5; }
    .chq-kpi-icon.amber { background: #fef3c7; color: #d97706; }
    .chq-kpi-icon.green { background: #dcfce7; color: #16a34a; }
    .chq-kpi-icon.blue { background: #e0f2fe; color: #0284c7; }

    .chq-kpi-val {
        font-size: 19px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .chq-kpi-lbl {
        font-size: 11.5px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 3px;
    }

    /* Toolbar & Search & Tabs */
    .chq-toolbar {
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
    .chq-tabs-group {
        display: flex;
        gap: 6px;
        overflow-x: auto;
    }
    .chq-tab-btn {
        padding: 6px 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        border: 1px solid transparent;
        background: #f1f5f9;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .chq-tab-btn.active {
        background: #4f46e5;
        color: #ffffff;
    }

    .chq-search-box {
        position: relative;
        width: 250px;
    }
    .chq-search-box i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 16px;
    }
    .chq-search-input {
        width: 100%;
        padding: 8px 12px 8px 36px;
        border: 1.5px solid #e2e8f0;
        border-radius: 9px;
        font-size: 13px;
        outline: none;
        background: #f8fafc;
        box-sizing: border-box;
    }
    .chq-search-input:focus {
        border-color: #4f46e5;
        background: #fff;
    }

    /* Table Container Card */
    .chq-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: none;
        border-radius: 0 0 14px 14px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
        margin-bottom: 24px;
    }

    .chq-desktop-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    .chq-desktop-table th {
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
    .chq-desktop-table td {
        padding: 13px 18px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        color: #1e293b;
        vertical-align: middle;
    }
    .chq-desktop-table tr:hover td {
        background: #fcfdfe;
    }

    /* Status Badges */
    .badge-status {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 800;
        text-transform: capitalize;
    }
    .badge-status.cleared { background: #dcfce7; color: #15803d; }
    .badge-status.pending { background: #fef3c7; color: #b45309; }
    .badge-status.bounced, .badge-status.cancelled { background: #fee2e2; color: #b91c1c; }

    .badge-direction {
        display: inline-flex;
        align-items: center;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
    }
    .badge-direction.received { background: #dcfce7; color: #166534; }
    .badge-direction.issued { background: #eff6ff; color: #1e40af; }

    /* ── MOBILE ADAPTATIONS ────────────────────────────────────────── */
    .mob-cheque-list {
        display: none;
    }
    .mobile-fab-btn {
        display: none;
    }

    @media (max-width: 768px) {
        .chq-desktop-table-wrapper {
            display: none !important;
        }
        .chq-toolbar {
            border-radius: 14px;
            margin-bottom: 14px;
        }
        .chq-table-card {
            background: transparent;
            border: none;
            box-shadow: none;
        }
        .mob-cheque-list {
            display: flex !important;
            flex-direction: column;
            gap: 10px;
        }
        .mob-cheque-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 14px 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .mob-cheque-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .mob-cheque-num {
            font-size: 14.5px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.5px;
        }
        .mob-cheque-party {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin-top: 2px;
        }
        .mob-cheque-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
            margin-top: 8px;
            padding-top: 8px;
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
            background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
            color: #ffffff;
            font-size: 24px;
            box-shadow: 0 6px 20px rgba(79, 70, 229, 0.4);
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
        max-width: 460px;
        overflow: hidden;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }
    .modal-hdr {
        padding: 18px 22px;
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
        padding: 20px 22px;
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
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
    }

    .modal-ftr {
        padding: 16px 22px;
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
        background: #4f46e5;
        color: #fff;
        border: none;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(79, 70, 229, 0.25);
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="cheque-container">

        @if(session('success'))
            <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 18px; border-radius: 10px; font-size: 13.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="ph-bold ph-check-circle" style="font-size: 18px;"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- Top Navigation Header --}}
        <div class="chq-top-strip">
            <div>
                <a href="{{ route('cash-bank') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 6px;">
                    <i class="ph-bold ph-arrow-left"></i> Cash &amp; Bank Hub
                </a>
                <h1>Cheque Details</h1>
            </div>

            <button type="button" class="btn-topbar-cheque" onclick="openChequeModal()">
                <i class="ph-bold ph-plus"></i> Add Cheque
            </button>
        </div>

        @php
            $allCheques = $cheques ?? collect();
            $totalCount = $allCheques->count();
            $pendingTotal = $allCheques->where('status', 'Pending')->sum('amount');
            $clearedTotal = $allCheques->where('status', 'Cleared')->sum('amount');
            $receivedCount = $allCheques->where('cheque_type', 'Received')->count();
        @endphp

        {{-- KPI Cards Row --}}
        <div class="chq-kpi-grid">
            <div class="chq-kpi-card">
                <div class="chq-kpi-icon indigo">
                    <i class="ph-bold ph-receipt"></i>
                </div>
                <div>
                    <div class="chq-kpi-val">{{ $totalCount }}</div>
                    <div class="chq-kpi-lbl">Total Cheques</div>
                </div>
            </div>

            <div class="chq-kpi-card">
                <div class="chq-kpi-icon amber">
                    <i class="ph-bold ph-clock"></i>
                </div>
                <div>
                    <div class="chq-kpi-val" style="color: #b45309;">₹{{ number_format($pendingTotal, 2) }}</div>
                    <div class="chq-kpi-lbl">Pending Clearance</div>
                </div>
            </div>

            <div class="chq-kpi-card">
                <div class="chq-kpi-icon green">
                    <i class="ph-bold ph-check-circle"></i>
                </div>
                <div>
                    <div class="chq-kpi-val" style="color: #15803d;">₹{{ number_format($clearedTotal, 2) }}</div>
                    <div class="chq-kpi-lbl">Cleared Amount</div>
                </div>
            </div>

            <div class="chq-kpi-card">
                <div class="chq-kpi-icon blue">
                    <i class="ph-bold ph-hand-coins"></i>
                </div>
                <div>
                    <div class="chq-kpi-val">{{ $receivedCount }} / {{ $totalCount - $receivedCount }}</div>
                    <div class="chq-kpi-lbl">Received / Issued</div>
                </div>
            </div>
        </div>

        {{-- Cheques Filter & Search Bar --}}
        <div class="chq-toolbar">
            <div class="chq-tabs-group">
                <button type="button" class="chq-tab-btn active" onclick="filterByStatus('all', this)">All</button>
                <button type="button" class="chq-tab-btn" onclick="filterByStatus('Pending', this)">Pending</button>
                <button type="button" class="chq-tab-btn" onclick="filterByStatus('Cleared', this)">Cleared</button>
                <button type="button" class="chq-tab-btn" onclick="filterByStatus('Received', this)">Received</button>
                <button type="button" class="chq-tab-btn" onclick="filterByStatus('Issued', this)">Issued</button>
            </div>

            <div class="chq-search-box">
                <i class="ph-bold ph-magnifying-glass"></i>
                <input type="text" id="chequeSearchInput" class="chq-search-input" placeholder="Search cheques..." onkeyup="filterChequeTable()">
            </div>
        </div>

        {{-- Main Table / List Card --}}
        <div class="chq-table-card">

            @if(isset($cheques) && count($cheques) > 0)
                {{-- Desktop Table --}}
                <div class="chq-desktop-table-wrapper">
                    <table class="chq-desktop-table" id="chequesTable">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th style="width: 140px;">Cheque #</th>
                                <th style="width: 110px;">Type</th>
                                <th>Party Name</th>
                                <th>Bank</th>
                                <th style="width: 120px;">Cheque Date</th>
                                <th style="width: 120px;">Status</th>
                                <th style="width: 140px; text-align: right;">Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($cheques as $idx => $c)
                                <tr class="chq-data-row" data-status="{{ $c->status }}" data-type="{{ $c->cheque_type }}">
                                    <td style="color: #94a3b8; font-weight: 700;">{{ $idx + 1 }}</td>
                                    <td style="font-weight: 800; color: #0f172a; font-family: monospace; font-size: 13.5px;">
                                        {{ $c->cheque_number }}
                                    </td>
                                    <td>
                                        <span class="badge-direction {{ strtolower($c->cheque_type) }}">
                                            {{ $c->cheque_type }}
                                        </span>
                                    </td>
                                    <td style="font-weight: 700; color: #0f172a;">
                                        {{ $c->party->party_name ?? '—' }}
                                    </td>
                                    <td style="color: #475569;">
                                        {{ $c->bank_name ?: '—' }}
                                    </td>
                                    <td style="color: #64748b; font-weight: 600;">
                                        {{ \Carbon\Carbon::parse($c->cheque_date)->format('d M Y') }}
                                    </td>
                                    <td>
                                        <span class="badge-status {{ strtolower($c->status) }}">
                                            {{ $c->status }}
                                        </span>
                                    </td>
                                    <td style="text-align: right; font-weight: 800; color: #0f172a; font-size: 14px;">
                                        ₹{{ number_format($c->amount, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Card List --}}
                <div class="mob-cheque-list" id="mobChequeList">
                    @foreach($cheques as $c)
                        <div class="mob-cheque-card chq-mob-item" data-status="{{ $c->status }}" data-type="{{ $c->cheque_type }}">
                            <div class="mob-cheque-top">
                                <div>
                                    <div class="mob-cheque-num">#{{ $c->cheque_number }}</div>
                                    <div class="mob-cheque-party">{{ $c->party->party_name ?? 'General Party' }}</div>
                                    @if($c->bank_name)
                                        <div style="font-size: 11px; color: #64748b; margin-top: 1px;">{{ $c->bank_name }}</div>
                                    @endif
                                </div>
                                <div style="font-size: 15px; font-weight: 800; color: #0f172a;">
                                    ₹{{ number_format($c->amount, 2) }}
                                </div>
                            </div>
                            <div class="mob-cheque-meta">
                                <div style="display: flex; gap: 6px;">
                                    <span class="badge-direction {{ strtolower($c->cheque_type) }}">{{ $c->cheque_type }}</span>
                                    <span class="badge-status {{ strtolower($c->status) }}">{{ $c->status }}</span>
                                </div>
                                <span>{{ \Carbon\Carbon::parse($c->cheque_date)->format('d M Y') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                {{-- Empty State --}}
                <div style="text-align: center; padding: 60px 20px; color: #94a3b8;">
                    <i class="ph-bold ph-receipt" style="font-size: 40px; display: block; margin-bottom: 12px; color: #cbd5e1;"></i>
                    <h2 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 4px 0;">No Cheques to Show</h2>
                    <p style="font-size: 13px; color: #64748b; margin: 0 0 20px 0;">You haven't recorded any post-dated or cleared cheques yet.</p>
                    <button type="button" class="btn-topbar-cheque" onclick="openChequeModal()">
                        <i class="ph-bold ph-plus"></i> Add Your First Cheque
                    </button>
                </div>
            @endif

        </div>

    </div>

    {{-- Mobile Floating Action Button --}}
    <button type="button" class="mobile-fab-btn" onclick="openChequeModal()" title="Add Cheque">
        <i class="ph-bold ph-plus"></i>
    </button>
</div>

{{-- Add Cheque Modal --}}
<div id="chequeModalBackdrop" class="modal-backdrop">
    <div class="modal-box">
        <div class="modal-hdr">
            <h3>Add Cheque Transaction</h3>
            <button type="button" onclick="closeChequeModal()">&times;</button>
        </div>

        <form method="POST" action="{{ route('save-cheque') }}">
            @csrf
            <div class="modal-bdy">
                <div style="display: flex; gap: 20px; margin-bottom: 16px;">
                    <label style="display: flex; align-items: center; gap: 6px; font-size: 13.5px; cursor: pointer; color: #0f172a; font-weight: 700;">
                        <input type="radio" name="cheque_type" value="Received" checked style="accent-color: #4f46e5;"> Received (Payment In)
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; font-size: 13.5px; cursor: pointer; color: #0f172a; font-weight: 700;">
                        <input type="radio" name="cheque_type" value="Issued" style="accent-color: #4f46e5;"> Issued (Payment Out)
                    </label>
                </div>

                <div class="form-group">
                    <label class="form-label">Party Name</label>
                    <select name="party_id" class="form-input-custom">
                        <option value="">-- Select Party (Optional) --</option>
                        @foreach($parties as $p)
                            <option value="{{ $p->id }}">{{ $p->party_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">Cheque Number <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="cheque_number" required placeholder="e.g. 123456" class="form-input-custom">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Bank Name</label>
                        <input type="text" name="bank_name" placeholder="e.g. HDFC Bank" class="form-input-custom">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">Amount (₹) <span style="color: #ef4444;">*</span></label>
                        <input type="number" step="0.01" name="amount" required placeholder="0.00" class="form-input-custom">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Cheque Date</label>
                        <input type="date" name="cheque_date" value="{{ date('Y-m-d') }}" class="form-input-custom">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Notes / Description</label>
                    <input type="text" name="description" placeholder="Optional reference note" class="form-input-custom">
                </div>
            </div>

            <div class="modal-ftr">
                <button type="button" class="btn-modal-cancel" onclick="closeChequeModal()">Cancel</button>
                <button type="submit" class="btn-modal-save">Save Cheque</button>
            </div>
        </form>
    </div>
</div>

<script>
let currentStatusFilter = 'all';

function openChequeModal() {
    document.getElementById('chequeModalBackdrop').classList.add('show');
}

function closeChequeModal() {
    document.getElementById('chequeModalBackdrop').classList.remove('show');
}

function filterByStatus(status, btn) {
    currentStatusFilter = status;
    document.querySelectorAll('.chq-tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filterChequeTable();
}

function filterChequeTable() {
    const q = document.getElementById('chequeSearchInput').value.toLowerCase();
    
    // Desktop rows
    const rows = document.querySelectorAll('.chq-data-row');
    rows.forEach(r => {
        const rowStatus = r.getAttribute('data-status');
        const rowType = r.getAttribute('data-type');
        const text = r.textContent.toLowerCase();

        const matchesStatus = currentStatusFilter === 'all' || 
                              rowStatus === currentStatusFilter || 
                              rowType === currentStatusFilter;
        const matchesQuery = text.includes(q);

        r.style.display = (matchesStatus && matchesQuery) ? '' : 'none';
    });

    // Mobile items
    const items = document.querySelectorAll('.chq-mob-item');
    items.forEach(it => {
        const rowStatus = it.getAttribute('data-status');
        const rowType = it.getAttribute('data-type');
        const text = it.textContent.toLowerCase();

        const matchesStatus = currentStatusFilter === 'all' || 
                              rowStatus === currentStatusFilter || 
                              rowType === currentStatusFilter;
        const matchesQuery = text.includes(q);

        it.style.display = (matchesStatus && matchesQuery) ? '' : 'none';
    });
}
</script>
@endsection
