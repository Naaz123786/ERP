<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardHubTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'username'      => 'hub_tester',
            'email'         => 'hub_tester@test.com',
            'mobile_number' => '9988776655',
            'password'      => Hash::make('secret123'),
        ]);

        $this->company = Company::create([
            'user_id'       => $this->user->id,
            'company_name'  => 'Hub Test Enterprises',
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

    private function actingAsUser()
    {
        return $this->actingAs($this->user)->withSession([
            'logged_in'    => true,
            'user_id'      => $this->user->id,
            'company_id'   => $this->company->id,
            'company_name' => $this->company->company_name,
            'portal_type'  => 'company',
        ]);
    }

    public function test_all_module_hubs_and_subcategory_links_are_valid(): void
    {
        $modules = [
            'sales', 'purchase', 'parties', 'inventory',
            'cash-bank', 'cash_bank', 'expenses', 'staff',
            'salesman', 'costing', 'production', 'reports',
            'daybook', 'whatsapp', 'backup', 'settings',
        ];

        foreach ($modules as $module) {
            $response = $this->actingAsUser()->get("/hub/{$module}");
            $response->assertStatus(200);

            // Fetch the items from the view
            $moduleData = $response->viewData('moduleData');
            $this->assertNotEmpty($moduleData['items'], "Items in {$module} hub must not be empty.");

            foreach ($moduleData['items'] as $item) {
                $path = parse_url($item['url'], PHP_URL_PATH);
                $query = parse_url($item['url'], PHP_URL_QUERY);
                $targetUrl = $path . ($query ? '?' . $query : '');

                // Test the target link
                $linkResponse = $this->actingAsUser()->get($targetUrl);

                // Should either be 200 OK or a successful redirect (302/301), NOT 404
                $this->assertNotEquals(
                    404,
                    $linkResponse->getStatusCode(),
                    "URL '{$targetUrl}' in '{$module}' subcategory '{$item['title']}' returned 404!"
                );
            }
        }
    }

    public function test_mobile_back_button_renders_with_correct_parent_fallback(): void
    {
        // On dashboard, back button must not be present
        $dashResponse = $this->actingAsUser()->get('/dashboard');
        $dashResponse->assertStatus(200);
        $dashResponse->assertDontSee('class="sw-mbar-back-btn"', false);

        // On Hub pages, back button must point to dashboard
        $hubResponse = $this->actingAsUser()->get('/hub/sales');
        $hubResponse->assertStatus(200);
        $hubResponse->assertSee('class="sw-mbar-back-btn"', false);
        $hubResponse->assertSee(url('dashboard'), false);

        // On Level 2 subcategory list pages, back button must point to their respective hub
        $level2TestCases = [
            '/sales-list'        => url('hub/sales'),
            '/purchase-bills-list' => url('hub/purchase'),
            '/parties'           => url('hub/parties'),
            '/items'             => url('hub/inventory'),
            '/bank-accounts-list' => url('hub/cash-bank'),
            '/expenses-list'     => url('hub/expenses'),
            '/employees-list'    => url('hub/staff'),
            '/salesmen-master'   => url('hub/salesman'),
            '/product-list'      => url('hub/costing'),
            '/production-list'   => url('hub/production'),
            '/reports'           => url('hub/reports'),
            '/day-book'          => url('hub/daybook'),
            '/whatsapp'          => url('hub/whatsapp'),
            '/backup-restore'    => url('hub/backup'),
            '/settings'          => url('hub/settings'),
            '/plans-pricing'     => url('dashboard'),
            '/contact'           => url('dashboard'),
            '/technical'         => url('dashboard'),
        ];

        foreach ($level2TestCases as $uri => $expectedFallback) {
            $resp = $this->actingAsUser()->get($uri);
            $resp->assertStatus(200);
            $resp->assertSee('class="sw-mbar-back-btn"', false);
            $resp->assertSee($expectedFallback, false);
        }

        // On Level 3 entry/action pages, back button must point to parent list page
        $level3TestCases = [
            '/sale-invoice-new'      => url('sales-list'),
            '/estimate-new'          => url('estimates-list'),
            '/proforma-new'          => url('proformas-list'),
            '/sale-order-new'        => url('sale-orders-list'),
            '/delivery-challan-new'  => url('delivery-challans-list'),
            '/credit-note-new'       => url('credit-notes-list'),
            '/payment-in-new'        => url('payments-in-list'),
            '/purchase-new'          => url('purchase-bills-list'),
            '/purchase-order-new'    => url('purchase-orders-list'),
            '/debit-note-new'        => url('debit-notes-list'),
            '/payment-out-new'       => url('payment-out-list'),
            '/party-new'             => url('parties'),
            '/item-new'              => url('items'),
            '/expense-new'           => url('expenses-list'),
            '/employee-new'          => url('employees-list'),
            '/advance-new'           => url('advances-list'),
            '/product-costing'       => url('product-list'),
            '/production-new'        => url('production-list'),
        ];

        foreach ($level3TestCases as $uri => $expectedListFallback) {
            $resp = $this->actingAsUser()->get($uri);
            $resp->assertStatus(200);
            $resp->assertSee('class="sw-mbar-back-btn"', false);
            $resp->assertSee($expectedListFallback, false);
        }
    }
}

