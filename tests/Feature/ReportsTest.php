<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\Expense;
use App\Models\Item;
use App\Models\Party;
use App\Models\PaymentIn;
use App\Models\PaymentOut;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'username'      => 'report_tester',
            'email'         => 'report_tester@test.com',
            'mobile_number' => '9111222333',
            'password'      => Hash::make('secret123'),
        ]);

        $this->company = Company::create([
            'user_id'       => $this->user->id,
            'company_name'  => 'Apex Dynamics Ltd',
            'business_type' => 'trading',
            'state'         => 'Maharashtra',
            'gstin'         => '27ABCDE1234F1Z5',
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

    private function actingAsReportUser()
    {
        return $this->actingAs($this->user)->withSession([
            'logged_in'    => true,
            'user_id'      => $this->user->id,
            'company_id'   => $this->company->id,
            'company_name' => $this->company->company_name,
            'portal_type'  => 'company',
        ]);
    }

    public function test_reports_index_page_loads_successfully(): void
    {
        $response = $this->actingAsReportUser()->get('/reports');
        $response->assertStatus(200);
        $response->assertSee('Day Book');
        $response->assertSee('Item Profit Report');
    }

    public function test_day_book_loads_and_handles_notes_correctly(): void
    {
        $party = Party::create([
            'company_id'   => $this->company->id,
            'party_name'   => 'Acme Corp',
            'phone_number' => '9988776655',
        ]);

        Sale::create([
            'company_id'     => $this->company->id,
            'party_id'       => $party->id,
            'invoice_number' => 'INV-1001',
            'invoice_date'   => now()->toDateString(),
            'total_amount'   => 5000,
            'paid_amount'    => 5000,
            'payment_type'   => 'Cash',
        ]);

        CreditNote::create([
            'company_id'   => $this->company->id,
            'party_id'     => $party->id,
            'return_no'    => 'CN-001',
            'return_date'  => now()->toDateString(),
            'total_amount' => 500,
            'description'  => 'Damaged goods',
        ]);

        DebitNote::create([
            'company_id'   => $this->company->id,
            'party_id'     => $party->id,
            'return_no'    => 'DN-001',
            'return_date'  => now()->toDateString(),
            'total_amount' => 300,
            'description'  => 'Vendor Return',
        ]);

        $response = $this->actingAsReportUser()->get('/day-book');
        $response->assertStatus(200);
        $response->assertSee('Day Book');
        $response->assertSee('INV-1001');
        $response->assertSee('CN-001');
        $response->assertSee('DN-001');
    }

    public function test_gst_return_summary_loads(): void
    {
        $response = $this->actingAsReportUser()->get('/gst-return-summary');
        $response->assertStatus(200);
        $response->assertSee('GSTR-1');
        $response->assertSee('GSTR-3B');

        $responseAlias = $this->actingAsReportUser()->get('/gst-return');
        $responseAlias->assertStatus(200);
    }

    public function test_trial_balance_and_pl_loads(): void
    {
        $response = $this->actingAsReportUser()->get('/trial-balance-pl');
        $response->assertStatus(200);
        $response->assertSee('Trial Balance');
        $response->assertSee('Profit &amp; Loss', false);

        $responseAlias = $this->actingAsReportUser()->get('/trial-balance');
        $responseAlias->assertStatus(200);
    }

    public function test_aging_report_loads(): void
    {
        $party = Party::create([
            'company_id'   => $this->company->id,
            'party_name'   => 'Late Paying Customer',
            'phone_number' => '9123456780',
        ]);

        Sale::create([
            'company_id'     => $this->company->id,
            'party_id'       => $party->id,
            'invoice_number' => 'INV-DUE-1',
            'invoice_date'   => now()->subDays(45)->toDateString(),
            'total_amount'   => 12000,
            'paid_amount'    => 2000,
            'payment_type'   => 'Credit',
        ]);

        $response = $this->actingAsReportUser()->get('/aging-report');
        $response->assertStatus(200);
        $response->assertSee('Late Paying Customer');
        $response->assertSee('10,000');
    }

    public function test_item_profit_report_loads_and_calculates_margins(): void
    {
        $item = Item::create([
            'company_id'     => $this->company->id,
            'item_name'      => 'Industrial Valve X1',
            'item_code'      => 'VALVE-01',
            'unit'           => 'PCS',
            'sale_price'     => 1500,
            'purchase_price' => 1000,
        ]);

        $sale = Sale::create([
            'company_id'     => $this->company->id,
            'invoice_number' => 'INV-ITM-1',
            'invoice_date'   => now()->toDateString(),
            'total_amount'   => 3000,
            'paid_amount'    => 3000,
            'payment_type'   => 'Cash',
        ]);

        SaleItem::create([
            'sale_id'    => $sale->id,
            'item_id'    => $item->id,
            'item_name'  => $item->item_name,
            'qty'        => 2,
            'row_amount' => 3000,
        ]);

        $response = $this->actingAsReportUser()->get('/item-profit-report');
        $response->assertStatus(200);
        $response->assertSee('Industrial Valve X1');
        $response->assertSee('VALVE-01');
        $response->assertSee('3,000');
        $response->assertSee('1,000'); // Gross profit (3000 - 2000)
    }

    public function test_kpi_scorecard_loads(): void
    {
        $response = $this->actingAsReportUser()->get('/kpi-scorecard');
        $response->assertStatus(200);
        $response->assertSee('Monthly Executive Scorecard');
        $response->assertSee('Monthly Sales');
        $response->assertSee('Gross Margin');
    }

    public function test_transactions_all_loads(): void
    {
        $response = $this->actingAsReportUser()->get('/transactions-all');
        $response->assertStatus(200);
        $response->assertSee('Consolidated Transactions Log');
    }
}
