<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Attendance;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $companyId = session('company_id');
        $date = $request->input('date', now()->toDateString());
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = now()->toDateString();

        $employees = Employee::where('company_id', $companyId)
            ->where('status', 'Active')
            ->orderBy('employee_name')
            ->get();

        $marks = Attendance::where('company_id', $companyId)
            ->where('attendance_date', $date)
            ->pluck('status', 'employee_id')
            ->toArray();

        $prevDate = now()->parse($date)->subDay()->toDateString();
        $nextDate = now()->parse($date)->addDay()->toDateString();
        $isToday  = $date === now()->toDateString();

        $statusOptions = [
            'Present'    => '#1fa971',
            'Absent'     => '#e5484d',
            'Half Day'   => '#e0a020',
            'Paid Leave' => '#3f7fe0',
            'Holiday'    => '#8b5cf6',
        ];

        return view('payroll.attendance', compact(
            'employees', 'marks', 'date', 'prevDate', 'nextDate', 'isToday', 'statusOptions'
        ));
    }

    public function store(Request $request)
    {
        $companyId = session('company_id');
        $date      = $request->input('date', now()->toDateString());
        $records   = $request->input('attendance', []);

        foreach ($records as $empId => $status) {
            Attendance::updateOrCreate(
                ['company_id' => $companyId, 'employee_id' => $empId, 'attendance_date' => $date],
                ['status' => $status]
            );
        }

        return response()->json(['success' => true]);
    }
}
