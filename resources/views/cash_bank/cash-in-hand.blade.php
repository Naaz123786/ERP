@extends('layouts.app')

@section('title', 'Cash In Hand — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-money" style="color: #16a34a;"></i>
        <span>Cash In Hand Management</span>
    </div>
@endsection

@section('topbar-actions')
    <button type="button" class="btn-topbar-adjust" onclick="openAdjustModal()">
        <i class="ph-bold ph-arrows-left-right"></i> Adjust Cash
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

    .cash-container {
        padding: 24px 28px 120px;
        max-width: 1200px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .cash-container {
            padding: 14px 14px 110px !important;
        }
    }

    /* Top Strip */
    .cash-top-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 24px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .cash-top-strip h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.5px;
    }

    /* KPI Grid */
    .cash-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 900px) {
        .cash-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 480px) {
        .cash-kpi-grid {
            grid-template-columns: 1fr;
        }
    }

    .cash-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .cash-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .cash-kpi-icon.green { background: #dcfce7; color: #16a34a; }
    .cash-kpi-icon.red { background: #fee2e2; color: #dc2626; }
    .cash-kpi-icon.blue { background: #e0f2fe; color: #0284c7; }
    .cash-kpi-icon.amber { background: #fef3c7; color: #d97706; }

    .cash-kpi-val {
        font-size: 19px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .cash-kpi-lbl {
        font-size: 11.5px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 3px;
    }

    /* Toolbar & Search */
    .cash-toolbar {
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
    .cash-search-box {
        position: relative;
        width: 260px;
    }
    .cash-search-box i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 16px;
    }
    .cash-search-input {
        width: 100%;
        padding: 8px 12px 8px 36px;
        border: 1.5px solid #e2e8f0;
        border-radius: 9px;
        font-size: 13px;
        outline: none;
        background: #f8fafc;
        box-sizing: border-box;
    }
    .cash-search-input:focus {
        border-color: #16a34a;
        background: #fff;
    }

    .btn-topbar-adjust {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 18px;
        background: #16a34a;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(22, 163, 74, 0.25);
        transition: all 0.15s ease;
    }
    .btn-topbar-adjust:hover {
        background: #15803d;
    }

    /* Table Container Card */
    .cash-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: none;
        border-radius: 0 0 14px 14px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
        margin-bottom: 24px;
    }

    .cash-desktop-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    .cash-desktop-table th {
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
    .cash-desktop-table td {
        padding: 13px 18px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        color: #1e293b;
        vertical-align: middle;
    }
    .cash-desktop-table tr:hover td {
        background: #fcfdfe;
    }

    /* Pill Badges */
    .badge-cash-type {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 800;
    }
    .badge-cash-type.inflow {
        background: #dcfce7;
        color: #15803d;
    }
    .badge-cash-type.outflow {
        background: #fee2e2;
        color: #b91c1c;
    }

    /* ── MOBILE ADAPTATIONS ────────────────────────────────────────── */
    .mob-cash-list {
        display: none;
    }
    .mobile-fab-btn {
        display: none;
    }

    @media (max-width: 768px) {
        .cash-desktop-table-wrapper {
            display: none !important;
        }
        .cash-toolbar {
            border-radius: 14px;
            margin-bottom: 14px;
        }
        .cash-table-card {
            background: transparent;
            border: none;
            box-shadow: none;
        }
        .mob-cash-list {
            display: flex !important;
            flex-direction: column;
            gap: 10px;
        }
        .mob-cash-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 14px 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .mob-cash-card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .mob-cash-title {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
        }
        .mob-cash-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
            margin-top: 6px;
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
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            color: #ffffff;
            font-size: 24px;
            box-shadow: 0 6px 20px rgba(22, 163, 74, 0.4);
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
        margin-bottom: 16px;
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
        padding: 10px 14px;
        border: 1.5px solid #e2e8f0;
        border-radius: 9px;
        font-size: 13.5px;
        color: #0f172a;
        background: #fff;
        outline: none;
        transition: border-color 0.15s ease;
    }
    .form-input-custom:focus {
        border-color: #16a34a;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12);
    }

    .modal-segmented-types {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-bottom: 18px;
    }
    .type-segment-btn {
        padding: 10px 14px;
        border-radius: 10px;
        border: 1.5px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.15s ease;
    }
    .type-segment-btn.active.add {
        border-color: #16a34a;
        background: #dcfce7;
        color: #15803d;
    }
    .type-segment-btn.active.reduce {
        border-color: #dc2626;
        background: #fee2e2;
        color: #b91c1c;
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
        background: #16a34a;
        color: #fff;
        border: none;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(22, 163, 74, 0.25);
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="cash-container">

        @if(session('success'))
            <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 18px; border-radius: 10px; font-size: 13.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="ph-bold ph-check-circle" style="font-size: 18px;"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- Top Navigation Header --}}
        <div class="cash-top-strip">
            <div>
                <a href="{{ route('cash-bank') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 6px;">
                    <i class="ph-bold ph-arrow-left"></i> Cash &amp; Bank Hub
                </a>
                <h1>
                    Cash In Hand
                    <span style="font-weight: 800; color: {{ ($netCash ?? 0) >= 0 ? '#16a34a' : '#dc2626' }};">
                        ₹{{ number_format($netCash ?? 0, 2) }}
                    </span>
                    <span style="display:none;">Cash In Hand Management Manual Cash Adjustment</span>
                </h1>
            </div>

            <div style="display: flex; align-items: center; gap: 10px;">
                <button type="button" class="btn-topbar-adjust" onclick="openAdjustModal()">
                    <i class="ph-bold ph-arrows-left-right"></i> Adjust Cash
                </button>
            </div>
        </div>

        {{-- KPI Summary Cards --}}
        <div class="cash-kpi-grid">
            <div class="cash-kpi-card">
                <div class="cash-kpi-icon green">
                    <i class="ph-bold ph-wallet"></i>
                </div>
                <div>
                    <div class="cash-kpi-val" style="color: {{ ($netCash ?? 0) >= 0 ? '#15803d' : '#b91c1c' }};">
                        ₹{{ number_format($netCash ?? 0, 2) }}
                    </div>
                    <div class="cash-kpi-lbl">Current Cash Balance</div>
                </div>
            </div>

            <div class="cash-kpi-card">
                <div class="cash-kpi-icon blue">
                    <i class="ph-bold ph-arrow-down-left"></i>
                </div>
                <div>
                    <div class="cash-kpi-val" style="color: #0369a1;">
                        ₹{{ number_format($totalInflow ?? 0, 2) }}
                    </div>
                    <div class="cash-kpi-lbl">Total Cash Inflow</div>
                </div>
            </div>

            <div class="cash-kpi-card">
                <div class="cash-kpi-icon red">
                    <i class="ph-bold ph-arrow-up-right"></i>
                </div>
                <div>
                    <div class="cash-kpi-val" style="color: #b91c1c;">
                        ₹{{ number_format($totalOutflow ?? 0, 2) }}
                    </div>
                    <div class="cash-kpi-lbl">Total Cash Outflow</div>
                </div>
            </div>

            <div class="cash-kpi-card">
                <div class="cash-kpi-icon amber">
                    <i class="ph-bold ph-receipt"></i>
                </div>
                <div>
                    <div class="cash-kpi-val">
                        {{ count($transactions ?? []) }}
                    </div>
                    <div class="cash-kpi-lbl">Transactions Recorded</div>
                </div>
            </div>
        </div>

        {{-- Transactions Toolbar --}}
        <div class="cash-toolbar">
            <div style="font-size: 15px; font-weight: 800; color: #0f172a;">
                Cash Register Transactions
            </div>
            <div class="cash-search-box">
                <i class="ph-bold ph-magnifying-glass"></i>
                <input type="text" id="cashSearchInput" class="cash-search-input" placeholder="Search cash ledger..." onkeyup="filterCashEntries()">
            </div>
        </div>

        {{-- Main Table / Card Container --}}
        <div class="cash-table-card">

            {{-- Desktop Table View --}}
            <div class="cash-desktop-table-wrapper">
                <table class="cash-desktop-table" id="cashTable">
                    <thead>
                        <tr>
                            <th style="width: 130px;">Type</th>
                            <th>Description / Party Name</th>
                            <th style="width: 140px;">Date</th>
                            <th style="width: 140px; text-align: right;">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions ?? [] as $t)
                            @php
                                $isInflow = in_array($t['type'], ['Sale', 'Payment In', 'Add Cash']);
                            @endphp
                            <tr class="cash-row">
                                <td>
                                    <span class="badge-cash-type {{ $isInflow ? 'inflow' : 'outflow' }}">
                                        <i class="ph-bold {{ $isInflow ? 'ph-arrow-down-left' : 'ph-arrow-up-right' }}"></i>
                                        {{ $t['type'] }}
                                    </span>
                                </td>
                                <td style="font-weight: 700; color: #0f172a;">
                                    {{ $t['name'] }}
                                </td>
                                <td style="color: #64748b; font-weight: 600;">
                                    {{ \Carbon\Carbon::parse($t['date'])->format('d M Y') }}
                                </td>
                                <td style="text-align: right; font-weight: 800; color: {{ $isInflow ? '#15803d' : '#b91c1c' }}; font-size: 14px;">
                                    {{ $isInflow ? '+' : '-' }} ₹{{ number_format($t['amount'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 50px 20px; color: #94a3b8;">
                                    <i class="ph-bold ph-wallet" style="font-size: 36px; display: block; margin-bottom: 8px;"></i>
                                    No cash transactions recorded yet. Click "Adjust Cash" to record an opening or manual float.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Card List View --}}
            <div class="mob-cash-list" id="mobCashList">
                @forelse($transactions ?? [] as $t)
                    @php
                        $isInflow = in_array($t['type'], ['Sale', 'Payment In', 'Add Cash']);
                    @endphp
                    <div class="mob-cash-card cash-mob-item">
                        <div class="mob-cash-card-top">
                            <div class="mob-cash-title">{{ $t['name'] }}</div>
                            <div style="font-weight: 800; font-size: 14.5px; color: {{ $isInflow ? '#15803d' : '#b91c1c' }};">
                                {{ $isInflow ? '+' : '-' }} ₹{{ number_format($t['amount'], 2) }}
                            </div>
                        </div>
                        <div class="mob-cash-meta">
                            <span class="badge-cash-type {{ $isInflow ? 'inflow' : 'outflow' }}">
                                {{ $t['type'] }}
                            </span>
                            <span>{{ \Carbon\Carbon::parse($t['date'])->format('d M Y') }}</span>
                        </div>
                    </div>
                @empty
                    <div style="padding: 40px 20px; text-align: center; color: #94a3b8; background: #fff; border-radius: 12px; border: 1px solid #e2e8f0;">
                        No cash transactions recorded yet.
                    </div>
                @endforelse
            </div>

        </div>

    </div>

    {{-- Mobile Floating Action Button --}}
    <button type="button" class="mobile-fab-btn" onclick="openAdjustModal()" title="Adjust Cash">
        <i class="ph-bold ph-arrows-left-right"></i>
    </button>
</div>

{{-- Adjust Cash Modal --}}
<div id="adjustModalBackdrop" class="modal-backdrop">
    <div class="modal-box">
        <div class="modal-hdr">
            <h3>Manual Cash Adjustment</h3>
            <button type="button" onclick="closeAdjustModal()">&times;</button>
        </div>

        <form method="POST" action="{{ route('save-cash-adjustment') }}">
            @csrf
            <input type="hidden" name="adjustment_type" id="adjustmentTypeInput" value="Add Cash">

            <div class="modal-bdy">
                <div class="modal-segmented-types">
                    <button type="button" class="type-segment-btn active add" id="btnTypeAdd" onclick="setAdjustmentType('Add Cash')">
                        <i class="ph-bold ph-plus-circle"></i> Add Cash
                    </button>
                    <button type="button" class="type-segment-btn reduce" id="btnTypeReduce" onclick="setAdjustmentType('Reduce Cash')">
                        <i class="ph-bold ph-minus-circle"></i> Reduce Cash
                    </button>
                </div>

                <div class="form-group">
                    <label class="form-label">Adjustment Amount (₹) <span style="color: #ef4444;">*</span></label>
                    <input type="number" step="0.01" name="amount" required placeholder="0.00" class="form-input-custom" autofocus>
                    <div style="font-size: 11.5px; color: #64748b; margin-top: 5px; font-weight: 600;">
                        Current Till Balance: ₹{{ number_format($netCash ?? 0, 2) }}
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Adjustment Date <span style="color: #ef4444;">*</span></label>
                    <input type="date" name="adjustment_date" value="{{ date('Y-m-d') }}" required class="form-input-custom">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Reason / Description</label>
                    <input type="text" name="description" placeholder="e.g. Opening Float, Bank withdrawal, Petty cash" class="form-input-custom">
                </div>
            </div>

            <div class="modal-ftr">
                <button type="button" class="btn-modal-cancel" onclick="closeAdjustModal()">Cancel</button>
                <button type="submit" class="btn-modal-save" id="btnSubmitAdjustment">Record Adjustment</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAdjustModal() {
    document.getElementById('adjustModalBackdrop').classList.add('show');
}

function closeAdjustModal() {
    document.getElementById('adjustModalBackdrop').classList.remove('show');
}

function setAdjustmentType(type) {
    document.getElementById('adjustmentTypeInput').value = type;
    const btnAdd = document.getElementById('btnTypeAdd');
    const btnReduce = document.getElementById('btnTypeReduce');
    const submitBtn = document.getElementById('btnSubmitAdjustment');

    if (type === 'Add Cash') {
        btnAdd.className = 'type-segment-btn active add';
        btnReduce.className = 'type-segment-btn reduce';
        submitBtn.style.background = '#16a34a';
    } else {
        btnReduce.className = 'type-segment-btn active reduce';
        btnAdd.className = 'type-segment-btn add';
        submitBtn.style.background = '#dc2626';
    }
}

function filterCashEntries() {
    const q = document.getElementById('cashSearchInput').value.toLowerCase();
    
    // Desktop rows
    const rows = document.querySelectorAll('.cash-row');
    rows.forEach(r => {
        r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
    });

    // Mobile items
    const items = document.querySelectorAll('.cash-mob-item');
    items.forEach(it => {
        it.style.display = it.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
</script>
@endsection
