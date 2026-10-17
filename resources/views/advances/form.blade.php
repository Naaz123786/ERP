@extends('layouts.app', ['activePage' => 'salary_labor'])

@section('title', ($advance ? 'Edit Advance' : 'Give Advance') . ' — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-hand-coins" style="color: #2563eb;"></i>
        <span>{{ $advance ? 'Edit Employee Advance' : 'Give Employee Advance' }}</span>
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('advances-list') }}" class="adv-topbar-back">
        <i class="ph-bold ph-arrow-left"></i> Back to Advances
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

    .reports-scroll-wrapper {
        flex: 1 1 auto;
        overflow-y: auto !important;
        overflow-x: hidden;
        padding: 24px 20px 100px !important;
        width: 100%;
        height: calc(100vh - 60px);
        -webkit-overflow-scrolling: touch;
        box-sizing: border-box;
    }

    .adv-topbar-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        background: #fff;
        color: #475569;
        border-radius: 9px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 700;
        border: 1px solid #cbd5e1;
        transition: all 0.15s ease;
    }
    .adv-topbar-back:hover {
        background: #f1f5f9;
        color: #0f172a;
        border-color: #94a3b8;
    }

    .adv-wrap {
        max-width: 680px;
        margin: 0 auto;
    }

    .desktop-back-nav {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 700;
        color: #64748b;
        text-decoration: none;
        margin-bottom: 12px;
        transition: color 0.15s;
    }
    .desktop-back-nav:hover {
        color: #2563eb;
    }

    .adv-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.06), 0 2px 6px -1px rgba(15, 23, 42, 0.04);
    }

    .adv-card-hd {
        padding: 22px 28px;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border-bottom: 1px solid #edf2f7;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
    }
    .adv-card-hd h2 {
        margin: 0;
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.3px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .adv-card-hd p {
        margin: 6px 0 0;
        font-size: 13px;
        color: #64748b;
        line-height: 1.45;
    }
    .adv-badge {
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #bfdbfe;
        border-radius: 20px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        white-space: nowrap;
    }

    .adv-card-body {
        padding: 28px;
    }

    .fgrp {
        margin-bottom: 22px;
    }
    .fgrp label {
        display: block;
        font-size: 11.5px;
        font-weight: 800;
        color: #475569;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .fgrp label .req {
        color: #ef4444;
    }
    .fgrp input, .fgrp select, .fgrp textarea {
        width: 100%;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 11px 14px;
        font-size: 14px;
        font-family: inherit;
        background: #fff;
        outline: none;
        box-sizing: border-box;
        color: #0f172a;
        transition: all 0.15s ease;
    }
    .fgrp input:focus, .fgrp select:focus, .fgrp textarea:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        background: #ffffff;
    }

    .amt-input-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }
    .amt-currency-sym {
        position: absolute;
        left: 14px;
        font-size: 16px;
        font-weight: 800;
        color: #64748b;
        pointer-events: none;
    }
    .amt-input-wrap input {
        padding-left: 32px;
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
    }

    .frow2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 18px;
    }
    @media (max-width: 600px) {
        .frow2 {
            grid-template-columns: 1fr;
            gap: 16px;
        }
    }

    .quick-amt-row {
        display: flex;
        gap: 8px;
        margin-top: 10px;
        flex-wrap: wrap;
    }
    .quick-amt-btn {
        padding: 6px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #f8fafc;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .quick-amt-btn:hover {
        border-color: #2563eb;
        color: #2563eb;
        background: #eff6ff;
    }

    /* Live Employee ID Preview Card */
    .emp-preview {
        display: none;
        background: linear-gradient(135deg, #f0f7ff 0%, #f8fbff 100%);
        border: 1.5px solid #bfdbfe;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 22px;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.05);
    }
    .emp-preview.show {
        display: block;
    }
    .emp-preview-header {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .emp-preview-avatar {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: #fff;
        font-weight: 800;
        font-size: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
        flex-shrink: 0;
    }
    .emp-preview-title {
        flex: 1;
        min-width: 0;
    }
    .emp-preview-name {
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .emp-preview-role {
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        margin-top: 1px;
    }
    .emp-preview-meta {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
        gap: 12px;
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px dashed #bfdbfe;
    }
    .emp-meta-item-label {
        font-size: 10.5px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .emp-meta-item-val {
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
        margin-top: 2px;
    }

    .reason-chips {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        margin-top: 8px;
    }
    .reason-chip {
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 4px 10px;
        font-size: 11.5px;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s;
    }
    .reason-chip:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .adv-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        padding: 20px 28px;
        background: #f8fafc;
        border-top: 1px solid #edf2f7;
    }
    .adv-btn-cancel {
        padding: 10px 20px;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        font-size: 13.5px;
        font-weight: 700;
        color: #475569;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.15s;
    }
    .adv-btn-cancel:hover {
        background: #f1f5f9;
        color: #0f172a;
        border-color: #94a3b8;
    }
    .adv-btn-submit {
        padding: 10px 24px;
        border: none;
        border-radius: 10px;
        background: #2563eb;
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        transition: all 0.15s ease;
    }
    .adv-btn-submit:hover {
        background: #1d4ed8;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.3);
    }
    .adv-btn-submit:active {
        transform: translateY(0);
    }

    @media (max-width: 768px) {
        .reports-scroll-wrapper {
            padding: 14px 12px 100px !important;
        }
        .adv-card-hd {
            padding: 16px 18px;
        }
        .adv-card-body {
            padding: 18px;
        }
        .adv-actions {
            padding: 16px 18px;
            flex-direction: column-reverse;
        }
        .adv-btn-cancel, .adv-btn-submit {
            width: 100%;
            justify-content: center;
            padding: 12px;
        }
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="adv-wrap">

        {{-- Desktop Back Navigation --}}
        <a href="{{ route('advances-list') }}" class="desktop-back-nav">
            <i class="ph-bold ph-arrow-left"></i> Back to Employee Advances
        </a>

        <div class="adv-card">
            <div class="adv-card-hd">
                <div>
                    <h2>
                        <i class="ph-duotone ph-hand-coins" style="color: #2563eb; font-size: 22px;"></i>
                        {{ $advance ? 'Edit Employee Advance' : 'Give Employee Advance' }}
                    </h2>
                    <p>Amount will be recorded in staff ledger and auto-deducted from their monthly salary payout.</p>
                </div>
                <span class="adv-badge">
                    <i class="ph-bold ph-lightning"></i> Auto-Recovery
                </span>
            </div>

            <form action="{{ route('save-advance') }}" method="POST">
                @csrf
                <input type="hidden" name="id" value="{{ $advance?->id }}">

                <div class="adv-card-body">

                    {{-- Employee Dropdown --}}
                    <div class="fgrp">
                        <label>EMPLOYEE <span class="req">*</span></label>
                        <select name="employee_id" id="employeeSelect" required onchange="onEmployeeChange()">
                            <option value="">— Select Employee —</option>
                            @foreach($employees as $emp)
                                @php
                                    $isSel = (int)old('employee_id', $advance?->employee_id ?? request('employee_id')) === (int)$emp->id;
                                @endphp
                                <option value="{{ $emp->id }}"
                                    data-name="{{ $emp->employee_name }}"
                                    data-designation="{{ $emp->designation }}"
                                    data-salary-type="{{ $emp->salary_type }}"
                                    data-monthly="{{ $emp->monthly_salary }}"
                                    data-daily="{{ $emp->daily_wage }}"
                                    {{ $isSel ? 'selected' : '' }}>
                                    {{ $emp->employee_name }} {{ $emp->designation ? ' — ' . $emp->designation : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Live Employee Preview Card --}}
                    <div class="emp-preview" id="empPreview">
                        <div class="emp-preview-header">
                            <div class="emp-preview-avatar" id="epAvatar">
                                <i class="ph-bold ph-user"></i>
                            </div>
                            <div class="emp-preview-title">
                                <div class="emp-preview-name" id="epName">—</div>
                                <div class="emp-preview-role" id="epRole">—</div>
                            </div>
                        </div>

                        <div class="emp-preview-meta">
                            <div>
                                <div class="emp-meta-item-label">Salary Type</div>
                                <div class="emp-meta-item-val" id="epSalaryType">—</div>
                            </div>
                            <div>
                                <div class="emp-meta-item-label">Monthly / Daily Rate</div>
                                <div class="emp-meta-item-val" id="epRate">—</div>
                            </div>
                        </div>
                    </div>

                    {{-- Amount & Date --}}
                    <div class="frow2">
                        <div class="fgrp">
                            <label>ADVANCE AMOUNT (₹) <span class="req">*</span></label>
                            <div class="amt-input-wrap">
                                <span class="amt-currency-sym">₹</span>
                                <input type="number" step="0.01" min="1" name="amount" id="advanceAmount" placeholder="0.00" required value="{{ old('amount', $advance?->amount) }}">
                            </div>
                            <div class="quick-amt-row">
                                <button type="button" class="quick-amt-btn" onclick="setAmount(1000)">+ ₹1,000</button>
                                <button type="button" class="quick-amt-btn" onclick="setAmount(2000)">+ ₹2,000</button>
                                <button type="button" class="quick-amt-btn" onclick="setAmount(5000)">+ ₹5,000</button>
                                <button type="button" class="quick-amt-btn" onclick="setHalfSalary()" title="Calculate 50% of monthly salary or 13 days wage">
                                    <i class="ph-bold ph-divide"></i> ½ Salary
                                </button>
                            </div>
                        </div>

                        <div class="fgrp">
                            <label>DISBURSEMENT DATE <span class="req">*</span></label>
                            <input type="date" name="advance_date" required value="{{ old('advance_date', $advance?->advance_date ?? now()->format('Y-m-d')) }}">
                        </div>
                    </div>

                    {{-- Payment Type --}}
                    <div class="fgrp">
                        <label>PAYMENT MODE / DISBURSEMENT ACCOUNT</label>
                        <select name="payment_type">
                            <option value="Cash" {{ old('payment_type', $advance?->payment_type) === 'Cash' ? 'selected' : '' }}>Cash in Hand</option>
                            <option value="Bank Transfer" {{ old('payment_type', $advance?->payment_type) === 'Bank Transfer' ? 'selected' : '' }}>Bank Transfer (NEFT/RTGS/IMPS)</option>
                            <option value="UPI" {{ old('payment_type', $advance?->payment_type) === 'UPI' ? 'selected' : '' }}>UPI / PhonePe / GPay / Paytm</option>
                            <option value="Cheque" {{ old('payment_type', $advance?->payment_type) === 'Cheque' ? 'selected' : '' }}>Cheque</option>
                        </select>
                    </div>

                    {{-- Reason / Purpose --}}
                    <div class="fgrp">
                        <label>REASON / PURPOSE</label>
                        <input type="text" name="reason" id="advanceReason" placeholder="e.g. Festival Advance, Medical emergency, Home repair..." value="{{ old('reason', $advance?->reason) }}">
                        <div class="reason-chips">
                            <span class="reason-chip" onclick="setReason('Festival Advance')">Festival Advance</span>
                            <span class="reason-chip" onclick="setReason('Medical Emergency')">Medical Emergency</span>
                            <span class="reason-chip" onclick="setReason('Personal / Household')">Personal Need</span>
                            <span class="reason-chip" onclick="setReason('Travel &amp; Fuel')">Travel &amp; Fuel</span>
                            <span class="reason-chip" onclick="setReason('Education &amp; Fees')">School Fees</span>
                            <span class="reason-chip" onclick="setReason('Salary Advance')">Salary Advance</span>
                        </div>
                    </div>

                    {{-- Notes --}}
                    <div class="fgrp">
                        <label>NOTES / INTERNAL REMARKS (OPTIONAL)</label>
                        <textarea name="notes" rows="2" placeholder="Any internal notes or agreements regarding payback instalments...">{{ old('notes', $advance?->notes) }}</textarea>
                    </div>

                    {{-- Auto Deduct Hint Card --}}
                    <div style="background: linear-gradient(135deg, #fffbeb, #fef3c7); border: 1px solid #fde68a; border-radius: 12px; padding: 14px 16px; font-size: 12.5px; color: #92400e; display: flex; gap: 12px; align-items: flex-start; line-height: 1.5;">
                        <i class="ph-fill ph-info" style="font-size: 20px; color: #d97706; flex-shrink: 0; margin-top: 1px;"></i>
                        <div>
                            <strong>Automatic Salary Deduction:</strong> This advance will be tracked and auto-deducted during the monthly salary payout until fully recovered. You can also manually record partial or full recoveries anytime from the Advances Register.
                        </div>
                    </div>

                </div>

                {{-- Action Buttons --}}
                <div class="adv-actions">
                    <a href="{{ route('advances-list') }}" class="adv-btn-cancel">
                        Cancel
                    </a>
                    <button type="submit" class="adv-btn-submit">
                        <i class="ph-bold ph-check"></i>
                        <span>{{ $advance ? 'Update Advance' : 'Give Advance' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentMonthly = 0;
let currentDaily = 0;

function onEmployeeChange() {
    const sel = document.getElementById('employeeSelect');
    const opt = sel.options[sel.selectedIndex];
    const prev = document.getElementById('empPreview');

    if (!opt || !opt.value) {
        prev.classList.remove('show');
        currentMonthly = 0;
        currentDaily = 0;
        return;
    }

    const rawName = opt.dataset.name || opt.text.split('—')[0].trim();
    document.getElementById('epName').textContent = rawName;
    document.getElementById('epRole').textContent = opt.dataset.designation || 'Staff Member';
    document.getElementById('epSalaryType').textContent = opt.dataset.salaryType || 'Monthly';

    // Initials Avatar
    const initials = rawName.split(' ').map(w => w[0]).filter(Boolean).slice(0, 2).join('').toUpperCase();
    document.getElementById('epAvatar').textContent = initials || 'E';

    currentMonthly = parseFloat(opt.dataset.monthly || 0);
    currentDaily   = parseFloat(opt.dataset.daily || 0);

    const rateText = opt.dataset.salaryType === 'Daily'
        ? '₹' + currentDaily.toLocaleString('en-IN', {minimumFractionDigits: 2}) + ' / day'
        : '₹' + currentMonthly.toLocaleString('en-IN', {minimumFractionDigits: 2}) + ' / month';
    document.getElementById('epRate').textContent = rateText;

    prev.classList.add('show');
}

function setAmount(val) {
    document.getElementById('advanceAmount').value = val;
}

function setHalfSalary() {
    const amt = currentMonthly > 0 ? (currentMonthly / 2) : (currentDaily * 13);
    if (amt > 0) {
        document.getElementById('advanceAmount').value = amt.toFixed(2);
    }
}

function setReason(text) {
    document.getElementById('advanceReason').value = text;
}

document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('employeeSelect').value) {
        onEmployeeChange();
    }
});
</script>
@endsection
