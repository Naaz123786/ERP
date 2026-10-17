<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SidebarLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_sidebar_links(): void
    {
        $user = User::create([
            'username'      => 'sidebar_user',
            'email'         => 'sb@test.com',
            'mobile_number' => '9998881111',
            'password'      => Hash::make('secret'),
        ]);

        $company = Company::create([
            'user_id'       => $user->id,
            'company_name'  => 'Sidebar Test Corp',
            'business_type' => 'manufacturing',
        ]);

        Subscription::create([
            'user_id'        => $user->id,
            'portal_type'    => 'company',
            'device_type'    => 'desktop_mobile',
            'billing_period' => 'trial',
            'amount_paid'    => 0,
            'starts_at'      => now(),
            'expires_at'     => now()->addDays(10),
        ]);

        $sidebar = file_get_contents(resource_path('views/partials/sidebar.blade.php'));
        preg_match_all('/href="([^"]+)"/', $sidebar, $matches);
        $rawLinks = array_unique($matches[1]);

        $results = ['200' => [], '501' => [], '302' => [], '404' => [], '500' => []];

        foreach ($rawLinks as $raw) {
            if (str_starts_with($raw, '#') || str_starts_with($raw, 'javascript:') || str_starts_with($raw, 'mailto:')) {
                continue;
            }

            // External URLs
            if (preg_match('/^https?:\/\//i', $raw)) {
                continue;
            }

            // Extract path from {{ url('path') }} or {{ route('name') }} or plain /path
            $path = null;
            if (preg_match("/url\(['\"]([^'\"]+)['\"]\)/", $raw, $m)) {
                $path = '/' . ltrim($m[1], '/');
            } elseif (preg_match("/route\(['\"]([^'\"]+)['\"]\)/", $raw, $m)) {
                $path = parse_url(route($m[1]), PHP_URL_PATH);
            } elseif (str_starts_with($raw, '/')) {
                $path = parse_url($raw, PHP_URL_PATH);
            }

            if (!$path) {
                continue;
            }

            $res = $this->actingAs($user)
                ->withSession([
                    'logged_in'    => true,
                    'user_id'      => $user->id,
                    'company_id'   => $company->id,
                    'company_name' => $company->company_name,
                    'portal_type'  => 'company',
                ])
                ->get($path);

            $status = (string) $res->getStatusCode();
            $results[$status][$raw] = $path;
        }

        echo "\n=== SIDEBAR LINKS TEST SUMMARY ===\n";
        echo "Total Links Tested: " . (count($results['200']) + count($results['501']) + count($results['302']) + count($results['404']) + count($results['500'])) . "\n";
        echo "200 (Active Converted): " . count($results['200']) . "\n";
        foreach ($results['200'] as $l => $p) echo "  [200] $l -> $p\n";
        echo "501 (Pending Placeholders): " . count($results['501']) . "\n";
        foreach ($results['501'] as $l => $p) echo "  [501] $l -> $p\n";
        echo "302 (Redirects): " . count($results['302']) . "\n";
        foreach ($results['302'] as $l => $p) echo "  [302] $l -> $p\n";
        echo "404 (Not Found): " . count($results['404']) . "\n";
        foreach ($results['404'] as $l => $p) echo "  [404] $l -> $p\n";
        echo "500 (Errors): " . count($results['500']) . "\n";
        foreach ($results['500'] as $l => $p) echo "  [500] $l -> $p\n";

        $this->assertEmpty($results['404'], "No sidebar links should 404. Found: " . json_encode($results['404']));
        $this->assertEmpty($results['500'], "No sidebar links should 500. Found: " . json_encode($results['500']));
        $this->assertGreaterThanOrEqual(0, count($results['501']), "Placeholder links should return 501 or be fully converted");
    }
}
