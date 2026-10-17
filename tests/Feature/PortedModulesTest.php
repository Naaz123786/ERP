<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Party;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortedModulesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'username'      => 'module_tester',
            'email'         => 'module_tester@test.com',
            'mobile_number' => '9911223344',
            'password'      => Hash::make('secret123'),
        ]);

        $this->company = Company::create([
            'user_id'       => $this->user->id,
            'company_name'  => 'Apex Enterprise Solutions',
            'business_type' => 'wholesale',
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

    public function test_delivery_challan_module(): void
    {
        $party = Party::create([
            'company_id' => $this->company->id,
            'party_name' => 'Metro Buildcon',
        ]);

        // Form loads
        $res = $this->actingAsAuthenticatedUser()->get('/delivery-challan-new');
        $res->assertStatus(200);
        $res->assertSee('Delivery Challan');

        // Store challan
        $saveRes = $this->actingAsAuthenticatedUser()->post('/save-delivery-challan', [
            'party_id'     => $party->id,
            'challan_no'   => 'DC-9901',
            'invoice_date' => now()->toDateString(),
            'items'        => [
                ['item_name' => 'PVC Pipe 4 Inch', 'qty' => 10, 'price_per_unit' => 250],
            ],
        ]);
        $saveRes->assertRedirect(route('delivery-challans-list'));

        $this->assertDatabaseHas('delivery_challans', [
            'company_id' => $this->company->id,
            'challan_no' => 'DC-9901',
        ]);

        // List loads
        $listRes = $this->actingAsAuthenticatedUser()->get('/delivery-challans-list');
        $listRes->assertStatus(200);
        $listRes->assertSee('DC-9901');
    }

    public function test_proforma_module(): void
    {
        $party = Party::create([
            'company_id' => $this->company->id,
            'party_name' => 'Global Steel Infra',
        ]);

        // Form loads
        $res = $this->actingAsAuthenticatedUser()->get('/proforma-new');
        $res->assertStatus(200);
        $res->assertSee('Proforma Invoice');

        // Store proforma
        $saveRes = $this->actingAsAuthenticatedUser()->post('/save-proforma', [
            'party_id'     => $party->id,
            'ref_no'       => 'PRF-8820',
            'invoice_date' => now()->toDateString(),
            'items'        => [
                ['item_name' => 'TMT Steel Bar 12mm', 'qty' => 50, 'price_per_unit' => 450],
            ],
        ]);
        $saveRes->assertRedirect(route('proformas-list'));

        $this->assertDatabaseHas('proformas', [
            'company_id' => $this->company->id,
            'ref_no'     => 'PRF-8820',
        ]);

        // List loads
        $listRes = $this->actingAsAuthenticatedUser()->get('/proformas-list');
        $listRes->assertStatus(200);
        $listRes->assertSee('PRF-8820');
    }

    public function test_removed_feature_pages_redirect_to_their_nearest_page(): void
    {
        $redirects = [
            '/recurring-billing'     => '/sales-list',
            '/tally-voucher-entry'   => '/reports',
            '/godown-transfer'       => '/items',
            '/bank-reconciliation'   => '/bank-accounts-list',
            '/ceo-dashboard'         => '/dashboard',
            '/business-health-score' => '/dashboard',
        ];

        foreach ($redirects as $from => $to) {
            $this->actingAsAuthenticatedUser()->get($from)->assertRedirect($to);
        }
    }

    public function test_multi_currency_and_ai_modules(): void
    {
        // Multi Currency
        $mcRes = $this->actingAsAuthenticatedUser()->get('/multi-currency');
        $mcRes->assertStatus(200);
        $mcRes->assertSee('Multi-Currency Configuration');

        // AI Voice Billing
        $voiceRes = $this->actingAsAuthenticatedUser()->get('/ai-voice-billing');
        $voiceRes->assertStatus(200);
        $voiceRes->assertSee('AI Voice Billing Assistant');

        // AI Smart Pricing
        $smartRes = $this->actingAsAuthenticatedUser()->get('/ai-smart-pricing');
        $smartRes->assertStatus(200);
        $smartRes->assertSee('AI Smart Pricing');

        // AI Demand Forecasting
        $dfRes = $this->actingAsAuthenticatedUser()->get('/ai-demand-forecasting');
        $dfRes->assertStatus(200);
        $dfRes->assertSee('AI Demand Forecasting');

        // Stock Ledger
        $slRes = $this->actingAsAuthenticatedUser()->get('/stock-ledger');
        $slRes->assertStatus(200);
        $slRes->assertSee('Stock Movement Ledger');

        // Items List Page
        $itemsRes = $this->actingAsAuthenticatedUser()->get('/items');
        $itemsRes->assertStatus(200);

        // Party Ledger Statement
        $plRes = $this->actingAsAuthenticatedUser()->get('/party-ledger');
        $plRes->assertStatus(200);
        $plRes->assertSee('Party Ledger Statement');

        // Customer Credit Rating
        $csRes = $this->actingAsAuthenticatedUser()->get('/customer-credit-score');
        $csRes->assertStatus(200);
        $csRes->assertSee('Customer Credit Rating');

    }
}
