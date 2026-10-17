@extends('layouts.app', ['activePage' => 'salary_labor'])

@section('title', 'Payroll & Wage Register — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-wallet" style="color: #2563eb;"></i>
        <span>Monthly Salary &amp; Payroll</span>
    </div>
@endsection

@section('topbar-actions')
    <div style="display: flex; align-items: center; gap: 8px;">
        <a href="{{ route('advances-list') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #fff; color: #475569; border-radius: 8px; text-decoration: none; font-size: 12.5px; font-weight: 700; border: 1px solid #cbd5e1;">
            <i class="ph-bold ph-hand-coins"></i> Advances
        </a>
        <a href="{{ route('attendance') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #fff; color: #475569; border-radius: 8px; text-decoration: none; font-size: 12.5px; font-weight: 700; border: 1px solid #cbd5e1;">
            <i class="ph-bold ph-calendar-check"></i> Attendance
        </a>
        <a href="{{ route('employees-list') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 16px; background: #2563eb; color: #fff; border-radius: 8px; text-decoration: none; font-size: 12.5px; font-weight: 700; box-shadow: 0 2px 6px rgba(37,99,235,.25);">
            <i class="ph-bold ph-users"></i> Employees
        </a>
        <button type="button" onclick="window.print()" style="padding: 7px 12px; background: #fff; color: #334155; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12.5px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
            <i class="ph-bold ph-printer"></i>
        </button>
    </div>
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

    .sal-container {
        padding: 24px 28px 120px;
        max-width: 1250px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .sal-container {
            padding: 14px 14px 110px !important;
        }
    }

    /* Top Strip */
    .sal-top-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .sal-top-strip h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.5px;
    }

    /* Month Selector Bar */
    .month-nav-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 12px 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        flex-wrap: wrap;
        gap: 12px;
    }
    .month-nav-controls {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .month-nav-btn {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-weight: 800;
        color: #334155;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .month-nav-btn:hover {
        border-color: #2563eb;
        color: #2563eb;
        background: #eff6ff;
    }
    .month-input {
        border: 1.5px solid #e2e8f0;
        border-radius: 8px;
        padding: 6px 12px;
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        background: #fff;
        height: 36px;
        box-sizing: border-box;
        outline: none;
    }
    .month-input:focus {
        border-color: #2563eb;
    }

    /* KPI Summary Row */
    .sal-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 900px) {
        .sal-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 480px) {
        .sal-kpi-grid {
            grid-template-columns: 1fr;
        }
    }

    .sal-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .sal-kpi-lbl {
        font-size: 11.5px;
        color: #64748b;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .sal-kpi-val {
        font-size: 20px;
        font-weight: 800;
        margin-top: 4px;
        color: #0f172a;
    }
    .sal-kpi-val.green { color: #16a34a; }
    .sal-kpi-val.red { color: #dc2626; }
    .sal-kpi-val.amber { color: #d97706; }

    /* Main Table Container Card */
    .sal-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
        margin-bottom: 24px;
    }

    .sal-desktop-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    .sal-desktop-table th {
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
    .sal-desktop-table td {
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        color: #1e293b;
        vertical-align: middle;
    }
    .sal-desktop-table tr:hover td {
        background: #fcfdfe;
    }

    .pay-btn {
        background: #2563eb;
        color: #fff;
        border: none;
        padding: 7px 16px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 800;
        cursor: pointer;
        transition: all 0.15s ease;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.2);
    }
    .pay-btn:hover {
        background: #1d4ed8;
    }
    .pay-btn:disabled {
        background: #f1f5f9;
        color: #94a3b8;
        cursor: not-allowed;
        box-shadow: none;
    }

    /* ── MOBILE ADAPTATIONS ────────────────────────────────────────── */
    .mob-sal-list {
        display: none;
    }

    @media (max-width: 768px) {
        .sal-desktop-table-wrapper {
            display: none !important;
        }
        .sal-table-card {
            background: transparent;
            border: none;
            box-shadow: none;
        }
        .mob-sal-list {
            display: flex !important;
            flex-direction: column;
            gap: 12px;
        }
        .mob-sal-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }
        .mob-sal-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .mob-sal-name {
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
        }
        .mob-sal-strip {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 12px;
            margin-top: 10px;
            text-align: center;
        }
        .mob-sal-strip-lbl {
            font-size: 10.5px;
            color: #64748b;
            font-weight: 700;
            text-transform: uppercase;
        }
        .mob-sal-strip-val {
            font-size: 13.5px;
            font-weight: 800;
            color: #0f172a;
            margin-top: 2px;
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
        max-width: 480px;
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
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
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
    <div class="sal-container">

        @if(session('success'))
            <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 18px; border-radius: 10px; font-size: 13.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="ph-bold ph-check-circle" style="font-size: 18px;"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- Top Navigation Header --}}
        <div class="sal-top-strip">
            <div>
                <a href="{{ route('module.hub', 'staff') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 6px;">
                    <i class="ph-bold ph-arrow-left"></i> Staff &amp; Payroll Hub
                </a>
                <h1>Monthly Salary &amp; Payroll Register</h1>
            </div>
        </div>

        @php
            $prevMonth = \Carbon\Carbon::createFromFormat('Y-m', $month)->subMonth()->format('Y-m');
            $nextMonth = \Carbon\Carbon::createFromFormat('Y-m', $month)->addMonth()->format('Y-m');
            $monthLabel = \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y');
        @endphp

        {{-- Month Selector Bar --}}
        <div class="month-nav-bar">
            <div class="month-nav-controls">
                <a href="{{ route('salary-list') }}?month={{ $prevMonth }}" class="month-nav-btn" title="Previous Month">
                    <i class="ph-bold ph-caret-left"></i>
                </a>
                <input type="month" value="{{ $month }}" onchange="location.href='{{ route('salary-list') }}?month='+this.value" class="month-input">
                <a href="{{ route('salary-list') }}?month={{ $nextMonth }}" class="month-nav-btn" title="Next Month">
                    <i class="ph-bold ph-caret-right"></i>
                </a>
            </div>

            <div style="font-size: 15px; font-weight: 800; color: #0f172a;">
                Payroll Cycle: {{ $monthLabel }}
            </div>
        </div>

        {{-- 4 Stat Cards --}}
        <div class="sal-kpi-grid">
            <div class="sal-kpi-card">
                <div class="sal-kpi-lbl">Total Net Payable</div>
                <div class="sal-kpi-val">₹{{ number_format($totalPayable, 2) }}</div>
            </div>
            <div class="sal-kpi-card">
                <div class="sal-kpi-lbl">Total Paid Out</div>
                <div class="sal-kpi-val green">₹{{ number_format($totalPaid, 2) }}</div>
            </div>
            <div class="sal-kpi-card">
                <div class="sal-kpi-lbl">Remaining Balance Due</div>
                <div class="sal-kpi-val red">₹{{ number_format($totalBalance, 2) }}</div>
            </div>
            <div class="sal-kpi-card">
                <div class="sal-kpi-lbl">Advance Deductions</div>
                <div class="sal-kpi-val amber">₹{{ number_format($totalAdvanceDeducted, 2) }}</div>
            </div>
        </div>

        {{-- Main Table / Card Container --}}
        <div class="sal-table-card">

            @if($salaryData->isNotEmpty())
                {{-- Desktop Table --}}
                <div class="sal-desktop-table-wrapper">
                    <table class="sal-desktop-table">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Attendance Breakdown</th>
                                <th style="text-align: right;">Gross Wage</th>
                                <th style="text-align: right;">Adv. Deducted</th>
                                <th style="text-align: right;">Net Payable</th>
                                <th style="text-align: right;">Paid</th>
                                <th style="text-align: right;">Balance</th>
                                <th style="text-align: center; width: 120px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($salaryData as $row)
                                @php
                                    $emp = $row['employee'];
                                    $c = $row['counts'];
                                @endphp
                                <tr>
                                    <td>
                                        <div style="font-weight: 800; color: #0f172a;">{{ $emp->employee_name }}</div>
                                        <div style="font-size: 11.5px; color: #64748b; font-weight: 600;">{{ $emp->salary_type }} Rate</div>
                                    </td>
                                    <td>
                                        <div style="font-size: 11px; font-weight: 700; display: flex; gap: 4px; flex-wrap: wrap;">
                                            <span style="background: #dcfce7; color: #166534; padding: 2px 6px; border-radius: 4px;">P: {{ $c['Present'] }}</span>
                                            <span style="background: #fee2e2; color: #991b1b; padding: 2px 6px; border-radius: 4px;">A: {{ $c['Absent'] }}</span>
                                            <span style="background: #fef3c7; color: #92400e; padding: 2px 6px; border-radius: 4px;">H: {{ $c['Half Day'] }}</span>
                                            <span style="background: #e0f2fe; color: #075985; padding: 2px 6px; border-radius: 4px;">L: {{ $c['Paid Leave'] }}</span>
                                            <span style="background: #f3e8ff; color: #6b21a8; padding: 2px 6px; border-radius: 4px;">Hol: {{ $c['Holiday'] }}</span>
                                        </div>
                                    </td>
                                    <td style="text-align: right; font-weight: 700; color: #475569;">₹{{ number_format($row['gross_payable'], 2) }}</td>
                                    <td style="text-align: right; color: {{ $row['advance_deduction'] > 0 ? '#d97706' : '#64748b' }}; font-weight: 700;">
                                        {{ $row['advance_deduction'] > 0 ? '₹'.number_format($row['advance_deduction'], 2) : '—' }}
                                    </td>
                                    <td style="text-align: right; font-weight: 800; color: #0f172a; font-size: 14px;">₹{{ number_format($row['net_payable'], 2) }}</td>
                                    <td style="text-align: right; color: #16a34a; font-weight: 700;">₹{{ number_format($row['paid_amount'], 2) }}</td>
                                    <td style="text-align: right; color: {{ $row['balance'] > 0 ? '#dc2626' : '#64748b' }}; font-weight: 800; font-size: 14px;">
                                        ₹{{ number_format($row['balance'], 2) }}
                                    </td>
                                    <td style="text-align: center;">
                                        @if($row['balance'] > 0)
                                            <button type="button" class="pay-btn" onclick="openPayModal({{ $emp->id }}, '{{ addslashes($emp->employee_name) }}', {{ $row['balance'] }})">
                                                Pay Wage
                                            </button>
                                        @else
                                            <button type="button" class="pay-btn" disabled>
                                                Settled
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Card List --}}
                <div class="mob-sal-list">
                    @foreach($salaryData as $row)
                        @php
                            $emp = $row['employee'];
                            $c = $row['counts'];
                        @endphp
                        <div class="mob-sal-card">
                            <div class="mob-sal-top">
                                <div>
                                    <div class="mob-sal-name">{{ $emp->employee_name }}</div>
                                    <div style="font-size: 11px; color: #64748b; font-weight: 600; margin-top: 2px;">
                                        {{ $emp->salary_type }} · P:{{ $c['Present'] }} | A:{{ $c['Absent'] }} | H:{{ $c['Half Day'] }}
                                    </div>
                                </div>
                                @if($row['balance'] > 0)
                                    <button type="button" class="pay-btn" onclick="openPayModal({{ $emp->id }}, '{{ addslashes($emp->employee_name) }}', {{ $row['balance'] }})">
                                        Pay
                                    </button>
                                @else
                                    <span style="font-size: 11px; font-weight: 800; color: #16a34a; background: #dcfce7; padding: 3px 8px; border-radius: 20px;">
                                        ✓ Settled
                                    </span>
                                @endif
                            </div>

                            <div class="mob-sal-strip">
                                <div>
                                    <div class="mob-sal-strip-lbl">Net Due</div>
                                    <div class="mob-sal-strip-val">₹{{ number_format($row['net_payable'], 0) }}</div>
                                </div>
                                <div>
                                    <div class="mob-sal-strip-lbl">Paid</div>
                                    <div class="mob-sal-strip-val" style="color: #16a34a;">₹{{ number_format($row['paid_amount'], 0) }}</div>
                                </div>
                                <div>
                                    <div class="mob-sal-strip-lbl">Balance</div>
                                    <div class="mob-sal-strip-val" style="color: {{ $row['balance'] > 0 ? '#dc2626' : '#64748b' }};">
                                        ₹{{ number_format($row['balance'], 0) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div style="text-align: center; padding: 60px 20px; color: #94a3b8;">
                    <i class="ph-bold ph-wallet" style="font-size: 40px; display: block; margin-bottom: 12px; color: #cbd5e1;"></i>
                    <h3 style="font-weight: 800; font-size: 17px; color: #0f172a; margin: 0 0 4px 0;">No active employees found</h3>
                    <p style="color: #64748b; font-size: 13px; margin: 0 0 20px 0;">Add employees and mark attendance to generate monthly payroll.</p>
                    <a href="{{ route('employee-new') }}" style="display: inline-flex; padding: 9px 20px; background: #2563eb; color: #fff; border-radius: 8px; font-weight: 700; font-size: 13px; text-decoration: none;">+ Add Employee</a>
                </div>
            @endif

        </div>

    </div>
</div>

{{-- Pay Salary Modal --}}
<div id="paySalaryModalBackdrop" class="modal-backdrop">
    <div class="modal-box">
        <div class="modal-hdr">
            <h3>Disburse Salary Payout</h3>
            <button type="button" onclick="closePayModal()">&times;</button>
        </div>

        <form method="POST" action="{{ route('save-salary-payment') }}">
            @csrf
            <input type="hidden" id="pay_employee_id" name="employee_id" value="">
            <input type="hidden" name="salary_month" value="{{ $month }}">

            <div class="modal-bdy">
                <div class="form-group">
                    <label class="form-label">Employee</label>
                    <input type="text" id="pay_emp_name" readonly class="form-input-custom" style="background: #f8fafc; font-weight: 700;">
                </div>

                <div class="form-group">
                    <label class="form-label">Amount to Pay (₹) <span style="color: #ef4444;">*</span></label>
                    <input type="number" step="0.01" id="pay_amount" name="amount_paid" required class="form-input-custom" style="font-size: 16px; font-weight: 800; color: #2563eb;">
                </div>

                <div class="form-group">
                    <label class="form-label">Payment Date <span style="color: #ef4444;">*</span></label>
                    <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="form-input-custom">
                </div>

                <div class="form-group">
                    <label class="form-label">Payment Mode</label>
                    <select name="payment_type" class="form-input-custom">
                        @foreach($paymentTypes as $pt)
                            <option value="{{ $pt }}">{{ $pt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Notes / Remarks</label>
                    <input type="text" name="notes" placeholder="e.g. Salary payout for {{ $monthLabel }}" class="form-input-custom">
                </div>
            </div>

            <div class="modal-ftr">
                <button type="button" class="btn-modal-cancel" onclick="closePayModal()">Cancel</button>
                <button type="submit" class="btn-modal-save">Confirm Payout</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPayModal(empId, empName, balance) {
    document.getElementById('pay_employee_id').value = empId;
    document.getElementById('pay_emp_name').value = empName;
    document.getElementById('pay_amount').value = balance;
    document.getElementById('paySalaryModalBackdrop').classList.add('show');
}
function closePayModal() {
    document.getElementById('paySalaryModalBackdrop').classList.remove('show');
}
</script>
@endsection
