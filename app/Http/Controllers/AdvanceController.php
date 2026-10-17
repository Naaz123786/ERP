<?php

namespace App\Http\Controllers;

use App\Models\AdvanceRecovery;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdvanceController extends Controller
{
    /**
     * advances_list.php — Employee Advances Management Hub
     */
    public function index(Request $request)
    {
        $companyId  = session('company_id');
        $employeeId = $request->input('employee_id');
        $status     = $request->input('status', 'all');
        $search     = trim($request->input('search', ''));
        $activePage = 'salary_labor';

        $query = EmployeeAdvance::with('employee')
            ->where('company_id', $companyId);

        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('employee_name', 'LIKE', "%{$search}%")
                  ->orWhere('phone_number', 'LIKE', "%{$search}%");
            })->orWhere('reason', 'LIKE', "%{$search}%");
        }

        $advances = $query->orderByDesc('advance_date')->get();

        $employees = Employee::where('company_id', $companyId)
            ->where('status', 'Active')
            ->orderBy('employee_name')
            ->get();

        $totalGiven     = (float)EmployeeAdvance::where('company_id', $companyId)->sum('amount');
        $totalRecovered = (float)EmployeeAdvance::where('company_id', $companyId)->sum('recovered_amount');
        $totalPending   = $totalGiven - $totalRecovered;
        $openCount      = EmployeeAdvance::where('company_id', $companyId)
            ->where('status', '!=', 'Recovered')
            ->count();

        return view('advances.list', compact(
            'advances', 'employees', 'employeeId', 'status', 'search',
            'totalGiven', 'totalRecovered', 'totalPending', 'openCount',
            'activePage'
        ));
    }

    /**
     * advance_new.php — Create or Edit Advance Form
     */
    public function create(Request $request)
    {
        $companyId  = session('company_id');
        $id         = $request->input('id');
        $activePage = 'salary_labor';

        $advance = null;
        if ($id) {
            $advance = EmployeeAdvance::where('company_id', $companyId)->findOrFail($id);
        }

        $employees = Employee::where('company_id', $companyId)
            ->where('status', 'Active')
            ->orderBy('employee_name')
            ->get();

        return view('advances.form', compact('advance', 'employees', 'activePage'));
    }

    /**
     * save_advance.php — Store or Update Advance
     */
    public function store(Request $request)
    {
        $companyId = session('company_id');

        $validated = $request->validate([
            'id'           => 'nullable|integer',
            'employee_id'  => 'required|integer',
            'advance_date' => 'required|date',
            'amount'       => 'required|numeric|min:1',
            'payment_type' => 'nullable|string|max:50',
            'reason'       => 'nullable|string|max:255',
            'notes'        => 'nullable|string',
        ]);

        if (!empty($validated['id'])) {
            $advance = EmployeeAdvance::where('company_id', $companyId)->findOrFail($validated['id']);
            $recovered = (float)($advance->recovered_amount ?? 0);
            $newAmount = (float)$validated['amount'];
            $status = $recovered >= $newAmount ? 'Recovered' : ($recovered > 0 ? 'Partially Recovered' : 'Pending');

            $advance->update([
                'employee_id'  => $validated['employee_id'],
                'advance_date' => $validated['advance_date'],
                'amount'       => $newAmount,
                'payment_type' => $validated['payment_type'] ?? 'Cash',
                'reason'       => $validated['reason'] ?? null,
                'notes'        => $validated['notes'] ?? null,
                'status'       => $status,
            ]);

            return redirect()->route('advances-list')->with('success', 'Advance record updated successfully.');
        }

        EmployeeAdvance::create([
            'company_id'       => $companyId,
            'employee_id'      => $validated['employee_id'],
            'advance_date'     => $validated['advance_date'],
            'amount'           => $validated['amount'],
            'recovered_amount' => 0,
            'payment_type'     => $validated['payment_type'] ?? 'Cash',
            'reason'           => $validated['reason'] ?? null,
            'notes'            => $validated['notes'] ?? null,
            'status'           => 'Pending',
        ]);

        return redirect()->route('advances-list')->with('success', 'Employee advance created successfully.');
    }

    /**
     * settle_advance.php — Record Recovery on Advance
     */
    public function settle(Request $request)
    {
        $companyId = session('company_id');

        $validated = $request->validate([
            'advance_id'       => 'required|integer',
            'recovery_amount'  => 'required|numeric|min:1',
            'recovery_date'    => 'required|date',
            'salary_month'     => 'nullable|string|max:20',
        ]);

        $advance = EmployeeAdvance::where('company_id', $companyId)->findOrFail($validated['advance_id']);

        $newRecovered = (float)($advance->recovered_amount ?? 0) + (float)$validated['recovery_amount'];
        $status = $newRecovered >= (float)$advance->amount ? 'Recovered' : 'Partially Recovered';

        $advance->update([
            'recovered_amount' => $newRecovered,
            'status'           => $status,
        ]);

        AdvanceRecovery::create([
            'company_id'       => $companyId,
            'advance_id'       => $advance->id,
            'employee_id'      => $advance->employee_id,
            'amount_recovered' => $validated['recovery_amount'],
            'recovery_date'    => $validated['recovery_date'],
            'salary_month'     => $validated['salary_month'] ?? now()->format('Y-m'),
        ]);

        return redirect()->route('advances-list')->with('success', 'Advance recovery recorded successfully.');
    }

    /**
     * delete_advance.php — Delete Advance
     */
    public function destroy($id)
    {
        $companyId = session('company_id');
        $advance   = EmployeeAdvance::where('company_id', $companyId)->findOrFail($id);

        AdvanceRecovery::where('company_id', $companyId)->where('advance_id', $advance->id)->delete();
        $advance->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('advances-list')->with('success', 'Advance record removed successfully.');
    }

    /**
     * advance_report.php — Employee Advances Summary & Aging Statement
     */
    public function report(Request $request)
    {
        $companyId  = session('company_id');
        $range      = $request->input('range', 'this_year');
        $employeeId = $request->input('employee_id');
        $activePage = 'reports';

        $today = Carbon::today();
        [$from, $to] = match ($range) {
            'today'      => [$today->toDateString(), $today->toDateString()],
            'this_month' => [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()],
            'last_month' => [$today->copy()->subMonth()->startOfMonth()->toDateString(), $today->copy()->subMonth()->endOfMonth()->toDateString()],
            'this_year'  => [$today->copy()->startOfYear()->toDateString(), $today->copy()->endOfYear()->toDateString()],
            default      => [$today->copy()->startOfYear()->toDateString(), $today->copy()->endOfYear()->toDateString()],
        };

        $query = DB::table('employee_advances')
            ->join('employees', 'employees.id', '=', 'employee_advances.employee_id')
            ->where('employee_advances.company_id', $companyId)
            ->whereBetween('employee_advances.advance_date', [$from, $to])
            ->select(
                'employees.id as employee_id',
                'employees.employee_name',
                'employees.phone_number',
                'employees.designation',
                DB::raw('COUNT(employee_advances.id) as advance_count'),
                DB::raw('SUM(employee_advances.amount) as total_given'),
                DB::raw('SUM(COALESCE(employee_advances.recovered_amount, 0)) as total_recovered'),
                DB::raw('SUM(employee_advances.amount - COALESCE(employee_advances.recovered_amount, 0)) as total_pending')
            )
            ->groupBy('employees.id', 'employees.employee_name', 'employees.phone_number', 'employees.designation');

        if ($employeeId) {
            $query->where('employees.id', $employeeId);
        }

        $reportData = $query->orderByDesc('total_pending')->get();

        $employees = Employee::where('company_id', $companyId)->orderBy('employee_name')->get();

        return view('advances.report', compact(
            'reportData', 'employees', 'employeeId', 'range', 'from', 'to', 'activePage'
        ));
    }
}
