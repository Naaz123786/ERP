<?php

namespace Tests\Feature;

use App\Models\CashAdjustment;
use App\Models\Cheque;
use App\Models\Company;
use App\Models\Expense;
use App\Models\LoanAccount;
use App\Models\Party;
use App\Models\PaymentIn;
use App\Models\PaymentOut;
use App\Models\PaymentType;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BankCashTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'username'      => 'bankcash_user',
            'email'         => 'bankcash_user@test.com',
            'mobile_number' => '9888777666',
            'password'      => Hash::make('secret123'),
        ]);

        $this->company = Company::create([
            'user_id'       => $this->user->id,
            'company_name'  => 'Apex Commercial Trading',
            'business_type' => 'retail',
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

    // ==========================================
    // 1. BANK ACCOUNTS TESTS
    // ==========================================
    public function test_bank_accounts_list_screen_loads(): void
    {
        PaymentType::create([
            'company_id'          => $this->company->id,
            'type_name'           => 'HDFC Current A/c',
            'account_holder_name' => 'Apex Commercial',
            'account_number'      => '50200098765432',
            'ifsc_code'           => 'HDFC0001234',
            'opening_balance'     => 150000.00,
            'is_primary'          => true,
        ]);

        $response = $this->actingAsAuthenticatedUser()->get('/bank-accounts-list');
        $response->assertStatus(200);
        $response->assertSee('Bank Accounts &amp; Payment Types', false);
        $response->assertSee('HDFC Current A/c');
        $response->assertSee('50200098765432');
        $response->assertSee('150,000.00');
    }

    public function test_save_and_update_bank_account(): void
    {
        $response = $this->actingAsAuthenticatedUser()->post('/save-bank-account', [
            'type_name'            => 'ICICI Corporate Account',
            'account_holder_name'  => 'Apex Commercial Trading',
            'account_number'       => '001105001234',
            'ifsc_code'            => 'ICIC0000011',
            'opening_balance'      => 75000,
            'opening_balance_date' => now()->toDateString(),
            'is_primary'           => 1,
            'print_bank_details'   => 1,
            'print_qr_on_invoice'  => 1,
        ]);

        $response->assertRedirect(route('bank-accounts-list'));
        $this->assertDatabaseHas('payment_types', [
            'company_id'     => $this->company->id,
            'type_name'      => 'ICICI Corporate Account',
            'account_number' => '001105001234',
            'is_primary'     => 1,
        ]);

        $account = PaymentType::where('company_id', $this->company->id)->where('type_name', 'ICICI Corporate Account')->first();

        // Update Account
        $updateResponse = $this->actingAsAuthenticatedUser()->post('/save-bank-account', [
            'id'                   => $account->id,
            'type_name'            => 'ICICI Corporate Account - Primary',
            'account_holder_name'  => 'Apex Commercial Trading',
            'account_number'       => '001105001234',
            'ifsc_code'            => 'ICIC0000011',
            'opening_balance'      => 80000,
            'opening_balance_date' => now()->toDateString(),
            'is_primary'           => 1,
        ]);

        $updateResponse->assertRedirect(route('bank-accounts-list'));
        $this->assertDatabaseHas('payment_types', [
            'id'        => $account->id,
            'type_name' => 'ICICI Corporate Account - Primary',
        ]);
    }

    public function test_delete_bank_account(): void
    {
        $account = PaymentType::create([
            'company_id' => $this->company->id,
            'type_name'  => 'SBI Cash Credit',
        ]);

        $response = $this->actingAsAuthenticatedUser()->delete('/delete-bank-account/' . $account->id);
        $response->assertRedirect(route('bank-accounts-list'));
        $this->assertDatabaseMissing('payment_types', [
            'id' => $account->id,
        ]);
    }

    // ==========================================
    // 3. CASH IN HAND TESTS
    // ==========================================
    public function test_cash_in_hand_screen_loads_and_adjustments_recorded(): void
    {
        $response = $this->actingAsAuthenticatedUser()->get('/cash-in-hand');
        $response->assertStatus(200);
        $response->assertSee('Cash In Hand Management');
        $response->assertSee('Manual Cash Adjustment');

        // Add Cash Adjustment
        $adjustResponse = $this->actingAsAuthenticatedUser()->post('/save-cash-adjustment', [
            'adjustment_type' => 'Add Cash',
            'amount'          => 12500.50,
            'adjustment_date' => now()->toDateString(),
            'description'     => 'Opening Till Float',
        ]);

        $adjustResponse->assertRedirect(route('cash-in-hand'));
        $this->assertDatabaseHas('cash_adjustments', [
            'company_id'      => $this->company->id,
            'adjustment_type' => 'Add Cash',
            'amount'          => 12500.50,
            'description'     => 'Opening Till Float',
        ]);

        $afterResponse = $this->actingAsAuthenticatedUser()->get('/cash-in-hand');
        $afterResponse->assertSee('Opening Till Float');
        $afterResponse->assertSee('12,500.50');
    }

    // ==========================================
    // 4. CHEQUES REGISTER TESTS
    // ==========================================
    public function test_cheques_screen_loads_and_records_cheque(): void
    {
        $party = Party::create([
            'company_id' => $this->company->id,
            'party_name' => 'Shree Krishna Traders',
        ]);

        $saveResponse = $this->actingAsAuthenticatedUser()->post('/save-cheque', [
            'cheque_type'   => 'Received',
            'cheque_number' => 'CHK-894021',
            'party_id'      => $party->id,
            'bank_name'     => 'State Bank of India',
            'amount'        => 45000,
            'cheque_date'   => now()->toDateString(),
            'status'        => 'Pending',
            'description'   => 'Advance token against PO #889',
        ]);

        $saveResponse->assertRedirect(route('cheques-list'));
        $this->assertDatabaseHas('cheques', [
            'company_id'    => $this->company->id,
            'cheque_number' => 'CHK-894021',
            'amount'        => 45000,
            'status'        => 'Pending',
        ]);

        $cheque = Cheque::where('company_id', $this->company->id)->where('cheque_number', 'CHK-894021')->first();

        // Update status to Cleared
        $statusResponse = $this->actingAsAuthenticatedUser()->post('/update-cheque-status', [
            'id'     => $cheque->id,
            'status' => 'Cleared',
        ]);

        $statusResponse->assertRedirect(route('cheques-list'));
        $this->assertDatabaseHas('cheques', [
            'id'     => $cheque->id,
            'status' => 'Cleared',
        ]);
    }

    // ==========================================
    // 5. LOAN ACCOUNTS TESTS
    // ==========================================
    public function test_loan_accounts_screen_loads_and_manages_loans(): void
    {
        $saveResponse = $this->actingAsAuthenticatedUser()->post('/save-loan-account', [
            'account_name'         => 'HDFC Working Capital Term Loan',
            'lender_bank'          => 'HDFC Bank Ltd',
            'account_number'       => 'TL-9920192',
            'current_balance'      => 500000,
            'interest_rate'        => '9.25%',
            'term_duration_months' => 48,
            'processing_fee'       => '₹5,000',
            'description'          => 'Auto-EMI on 10th of every month',
        ]);

        $saveResponse->assertRedirect(route('loan-accounts-list'));
        $this->assertDatabaseHas('loan_accounts', [
            'company_id'      => $this->company->id,
            'account_name'    => 'HDFC Working Capital Term Loan',
            'current_balance' => 500000,
        ]);

        $loan = LoanAccount::where('company_id', $this->company->id)->where('account_name', 'HDFC Working Capital Term Loan')->first();

        $listResponse = $this->actingAsAuthenticatedUser()->get('/loan-accounts-list');
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Loan &amp; Credit Accounts', false);
        $listResponse->assertSee('HDFC Working Capital Term Loan');
        $listResponse->assertSee('500,000.00');

        // Delete loan
        $delResponse = $this->actingAsAuthenticatedUser()->delete('/delete-loan-account/' . $loan->id);
        $delResponse->assertRedirect(route('loan-accounts-list'));
        $this->assertDatabaseMissing('loan_accounts', [
            'id' => $loan->id,
        ]);
    }
}
