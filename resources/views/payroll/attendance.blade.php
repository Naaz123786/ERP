@extends('layouts.app', ['activePage' => 'salary_labor'])

@section('title', 'Attendance Register — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-calendar-check" style="color: #2563eb;"></i>
        <span>Daily Staff Attendance</span>
    </div>
@endsection

@section('topbar-actions')
    <div style="display: flex; align-items: center; gap: 8px;">
        <a href="{{ route('employees-list') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #fff; color: #475569; border-radius: 8px; text-decoration: none; font-size: 12.5px; font-weight: 700; border: 1px solid #cbd5e1;">
            <i class="ph-bold ph-users"></i> Employees
        </a>
        <a href="{{ route('salary-list') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 16px; background: #2563eb; color: #fff; border-radius: 8px; text-decoration: none; font-size: 12.5px; font-weight: 700; box-shadow: 0 2px 6px rgba(37,99,235,.25);">
            <i class="ph-bold ph-wallet"></i> Payroll
        </a>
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

    .att-container {
        padding: 24px 28px 120px;
        max-width: 1100px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .att-container {
            padding: 14px 14px 110px !important;
        }
    }

    /* Top Strip */
    .att-top-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .att-top-strip h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.5px;
    }

    /* Date Controller Bar */
    .att-datebar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        flex-wrap: wrap;
        gap: 14px;
    }
    .att-date-controls {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .att-nav-btn {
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
    .att-nav-btn:hover {
        border-color: #2563eb;
        color: #2563eb;
        background: #eff6ff;
    }
    .att-date-input {
        border: 1.5px solid #e2e8f0;
        border-radius: 8px;
        padding: 7px 12px;
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        background: #fff;
        height: 36px;
        box-sizing: border-box;
        outline: none;
    }
    .att-date-input:focus {
        border-color: #2563eb;
    }
    .att-today-badge {
        background: #dbeafe;
        color: #1d4ed8;
        font-size: 11px;
        font-weight: 800;
        padding: 5px 10px;
        border-radius: 6px;
        letter-spacing: 0.5px;
    }

    /* Summary Chips Bar */
    .att-stats-strip {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }
    .att-stat-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 20px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.02);
    }
    .att-stat-chip strong {
        color: #0f172a;
        font-weight: 800;
    }

    .att-mark-all {
        background: #16a34a;
        color: #fff;
        border: none;
        padding: 8px 18px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 2px 6px rgba(22, 163, 74, 0.25);
        transition: all 0.15s ease;
    }
    .att-mark-all:hover {
        background: #15803d;
    }

    /* Attendance List Card */
    .att-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
    }
    .att-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        gap: 16px;
        flex-wrap: wrap;
        transition: background 0.15s ease;
    }
    .att-row:last-child {
        border-bottom: none;
    }
    .att-row:hover {
        background: #fafbfc;
    }

    .att-emp-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .att-avatar {
        width: 40px;
        height: 40px;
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
    .att-emp-name {
        font-weight: 800;
        font-size: 14.5px;
        color: #0f172a;
    }
    .att-emp-desig {
        font-size: 11.5px;
        color: #64748b;
        font-weight: 600;
        margin-top: 1px;
    }

    /* Buttons group */
    .att-btn-group {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }
    .att-status-btn {
        border: 1.5px solid #cbd5e1;
        background: #fff;
        border-radius: 8px;
        padding: 6px 14px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        color: #475569;
        transition: all 0.15s ease;
    }
    .att-status-btn:hover {
        border-color: #94a3b8;
    }
    .att-status-btn.selected {
        color: #fff !important;
        border-color: transparent !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="att-container">

        {{-- Top Navigation Header --}}
        <div class="att-top-strip">
            <div>
                <a href="{{ route('module.hub', 'staff') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 6px;">
                    <i class="ph-bold ph-arrow-left"></i> Staff &amp; Payroll Hub
                </a>
                <h1>Daily Attendance Register</h1>
            </div>

            @if($employees->isNotEmpty())
                <button type="button" class="att-mark-all" onclick="markAllPresent()">
                    <i class="ph-bold ph-check"></i> Mark All Present
                </button>
            @endif
        </div>

        {{-- Date Navigation Bar --}}
        <div class="att-datebar">
            <div class="att-date-controls">
                <a href="{{ route('attendance') }}?date={{ $prevDate }}" class="att-nav-btn" title="Previous Day">
                    <i class="ph-bold ph-caret-left"></i>
                </a>
                <input type="date" id="datePicker" class="att-date-input" value="{{ $date }}" onchange="location.href='{{ route('attendance') }}?date='+this.value">
                <a href="{{ route('attendance') }}?date={{ $nextDate }}" class="att-nav-btn" title="Next Day">
                    <i class="ph-bold ph-caret-right"></i>
                </a>
                @if($isToday)
                    <span class="att-today-badge">TODAY</span>
                @endif
            </div>

            <div style="font-size: 14px; font-weight: 800; color: #0f172a;">
                {{ \Carbon\Carbon::parse($date)->format('l, d F Y') }}
            </div>
        </div>

        @php
            $counts = ['Present' => 0, 'Absent' => 0, 'Half Day' => 0, 'Paid Leave' => 0, 'Holiday' => 0];
            foreach ($marks as $st) { if (isset($counts[$st])) $counts[$st]++; }
            $unmarked = $employees->count() - count($marks);
        @endphp

        {{-- Stats Summary Strip --}}
        <div class="att-stats-strip">
            <div class="att-stat-chip">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #16a34a;"></span>
                <span>Present: <strong>{{ $counts['Present'] }}</strong></span>
            </div>
            <div class="att-stat-chip">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #dc2626;"></span>
                <span>Absent: <strong>{{ $counts['Absent'] }}</strong></span>
            </div>
            <div class="att-stat-chip">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #d97706;"></span>
                <span>Half Day: <strong>{{ $counts['Half Day'] }}</strong></span>
            </div>
            <div class="att-stat-chip">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #2563eb;"></span>
                <span>Paid Leave: <strong>{{ $counts['Paid Leave'] }}</strong></span>
            </div>
            <div class="att-stat-chip">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #7c3aed;"></span>
                <span>Holiday: <strong>{{ $counts['Holiday'] }}</strong></span>
            </div>
            <div class="att-stat-chip" style="margin-left: auto;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #94a3b8;"></span>
                <span>Pending: <strong>{{ max(0, $unmarked) }}</strong></span>
            </div>
        </div>

        {{-- Employee Rows Card --}}
        <div class="att-card">
            @if($employees->isEmpty())
                <div style="text-align: center; padding: 60px 20px; color: #94a3b8;">
                    <i class="ph-bold ph-users" style="font-size: 40px; display: block; margin-bottom: 12px; color: #cbd5e1;"></i>
                    <h3 style="font-weight: 800; font-size: 17px; color: #0f172a; margin: 0 0 4px 0;">No active employees</h3>
                    <p style="color: #64748b; font-size: 13px; margin: 0 0 20px 0;">Add employees first to start recording attendance.</p>
                    <a href="{{ route('employee-new') }}" style="display: inline-flex; padding: 9px 20px; background: #2563eb; color: #fff; border-radius: 8px; font-weight: 700; font-size: 13px; text-decoration: none;">+ Add Employee</a>
                </div>
            @else
                @foreach($employees as $emp)
                    @php
                        $currentStatus = $marks[$emp->id] ?? null;
                        $initials = collect(explode(' ', $emp->employee_name))->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->join('');
                    @endphp
                    <div class="att-row" id="row-{{ $emp->id }}">
                        <div class="att-emp-left">
                            <div class="att-avatar">{{ $initials ?: 'ST' }}</div>
                            <div>
                                <div class="att-emp-name">{{ $emp->employee_name }}</div>
                                <div class="att-emp-desig">{{ $emp->designation ?: 'Staff Member' }}</div>
                            </div>
                        </div>

                        <div class="att-btn-group" id="group-{{ $emp->id }}">
                            @foreach($statusOptions as $status => $color)
                                @php $isSelected = $currentStatus === $status; @endphp
                                <button type="button"
                                    class="att-status-btn {{ $isSelected ? 'selected' : '' }}"
                                    data-emp="{{ $emp->id }}"
                                    data-status="{{ $status }}"
                                    style="border-color: {{ $isSelected ? $color : '#cbd5e1' }}; background: {{ $isSelected ? $color : '#fff' }}; color: {{ $isSelected ? '#fff' : '#475569' }};"
                                    onclick="markSingleAttendance({{ $emp->id }}, '{{ $status }}')">
                                    {{ $status }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

    </div>
</div>

<script>
const DATE = '{{ $date }}';
const CSRF = document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}';
const STATUS_COLORS = @json($statusOptions);

function markSingleAttendance(empId, status) {
    fetch('{{ route('attendance.store') }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ date: DATE, attendance: { [empId]: status } })
    }).then(r => r.json()).then(res => {
        if (res.success) {
            const group = document.getElementById('group-' + empId);
            if (group) {
                group.querySelectorAll('button').forEach(btn => {
                    const st = btn.dataset.status;
                    const isSelected = st === status;
                    const col = STATUS_COLORS[st] || '#cbd5e1';
                    btn.style.borderColor = isSelected ? col : '#cbd5e1';
                    btn.style.background  = isSelected ? col : '#fff';
                    btn.style.color       = isSelected ? '#fff' : '#475569';
                    btn.classList.toggle('selected', isSelected);
                });
            }
        }
    });
}

function markAllPresent() {
    const payload = {};
    document.querySelectorAll('.att-status-btn[data-status="Present"]').forEach(btn => {
        payload[btn.dataset.emp] = 'Present';
    });

    fetch('{{ route('attendance.store') }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ date: DATE, attendance: payload })
    }).then(r => r.json()).then(res => {
        if (res.success) {
            location.reload();
        }
    });
}
</script>
@endsection
