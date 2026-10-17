<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_pricing_page_renders_for_logged_in_user(): void
    {
        $user = User::create([
            'username'      => 'pricing_user',
            'email'         => 'pricing@test.com',
            'mobile_number' => '9888877771',
            'password'      => Hash::make('password123'),
        ]);

        $company = Company::create([
            'user_id'       => $user->id,
            'company_name'  => 'Test Pricing Corp',
            'business_type' => 'manufacturing',
        ]);

        $response = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->get('/plans-pricing');

        $response->assertStatus(200);
        $response->assertSee('Pricing that works');
        $response->assertSee('Mobile Only');
        $response->assertSee('Desktop + Mobile');
        $response->assertSee('Platinum');
    }

    public function test_plans_alias_route_works(): void
    {
        $user = User::create([
            'username'      => 'pricing_alias_user',
            'email'         => 'pricing_alias@test.com',
            'mobile_number' => '9888877772',
            'password'      => Hash::make('password123'),
        ]);

        $response = $this->actingAs($user)
            ->withSession(['portal_type' => 'company'])
            ->get('/plans');

        $response->assertStatus(200);
        $response->assertSee('Pricing that works');
    }

    public function test_create_order_validation(): void
    {
        $user = User::create([
            'username'      => 'order_user',
            'email'         => 'order@test.com',
            'mobile_number' => '9888877773',
            'password'      => Hash::make('password123'),
        ]);

        $response = $this->actingAs($user)
            ->withSession(['portal_type' => 'company'])
            ->postJson('/create-subscription-order', [
                'device_type'    => 'invalid_device',
                'billing_period' => 'yearly',
            ]);

        $response->assertStatus(422);
        $response->assertJson(['error' => 'Invalid device type']);
    }

    public function test_refer_and_earn_page_renders_for_logged_in_user(): void
    {
        $user = User::create([
            'username'      => 'referral_user',
            'email'         => 'referral@test.com',
            'mobile_number' => '9888877774',
            'password'      => Hash::make('password123'),
        ]);

        Subscription::create([
            'user_id'        => $user->id,
            'portal_type'    => 'company',
            'device_type'    => 'desktop_mobile',
            'billing_period' => 'trial',
            'amount_paid'    => 0,
            'starts_at'      => now(),
            'expires_at'     => now()->addDays(30),
        ]);

        $response = $this->actingAs($user)
            ->withSession(['portal_type' => 'company'])
            ->get('/refer-and-earn');

        $response->assertStatus(200);
        $response->assertSee('Refer & Earn Rewards Program', false);
        $response->assertSee('SW-REF-');
    }
}

