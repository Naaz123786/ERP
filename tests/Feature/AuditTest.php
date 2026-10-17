<?php

namespace Tests\Feature;

use App\Models\BusinessActivation;
use App\Models\Company;
use App\Models\CryptoAuditBlock;
use App\Models\Item;
use App\Models\Party;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Subscription;
use App\Models\User;
use App\Services\CryptoAuditLedger;
use App\Services\SaleInvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('pw-verify|127.0.0.1');
        RateLimiter::clear('pw-question|127.0.0.1');
    }

    // ==========================================
    // SECTION 3: AUTH FLOW
    // ==========================================

    public function test_register_creates_user_trial_activation_and_company(): void
    {
        $response = $this->post('/register', [
            'username'          => 'testuser',
            'email'             => 'test@example.com',
            'mobile'            => '9876543210',
            'password'          => 'secret123',
            'security_question' => 'Your pet name?',
            'security_answer'   => 'Fluffy',
            'business_type'     => 'manufacturing',
        ]);

        $response->assertRedirect('/dashboard');

        $user = User::where('mobile_number', '9876543210')->first();
        $this->assertNotNull($user);
        $this->assertEquals('testuser', $user->username);
        $this->assertEquals('9876543210', $user->mobile_number);

        // Security answer should be hashed
        $this->assertTrue(Hash::check('fluffy', $user->security_answer));

        // Trial subscription created
        $sub = Subscription::where('user_id', $user->id)->first();
        $this->assertNotNull($sub);
        $this->assertEquals('trial', $sub->billing_period);
        $this->assertEquals('company', $sub->portal_type);

        // Business activation created
        $activation = BusinessActivation::where('user_id', $user->id)->first();
        $this->assertNotNull($activation);
        $this->assertEquals('manufacturing', $activation->business_type);

        // Placeholder company created
        $company = Company::where('user_id', $user->id)->first();
        $this->assertNotNull($company);
        $this->assertEquals('My Shop', $company->company_name);
        $this->assertEquals('manufacturing', $company->business_type);
    }

    public function test_login_with_email_mobile_and_username_with_legacy_bcrypt(): void
    {
        $legacyHash = password_hash('legacyPassword123', PASSWORD_BCRYPT);

        $user = User::create([
            'username'          => 'legacyuser',
            'email'             => 'legacy@example.com',
            'mobile_number'     => '9812345678',
            'password'          => $legacyHash,
            'security_question' => 'First school?',
            'security_answer'   => 'Greenwood',
        ]);

        // 1. Login with email
        $resEmail = $this->post('/login', [
            'login_id' => 'legacy@example.com',
            'password' => 'legacyPassword123',
        ]);
        $resEmail->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        // 2. Login with mobile number
        $resMobile = $this->post('/login', [
            'login_id' => '9812345678',
            'password' => 'legacyPassword123',
        ]);
        $resMobile->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        // 3. Login with username
        $resUsername = $this->post('/login', [
            'login_id' => 'legacyuser',
            'password' => 'legacyPassword123',
        ]);
        $resUsername->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rate_limiting_after_multiple_failures(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $res = $this->post('/login', [
                'login_id' => 'brute_force_target@example.com',
                'password' => 'wrongpass' . $i,
            ]);
            $res->assertSessionHasErrors('login_id');
        }

        // 9th attempt should be blocked by rate limiter
        $res9 = $this->post('/login', [
            'login_id' => 'brute_force_target@example.com',
            'password' => 'wrongpass9',
        ]);
        $res9->assertSessionHasErrors('login_id');
        $errorMsg = session('errors')->first('login_id');
        $this->assertStringContainsString('Too many attempts', $errorMsg);
    }

    public function test_expired_subscription_redirects(): void
    {
        $user = User::create([
            'username'      => 'expireduser',
            'email'         => 'expired@example.com',
            'mobile_number' => '9800000001',
            'password'      => Hash::make('password'),
        ]);
        $company = Company::create([
            'user_id'       => $user->id,
            'company_name'  => 'Expired Co',
            'business_type' => 'manufacturing',
        ]);

        // Case A: Had trial, but it expired -> redirects to plans
        Subscription::create([
            'user_id'        => $user->id,
            'portal_type'    => 'company',
            'device_type'    => 'desktop_mobile',
            'billing_period' => 'trial',
            'amount_paid'    => 0,
            'starts_at'      => now()->subDays(20),
            'expires_at'     => now()->subDays(10),
        ]);

        $res = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->post('/add-party', ['party_name' => 'Should Fail']);

        $res->assertRedirect(route('plans'));

        // Case B: Never had trial -> redirects to trial.start
        $user2 = User::create([
            'username'      => 'notrialuser',
            'email'         => 'notrial@example.com',
            'mobile_number' => '9800000002',
            'password'      => Hash::make('password'),
        ]);
        $company2 = Company::create([
            'user_id'       => $user2->id,
            'company_name'  => 'NoTrial Co',
            'business_type' => 'manufacturing',
        ]);

        $res2 = $this->actingAs($user2)
            ->withSession(['company_id' => $company2->id, 'portal_type' => 'company'])
            ->post('/add-party', ['party_name' => 'Should Fail']);

        $res2->assertRedirect(route('trial.start'));
    }

    public function test_exempt_pages_accessible_for_expired_subscription(): void
    {
        $user = User::create([
            'username'      => 'expireduser2',
            'email'         => 'expired2@example.com',
            'mobile_number' => '9800000003',
            'password'      => Hash::make('password'),
        ]);
        $company = Company::create([
            'user_id'       => $user->id,
            'company_name'  => 'Expired Co 2',
            'business_type' => 'manufacturing',
        ]);
        Subscription::create([
            'user_id'        => $user->id,
            'portal_type'    => 'company',
            'device_type'    => 'desktop_mobile',
            'billing_period' => 'trial',
            'amount_paid'    => 0,
            'starts_at'      => now()->subDays(20),
            'expires_at'     => now()->subDays(10),
        ]);

        // 1. Dashboard (exempt)
        $resDash = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->get('/dashboard');
        // Dashboard is exempt from subscription lock and renders 200 OK
        $this->assertEquals(200, $resDash->getStatusCode());

        // 2. Plans page (exempt)
        $resPlans = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->get('/plans-pricing');
        $this->assertEquals(200, $resPlans->getStatusCode());
        $resPlans->assertSee('Pricing that works');

        // 3. Logout (exempt)
        $resLogout = $this->actingAs($user)->get('/logout');
        $this->assertEquals(200, $resLogout->getStatusCode());
    }

    public function test_user_cannot_enter_another_users_company(): void
    {
        $user1 = User::create(['username' => 'u1', 'email' => 'u1@test.com', 'mobile_number' => '9000000001', 'password' => Hash::make('pw')]);
        $user2 = User::create(['username' => 'u2', 'email' => 'u2@test.com', 'mobile_number' => '9000000002', 'password' => Hash::make('pw')]);

        $company1 = Company::create(['user_id' => $user1->id, 'company_name' => 'Company 1', 'business_type' => 'manufacturing']);
        $company2 = Company::create(['user_id' => $user2->id, 'company_name' => 'Company 2', 'business_type' => 'manufacturing']);

        // User 1 tries to enter Company 2
        $res = $this->actingAs($user1)->get("/company/{$company2->id}/enter");
        $res->assertStatus(404);
    }

    public function test_password_reset_flow_and_bypass_prevention(): void
    {
        $user = User::create([
            'username'          => 'resetuser',
            'email'             => 'reset@test.com',
            'mobile_number'     => '9898989898',
            'password'          => Hash::make('oldpassword'),
            'security_question' => 'Pet name?',
            'security_answer'   => Hash::make('buddy'),
        ]);

        // Direct call to reset without verification -> 403
        $resBypass = $this->postJson('/password/reset', ['new_password' => 'newpassword123']);
        $resBypass->assertStatus(403);

        // Step 1: Request question
        $resQ = $this->postJson('/password/question', ['mobile' => '9898989898']);
        $resQ->assertJson(['status' => 'success', 'question' => 'Pet name?']);

        // Step 2: Wrong answer -> fails
        $resWrongAns = $this->postJson('/password/verify-answer', ['mobile' => '9898989898', 'answer' => 'wrong']);
        $resWrongAns->assertJson(['status' => 'error', 'message' => 'Incorrect Answer.']);

        // Still cannot reset
        $resBypass2 = $this->postJson('/password/reset', ['new_password' => 'newpassword123']);
        $resBypass2->assertStatus(403);

        // Correct answer (case-insensitive)
        $resCorrectAns = $this->postJson('/password/verify-answer', ['mobile' => '9898989898', 'answer' => 'BUDDY']);
        $resCorrectAns->assertJson(['status' => 'success']);

        // Step 3: Now reset succeeds
        $resReset = $this->postJson('/password/reset', ['new_password' => 'newpassword123']);
        $resReset->assertJson(['success' => true]);

        // Verify new password works
        $user->refresh();
        $this->assertTrue(Hash::check('newpassword123', $user->password));

        // Reusing session token should fail
        $resReuse = $this->postJson('/password/reset', ['new_password' => 'anotherpass']);
        $resReuse->assertStatus(403);
    }

    // ==========================================
    // SECTION 4: MULTI-TENANCY
    // ==========================================

    public function test_multi_tenant_isolation(): void
    {
        $u1 = User::create(['username' => 'tenant1', 'email' => 't1@t.com', 'mobile_number' => '9111111111', 'password' => Hash::make('pw')]);
        $c1 = Company::create(['user_id' => $u1->id, 'company_name' => 'Tenant 1 Corp', 'business_type' => 'manufacturing']);

        $u2 = User::create(['username' => 'tenant2', 'email' => 't2@t.com', 'mobile_number' => '9222222222', 'password' => Hash::make('pw')]);
        $c2 = Company::create(['user_id' => $u2->id, 'company_name' => 'Tenant 2 Corp', 'business_type' => 'manufacturing']);

        // In company 1 session
        session(['company_id' => $c1->id]);
        $party1 = Party::create(['party_name' => 'Party 1', 'user_id' => $u1->id]);
        $item1  = Item::create(['item_name' => 'Item 1', 'item_code' => 'ITM001']);
        $sale1  = Sale::create(['invoice_number' => 'INV-001', 'total_amount' => 500, 'user_id' => $u1->id]);

        $this->assertEquals($c1->id, $party1->company_id);
        $this->assertEquals($c1->id, $item1->company_id);
        $this->assertEquals($c1->id, $sale1->company_id);

        // Switch to company 2 session
        session(['company_id' => $c2->id]);
        $this->assertEquals(0, Party::count());
        $this->assertEquals(0, Item::count());
        $this->assertEquals(0, Sale::count());

        $this->assertNull(Party::find($party1->id));
        $this->assertNull(Item::find($item1->id));
        $this->assertNull(Sale::find($sale1->id));
    }

    // ==========================================
    // SECTION 5: BUSINESS LOGIC PARITY
    // ==========================================

    public function test_sale_invoice_calculations_and_tax_types(): void
    {
        // 1. Line calculation: Without Tax, 18% GST, 10% discount on 2 * 100
        // Gross: 200, Disc: 20, AfterDisc: 180, Tax(18%): 32.40, Total: 212.40
        [$dPct, $tPct, $discAmt, $taxAmt, $rowAmount] = SaleInvoiceService::calcLine(2, 100, 10, 'GST@18%', 'Without Tax');
        $this->assertEquals(10, $dPct);
        $this->assertEquals(18, $tPct);
        $this->assertEquals(20.0, $discAmt);
        $this->assertEquals(32.4, $taxAmt);
        $this->assertEquals(212.4, $rowAmount);

        // 2. Line calculation: With Tax, 18% GST, 0% discount on 1 * 118
        // Gross: 118, AfterDisc: 118, Tax: 118 - (118 / 1.18) = 18, RowAmount: 118
        [$dPct2, $tPct2, $discAmt2, $taxAmt2, $rowAmount2] = SaleInvoiceService::calcLine(1, 118, 0, '18%', 'With Tax');
        $this->assertEquals(0, $dPct2);
        $this->assertEquals(18, $tPct2);
        $this->assertEquals(0.0, $discAmt2);
        $this->assertEquals(18.0, round($taxAmt2, 2));
        $this->assertEquals(118.0, $rowAmount2);

        // 3. GST rates 0%, 5%, 12%, 18%, 28%
        foreach ([0, 5, 12, 18, 28] as $rate) {
            [, $tPctR, , $taxAmtR, $rowAmountR] = SaleInvoiceService::calcLine(1, 100, 0, "GST@{$rate}%", 'Without Tax');
            $this->assertEquals($rate, $tPctR);
            $this->assertEquals((float) $rate, round($taxAmtR, 2));
            $this->assertEquals((float) (100 + $rate), round($rowAmountR, 2));
        }
    }

    public function test_sale_invoice_save_service(): void
    {
        $user = User::create(['username' => 'u', 'email' => 'u@s.com', 'mobile_number' => '9123456780', 'password' => Hash::make('p')]);
        $comp = Company::create(['user_id' => $user->id, 'company_name' => 'Sales Co', 'business_type' => 'manufacturing']);

        $service = new SaleInvoiceService();

        // 1. Credit invoice -> paid must be forced to 0
        $sale1 = $service->save([
            'party_name'     => 'New Auto Customer',
            'phone_no'       => '9998887776',
            'invoice_number' => 'INV-CR-01',
            'invoice_mode'   => 'credit',
            'paid_amount'    => 500, // should become 0
            'total_amount'   => 1000,
            'item_name'      => ['Auto Item A'],
            'qty'            => [2],
            'price_per_unit' => [500],
            'tax_rate'       => ['NONE'],
            'price_tax_type' => ['Without Tax'],
        ], [], $user->id, $comp->id);

        $this->assertEquals(0, $sale1->paid_amount);
        $this->assertEquals('credit', $sale1->payment_type);
        $this->assertEquals('New Auto Customer', Party::find($sale1->party_id)->party_name);
        $this->assertEquals('Auto Item A', SaleItem::where('sale_id', $sale1->id)->first()->item_name);

        // 2. Paid greater than total -> paid clamped to total
        $sale2 = $service->save([
            'party_id'       => $sale1->party_id,
            'invoice_number' => 'INV-CS-02',
            'invoice_mode'   => 'cash',
            'paid_amount'    => 2000, // total is 1000, so clamp to 1000
            'total_amount'   => 1000,
            'item_name'      => ['Auto Item A'],
            'qty'            => [2],
            'price_per_unit' => [500],
            'tax_rate'       => ['NONE'],
            'price_tax_type' => ['Without Tax'],
        ], [], $user->id, $comp->id);

        $this->assertEquals(1000, $sale2->paid_amount);

        // 3. Edit invoice
        $saleEdit = $service->save([
            'party_id'       => $sale1->party_id,
            'invoice_number' => 'INV-CR-01-EDITED',
            'invoice_mode'   => 'cash',
            'paid_amount'    => 300,
            'total_amount'   => 300,
            'item_name'      => ['Auto Item B'],
            'qty'            => [1],
            'price_per_unit' => [300],
            'tax_rate'       => ['NONE'],
            'price_tax_type' => ['Without Tax'],
        ], [], $user->id, $comp->id, $sale1->id);

        $this->assertEquals($sale1->id, $saleEdit->id);
        $this->assertEquals('INV-CR-01-EDITED', $saleEdit->invoice_number);
        $this->assertEquals(1, $saleEdit->items()->count());
        $this->assertEquals('Auto Item B', $saleEdit->items()->first()->item_name);
    }

    public function test_party_save_and_additional_fields(): void
    {
        $user = User::create(['username' => 'u', 'email' => 'u@p.com', 'mobile_number' => '9123456781', 'password' => Hash::make('p')]);
        $comp = Company::create(['user_id' => $user->id, 'company_name' => 'Party Co', 'business_type' => 'manufacturing']);
        Subscription::create(['user_id' => $user->id, 'portal_type' => 'company', 'billing_period' => 'trial', 'amount_paid' => 0, 'starts_at' => now(), 'expires_at' => now()->addDays(10)]);

        // 1. AJAX quick-add party
        $res = $this->actingAs($user)
            ->withSession(['company_id' => $comp->id, 'portal_type' => 'company'])
            ->postJson('/add-party', [
                'party_name'                  => 'Vendor Alpha',
                'phone_number'                => '9876500000',
                'opening_balance'             => 1500,
                'additional_field_1_enabled'  => '1',
                'additional_field_1_name'     => 'PAN',
                'additional_field_1_value'    => 'ABCDE1234F',
            ]);

        $res->assertJson([
            'success' => true,
            'party'   => [
                'party_name'   => 'Vendor Alpha',
                'phone_number' => '9876500000',
                'net_balance'  => 1500,
            ],
        ]);

        $party = Party::where('party_name', 'Vendor Alpha')->first();
        $this->assertNotNull($party);
        $this->assertEquals('PAN|||ABCDE1234F', $party->additional_field_1);
    }

    public function test_crypto_audit_ledger(): void
    {
        $ledger = new CryptoAuditLedger(companyId: 99);

        // Record 3 blocks
        $h1 = $ledger->record('SALE_INVOICE', 1, 'INV-1', '2026-09-22', 100.00);
        $h2 = $ledger->record('SALE_INVOICE', 2, 'INV-2', '2026-09-22', 200.00);
        $h3 = $ledger->record('SALE_INVOICE', 3, 'INV-3', '2026-09-22', 300.00);

        // Verify valid chain
        $result = $ledger->verify();
        $this->assertTrue($result['is_valid']);
        $this->assertEquals(3, $result['total_blocks']);
        $this->assertEquals(0, $result['tampered_count']);

        // Tamper 2nd block
        CryptoAuditBlock::withoutGlobalScopes()->where('invoice_no', 'INV-2')->update(['total_amount' => 999.00]);

        $tamperedResult = $ledger->verify();
        $this->assertFalse($tamperedResult['is_valid']);
        $this->assertGreaterThan(0, $tamperedResult['tampered_count']);
    }

    // ==========================================
    // SECTION 6: UI / ROUTES & REDIRECTS
    // ==========================================

    public function test_legacy_php_urls_301_redirect(): void
    {
        $res = $this->get('/sales_list.php?tab=all');
        $res->assertStatus(301);
        $res->assertRedirect('/sales-list?tab=all');

        $res2 = $this->get('/party_new.php');
        $res2->assertStatus(301);
        $res2->assertRedirect('/party-new');
    }
}
