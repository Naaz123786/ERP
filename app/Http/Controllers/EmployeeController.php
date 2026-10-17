<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $companyId   = session('company_id');
        $employees   = Employee::where('company_id', $companyId)->orderBy('employee_name')->get();
        $activeCount = $employees->where('status', 'Active')->count();

        return view('employees.list', compact('employees', 'activeCount'));
    }

    public function create(Request $request)
    {
        $companyId = session('company_id');
        $id        = $request->input('id');
        $employee  = $id ? Employee::where('company_id', $companyId)->findOrFail($id) : null;
        $editMode  = (bool)$employee;

        return view('employees.form', compact('employee', 'editMode'));
    }

    public function store(Request $request)
    {
        $companyId = session('company_id');
        $v = $request->validate([
            'employee_name'      => ['required', 'string', 'max:190'],
            'phone_number'       => ['nullable', 'string', 'max:30'],
            'designation'        => ['nullable', 'string', 'max:100'],
            'salary_type'        => ['required', 'in:Monthly,Daily'],
            'monthly_salary'     => ['nullable', 'numeric'],
            'daily_wage'         => ['nullable', 'numeric'],
            'salary_divide_days' => ['nullable', 'integer', 'in:26,30'],
            'joining_date'       => ['nullable', 'date'],
            'status'             => ['required', 'in:Active,Inactive'],
        ]);

        $data = [
            'employee_name'      => $v['employee_name'],
            'phone_number'       => $v['phone_number'] ?? '',
            'designation'        => $v['designation'] ?? '',
            'salary_type'        => $v['salary_type'],
            'monthly_salary'     => (float)($v['monthly_salary'] ?? 0),
            'daily_wage'         => (float)($v['daily_wage'] ?? 0),
            'salary_divide_days' => (int)($v['salary_divide_days'] ?? 26),
            'joining_date'       => $v['joining_date'] ?? null,
            'status'             => $v['status'],
        ];

        $empId = $request->input('employee_id');
        if ($empId) {
            Employee::where('company_id', $companyId)->findOrFail((int)$empId)->update($data);
        } else {
            Employee::create($data + ['company_id' => $companyId, 'user_id' => auth()->id()]);
        }

        return redirect()->route('employees-list', ['saved' => 1]);
    }
}
