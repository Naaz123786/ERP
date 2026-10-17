<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Company;
use App\Models\Department;
use App\Models\Item;
use App\Models\Party;
use App\Models\Subscription;
use App\Models\Unit;
use App\Models\User;
use App\Models\WhatsAppSendLog;
use App\Services\TaxCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NewModulesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'username'      => 'new_tester',
            'email'         => 'tester@test.com',
            'mobile_number' => '9888777666',
            'password'      => Hash::make('password123'),
        ]);

        $this->company = Company::create([
            'user_id'       => $this->user->id,
            'company_name'  => 'Test Enterprises',
            'business_type' => 'manufacturing',
            'state'         => 'Gujarat',
            'gstin'         => '24ABCDE1234F1Z5',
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

    /**
     * Test TaxCalculationService logic ported from tax-calc.php
     */
    public function test_tax_calculation_service_intra_and_inter_state(): void
    {
        $service = new TaxCalculationService();

        // 1. Intra-state (Same state or matching 2-digit GSTIN prefix) -> 50/50 CGST & SGST
        $itemsIntra = [
            [
                'qty'              => 2,
                'price_per_unit'   => 500,
                'discount_percent' => 10,
                'discount_amount'  => 0,
                'tax_rate'         => 'GST@18%',
                'tax_amount'       => 0,
                'row_amount'       => 0,
            ]
        ];

        $resIntra = $service->calculateDocumentTax($itemsIntra, '24ABCDE1234F1Z5', '24XYZAB9876C1Z2', 'Gujarat', 'Gujarat');

        $this->assertTrue($resIntra['has_cgst']);
        $this->assertFalse($resIntra['has_igst']);
        // Gross: 2 * 500 = 1000 - 10% = 900. Tax 18% = 162. CGST = 81, SGST = 81
        $this->assertEquals(81.0, $resIntra['total_cgst']);
        $this->assertEquals(81.0, $resIntra['total_sgst']);
        $this->assertEquals(0.0, $resIntra['total_igst']);
        $this->assertEquals(1062.0, $resIntra['dynamic_subtotal']);

        // 2. Inter-state (Different GSTIN prefix or state with generic rate 18% or explicit IGST) -> IGST
        $itemsInter = [
            [
                'qty'              => 2,
                'price_per_unit'   => 500,
                'discount_percent' => 10,
                'discount_amount'  => 0,
                'tax_rate'         => '18%',
                'tax_amount'       => 0,
                'row_amount'       => 0,
            ]
        ];
        $resInter = $service->calculateDocumentTax($itemsInter, '24ABCDE1234F1Z5', '27XYZAB9876C1Z2', 'Gujarat', 'Maharashtra');

        $this->assertFalse($resInter['has_cgst']);
        $this->assertTrue($resInter['has_igst']);
        $this->assertEquals(0.0, $resInter['total_cgst']);
        $this->assertEquals(0.0, $resInter['total_sgst']);
        $this->assertEquals(162.0, $resInter['total_igst']);
        $this->assertEquals(1062.0, $resInter['dynamic_subtotal']);
    }

    /**
     * Test Item creation and AJAX quick-add
     */
    public function test_item_management_and_ajax_quick_add(): void
    {
        Unit::create(['unit_name' => 'Pieces', 'unit_short' => 'PCS']);
        Category::create(['company_id' => $this->company->id, 'category_name' => 'General']);

        // 1. Web Create Item
        $res = $this->actingAs($this->user)
            ->withSession(['company_id' => $this->company->id, 'portal_type' => 'company'])
            ->post('/save-item', [
                'item_type'     => 'product',
                'item_name'     => 'Industrial Valve',
                'item_code'     => 'IV-101',
                'hsn_code'      => '8481',
                'unit'          => 'Pieces',
                'category'      => 'General',
                'sale_price'    => 1200.50,
                'purchase_price'=> 800.00,
                'tax_rate'      => 'GST@18%',
                'opening_qty'   => 50,
            ]);

        $res->assertRedirect();
        $this->assertDatabaseHas('items', [
            'company_id' => $this->company->id,
            'item_name'  => 'Industrial Valve',
            'item_code'  => 'IV-101',
            'unit'       => 'Pieces',
        ]);

        // 2. AJAX Quick Add
        $resAjax = $this->actingAs($this->user)
            ->withSession(['company_id' => $this->company->id, 'portal_type' => 'company'])
            ->postJson('/ajax-add-item', [
                'item_name'  => 'Quick Bolt M8',
                'sale_price' => 15.00,
                'unit'       => 'Pieces',
                'tax_rate'   => 'GST@18%',
            ]);

        $resAjax->assertOk();
        $resAjax->assertJson(['success' => true]);
        $this->assertDatabaseHas('items', [
            'company_id' => $this->company->id,
            'item_name'  => 'Quick Bolt M8',
        ]);
    }

    /**
     * Test Unit quick creation
     */
    public function test_unit_creation(): void
    {
        $res = $this->actingAs($this->user)
            ->withSession(['company_id' => $this->company->id, 'portal_type' => 'company'])
            ->post('/add-unit', [
                'unit_name'  => 'Kilograms',
                'unit_short' => 'KG',
            ]);

        $res->assertRedirect();
        $this->assertDatabaseHas('units', [
            'unit_name'  => 'KILOGRAMS',
            'unit_short' => 'KG',
        ]);
    }

    /**
     * Test WhatsApp Connect dashboard and template APIs
     */
    public function test_whatsapp_connect_flow(): void
    {
        Party::create([
            'company_id'   => $this->company->id,
            'party_name'   => 'Ramesh Traders',
            'phone_number' => '9876543210',
            'state'        => 'Gujarat',
        ]);

        // 1. Dashboard View
        $res = $this->actingAs($this->user)
            ->withSession(['company_id' => $this->company->id, 'portal_type' => 'company'])
            ->get('/whatsapp');

        $res->assertOk();
        $res->assertSee('Ramesh Traders');

        // 2. WhatsApp Template Save & Get API
        $resTplSave = $this->actingAs($this->user)
            ->withSession(['company_id' => $this->company->id, 'portal_type' => 'company'])
            ->post('/wa-templates-api', [
                'action' => 'save',
                'name'   => 'Festival Offer',
                'text'   => 'Dear {party_name}, special discount on Diwali!',
            ]);

        $resTplSave->assertJson(['status' => 'success']);

        $resTplGet = $this->actingAs($this->user)
            ->withSession(['company_id' => $this->company->id, 'portal_type' => 'company'])
            ->get('/wa-templates-api?action=get');

        $resTplGet->assertJsonFragment(['name' => 'Festival Offer']);

        // 3. Log WhatsApp Send
        $resLog = $this->actingAs($this->user)
            ->withSession(['company_id' => $this->company->id, 'portal_type' => 'company'])
            ->postJson('/log-whatsapp-send', [
                'party_name'   => 'Ramesh Traders',
                'phone_number' => '9876543210',
                'message_type' => 'reminder',
                'amount'       => 5000.00,
            ]);

        $resLog->assertJson(['ok' => true]);
        $this->assertDatabaseHas('whatsapp_send_log', [
            'company_id'   => $this->company->id,
            'party_name'   => 'Ramesh Traders',
            'message_type' => 'reminder',
            'amount'       => 5000.00,
        ]);
    }

    /**
     * Test Expenses list screen loads with category totals
     */
    public function test_expenses_list_screen_loads(): void
    {
        $category = \App\Models\ExpenseCategory::create([
            'company_id'    => $this->company->id,
            'category_name' => 'Office Supplies',
        ]);

        \App\Models\Expense::create([
            'company_id'   => $this->company->id,
            'category_id'  => $category->id,
            'expense_date' => now()->toDateString(),
            'total_amount' => 1500.00,
        ]);

        $res = $this->actingAs($this->user)
            ->withSession(['company_id' => $this->company->id, 'portal_type' => 'company'])
            ->get('/expenses-list');

        $res->assertOk();
        $res->assertSee('Office Supplies');
        $res->assertSee('1,500.00');
    }

    /**
     * Test Public Keepalive health check
     */
    public function test_keepalive_endpoint(): void
    {
        $res = $this->get('/keepalive');
        $res->assertOk();
        $res->assertJson(['status' => 'ok', 'db' => 'connected']);

        $resLegacy = $this->get('/keepalive.php');
        $resLegacy->assertOk();
        $resLegacy->assertJson(['status' => 'ok', 'db' => 'connected']);
    }
}
