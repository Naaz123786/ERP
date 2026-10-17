<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Salesman;
use App\Models\SalesmanLocation;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SalesmanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'username'      => 'salesman_tester',
            'email'         => 'sm_tester@test.com',
            'mobile_number' => '9444333222',
            'password'      => Hash::make('secret123'),
        ]);

        $this->company = Company::create([
            'user_id'       => $this->user->id,
            'company_name'  => 'Zenith Sales Corp',
            'business_type' => 'trading',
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

    private function actingAsSalesmanAdmin()
    {
        return $this->actingAs($this->user)->withSession([
            'logged_in'    => true,
            'user_id'      => $this->user->id,
            'company_id'   => $this->company->id,
            'company_name' => $this->company->company_name,
            'portal_type'  => 'company',
        ]);
    }

    public function test_salesmen_master_index_loads(): void
    {
        Salesman::create([
            'company_id' => $this->company->id,
            'name'       => 'Vikram Singhania',
            'phone'      => '9876543210',
            'pin_code'   => '1234',
            'status'     => 'active',
        ]);

        $response = $this->actingAsSalesmanAdmin()->get('/salesmen-master');
        $response->assertStatus(200);
        $response->assertSee('Salesman Master');
        $response->assertSee('Vikram Singhania');
        $response->assertSee('9876543210');
        $response->assertSee('1234');
    }

    public function test_salesman_can_be_created_updated_and_deleted(): void
    {
        // 1. Store
        $postResponse = $this->actingAsSalesmanAdmin()->post('/salesmen/store', [
            'name'     => 'Amit Patel',
            'phone'    => '9988776655',
            'pin_code' => '5678',
            'status'   => 'active',
        ]);
        $postResponse->assertRedirect(route('salesmen-master'));
        $this->assertDatabaseHas('salesmen', [
            'name'       => 'Amit Patel',
            'phone'      => '9988776655',
            'pin_code'   => '5678',
            'company_id' => $this->company->id,
        ]);

        $salesman = Salesman::where('phone', '9988776655')->first();

        // 2. Update
        $updateResponse = $this->actingAsSalesmanAdmin()->post("/salesmen/{$salesman->id}/update", [
            'name'     => 'Amit Patel Updated',
            'phone'    => '9988776655',
            'pin_code' => '9999',
            'status'   => 'inactive',
        ]);
        $updateResponse->assertRedirect(route('salesmen-master'));
        $this->assertDatabaseHas('salesmen', [
            'id'       => $salesman->id,
            'name'     => 'Amit Patel Updated',
            'pin_code' => '9999',
            'status'   => 'inactive',
        ]);

        // 3. Delete
        $deleteResponse = $this->actingAsSalesmanAdmin()->delete("/salesmen/{$salesman->id}");
        $deleteResponse->assertRedirect(route('salesmen-master'));
        $this->assertDatabaseMissing('salesmen', ['id' => $salesman->id]);
    }

    public function test_salesmen_tracking_page_loads_with_locations(): void
    {
        $salesman = Salesman::create([
            'company_id' => $this->company->id,
            'name'       => 'Karan Oberoi',
            'phone'      => '9112233445',
            'status'     => 'active',
        ]);

        SalesmanLocation::create([
            'company_id'    => $this->company->id,
            'salesman_id'   => $salesman->id,
            'salesman_name' => $salesman->name,
            'lat'           => 19.0760,
            'lng'           => 72.8777,
            'status'        => 'online',
            'tracked_at'    => now(),
            'date_only'     => now()->toDateString(),
        ]);

        $response = $this->actingAsSalesmanAdmin()->get('/salesmen-tracking?salesman_id=' . $salesman->id);
        $response->assertStatus(200);
        $response->assertSee('Live GPS Route');
        $response->assertSee('Karan Oberoi');
        $response->assertSee('19.076');
    }

    public function test_salesman_device_screen_loads(): void
    {
        $salesman = Salesman::create([
            'company_id' => $this->company->id,
            'name'       => 'Deepak Verma',
            'phone'      => '9555666777',
            'status'     => 'active',
        ]);

        $response = $this->actingAsSalesmanAdmin()->get('/salesman-device?id=' . $salesman->id);
        $response->assertStatus(200);
        $response->assertSee('Deepak Verma');
        $response->assertSee('Broadcasting GPS');
    }

    public function test_api_tracking_logs_gps_location(): void
    {
        $salesman = Salesman::create([
            'company_id' => $this->company->id,
            'name'       => 'Field Agent 1',
            'phone'      => '9123456789',
            'status'     => 'active',
        ]);

        $response = $this->postJson('/api-tracking', [
            'salesman_id' => $salesman->id,
            'lat'         => 28.6139,
            'lng'         => 77.2090,
            'status'      => 'online',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('salesman_locations', [
            'salesman_id' => $salesman->id,
            'lat'         => 28.6139,
            'lng'         => 77.2090,
        ]);
    }
}
