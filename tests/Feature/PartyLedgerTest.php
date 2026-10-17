<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PartyLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_amounts_paid_on_the_invoice_or_bill_reduce_the_balance(): void
    {
        $user = User::create(['username' => 'ledger_tester', 'email' => 'ledger@test.com', 'mobile_number' => '9111000333', 'password' => Hash::make('secret123')]);
        $company = Company::create(['user_id' => $user->id, 'company_name' => 'Ledger Test Co', 'business_type' => 'trading']);
        Subscription::create(['user_id' => $user->id, 'portal_type' => 'company', 'device_type' => 'desktop_mobile', 'billing_period' => 'trial', 'amount_paid' => 0, 'starts_at' => now(), 'expires_at' => now()->addDays(30)]);

        $partyId = DB::table('parties')->insertGetId(['company_id' => $company->id, 'party_name' => 'Gupta Hardware']);

        // Older, partly paid invoice (before the statement period) => 400 carried forward.
        DB::table('sales')->insert(['company_id' => $company->id, 'party_id' => $partyId, 'invoice_number' => 'INV-1', 'invoice_date' => now()->subDays(40)->toDateString(), 'total_amount' => 1000, 'paid_amount' => 600]);
        // In-period cash sale paid in full, and a bill we paid half of.
        DB::table('sales')->insert(['company_id' => $company->id, 'party_id' => $partyId, 'invoice_number' => 'INV-2', 'invoice_date' => now()->subDays(5)->toDateString(), 'total_amount' => 2500, 'paid_amount' => 2500]);
        DB::table('purchases')->insert(['company_id' => $company->id, 'party_id' => $partyId, 'bill_number' => 'PB-1', 'bill_date' => now()->subDays(3)->toDateString(), 'total_amount' => 800, 'paid_amount' => 400]);

        $response = $this->actingAs($user)->withSession([
            'logged_in' => true, 'user_id' => $user->id, 'company_id' => $company->id,
            'company_name' => $company->company_name, 'portal_type' => 'company',
        ])->get('/party-ledger?party_id=' . $partyId . '&from=' . now()->subDays(10)->toDateString() . '&to=' . now()->toDateString());

        $response->assertOk();
        $response->assertViewHas('openingBalance', fn ($v) => (float) $v === 400.0);
        // 400 + 2500 - 2500 (received) - 800 (bill) + 400 (paid on bill) = 0
        $response->assertViewHas('closingBalance', fn ($v) => (float) $v === 0.0);
        $response->assertSee('Received with Invoice');
        $response->assertSee('Paid with Bill');
    }
}
