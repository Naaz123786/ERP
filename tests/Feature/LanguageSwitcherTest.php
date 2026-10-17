<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LanguageSwitcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_pages_offer_the_language_picker_without_loading_google_up_front(): void
    {
        $user = User::create(['username' => 'lang_tester', 'email' => 'lang@test.com', 'mobile_number' => '9111000444', 'password' => Hash::make('secret123')]);
        $company = Company::create(['user_id' => $user->id, 'company_name' => 'Lang Test Co', 'business_type' => 'trading']);
        Subscription::create(['user_id' => $user->id, 'portal_type' => 'company', 'device_type' => 'desktop_mobile', 'billing_period' => 'trial', 'amount_paid' => 0, 'starts_at' => now(), 'expires_at' => now()->addDays(30)]);

        $response = $this->actingAs($user)->withSession([
            'logged_in' => true, 'user_id' => $user->id, 'company_id' => $company->id,
            'company_name' => $company->company_name, 'portal_type' => 'company',
        ])->get('/items');

        $response->assertOk();
        $response->assertSee('id="swLangOverlay"', false);
        $response->assertSee('हिन्दी');
        $response->assertSee('SWLang.open()', false);
        // Google's script is only injected by JS after a non-English language is chosen.
        $response->assertDontSee('<script src="https://translate.google.com', false);
    }

    public function test_login_page_offers_the_language_picker(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('id="swLangOverlay"', false)
            ->assertSee('data-sw-lang-label', false);
    }
}
