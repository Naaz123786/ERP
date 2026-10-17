@extends('layouts.app', ['activePage' => 'salary_labor'])

@section('title', 'Employees Directory — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-users" style="color: #2563eb;"></i>
        <span>Employees &amp; Staff</span>
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('employee-new') }}" class="btn-topbar-add">
        <i class="ph-bold ph-user-plus"></i> Add Employee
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
        padding: 0 !important;
        width: 100%;
        height: calc(100vh - 60px);
        -webkit-overflow-scrolling: touch;
    }

    .emp-container {
        padding: 24px 28px 120px;
        max-width: 1200px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .emp-container {
            padding: 14px 14px 110px !important;
        }
    }

    /* Top Strip */
    .emp-top-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 24px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .emp-top-strip h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.5px;
    }

    .btn-topbar-add {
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
    .btn-topbar-add:hover {
        background: #1d4ed8;
    }

    /* KPI Summary Row */
    .emp-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 900px) {
        .emp-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 480px) {
        .emp-kpi-grid {
            grid-template-columns: 1fr;
        }
    }

    .emp-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .emp-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .emp-kpi-icon.blue { background: #eff6ff; color: #2563eb; }
    .emp-kpi-icon.green { background: #dcfce7; color: #16a34a; }
    .emp-kpi-icon.purple { background: #f3e8ff; color: #7c3aed; }
    .emp-kpi-icon.amber { background: #fef3c7; color: #d97706; }

    .emp-kpi-val {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .emp-kpi-lbl {
        font-size: 11.5px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 3px;
    }

    /* Filter & Search Toolbar */
    .emp-toolbar {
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
    .emp-status-tabs {
        display: flex;
        gap: 6px;
    }
    .emp-tab-btn {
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
    .emp-tab-btn.active {
        background: #2563eb;
        color: #ffffff;
    }

    .emp-search-box {
        position: relative;
        width: 260px;
    }
    .emp-search-box i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 16px;
    }
    .emp-search-input {
        width: 100%;
        padding: 8px 12px 8px 36px;
        border: 1.5px solid #e2e8f0;
        border-radius: 9px;
        font-size: 13px;
        outline: none;
        background: #f8fafc;
        box-sizing: border-box;
    }
    .emp-search-input:focus {
        border-color: #2563eb;
        background: #fff;
    }

    /* Main Table Container Card */
    .emp-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: none;
        border-radius: 0 0 14px 14px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
        margin-bottom: 24px;
    }

    .emp-desktop-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    .emp-desktop-table th {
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
    .emp-desktop-table td {
        padding: 13px 18px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        color: #1e293b;
        vertical-align: middle;
    }
    .emp-desktop-table tr:hover td {
        background: #fcfdfe;
    }

    /* Avatar Pill */
    .emp-avatar {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #eff6ff;
        color: #2563eb;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 800;
        flex-shrink: 0;
    }

    /* Status Badges */
    .badge-emp-status {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 800;
    }
    .badge-emp-status.active { background: #dcfce7; color: #15803d; }
    .badge-emp-status.inactive { background: #f1f5f9; color: #64748b; }

    /* ── MOBILE ADAPTATIONS ────────────────────────────────────────── */
    .mob-emp-list {
        display: none;
    }
    .mobile-fab-btn {
        display: none;
    }

    @media (max-width: 768px) {
        .emp-desktop-table-wrapper {
            display: none !important;
        }
        .emp-toolbar {
            border-radius: 14px;
            margin-bottom: 14px;
        }
        .emp-search-box {
            width: 100%;
        }
        .emp-table-card {
            background: transparent;
            border: none;
            box-shadow: none;
        }
        .mob-emp-list {
            display: flex !important;
            flex-direction: column;
            gap: 12px;
        }
        .mob-emp-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .mob-emp-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .mob-emp-title {
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
        }
        .mob-emp-desig {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
            margin-top: 1px;
        }
        .mob-emp-meta {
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
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff;
            font-size: 24px;
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
            text-decoration: none;
            z-index: 99;
        }
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="emp-container">

        @if(request('saved') || session('success'))
            <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 18px; border-radius: 10px; font-size: 13.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="ph-bold ph-check-circle" style="font-size: 18px;"></i>
                ✓ Employee details saved successfully!
            </div>
        @endif

        {{-- Top Navigation Header --}}
        <div class="emp-top-strip">
            <div>
                <a href="{{ route('module.hub', 'staff') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 6px;">
                    <i class="ph-bold ph-arrow-left"></i> Staff &amp; Payroll Hub
                </a>
                <h1>Employees Directory</h1>
            </div>

            <div style="display: flex; align-items: center; gap: 10px;">
                <a href="{{ route('attendance') }}" style="padding: 8px 14px; background: #fff; color: #475569; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="ph-bold ph-calendar-check"></i> Attendance
                </a>
                <a href="{{ route('salary-list') }}" style="padding: 8px 14px; background: #fff; color: #475569; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="ph-bold ph-wallet"></i> Payroll
                </a>
                <a href="{{ route('employee-new') }}" class="btn-topbar-add">
                    <i class="ph-bold ph-user-plus"></i> Add Employee
                </a>
            </div>
        </div>

        @php
            $totalCount = $employees->count();
            $monthlyWageBill = $employees->where('status', 'Active')->sum(function($emp) {
                return $emp->salary_type === 'Monthly' ? ($emp->monthly_salary ?? 0) : (($emp->daily_wage ?? 0) * 26);
            });
        @endphp

        {{-- KPI Cards Row --}}
        <div class="emp-kpi-grid">
            <div class="emp-kpi-card">
                <div class="emp-kpi-icon green">
                    <i class="ph-bold ph-user-check"></i>
                </div>
                <div>
                    <div class="emp-kpi-val">{{ $activeCount }}</div>
                    <div class="emp-kpi-lbl">Active Employees</div>
                </div>
            </div>

            <div class="emp-kpi-card">
                <div class="emp-kpi-icon blue">
                    <i class="ph-bold ph-users"></i>
                </div>
                <div>
                    <div class="emp-kpi-val">{{ $totalCount }}</div>
                    <div class="emp-kpi-lbl">Total Registered Staff</div>
                </div>
            </div>

            <div class="emp-kpi-card">
                <div class="emp-kpi-icon purple">
                    <i class="ph-bold ph-currency-inr"></i>
                </div>
                <div>
                    <div class="emp-kpi-val" style="color: #6d28d9;">₹{{ number_format($monthlyWageBill, 0) }}</div>
                    <div class="emp-kpi-lbl">Monthly Wage Liability</div>
                </div>
            </div>

            <div class="emp-kpi-card">
                <div class="emp-kpi-icon amber">
                    <i class="ph-bold ph-briefcase"></i>
                </div>
                <div>
                    <div class="emp-kpi-val">{{ $employees->where('salary_type', 'Daily')->count() }} / {{ $employees->where('salary_type', 'Monthly')->count() }}</div>
                    <div class="emp-kpi-lbl">Daily / Monthly Ratio</div>
                </div>
            </div>
        </div>

        {{-- Toolbar: Status Tabs & Search --}}
        <div class="emp-toolbar">
            <div class="emp-status-tabs">
                <button type="button" class="emp-tab-btn active" onclick="filterEmployees('all', this)">All ({{ $totalCount }})</button>
                <button type="button" class="emp-tab-btn" onclick="filterEmployees('Active', this)">Active ({{ $activeCount }})</button>
                <button type="button" class="emp-tab-btn" onclick="filterEmployees('Inactive', this)">Inactive ({{ $totalCount - $activeCount }})</button>
            </div>

            <div class="emp-search-box">
                <i class="ph-bold ph-magnifying-glass"></i>
                <input type="text" id="employeeSearchInput" class="emp-search-input" placeholder="Search name, phone, role..." onkeyup="filterEmployeeList()">
            </div>
        </div>

        {{-- Main Table / Card Container --}}
        <div class="emp-table-card">

            @if($employees->isNotEmpty())
                {{-- Desktop Table --}}
                <div class="emp-desktop-table-wrapper">
                    <table class="emp-desktop-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Employee Name</th>
                                <th>Phone Number</th>
                                <th>Designation / Role</th>
                                <th>Salary Structure</th>
                                <th style="text-align: right;">Amount (₹)</th>
                                <th style="text-align: center;">Joining Date</th>
                                <th style="text-align: center; width: 110px;">Status</th>
                                <th style="text-align: center; width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($employees as $idx => $e)
                                @php
                                    $initials = collect(explode(' ', $e->employee_name))->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->join('');
                                @endphp
                                <tr class="emp-data-row" data-status="{{ $e->status }}" onclick="location.href='{{ route('employee-new') }}?id={{ $e->id }}'" style="cursor: pointer;">
                                    <td style="color: #94a3b8; font-weight: 700;">{{ $idx + 1 }}</td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div class="emp-avatar">{{ $initials ?: 'EM' }}</div>
                                            <div style="font-weight: 800; color: #0f172a;">{{ $e->employee_name }}</div>
                                        </div>
                                    </td>
                                    <td style="color: #475569; font-weight: 600;">
                                        {{ $e->phone_number ?: '—' }}
                                    </td>
                                    <td style="color: #334155; font-weight: 600;">
                                        {{ $e->designation ?: 'Staff Member' }}
                                    </td>
                                    <td>
                                        <span style="font-size: 11.5px; font-weight: 700; color: #475569; background: #f1f5f9; padding: 3px 8px; border-radius: 6px;">
                                            {{ $e->salary_type }}
                                        </span>
                                    </td>
                                    <td style="text-align: right; font-weight: 800; color: #0f172a; font-size: 14px;">
                                        ₹{{ number_format($e->salary_type === 'Monthly' ? ($e->monthly_salary ?? 0) : ($e->daily_wage ?? 0), 2) }}
                                        <span style="font-size: 11px; font-weight: 600; color: #64748b;">
                                            {{ $e->salary_type === 'Daily' ? '/day' : '/mo' }}
                                        </span>
                                    </td>
                                    <td style="text-align: center; color: #64748b; font-weight: 600;">
                                        {{ $e->joining_date ? \Carbon\Carbon::parse($e->joining_date)->format('d M Y') : '—' }}
                                    </td>
                                    <td style="text-align: center;">
                                        <span class="badge-emp-status {{ strtolower($e->status) }}">
                                            {{ $e->status }}
                                        </span>
                                    </td>
                                    <td style="text-align: center;">
                                        <a href="{{ route('employee-new') }}?id={{ $e->id }}" style="color: #2563eb; font-size: 16px; text-decoration: none;" title="Edit Employee">
                                            <i class="ph-bold ph-pencil-simple"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Card List --}}
                <div class="mob-emp-list">
                    @foreach($employees as $e)
                        @php
                            $initials = collect(explode(' ', $e->employee_name))->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->join('');
                        @endphp
                        <a href="{{ route('employee-new') }}?id={{ $e->id }}" class="mob-emp-card emp-mob-item" data-status="{{ $e->status }}">
                            <div class="mob-emp-top">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div class="emp-avatar">{{ $initials ?: 'EM' }}</div>
                                    <div>
                                        <div class="mob-emp-title">{{ $e->employee_name }}</div>
                                        <div class="mob-emp-desig">{{ $e->designation ?: 'Staff Member' }}</div>
                                    </div>
                                </div>
                                <span class="badge-emp-status {{ strtolower($e->status) }}">
                                    {{ $e->status }}
                                </span>
                            </div>
                            <div class="mob-emp-meta">
                                <div>
                                    @if($e->phone_number)
                                        <span><i class="ph-bold ph-phone"></i> {{ $e->phone_number }}</span> ·
                                    @endif
                                    <span>Joined: {{ $e->joining_date ? \Carbon\Carbon::parse($e->joining_date)->format('d M Y') : '—' }}</span>
                                </div>
                                <div style="font-weight: 800; color: #0f172a; font-size: 13.5px;">
                                    ₹{{ number_format($e->salary_type === 'Monthly' ? ($e->monthly_salary ?? 0) : ($e->daily_wage ?? 0), 0) }}
                                    <span style="font-size: 10.5px; color: #64748b;">{{ $e->salary_type === 'Daily' ? '/d' : '/m' }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                {{-- Empty State --}}
                <div style="text-align: center; padding: 60px 20px; color: #94a3b8;">
                    <i class="ph-bold ph-users" style="font-size: 40px; display: block; margin-bottom: 12px; color: #cbd5e1;"></i>
                    <h2 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 4px 0;">No employees added yet</h2>
                    <p style="font-size: 13px; color: #64748b; margin: 0 0 20px 0;">Add your first employee to start recording daily attendance, advances, and payroll wages.</p>
                    <a href="{{ route('employee-new') }}" class="btn-topbar-add">
                        <i class="ph-bold ph-user-plus"></i> Add First Employee
                    </a>
                </div>
            @endif

        </div>

    </div>

    {{-- Mobile Floating Action Button --}}
    <a href="{{ route('employee-new') }}" class="mobile-fab-btn" title="Add Employee">
        <i class="ph-bold ph-plus"></i>
    </a>
</div>

<script>
let currentEmpFilter = 'all';

function filterEmployees(status, btn) {
    currentEmpFilter = status;
    document.querySelectorAll('.emp-tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filterEmployeeList();
}

function filterEmployeeList() {
    const q = document.getElementById('employeeSearchInput').value.toLowerCase();
    
    // Desktop rows
    const rows = document.querySelectorAll('.emp-data-row');
    rows.forEach(r => {
        const rowStatus = r.getAttribute('data-status');
        const text = r.textContent.toLowerCase();
        const matchesStatus = currentEmpFilter === 'all' || rowStatus === currentEmpFilter;
        const matchesQuery = text.includes(q);
        r.style.display = (matchesStatus && matchesQuery) ? '' : 'none';
    });

    // Mobile items
    const items = document.querySelectorAll('.emp-mob-item');
    items.forEach(it => {
        const rowStatus = it.getAttribute('data-status');
        const text = it.textContent.toLowerCase();
        const matchesStatus = currentEmpFilter === 'all' || rowStatus === currentEmpFilter;
        const matchesQuery = text.includes(q);
        it.style.display = (matchesStatus && matchesQuery) ? '' : 'none';
    });
}
</script>
@endsection
