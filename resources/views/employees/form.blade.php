@extends('layouts.app', ['activePage' => 'salary_labor'])

@section('title', ($editMode ? 'Edit ' . ($employee->employee_name ?? 'Employee') : 'Add New Employee') . ' — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-user-plus" style="color: #2563eb;"></i>
        <span>{{ $editMode ? 'Edit Employee Details' : 'Add New Employee' }}</span>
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

    .emp-form-container {
        padding: 24px 28px 120px;
        max-width: 800px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .emp-form-container {
            padding: 14px 14px 110px !important;
        }
    }

    /* ── CARD CONTAINER ────────────────────────────────────────────── */
    .emp-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 20px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04), 0 2px 6px -1px rgba(15, 23, 42, 0.02);
        padding: 28px 32px;
    }
    @media (max-width: 768px) {
        .emp-card {
            padding: 18px 16px;
            border-radius: 16px;
        }
    }

    /* ── SECTION BOXES ────────────────────────────────────────────── */
    .form-section-box {
        margin-bottom: 24px;
        padding-bottom: 20px;
        border-bottom: 1px solid #f1f5f9;
    }
    .form-section-box:last-of-type {
        border-bottom: none;
        margin-bottom: 10px;
        padding-bottom: 0;
    }

    .section-head {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 16px;
    }
    .section-icon-pill {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #eff6ff;
        color: #2563eb;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }
    .section-icon-pill.green { background: #f0fdf4; color: #16a34a; }
    .section-head h3 {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.3px;
    }

    /* ── FORM ELEMENTS ────────────────────────────────────────────── */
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
    .form-control-custom {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 14px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        font-size: 13.5px;
        color: #0f172a;
        background: #ffffff;
        outline: none;
        transition: all 0.15s ease;
        font-family: inherit;
    }
    .form-control-custom:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
    select.form-control-custom {
        cursor: pointer;
    }

    /* Segmented pill switcher */
    .segmented-switch {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
    }
    .segment-btn {
        padding: 7px 18px;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 700;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #64748b;
        background: transparent;
        transition: all 0.15s ease;
    }
    .segment-btn.active {
        background: #2563eb;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.2);
    }

    /* Grids */
    .grid-2col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }
    @media (max-width: 768px) {
        .grid-2col {
            grid-template-columns: 1fr;
            gap: 12px;
        }
    }

    /* ── STICKY FOOTER ────────────────────────────────────────────── */
    .form-bottom-actions {
        position: sticky;
        bottom: 0;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border-top: 1px solid #e2e8f0;
        padding: 14px 28px;
        margin: 28px -32px -28px;
        border-bottom-left-radius: 20px;
        border-bottom-right-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        z-index: 10;
    }
    @media (max-width: 768px) {
        .form-bottom-actions {
            margin: 20px -16px -18px;
            padding: 12px 16px;
            border-radius: 0 0 16px 16px;
        }
    }
    .btn-action-cancel {
        padding: 10px 20px;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-action-save {
        padding: 10px 28px;
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color: #ffffff;
        border: none;
        border-radius: 9px;
        font-size: 13.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
        transition: all 0.2s ease;
    }
    .btn-action-save:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(37, 99, 235, 0.4);
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="emp-form-container">

        {{-- Top Navigation Header --}}
        <div style="margin-bottom: 18px;">
            <a href="{{ route('employees-list') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 6px;">
                <i class="ph-bold ph-arrow-left"></i> Back to Employees List
            </a>
            <h1 style="font-size: 22px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.5px;">
                {{ $editMode ? 'Edit Employee: ' . ($employee->employee_name ?? 'Staff') : 'Register New Employee' }}
            </h1>
        </div>

        <div class="emp-card">
            <form action="{{ route('employee.store') }}" method="POST">
                @csrf
                <input type="hidden" name="employee_id" value="{{ $employee?->id }}">

                @if($errors->any())
                    <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; padding: 14px 18px; margin-bottom: 24px; color: #b91c1c; font-size: 13.5px;">
                        <ul style="margin: 0; padding-left: 20px;">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- SECTION 1: PERSONAL & CONTACT --}}
                <div class="form-section-box">
                    <div class="section-head">
                        <div class="section-icon-pill">
                            <i class="ph-bold ph-identification-card"></i>
                        </div>
                        <h3>Personal &amp; Job Role</h3>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Full Name <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="employee_name" placeholder="e.g. Ramesh Kumar" required value="{{ old('employee_name', $employee?->employee_name) }}" class="form-control-custom" autofocus>
                    </div>

                    <div class="grid-2col">
                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone_number" placeholder="e.g. 9876543210" value="{{ old('phone_number', $employee?->phone_number) }}" class="form-control-custom">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Designation / Role</label>
                            <input type="text" name="designation" placeholder="e.g. Accountant, Tailor, Manager" value="{{ old('designation', $employee?->designation) }}" class="form-control-custom">
                        </div>
                    </div>

                    <div class="grid-2col">
                        <div class="form-group">
                            <label class="form-label">Joining Date</label>
                            <input type="date" name="joining_date" id="joiningDate" value="{{ old('joining_date', $employee?->joining_date ?? now()->format('Y-m-d')) }}" class="form-control-custom">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Employment Status</label>
                            <select name="status" class="form-control-custom">
                                <option value="Active" {{ old('status', $employee?->status ?? 'Active') === 'Active' ? 'selected' : '' }}>Active</option>
                                <option value="Inactive" {{ old('status', $employee?->status) === 'Inactive' ? 'selected' : '' }}>Inactive / Resigned</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- SECTION 2: SALARY & COMPENSATION --}}
                <div class="form-section-box">
                    <div class="section-head">
                        <div class="section-icon-pill green">
                            <i class="ph-bold ph-currency-inr"></i>
                        </div>
                        <h3>Salary Structure &amp; Compensation</h3>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Salary Type</label>
                        <div class="segmented-switch" id="salaryToggle">
                            <button type="button" data-val="Monthly" onclick="setSalaryType('Monthly')" class="segment-btn {{ old('salary_type', $employee?->salary_type ?? 'Monthly') === 'Monthly' ? 'active' : '' }}">
                                <i class="ph-bold ph-calendar"></i> Monthly Fixed
                            </button>
                            <button type="button" data-val="Daily" onclick="setSalaryType('Daily')" class="segment-btn {{ old('salary_type', $employee?->salary_type) === 'Daily' ? 'active' : '' }}">
                                <i class="ph-bold ph-clock"></i> Daily Wage
                            </button>
                        </div>
                        <input type="hidden" name="salary_type" id="salaryTypeInput" value="{{ old('salary_type', $employee?->salary_type ?? 'Monthly') }}">
                    </div>

                    <div class="form-group" id="divideDaysBox">
                        <label class="form-label">Monthly Salary Divide By (Per-Day Rate Basis)</label>
                        <div class="segmented-switch" id="divideDaysToggle">
                            <button type="button" data-val="26" onclick="setDivideDays(26)" class="segment-btn {{ (int)old('salary_divide_days', $employee?->salary_divide_days ?? 26) === 26 ? 'active' : '' }}">
                                26 Days (Standard Workdays)
                            </button>
                            <button type="button" data-val="30" onclick="setDivideDays(30)" class="segment-btn {{ (int)old('salary_divide_days', $employee?->salary_divide_days) === 30 ? 'active' : '' }}">
                                30 Days (Calendar Days)
                            </button>
                        </div>
                        <input type="hidden" name="salary_divide_days" id="divideDaysInput" value="{{ old('salary_divide_days', $employee?->salary_divide_days ?? 26) }}">
                    </div>

                    <div class="grid-2col">
                        <div class="form-group" id="monthlyBox">
                            <label class="form-label">Monthly Salary (₹)</label>
                            <input type="number" step="0.01" name="monthly_salary" placeholder="0.00" value="{{ old('monthly_salary', $employee?->monthly_salary) }}" class="form-control-custom">
                        </div>

                        <div class="form-group" id="dailyBox" style="display: none;">
                            <label class="form-label">Daily Wage (₹)</label>
                            <input type="number" step="0.01" name="daily_wage" placeholder="0.00" value="{{ old('daily_wage', $employee?->daily_wage) }}" class="form-control-custom">
                        </div>
                    </div>
                </div>

                {{-- Sticky Form Bottom Actions --}}
                <div class="form-bottom-actions">
                    <a href="{{ route('employees-list') }}" class="btn-action-cancel">
                        <i class="ph-bold ph-x"></i> Cancel
                    </a>
                    <button type="submit" class="btn-action-save">
                        <i class="ph-bold ph-check"></i> {{ $editMode ? 'Update Employee' : 'Save Employee' }}
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
function setSalaryType(val) {
    document.getElementById('salaryTypeInput').value = val;
    document.querySelectorAll('#salaryToggle button').forEach(b => b.classList.toggle('active', b.dataset.val === val));
    document.getElementById('monthlyBox').style.display = val === 'Monthly' ? '' : 'none';
    document.getElementById('dailyBox').style.display   = val === 'Daily'   ? '' : 'none';
    document.getElementById('divideDaysBox').style.display = val === 'Monthly' ? '' : 'none';
}

function setDivideDays(val) {
    document.getElementById('divideDaysInput').value = val;
    document.querySelectorAll('#divideDaysToggle button').forEach(b => b.classList.toggle('active', parseInt(b.dataset.val) === val));
}

document.addEventListener('DOMContentLoaded', function() {
    setSalaryType(document.getElementById('salaryTypeInput').value);
});
</script>
@endsection
