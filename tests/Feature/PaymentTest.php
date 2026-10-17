<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Party;
use App\Models\PaymentIn;
use App\Models\PaymentOut;
use App\Models\PaymentType;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'username'      => 'payment_tester',
            'email'         => 'payment_tester@test.com',
            'mobile_number' => '9988776655',
            'password'      => Hash::make('secret123'),
        ]);

        $this->company = Company::create([
            'user_id'       => $this->user->id,
            'company_name'  => 'Quantum Logistics & Trade',
            'business_type' => 'distribution',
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

    private function actingAsAuthenticatedUser()
    {
        return $this->actingAs($this->user)->withSession([
            'logged_in'    => true,
            'user_id'      => $this->user->id,
            'company_id'   => $this->company->id,
            'company_name' => $this->company->company_name,
            'portal_type'  => 'company',
        ]);
    }

    public function test_payment_in_new_form_and_save(): void
    {
        $party = Party::create([
            'company_id' => $this->company->id,
            'party_name' => 'Acme Supplies Customer',
        ]);

        $bank = PaymentType::create([
            'company_id' => $this->company->id,
            'type_name'  => 'HDFC Current A/C',
        ]);

        // 1. View create form
        $res = $this->actingAsAuthenticatedUser()->get('/payment-in-new');
        $res->assertStatus(200);
        $res->assertSee('Payment In');
        $res->assertSee('Acme Supplies Customer');
        $res->assertSee('HDFC Current A/C');

        // 2. Save payment in
        $saveRes = $this->actingAsAuthenticatedUser()->post('/save-payment-in', [
            'party_id'       => $party->id,
            'receipt_no'     => 'RCP-2026-001',
            'payment_date'   => now()->toDateString(),
            'total_received' => 15000.00,
            'description'    => 'Received in advance for bulk order',
        ]);

        $saveRes->assertRedirect(route('payments-in-list'));
        $this->assertDatabaseHas('payments_in', [
            'company_id'     => $this->company->id,
            'party_id'       => $party->id,
            'receipt_no'     => 'RCP-2026-001',
            'total_received' => 15000.00,
        ]);

        // 3. View list
        $listRes = $this->actingAsAuthenticatedUser()->get('/payments-in-list');
        $listRes->assertStatus(200);
        $listRes->assertSee('RCP-2026-001');
        $listRes->assertSee('Acme Supplies Customer');
        $listRes->assertSee('15,000.00');
    }

    public function test_payment_out_new_form_and_save(): void
    {
        $party = Party::create([
            'company_id' => $this->company->id,
            'party_name' => 'Steel Forge Vendor',
        ]);

        $bank = PaymentType::create([
            'company_id' => $this->company->id,
            'type_name'  => 'ICICI Bank',
        ]);

        // 1. View create form
        $res = $this->actingAsAuthenticatedUser()->get('/payment-out-new');
        $res->assertStatus(200);
        $res->assertSee('Payment Out');
        $res->assertSee('Steel Forge Vendor');
        $res->assertSee('ICICI Bank');

        // 2. Save payment out
        $saveRes = $this->actingAsAuthenticatedUser()->post('/save-payment-out', [
            'party_id'     => $party->id,
            'receipt_no'   => 'VCH-2026-001',
            'payment_date' => now()->toDateString(),
            'payment_type' => 'ICICI Bank',
            'total_amount' => 8500.00,
            'description'  => 'Raw material vendor settlement',
        ]);

        $saveRes->assertRedirect(route('payment-out-list'));
        $this->assertDatabaseHas('payments_out', [
            'company_id'   => $this->company->id,
            'party_id'     => $party->id,
            'receipt_no'   => 'VCH-2026-001',
            'total_amount' => 8500.00,
        ]);

        // 3. View list
        $listRes = $this->actingAsAuthenticatedUser()->get('/payment-out-list');
        $listRes->assertStatus(200);
        $listRes->assertSee('VCH-2026-001');
        $listRes->assertSee('Steel Forge Vendor');
        $listRes->assertSee('8,500.00');
    }

    public function test_cash_bank_overview(): void
    {
        $res = $this->actingAsAuthenticatedUser()->get('/cash-bank');
        $res->assertStatus(200);
    }
}
