<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StockInsightsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;
    private int $itemId;
    private int $partyId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'username'      => 'stock_tester',
            'email'         => 'stock_tester@test.com',
            'mobile_number' => '9111000222',
            'password'      => Hash::make('secret123'),
        ]);

        $this->company = Company::create([
            'user_id'       => $this->user->id,
            'company_name'  => 'Stock Test Traders',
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

        $this->partyId = DB::table('parties')->insertGetId([
            'company_id' => $this->company->id, 'party_name' => 'Sharma Electricals',
        ]);

        // Opening 10, bought 20, sold 27, customer returned 2, sent 1 back to supplier => 4 left.
        $this->itemId = DB::table('items')->insertGetId([
            'company_id' => $this->company->id, 'item_name' => 'LED Bulb 9W', 'unit' => 'Pcs',
            'opening_qty' => 10, 'purchase_price' => 50, 'sale_price' => 80,
            'as_of_date' => now()->subDays(120)->toDateString(),
        ]);

        $purchaseId = DB::table('purchases')->insertGetId([
            'company_id' => $this->company->id, 'party_id' => $this->partyId, 'bill_number' => 'PB-1',
            'bill_date' => now()->subDays(60)->toDateString(), 'total_amount' => 1000, 'paid_amount' => 1000,
        ]);
        DB::table('purchase_items')->insert(['purchase_id' => $purchaseId, 'item_id' => $this->itemId, 'item_name' => 'LED Bulb 9W', 'qty' => 20]);

        $saleId = DB::table('sales')->insertGetId([
            'company_id' => $this->company->id, 'party_id' => $this->partyId, 'invoice_number' => 'INV-7',
            'invoice_date' => now()->subDays(45)->toDateString(), 'total_amount' => 2160, 'paid_amount' => 0,
        ]);
        DB::table('sale_items')->insert(['sale_id' => $saleId, 'item_id' => $this->itemId, 'item_name' => 'LED Bulb 9W', 'qty' => 27]);

        $creditNoteId = DB::table('credit_notes')->insertGetId([
            'company_id' => $this->company->id, 'party_id' => $this->partyId, 'return_no' => 'CN-1',
            'return_date' => now()->subDays(30)->toDateString(), 'total_amount' => 160,
        ]);
        DB::table('credit_note_items')->insert(['credit_note_id' => $creditNoteId, 'item_id' => $this->itemId, 'qty' => 2]);

        $debitNoteId = DB::table('debit_notes')->insertGetId([
            'company_id' => $this->company->id, 'party_id' => $this->partyId, 'return_no' => 'DN-1',
            'return_date' => now()->subDays(20)->toDateString(), 'total_amount' => 50,
        ]);
        DB::table('debit_note_items')->insert(['debit_note_id' => $debitNoteId, 'item_id' => $this->itemId, 'qty' => 1]);
    }

    private function actingAsCompanyUser()
    {
        return $this->actingAs($this->user)->withSession([
            'logged_in'    => true,
            'user_id'      => $this->user->id,
            'company_id'   => $this->company->id,
            'company_name' => $this->company->company_name,
            'portal_type'  => 'company',
        ]);
    }

    public function test_stock_ledger_lists_real_movements_with_running_balance(): void
    {
        $response = $this->actingAsCompanyUser()->get('/stock-ledger?item_id=' . $this->itemId);

        $response->assertOk();
        $response->assertViewHas('movements', function ($movements) {
            return $movements->pluck('type')->all() === ['Opening Stock', 'Purchase', 'Sale', 'Sales Return', 'Purchase Return']
                && $movements->pluck('balance')->all() === [10.0, 30.0, 3.0, 5.0, 4.0];
        });
        $response->assertViewHas('totals', fn ($totals) => $totals['closing'] === 4.0);
        $response->assertSee('INV-7');
    }

    public function test_demand_forecast_uses_actual_stock_and_recent_sales(): void
    {
        $response = $this->actingAsCompanyUser()->get('/ai-demand-forecasting');

        $response->assertOk();
        $response->assertViewHas('forecast', function ($forecast) {
            $row = $forecast->firstWhere(fn ($r) => $r['item']->id === $this->itemId);

            // 27 sold in the last 90 days => 9/month, 4 left => ~13 days of cover => reorder.
            return $row['stock'] === 4.0
                && $row['sold_90d'] === 27.0
                && round($row['monthly_rate'], 1) === 9.0
                && $row['status'] === 'reorder'
                && $row['reorder_qty'] === 10.0;
        });
    }

    public function test_aging_report_places_old_invoices_in_the_right_bucket(): void
    {
        $response = $this->actingAsCompanyUser()->get('/aging-report');

        $response->assertOk();
        $response->assertViewHas('customerAging', function ($rows) {
            $row = collect($rows)->firstWhere('party_id', $this->partyId);

            // The unpaid 45-day-old invoice belongs in 31–60, not 0–30.
            return $row && (float) $row['b31_60'] === 2160.0 && (float) $row['b0_30'] === 0.0;
        });
    }
}
