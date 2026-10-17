<?php

namespace Tests\Feature;

use App\Models\AdvanceRecovery;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdvancesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'username'      => 'hr_tester',
            'email'         => 'hr_tester@test.com',
            'mobile_number' => '9777888999',
            'password'      => Hash::make('secret123'),
        ]);

        $this->company = Company::create([
            'user_id'       => $this->user->id,
            'company_name'  => 'Zenith HR Services',
            'business_type' => 'trading',
        ]);

        Subscription::create([
            'user_id'        => $this->user->id,
            'portal_type'    => 'company',
            'device_type'    => 'desktop_mobile',
            'billing_period' => 'trial',
            'amount_paid'    => 0,
            'starts_at'      => now(),
            'expires_at'     => now()->addDays(30),
        ]);
    }

    private function actingAsHrAdmin()
    {
        return $this->actingAs($this->user)->withSession([
            'logged_in'    => true,
            'user_id'      => $this->user->id,
            'company_id'   => $this->company->id,
            'company_name' => $this->company->company_name,
            'portal_type'  => 'company',
        ]);
    }

    public function test_advances_list_loads_successfully(): void
    {
        $employee = Employee::create([
            'company_id'    => $this->company->id,
            'employee_name' => 'Suresh Raina',
            'phone_number'  => '9876543211',
            'designation'   => 'Machine Operator',
            'salary_type'   => 'Monthly',
            'status'        => 'Active',
        ]);

        EmployeeAdvance::create([
            'company_id'       => $this->company->id,
            'employee_id'      => $employee->id,
            'advance_date'     => now()->toDateString(),
            'amount'           => 6000,
            'recovered_amount' => 2000,
            'payment_type'     => 'Cash',
            'reason'           => 'Festival Advance',
            'status'           => 'Partially Recovered',
        ]);

        $response = $this->actingAsHrAdmin()->get('/advances-list');
        $response->assertStatus(200);
        $response->assertSee('Employee Advances');
        $response->assertSee('Suresh Raina');
        $response->assertSee('6,000');
        $response->assertSee('4,000'); // Remaining balance
        $response->assertSee('Festival Advance');
    }

    public function test_advance_can_be_created_updated_and_deleted(): void
    {
        $employee = Employee::create([
            'company_id'    => $this->company->id,
            'employee_name' => 'Mohit Sharma',
            'salary_type'   => 'Monthly',
            'status'        => 'Active',
        ]);

        // 1. Create
        $response = $this->actingAsHrAdmin()->post('/save-advance', [
            'employee_id'  => $employee->id,
            'advance_date' => now()->toDateString(),
            'amount'       => 5000,
            'payment_type' => 'Bank Transfer',
            'reason'       => 'Medical Emergency',
        ]);
        $response->assertRedirect(route('advances-list'));

        $this->assertDatabaseHas('employee_advances', [
            'company_id'   => $this->company->id,
            'employee_id'  => $employee->id,
            'amount'       => 5000,
            'payment_type' => 'Bank Transfer',
            'status'       => 'Pending',
        ]);

        $advance = EmployeeAdvance::where('employee_id', $employee->id)->first();

        // 2. Update
        $updateResponse = $this->actingAsHrAdmin()->post('/save-advance', [
            'id'           => $advance->id,
            'employee_id'  => $employee->id,
            'advance_date' => now()->toDateString(),
            'amount'       => 7000,
            'payment_type' => 'Cash',
            'reason'       => 'Medical Emergency + Travel',
        ]);
        $updateResponse->assertRedirect(route('advances-list'));
        $this->assertDatabaseHas('employee_advances', [
            'id'     => $advance->id,
            'amount' => 7000,
            'reason' => 'Medical Emergency + Travel',
        ]);

        // 3. Delete
        $deleteResponse = $this->actingAsHrAdmin()->delete("/advances/{$advance->id}");
        $deleteResponse->assertRedirect(route('advances-list'));
        $this->assertDatabaseMissing('employee_advances', ['id' => $advance->id]);
    }

    public function test_advance_settlement_recovery(): void
    {
        $employee = Employee::create([
            'company_id'    => $this->company->id,
            'employee_name' => 'Rajesh Kumar',
            'salary_type'   => 'Monthly',
            'status'        => 'Active',
        ]);

        $advance = EmployeeAdvance::create([
            'company_id'       => $this->company->id,
            'employee_id'      => $employee->id,
            'advance_date'     => now()->subDays(10)->toDateString(),
            'amount'           => 10000,
            'recovered_amount' => 0,
            'payment_type'     => 'Cash',
            'status'           => 'Pending',
        ]);

        // Record Partial Recovery
        $settleResponse = $this->actingAsHrAdmin()->post('/settle-advance', [
            'advance_id'      => $advance->id,
            'recovery_amount' => 4000,
            'recovery_date'   => now()->toDateString(),
            'salary_month'    => now()->format('Y-m'),
        ]);
        $settleResponse->assertRedirect(route('advances-list'));

        $advance->refresh();
        $this->assertEquals(4000, $advance->recovered_amount);
        $this->assertEquals('Partially Recovered', $advance->status);

        $this->assertDatabaseHas('advance_recoveries', [
            'advance_id'       => $advance->id,
            'amount_recovered' => 4000,
        ]);

        // Record Remaining Recovery
        $settleFullResponse = $this->actingAsHrAdmin()->post('/settle-advance', [
            'advance_id'      => $advance->id,
            'recovery_amount' => 6000,
            'recovery_date'   => now()->toDateString(),
            'salary_month'    => now()->format('Y-m'),
        ]);
        $settleFullResponse->assertRedirect(route('advances-list'));

        $advance->refresh();
        $this->assertEquals(10000, $advance->recovered_amount);
        $this->assertEquals('Recovered', $advance->status);
    }

    public function test_advance_report_loads(): void
    {
        $employee = Employee::create([
            'company_id'    => $this->company->id,
            'employee_name' => 'Sunil Joshi',
            'salary_type'   => 'Monthly',
            'status'        => 'Active',
        ]);

        EmployeeAdvance::create([
            'company_id'       => $this->company->id,
            'employee_id'      => $employee->id,
            'advance_date'     => now()->toDateString(),
            'amount'           => 8000,
            'recovered_amount' => 3000,
            'payment_type'     => 'Cash',
            'status'           => 'Partially Recovered',
        ]);

        $response = $this->actingAsHrAdmin()->get('/advance-report');
        $response->assertStatus(200);
        $response->assertSee('Employee Advances &amp; Recoveries Statement', false);
        $response->assertSee('Sunil Joshi');
        $response->assertSee('8,000');
        $response->assertSee('5,000'); // Remaining balance
    }
}
