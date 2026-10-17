@extends('layouts.app', ['activePage' => 'salary_labor'])

@section('title', 'Employee Advances — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-hand-coins" style="color: #2563eb;"></i>
        <span>Employee Advances</span>
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('advance-new') }}" class="btn-topbar-adv">
        <i class="ph-bold ph-plus"></i> Give Advance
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

    .adv-layout {
        display: flex;
        height: calc(100vh - 60px);
        background: #ffffff;
        overflow: hidden;
    }

    /* Left Employee List Panel */
    .adv-emp-panel {
        width: 340px;
        min-width: 300px;
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        background: #ffffff;
        flex-shrink: 0;
    }
    .adv-emp-toolbar {
        padding: 12px 16px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
    }
    .adv-search-box {
        position: relative;
    }
    .adv-search-box i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 15px;
    }
    .adv-search-input {
        width: 100%;
        padding: 8px 12px 8px 34px;
        border: 1.5px solid #e2e8f0;
        border-radius: 9px;
        font-size: 12.5px;
        outline: none;
        background: #f8fafc;
        box-sizing: border-box;
    }
    .adv-search-input:focus {
        border-color: #2563eb;
        background: #fff;
    }

    /* Summary Bar */
    .adv-summary-bar {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 8px 12px;
        text-align: center;
        flex-shrink: 0;
    }
    .adv-sum-col {
        border-right: 1px solid #e2e8f0;
        padding: 4px;
    }
    .adv-sum-col:last-child {
        border-right: none;
    }
    .adv-sum-lbl {
        font-size: 10px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .adv-sum-val {
        font-size: 13.5px;
        font-weight: 800;
        color: #0f172a;
        margin-top: 2px;
    }
    .adv-sum-val.red { color: #dc2626; }

    /* Employee Item List */
    .adv-emp-scroll {
        flex: 1;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }
    .adv-emp-item {
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        text-decoration: none;
        transition: background 0.15s ease;
        border-left: 3px solid transparent;
    }
    .adv-emp-item:hover {
        background: #f8fafc;
    }
    .adv-emp-item.active {
        background: #eff6ff;
        border-left-color: #2563eb;
    }
    .adv-emp-item-name {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
    }
    .adv-emp-item.active .adv-emp-item-name {
        color: #1d4ed8;
    }
    .adv-emp-item-role {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 2px;
    }
    .adv-emp-item-due {
        font-size: 13.5px;
        font-weight: 800;
        text-align: right;
    }

    /* Right Detail Panel */
    .adv-detail-panel {
        flex: 1;
        display: flex;
        flex-direction: column;
        background: #f8fafc;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }
    .adv-detail-hd {
        padding: 18px 24px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }
    .adv-detail-bdy {
        padding: 24px;
    }

    .adv-desktop-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        background: #ffffff;
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
    }
    .adv-desktop-table th {
        background: #f8fafc;
        padding: 12px 16px;
        font-size: 11px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    .adv-desktop-table td {
        padding: 13px 16px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        color: #1e293b;
        vertical-align: middle;
    }
    .adv-desktop-table tr:hover td {
        background: #fcfdfe;
    }

    .btn-topbar-adv {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 18px;
        background: #2563eb;
        color: #ffffff;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 800;
        text-decoration: none;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25);
        transition: all 0.15s ease;
    }
    .btn-topbar-adv:hover {
        background: #1d4ed8;
    }

    /* ── MOBILE ADAPTATIONS ────────────────────────────────────────── */
    .mobile-back-to-emps {
        display: none;
    }
    .mob-adv-cards {
        display: none;
    }
    .mobile-fab-btn {
        display: none;
    }

    @media (max-width: 768px) {
        .adv-layout {
            height: auto;
            min-height: calc(100vh - 60px);
            display: block;
        }
        
        @if(request()->has('employee_id'))
            .adv-emp-panel { display: none !important; }
            .adv-detail-panel { display: flex !important; width: 100% !important; }
            .mobile-back-to-emps {
                display: flex !important;
                align-items: center;
                gap: 6px;
                padding: 10px 16px;
                background: #f1f5f9;
                color: #2563eb;
                font-size: 13px;
                font-weight: 700;
                text-decoration: none;
                border-bottom: 1px solid #e2e8f0;
            }
        @else
            .adv-emp-panel { width: 100% !important; min-width: 100% !important; border-right: none; }
            .adv-detail-panel { display: none !important; }
        @endif

        .adv-desktop-table-wrapper {
            display: none !important;
        }
        .mob-adv-cards {
            display: flex !important;
            flex-direction: column;
            gap: 12px;
        }
        .mob-adv-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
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
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff;
            font-size: 24px;
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
            text-decoration: none;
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
        max-width: 440px;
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
        font-size: 13.5px;
        color: #0f172a;
        background: #fff;
        outline: none;
    }
    .form-input-custom:focus {
        border-color: #16a34a;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12);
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
@php
    $selectedEmpId = request('employee_id', $employees->first()?->id);
    $selectedEmp = $employees->firstWhere('id', $selectedEmpId);
    $selectedAdvances = $advances->where('employee_id', $selectedEmpId);
    $totalGivenAll = $advances->sum('amount');
    $totalPendingAll = $advances->sum(fn($a) => max(0, $a->amount - ($a->recovered_amount ?? 0)));
@endphp

<div class="adv-layout">

    {{-- Left Employee List Panel --}}
    <div class="adv-emp-panel">
        <div class="adv-emp-toolbar">
            <div class="adv-search-box">
                <i class="ph-bold ph-magnifying-glass"></i>
                <input type="text" id="empSearch" class="adv-search-input" placeholder="Search employees..." onkeyup="filterEmpList()">
            </div>
        </div>

        <div class="adv-summary-bar">
            <div class="adv-sum-col">
                <div class="adv-sum-lbl">Total Given</div>
                <div class="adv-sum-val">₹{{ number_format($totalGivenAll, 0) }}</div>
            </div>
            <div class="adv-sum-col">
                <div class="adv-sum-lbl">Outstanding</div>
                <div class="adv-sum-val red">₹{{ number_format($totalPendingAll, 0) }}</div>
            </div>
            <div class="adv-sum-col">
                <div class="adv-sum-lbl">Staff Count</div>
                <div class="adv-sum-val">{{ $employees->count() }}</div>
            </div>
        </div>

        <div class="adv-emp-scroll" id="empListContainer">
            @forelse($employees as $emp)
                @php
                    $empAdv = $advances->where('employee_id', $emp->id);
                    $due = $empAdv->sum(fn($a) => max(0, $a->amount - ($a->recovered_amount ?? 0)));
                    $isSel = (int)$emp->id === (int)$selectedEmpId;
                @endphp
                <a href="{{ route('advances-list') }}?employee_id={{ $emp->id }}" class="adv-emp-item {{ $isSel ? 'active' : '' }}">
                    <div>
                        <div class="adv-emp-item-name">{{ $emp->employee_name }}</div>
                        <div class="adv-emp-item-role">{{ $emp->designation ?: 'Staff Member' }}</div>
                    </div>
                    <div class="adv-emp-item-due" style="color: {{ $due > 0 ? '#dc2626' : '#64748b' }};">
                        ₹{{ number_format($due, 0) }}
                    </div>
                </a>
            @empty
                <div style="padding: 32px 20px; text-align: center; color: #94a3b8; font-size: 13px;">
                    No employee advances recorded yet.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Right Detail Panel --}}
    <div class="adv-detail-panel">

        {{-- Mobile Back Link to Employee List --}}
        <a href="{{ route('advances-list') }}" class="mobile-back-to-emps">
            <i class="ph-bold ph-arrow-left"></i> ← Back to Employee List
        </a>

        @if(!$selectedEmp)
            <div style="margin: auto; text-align: center; padding: 60px 20px; color: #94a3b8;">
                <i class="ph-bold ph-hand-coins" style="font-size: 44px; display: block; margin-bottom: 12px; color: #cbd5e1;"></i>
                <h3 style="font-weight: 800; font-size: 18px; color: #0f172a; margin: 0 0 4px 0;">No employee selected</h3>
                <p style="color: #64748b; font-size: 13px; margin: 0 0 20px 0;">Select an employee on the left or click Give Advance below.</p>
                <a href="{{ route('advance-new') }}" class="btn-topbar-adv">+ Give Advance</a>
            </div>
        @else
            @php
                $empGiven = $selectedAdvances->sum('amount');
                $empDue   = $selectedAdvances->sum(fn($a) => max(0, $a->amount - ($a->recovered_amount ?? 0)));
            @endphp
            <div class="adv-detail-hd">
                <div>
                    <h2 style="margin: 0; font-size: 18px; font-weight: 800; color: #0f172a;">{{ $selectedEmp->employee_name }}</h2>
                    <div style="font-size: 12.5px; color: #64748b; margin-top: 2px;">
                        {{ $selectedEmp->designation ?: 'Staff Member' }} · {{ $selectedEmp->phone_number ?: 'No Phone' }}
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Given</div>
                        <div style="font-size: 16px; font-weight: 800; color: #0f172a;">₹{{ number_format($empGiven, 2) }}</div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Outstanding Due</div>
                        <div style="font-size: 16px; font-weight: 800; color: {{ $empDue > 0 ? '#dc2626' : '#16a34a' }};">
                            ₹{{ number_format($empDue, 2) }}
                        </div>
                    </div>
                    <a href="{{ route('advance-new') }}?employee_id={{ $selectedEmp->id }}" class="btn-topbar-adv" style="padding: 7px 16px;">
                        + Give Advance
                    </a>
                </div>
            </div>

            <div class="adv-detail-bdy">
                @if($selectedAdvances->isEmpty())
                    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 48px 20px; text-align: center; color: #94a3b8;">
                        <i class="ph-bold ph-receipt" style="font-size: 36px; display: block; margin-bottom: 8px; color: #cbd5e1;"></i>
                        No advance history found for {{ $selectedEmp->employee_name }}.
                    </div>
                @else
                    {{-- Desktop Table --}}
                    <div class="adv-desktop-table-wrapper">
                        <table class="adv-desktop-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Payment Mode</th>
                                    <th style="text-align: right;">Advance Amount</th>
                                    <th style="text-align: right;">Recovered</th>
                                    <th style="text-align: right;">Remaining Due</th>
                                    <th>Reason / Notes</th>
                                    <th style="text-align: center; width: 100px;">Status</th>
                                    <th style="text-align: right; width: 130px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($selectedAdvances as $adv)
                                    @php
                                        $bal = max(0, (float)$adv->amount - (float)($adv->recovered_amount ?? 0));
                                    @endphp
                                    <tr>
                                        <td style="font-weight: 700; color: #475569;">
                                            {{ \Carbon\Carbon::parse($adv->advance_date)->format('d M Y') }}
                                        </td>
                                        <td>
                                            <span style="font-size: 11.5px; font-weight: 700; background: #f1f5f9; padding: 2px 7px; border-radius: 6px;">
                                                {{ $adv->payment_type ?: 'Cash' }}
                                            </span>
                                        </td>
                                        <td style="text-align: right; font-weight: 800; color: #0f172a; font-size: 13.5px;">
                                            ₹{{ number_format($adv->amount, 2) }}
                                        </td>
                                        <td style="text-align: right; color: #16a34a; font-weight: 700;">
                                            ₹{{ number_format($adv->recovered_amount ?? 0, 2) }}
                                        </td>
                                        <td style="text-align: right; font-weight: 800; color: {{ $bal > 0 ? '#dc2626' : '#16a34a' }}; font-size: 13.5px;">
                                            ₹{{ number_format($bal, 2) }}
                                        </td>
                                        <td style="color: #64748b; font-size: 12.5px;">
                                            {{ $adv->reason ?: '—' }}
                                        </td>
                                        <td style="text-align: center;">
                                            @if($bal <= 0 || $adv->status === 'Recovered')
                                                <span style="background: #dcfce7; color: #15803d; padding: 3px 8px; border-radius: 20px; font-size: 11px; font-weight: 800;">Settled</span>
                                            @else
                                                <span style="background: #fee2e2; color: #b91c1c; padding: 3px 8px; border-radius: 20px; font-size: 11px; font-weight: 800;">Pending</span>
                                            @endif
                                        </td>
                                        <td style="text-align: right;">
                                            <div style="display: inline-flex; align-items: center; gap: 6px;">
                                                @if($bal > 0)
                                                    <button type="button" onclick="openSettleModal({{ $adv->id }}, '{{ addslashes($selectedEmp->employee_name) }}', {{ $bal }})" style="padding: 4px 10px; background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; border-radius: 6px; font-size: 11.5px; font-weight: 700; cursor: pointer;">
                                                        Settle
                                                    </button>
                                                @endif
                                                <a href="{{ route('advance-new') }}?id={{ $adv->id }}" style="padding: 4px 8px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12px; text-decoration: none;" title="Edit">
                                                    <i class="ph-bold ph-pencil-simple"></i>
                                                </a>
                                                <form method="POST" action="{{ route('advances.delete', $adv->id) }}" onsubmit="return confirm('Delete advance record?');" style="display: inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" style="padding: 4px 7px; background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; border-radius: 6px; font-size: 12px; cursor: pointer;" title="Delete">
                                                        <i class="ph-bold ph-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Card List --}}
                    <div class="mob-adv-cards">
                        @foreach($selectedAdvances as $adv)
                            @php
                                $bal = max(0, (float)$adv->amount - (float)($adv->recovered_amount ?? 0));
                            @endphp
                            <div class="mob-adv-card">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                    <div>
                                        <div style="font-weight: 800; font-size: 14.5px; color: #0f172a;">
                                            ₹{{ number_format($adv->amount, 2) }}
                                        </div>
                                        <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">
                                            {{ \Carbon\Carbon::parse($adv->advance_date)->format('d M Y') }} · {{ $adv->payment_type ?: 'Cash' }}
                                        </div>
                                    </div>
                                    <div>
                                        @if($bal <= 0 || $adv->status === 'Recovered')
                                            <span style="background: #dcfce7; color: #15803d; padding: 2px 8px; border-radius: 20px; font-size: 11px; font-weight: 800;">Settled</span>
                                        @else
                                            <span style="background: #fee2e2; color: #b91c1c; padding: 2px 8px; border-radius: 20px; font-size: 11px; font-weight: 800;">Pending</span>
                                        @endif
                                    </div>
                                </div>

                                @if($adv->reason)
                                    <div style="font-size: 12px; color: #475569; margin-bottom: 8px; background: #f8fafc; padding: 6px 10px; border-radius: 6px;">
                                        {{ $adv->reason }}
                                    </div>
                                @endif

                                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed #e2e8f0; padding-top: 8px; margin-top: 8px;">
                                    <div style="font-size: 12px; font-weight: 700; color: #64748b;">
                                        Due: <strong style="color: {{ $bal > 0 ? '#dc2626' : '#16a34a' }};">₹{{ number_format($bal, 2) }}</strong>
                                    </div>
                                    <div style="display: inline-flex; gap: 6px;">
                                        @if($bal > 0)
                                            <button type="button" onclick="openSettleModal({{ $adv->id }}, '{{ addslashes($selectedEmp->employee_name) }}', {{ $bal }})" style="padding: 4px 10px; background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; border-radius: 6px; font-size: 11.5px; font-weight: 700;">
                                                Settle
                                            </button>
                                        @endif
                                        <a href="{{ route('advance-new') }}?id={{ $adv->id }}" style="padding: 4px 8px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12px; text-decoration: none;">
                                            Edit
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Mobile Floating Action Button --}}
    <a href="{{ route('advance-new') }}" class="mobile-fab-btn" title="Give Advance">
        <i class="ph-bold ph-plus"></i>
    </a>
</div>

{{-- Settle Recovery Modal --}}
<div id="settleModalBackdrop" class="modal-backdrop">
    <div class="modal-box">
        <div class="modal-hdr">
            <h3>Settle Employee Advance</h3>
            <button type="button" onclick="closeSettleModal()">&times;</button>
        </div>

        <form method="POST" action="{{ route('settle-advance') }}">
            @csrf
            <input type="hidden" id="settle_advance_id" name="advance_id" value="">

            <div class="modal-bdy">
                <div class="form-group">
                    <label class="form-label">Employee</label>
                    <input type="text" id="settle_emp_name" readonly class="form-input-custom" style="background: #f8fafc; font-weight: 700;">
                </div>

                <div class="form-group">
                    <label class="form-label">Recovery Amount (₹) <span style="color: #ef4444;">*</span></label>
                    <input type="number" step="0.01" id="settle_amount" name="recovery_amount" required class="form-input-custom" style="font-size: 16px; font-weight: 800; color: #16a34a;">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Recovery Date <span style="color: #ef4444;">*</span></label>
                    <input type="date" name="recovery_date" value="{{ date('Y-m-d') }}" required class="form-input-custom">
                </div>
            </div>

            <div class="modal-ftr">
                <button type="button" class="btn-modal-cancel" onclick="closeSettleModal()">Cancel</button>
                <button type="submit" class="btn-modal-save">Confirm Recovery</button>
            </div>
        </form>
    </div>
</div>

<script>
function filterEmpList() {
    const q = document.getElementById('empSearch').value.toLowerCase();
    document.querySelectorAll('.adv-emp-item').forEach(item => {
        const text = item.textContent.toLowerCase();
        item.style.display = text.includes(q) ? '' : 'none';
    });
}

function openSettleModal(id, empName, balance) {
    document.getElementById('settle_advance_id').value = id;
    document.getElementById('settle_emp_name').value = empName;
    document.getElementById('settle_amount').value = balance;
    document.getElementById('settleModalBackdrop').classList.add('show');
}

function closeSettleModal() {
    document.getElementById('settleModalBackdrop').classList.remove('show');
}
</script>
@endsection
