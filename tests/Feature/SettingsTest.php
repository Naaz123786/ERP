<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\PageLock;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthUser(string $email = 'user@test.com'): array
    {
        $user = User::create([
            'username'      => 'settings_user',
            'email'         => $email,
            'mobile_number' => '9999988888',
            'password'      => Hash::make('secret123'),
        ]);

        $company = Company::create([
            'user_id'       => $user->id,
            'company_name'  => 'Main Enterprise',
            'business_type' => 'manufacturing',
            'gstin'         => '24AAAAA0000A1Z5',
        ]);

        Subscription::create([
            'user_id'        => $user->id,
            'portal_type'    => 'company',
            'device_type'    => 'desktop_mobile',
            'billing_period' => 'yearly',
            'amount_paid'    => 5000,
            'starts_at'      => now(),
            'expires_at'     => now()->addYear(),
        ]);

        return [$user, $company];
    }

    public function test_settings_page_renders_successfully(): void
    {
        [$user, $company] = $this->createAuthUser();

        $response = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->get('/settings');

        $response->assertStatus(200);
        $response->assertSee('Manage Firms');
        $response->assertSee('Change Password');
        $response->assertSee('Page Security');
        $response->assertSee('Invoice Branding');
        $response->assertSee('Main Enterprise');
    }

    public function test_update_settings(): void
    {
        [$user, $company] = $this->createAuthUser();

        $response = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->post('/settings/update', [
                'company_name'    => 'Updated Firm Name',
                'signatory_name'  => 'John Doe',
                'phone_number'    => '9876543210',
                'email'           => 'firm@test.com',
                'address'         => '123 Market Road, City',
                'state'           => 'Gujarat',
                'bank_name'       => 'HDFC Bank',
                'bank_account_no' => '50100012345678',
                'bank_ifsc'       => 'HDFC0001234',
                'upi_id'          => 'merchant@upi',
            ]);

        $response->assertRedirect('/settings?saved=1');

        $this->assertDatabaseHas('companies', [
            'id'             => $company->id,
            'company_name'   => 'Updated Firm Name',
            'signatory_name' => 'John Doe',
            'bank_name'      => 'HDFC Bank',
        ]);
    }

    public function test_save_theme_preference(): void
    {
        [$user, $company] = $this->createAuthUser();

        $response = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->postJson('/settings/theme', [
                'theme' => 'dark',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'theme' => 'dark']);

        $this->assertDatabaseHas('companies', [
            'id'    => $company->id,
            'theme' => 'dark',
        ]);
    }

    public function test_bulk_page_locks(): void
    {
        [$user, $company] = $this->createAuthUser();

        $response = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->postJson('/settings/page-lock', [
                'locked_keys' => ['reports', 'salary_labor', 'cash_bank'],
                'password'    => '9988',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('page_locks', [
            'company_id' => $company->id,
            'page_key'   => 'reports',
        ]);
        $this->assertDatabaseHas('page_locks', [
            'company_id' => $company->id,
            'page_key'   => 'salary_labor',
        ]);
        $this->assertDatabaseHas('page_locks', [
            'company_id' => $company->id,
            'page_key'   => 'cash_bank',
        ]);
    }

    public function test_delete_company_safeguards(): void
    {
        [$user, $company] = $this->createAuthUser();

        // Single company deletion should fail
        $resSingle = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->deleteJson("/company/delete/{$company->id}");

        $resSingle->assertStatus(422);

        // Add second company
        $second = Company::create([
            'user_id'      => $user->id,
            'company_name' => 'Second Firm',
        ]);

        // Deleting second company should succeed
        $resMulti = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->deleteJson("/company/delete/{$second->id}");

        $resMulti->assertStatus(200);
        $resMulti->assertJson(['success' => true]);
        $this->assertDatabaseMissing('companies', ['id' => $second->id]);
    }
}
