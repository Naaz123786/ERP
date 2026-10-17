<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\SalaryPayment;
use App\Models\Attendance;
use App\Models\EmployeeAdvance;
use App\Models\AdvanceRecovery;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SalaryController extends Controller
{
    /** salary_list.php */
    public function index(Request $request)
    {
        $companyId    = session('company_id');
        $month        = $request->input('month', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }
        [$year, $mon] = explode('-', $month);

        $employees = Employee::where('company_id', $companyId)
            ->where('status', 'Active')
            ->orderBy('employee_name')
            ->get();

        $daysInMonth = Carbon::createFromDate((int)$year, (int)$mon, 1)->daysInMonth;

        $totalPayable = 0;
        $totalPaid = 0;
        $totalBalance = 0;
        $totalAdvanceDeducted = 0;

        $salaryData = $employees->map(function ($emp) use ($companyId, $month, $year, $mon, &$totalPayable, &$totalPaid, &$totalBalance, &$totalAdvanceDeducted) {
            // Attendance breakdown
            $att = Attendance::where('company_id', $companyId)
                ->where('employee_id', $emp->id)
                ->where('attendance_date', 'like', $month . '-%')
                ->get();

            $counts = [
                'Present'    => $att->where('status', 'Present')->count(),
                'Absent'     => $att->where('status', 'Absent')->count(),
                'Half Day'   => $att->where('status', 'Half Day')->count(),
                'Paid Leave' => $att->where('status', 'Paid Leave')->count(),
                'Holiday'    => $att->where('status', 'Holiday')->count(),
            ];

            $paidDayEquivalent = $counts['Present'] + ($counts['Half Day'] * 0.5) + $counts['Paid Leave'] + $counts['Holiday'];

            if ($emp->salary_type === 'Monthly') {
                $divideDays = (int)($emp->salary_divide_days ?: 26);
                if ($divideDays <= 0) $divideDays = 26;
                $perDayRate = (float)$emp->monthly_salary / $divideDays;
            } else {
                $perDayRate = (float)$emp->daily_wage;
            }

            $grossPayable = round($perDayRate * $paidDayEquivalent, 2);

            // Paid salary this month
            $paid = (float)SalaryPayment::where('company_id', $companyId)
                ->where('employee_id', $emp->id)
                ->where('salary_month', $month)
                ->sum('amount_paid');

            // Outstanding advances for employee
            $outstandingAdvance = (float)EmployeeAdvance::where('company_id', $companyId)
                ->where('employee_id', $emp->id)
                ->where('status', '!=', 'Recovered')
                ->sum(DB::raw('amount - recovered_amount'));

            $advanceToDeduct = max(0, $outstandingAdvance);
            $advanceDeductionApplied = min($advanceToDeduct, $grossPayable);

            $netPayable = round($grossPayable - $advanceDeductionApplied, 2);
            $balance    = round($netPayable - $paid, 2);

            $totalPayable         += $netPayable;
            $totalPaid            += $paid;
            $totalBalance         += $balance;
            $totalAdvanceDeducted += $advanceDeductionApplied;

            return [
                'employee'            => $emp,
                'counts'              => $counts,
                'gross_payable'       => $grossPayable,
                'advance_deduction'   => $advanceDeductionApplied,
                'advance_outstanding' => $outstandingAdvance,
                'net_payable'         => $netPayable,
                'paid_amount'         => $paid,
                'balance'             => $balance,
            ];
        });

        // Payment types for Pay Salary modal
        $paymentTypes = DB::table('payment_types')
            ->where('company_id', $companyId)
            ->pluck('type_name')
            ->toArray();
        if (empty($paymentTypes)) {
            $paymentTypes = ['Cash', 'Bank Transfer', 'UPI', 'Cheque'];
        }

        return view('payroll.salary-list', compact(
            'employees', 'salaryData', 'month', 'daysInMonth',
            'totalPayable', 'totalPaid', 'totalBalance', 'totalAdvanceDeducted',
            'paymentTypes'
        ));
    }

    /** save_salary_payment.php */
    public function store(Request $request)
    {
        $companyId = session('company_id');

        $validated = $request->validate([
            'employee_id'  => 'required|integer',
            'amount_paid'  => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'salary_month' => 'required|string',
            'payment_type' => 'nullable|string',
            'notes'        => 'nullable|string',
        ]);

        SalaryPayment::create([
            'company_id'   => $companyId,
            'employee_id'  => $validated['employee_id'],
            'amount'       => $validated['amount_paid'],
            'amount_paid'  => $validated['amount_paid'],
            'payment_date' => $validated['payment_date'],
            'salary_month' => $validated['salary_month'],
            'payment_type' => $validated['payment_type'] ?? 'Cash',
            'notes'        => $validated['notes'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Salary payment recorded successfully.');
    }
}
