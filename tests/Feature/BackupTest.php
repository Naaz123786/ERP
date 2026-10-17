<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Item;
use App\Models\Party;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthUser(string $email = 'backup_user@test.com'): array
    {
        $user = User::create([
            'username'      => 'backup_user',
            'email'         => $email,
            'mobile_number' => '9888877777',
            'password'      => Hash::make('password123'),
        ]);

        $company = Company::create([
            'user_id'       => $user->id,
            'company_name'  => 'Acme Enterprises',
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

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/backup-restore');
        $response->assertRedirect('/login');
    }

    public function test_backup_restore_page_renders_successfully(): void
    {
        [$user, $company] = $this->createAuthUser();

        $response = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->get('/backup-restore');

        $response->assertStatus(200);
        $response->assertSee('Backup &amp; Restore', false);
        $response->assertSee('Automatic Backup');
        $response->assertSee('Download Backup');
        $response->assertSee('Restore from Backup');
        $response->assertSee('Import from Vyapar');
        $response->assertSee('Import Items from Excel');
        $response->assertSee('Acme Enterprises');
    }

    public function test_backup_export_downloads_valid_json_payload(): void
    {
        [$user, $company] = $this->createAuthUser();

        // Create sample party and item
        Party::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'party_name' => 'Sample Vendor',
            'phone_number' => '9123456780',
        ]);

        Item::create([
            'company_id' => $company->id,
            'item_name' => 'Widget Pro',
            'sale_price' => 150,
            'purchase_price' => 100,
        ]);

        $response = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->get('/backup-export');

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/json');

        $content = $response->streamedContent();
        $data = json_decode($content, true);

        $this->assertIsArray($data);
        $this->assertEquals('Successworks', $data['meta']['app']);
        $this->assertEquals($company->id, $data['company']['id']);
        $this->assertEquals('Acme Enterprises', $data['company']['company_name']);
        $this->assertNotEmpty($data['tables']['parties']);
        $this->assertNotEmpty($data['tables']['items']);
        $this->assertEquals('Sample Vendor', $data['tables']['parties'][0]['party_name']);
        $this->assertEquals('Widget Pro', $data['tables']['items'][0]['item_name']);
    }

    public function test_auto_backup_status_and_toggle(): void
    {
        [$user, $company] = $this->createAuthUser();

        // Check initial status
        $statusResponse = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->getJson('/auto-backup-status');

        $statusResponse->assertStatus(200);
        $statusResponse->assertJson([
            'success' => true,
            'settings' => [
                'enabled' => true,
                'frequency' => 'daily',
            ],
        ]);

        // Toggle settings to weekly
        $toggleResponse = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->postJson('/auto-backup-toggle', [
                'enabled' => '1',
                'frequency' => 'weekly',
            ]);

        $toggleResponse->assertStatus(200);
        $toggleResponse->assertJson(['success' => true]);

        // Verify updated status
        $updatedStatus = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->getJson('/auto-backup-status');

        $updatedStatus->assertJson([
            'success' => true,
            'settings' => [
                'enabled' => true,
                'frequency' => 'weekly',
            ],
        ]);
    }

    public function test_auto_backup_run_now_and_download(): void
    {
        Storage::fake('local');
        [$user, $company] = $this->createAuthUser();

        $runResponse = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->postJson('/auto-backup-run-now');

        $runResponse->assertStatus(200);
        $runResponse->assertJson(['success' => true]);

        $log = DB::table('auto_backup_log')->where('company_id', $company->id)->first();
        $this->assertNotNull($log);
        $this->assertEquals('success', $log->status);

        // Test download
        $downloadResponse = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->get("/auto-backup-download/{$log->id}");

        $downloadResponse->assertStatus(200);
    }

    public function test_backup_import_restores_as_new_company(): void
    {
        [$user, $company] = $this->createAuthUser();

        $backupData = [
            'meta' => [
                'app' => 'Successworks',
                'backup_version' => 1,
                'exported_at' => now()->toIso8601String(),
                'source_company_id' => 999,
            ],
            'company' => [
                'company_name' => 'Imported Firm',
                'business_type' => 'trading',
                'gstin' => '24BBBBB1111B1Z2',
            ],
            'tables' => [
                'parties' => [
                    [
                        'id' => 10,
                        'party_name' => 'Restored Party 1',
                        'phone_number' => '9876543210',
                    ]
                ],
                'items' => [
                    [
                        'id' => 20,
                        'item_name' => 'Restored Product A',
                        'sale_price' => 250,
                    ]
                ],
            ],
        ];

        $jsonContent = json_encode($backupData);
        $file = UploadedFile::fake()->createWithContent('backup.json', $jsonContent);

        $response = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->post('/backup-import', [
                'backup_file' => $file,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'company_name' => 'Imported Firm (Restored)',
        ]);

        $restoredCompany = Company::where('company_name', 'Imported Firm (Restored)')->first();
        $this->assertNotNull($restoredCompany);
        $this->assertEquals($user->id, $restoredCompany->user_id);

        $restoredParty = Party::withoutGlobalScopes()->where('company_id', $restoredCompany->id)->first();
        $this->assertNotNull($restoredParty);
        $this->assertEquals('Restored Party 1', $restoredParty->party_name);

        $restoredItem = Item::withoutGlobalScopes()->where('company_id', $restoredCompany->id)->first();
        $this->assertNotNull($restoredItem);
        $this->assertEquals('Restored Product A', $restoredItem->item_name);
    }

    public function test_ajax_items_confirm_import(): void
    {
        [$user, $company] = $this->createAuthUser();

        $itemsToImport = [
            [
                'item_name' => 'Imported Gadget 1',
                'hsn_code' => '8471',
                'item_code' => 'GAD-01',
                'unit' => 'PCS',
                'tax_rate' => 'GST@18%',
                'opening_qty' => 10,
                'at_price' => 100,
                'sale_price' => 150,
            ],
            [
                'item_name' => 'Imported Gadget 2',
                'hsn_code' => '8472',
                'item_code' => 'GAD-02',
                'unit' => 'PCS',
                'tax_rate' => 'GST@18%',
                'opening_qty' => 5,
                'at_price' => 200,
                'sale_price' => 300,
            ]
        ];

        $response = $this->actingAs($user)
            ->withSession(['company_id' => $company->id, 'portal_type' => 'company'])
            ->postJson('/import-items', [
                'ajax_confirm_items' => '1',
                'rows_json' => json_encode($itemsToImport),
                'skip_existing' => '1',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'inserted' => 2,
            'skipped' => 0,
            'failed' => 0,
        ]);

        $this->assertDatabaseHas('items', [
            'company_id' => $company->id,
            'item_name' => 'Imported Gadget 1',
            'sale_price' => 150,
        ]);
        $this->assertDatabaseHas('items', [
            'company_id' => $company->id,
            'item_name' => 'Imported Gadget 2',
            'sale_price' => 300,
        ]);
    }
}
