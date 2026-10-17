<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\Party;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreditDebitNoteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'username'      => 'notes_tester',
            'email'         => 'notes_tester@test.com',
            'mobile_number' => '9111222333',
            'password'      => Hash::make('secret123'),
        ]);

        $this->company = Company::create([
            'user_id'       => $this->user->id,
            'company_name'  => 'Zenith Hardware & Tools',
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

    public function test_debit_note_new_form_and_save(): void
    {
        $party = Party::create([
            'company_id' => $this->company->id,
            'party_name' => 'Metro Fasteners Wholesaler',
        ]);

        // 1. New Form Screen Loads
        $formRes = $this->actingAsAuthenticatedUser()->get('/debit-note-new');
        $formRes->assertStatus(200);
        $formRes->assertSee('Debit Note (Purchase Return)');
        $formRes->assertSee('Metro Fasteners Wholesaler');

        // 2. Save Debit Note
        $saveRes = $this->actingAsAuthenticatedUser()->post('/save-debit-note', [
            'party_id'     => $party->id,
            'return_no'    => 'DN-2026-001',
            'bill_number'  => 'PB-8891',
            'bill_date'    => now()->subDays(5)->toDateString(),
            'return_date'  => now()->toDateString(),
            'total_amount' => 4500.00,
            'payment_type' => 'Credit',
            'description'  => 'Returned defective drill bits',
        ]);

        $saveRes->assertRedirect(route('debit-notes-list'));
        $this->assertDatabaseHas('debit_notes', [
            'company_id'   => $this->company->id,
            'party_id'     => $party->id,
            'return_no'    => 'DN-2026-001',
            'total_amount' => 4500.00,
        ]);

        // 3. List Screen Displays Note
        $listRes = $this->actingAsAuthenticatedUser()->get('/debit-notes-list');
        $listRes->assertStatus(200);
        $listRes->assertSee('DN-2026-001');
        $listRes->assertSee('Metro Fasteners Wholesaler');
        $listRes->assertSee('4,500.00');
    }

    public function test_credit_note_new_form_and_save(): void
    {
        $party = Party::create([
            'company_id' => $this->company->id,
            'party_name' => 'Apex Retail Customer',
        ]);

        // 1. New Form Screen Loads
        $formRes = $this->actingAsAuthenticatedUser()->get('/credit-note-new');
        $formRes->assertStatus(200);
        $formRes->assertSee('Credit Note (Sales Return)');
        $formRes->assertSee('Apex Retail Customer');

        // 2. Save Credit Note
        $saveRes = $this->actingAsAuthenticatedUser()->post('/save-credit-note', [
            'party_id'       => $party->id,
            'return_no'      => 'CN-2026-001',
            'invoice_number' => 'INV-5510',
            'invoice_date'   => now()->subDays(3)->toDateString(),
            'return_date'    => now()->toDateString(),
            'total_amount'   => 2250.00,
            'payment_type'   => 'Credit',
            'description'    => 'Customer exchanged goods',
        ]);

        $saveRes->assertRedirect(route('credit-notes-list'));
        $this->assertDatabaseHas('credit_notes', [
            'company_id'   => $this->company->id,
            'party_id'     => $party->id,
            'return_no'    => 'CN-2026-001',
            'total_amount' => 2250.00,
        ]);

        // 3. List Screen Displays Note
        $listRes = $this->actingAsAuthenticatedUser()->get('/credit-notes-list');
        $listRes->assertStatus(200);
        $listRes->assertSee('CN-2026-001');
        $listRes->assertSee('Apex Retail Customer');
        $listRes->assertSee('2,250.00');
    }
}
