<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CostingHistory;
use App\Models\CostingItem;
use App\Models\Item;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CostingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'username'      => 'costing_tester',
            'email'         => 'costing_tester@test.com',
            'mobile_number' => '9666777888',
            'password'      => Hash::make('secret123'),
        ]);

        $this->company = Company::create([
            'user_id'       => $this->user->id,
            'company_name'  => 'Zenith Precision Manufacturing',
            'business_type' => 'manufacturing',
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

    private function actingAsManufacturingUser()
    {
        return $this->actingAs($this->user)->withSession([
            'logged_in'    => true,
            'user_id'      => $this->user->id,
            'company_id'   => $this->company->id,
            'company_name' => $this->company->company_name,
            'portal_type'  => 'company',
        ]);
    }

    public function test_product_costing_list_loads(): void
    {
        $item = Item::create([
            'company_id'     => $this->company->id,
            'item_name'      => 'Precision CNC Bracket',
            'item_code'      => 'CNC-BRK-01',
            'unit'           => 'PCS',
            'sale_price'     => 1200,
            'purchase_price' => 750,
        ]);

        CostingHistory::create([
            'company_id'    => $this->company->id,
            'item_id'       => $item->id,
            'costing_date'  => now()->toDateString(),
            'output_qty'    => 10,
            'total_cost'    => 7500,
            'per_unit_cost' => 750,
        ]);

        $response = $this->actingAsManufacturingUser()->get('/product-list');
        $response->assertStatus(200);
        $response->assertSee('Product Costing &amp; BOM Formulation', false);
        $response->assertSee('Precision CNC Bracket');
        $response->assertSee('CNC-BRK-01');
        $response->assertSee('750.00');
        $response->assertSee('BOM Active');
    }

    public function test_product_costing_calculator_screen_loads(): void
    {
        $item = Item::create([
            'company_id' => $this->company->id,
            'item_name'  => 'Hydraulic Pump Assembly',
            'unit'       => 'NOS',
            'sale_price' => 4500,
        ]);

        $response = $this->actingAsManufacturingUser()->get('/product-costing?item_id=' . $item->id);
        $response->assertStatus(200);
        $response->assertSee('Bill of Materials (BOM) Costing Calculator');
        $response->assertSee('Hydraulic Pump Assembly');
        $response->assertSee('Raw Materials &amp; Ingredients Formulation', false);
    }

    public function test_save_costing_calculates_and_updates_item_cost(): void
    {
        $item = Item::create([
            'company_id'     => $this->company->id,
            'item_name'      => 'Cast Iron Flange 4-inch',
            'unit'           => 'PCS',
            'sale_price'     => 800,
            'purchase_price' => 0,
        ]);

        $response = $this->actingAsManufacturingUser()->post('/save-costing', [
            'item_id'        => $item->id,
            'output_qty'     => 10,
            'costing_date'   => now()->toDateString(),
            'materials'      => [
                [
                    'name'   => 'Raw Iron Ingot',
                    'qty'    => 25,
                    'unit'   => 'KG',
                    'rate'   => 120,
                    'amount' => 3000,
                ],
                [
                    'name'   => 'Machining Coolant',
                    'qty'    => 2,
                    'unit'   => 'LTR',
                    'rate'   => 250,
                    'amount' => 500,
                ],
            ],
            'labor_overhead' => 1500, // Total cost = 3000 + 500 + 1500 = 5000 / 10 qty = 500/unit
        ]);

        $response->assertRedirect(route('product-list'));

        $this->assertDatabaseHas('costing_history', [
            'company_id'    => $this->company->id,
            'item_id'       => $item->id,
            'total_cost'    => 5000,
            'per_unit_cost' => 500,
        ]);

        $this->assertDatabaseHas('costing_items', [
            'company_id' => $this->company->id,
            'item_name'  => 'Raw Iron Ingot',
            'amount'     => 3000,
        ]);

        $item->refresh();
        $this->assertEquals(500, (float)$item->purchase_price);
    }
}
