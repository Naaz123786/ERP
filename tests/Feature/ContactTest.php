<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_renders_for_guest(): void
    {
        $response = $this->get('/contact');

        $response->assertStatus(200);
        $response->assertSee('Get in Touch');
        $response->assertSee('Business Contact');
        $response->assertSee('Customer Support Desk');
        $response->assertSee('9876543210');
        $response->assertSee('Office Location');
    }

    public function test_contact_page_renders_for_authenticated_user(): void
    {
        $user = User::create([
            'username'      => 'contact_user',
            'email'         => 'contact@test.com',
            'mobile_number' => '9999911111',
            'password'      => Hash::make('password123'),
        ]);

        $company = Company::create([
            'user_id'      => $user->id,
            'company_name' => 'Contact Corp',
        ]);

        $response = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->get('/contact');

        $response->assertStatus(200);
        $response->assertSee('Contact Us');
        $response->assertSee('Customer Support Desk');
    }

    public function test_technical_support_page_renders_with_dummy_details(): void
    {
        $response = $this->get('/technical');

        $response->assertStatus(200);
        $response->assertSee('Technical Support');
        $response->assertSee('Technical Support Engineer');
        $response->assertSee('9876543211');
        $response->assertSee('tech-support@example.com');
        $response->assertSee('AnyDesk');
        $response->assertSee('TeamViewer');
    }
}
