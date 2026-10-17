<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\PageLock;
use App\Models\PaymentType;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class SettingsController extends Controller
{
    private const MAX_FIRMS_PER_ACCOUNT = 5;

    public function index(Request $request)
    {
        $user = $request->user();
        $companyId = session('company_id');

        // If no company selected yet, fallback to user's first company or fail safely
        $company = $companyId 
            ? Company::where('id', $companyId)->where('user_id', $user->id)->first() 
            : Company::where('user_id', $user->id)->first();

        if (!$company) {
            return redirect()->route('company.select');
        }

        if ($companyId !== (int)$company->id) {
            session(['company_id' => (int)$company->id, 'company_name' => $company->company_name]);
            $companyId = (int)$company->id;
        }

        $allFirms = Company::where('user_id', $user->id)->orderBy('created_at', 'asc')->get();
        $totalFirms = $allFirms->count();

        $isAdminUser = in_array($user->email, config('erp.multi_company_admins', []), true)
            || in_array($user->email, config('erp.free_access_admins', []), true);

        $hasActiveSubscription = Subscription::where('user_id', $user->id)
            ->where('expires_at', '>', now())
            ->exists();

        $firmLimit = $isAdminUser ? 999 : ($hasActiveSubscription ? self::MAX_FIRMS_PER_ACCOUNT : 1);
        $canAddMoreFirms = $totalFirms < $firmLimit;

        $protectablePages = [
            'reports'         => '📊 Reports',
            'salary_labor'    => '💰 Salary / Payroll',
            'cash_bank'       => '💵 Cash & Bank',
            'purchase'        => '🛒 Purchase & Expense',
            'sale'            => '📈 Sale',
            'items'           => '📦 Items',
            'parties'         => '👥 Parties',
            'production'      => '🏭 Production',
            'product_costing' => '🧮 Product Costing',
        ];

        $lockedPagesMap = PageLock::where('company_id', $companyId)
            ->pluck('page_key')
            ->flip()
            ->toArray();

        $hasLogo = !empty($company->logo_path) && (
            file_exists(public_path($company->logo_path)) ||
            file_exists(storage_path('app/public/' . $company->logo_path)) ||
            file_exists($company->logo_path)
        );

        $payTypes = PaymentType::where('company_id', $companyId)->orderBy('type_name')->get();

        return view('settings.index', compact(
            'company', 'allFirms', 'totalFirms', 'companyId',
            'isAdminUser', 'hasActiveSubscription', 'firmLimit', 'canAddMoreFirms',
            'protectablePages', 'lockedPagesMap', 'hasLogo', 'payTypes'
        ));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $companyId = session('company_id');
        $company = $companyId 
            ? Company::where('id', $companyId)->where('user_id', $user->id)->first() 
            : Company::where('user_id', $user->id)->first();

        if (!$company) {
            return redirect()->route('company.select');
        }

        if ($companyId !== (int)$company->id) {
            session(['company_id' => (int)$company->id, 'company_name' => $company->company_name]);
        }

        $validated = $request->validate([
            'signatory_name'   => ['nullable', 'string', 'max:190'],
            'company_name'     => ['nullable', 'string', 'max:190'],
            'gstin'            => ['nullable', 'string', 'max:20'],
            'phone_number'     => ['nullable', 'string', 'max:30'],
            'email'            => ['nullable', 'email', 'max:190'],
            'address'          => ['nullable', 'string'],
            'state'            => ['nullable', 'string', 'max:60'],
            'bank_name'        => ['nullable', 'string', 'max:100'],
            'bank_account_no'  => ['nullable', 'string', 'max:30'],
            'bank_ifsc'        => ['nullable', 'string', 'max:20'],
            'bank_branch'      => ['nullable', 'string', 'max:100'],
            'upi_id'           => ['nullable', 'string', 'max:100'],
            'invoice_prefix'   => ['nullable', 'string', 'max:20'],
            'invoice_note'     => ['nullable', 'string'],
            'company_logo'     => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:5120'],
        ]);

        if ($request->hasFile('company_logo')) {
            $file = $request->file('company_logo');
            $uploadDir = public_path('uploads/logos');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $ext = strtolower($file->getClientOriginalExtension());
            $safeName = 'logo_' . $company->id . '_' . time() . '.' . $ext;
            $destination = $uploadDir . DIRECTORY_SEPARATOR . $safeName;

            $file->move($uploadDir, $safeName);
            $this->resizeLogo($destination, $destination, 500);

            $validated['logo_path'] = 'uploads/logos/' . $safeName;
        }

        // Clean out company_logo from array before updating model
        unset($validated['company_logo']);

        $company->update($validated);

        if (!empty($validated['company_name'])) {
            session(['company_name' => $company->company_name]);
        }

        return redirect()->route('settings', ['saved' => 1])->with('success', 'Settings saved successfully!');
    }

    public function saveTheme(Request $request)
    {
        $theme = $request->input('theme', 'light');
        if (!in_array($theme, ['light', 'dark', 'system'], true)) {
            $theme = 'light';
        }

        $user = $request->user();
        if ($user) {
            $user->theme_preference = $theme;
            $user->save();
        }

        $companyId = session('company_id');
        if ($companyId) {
            Company::where('id', $companyId)->update(['theme' => $theme]);
        }

        cookie()->queue('theme_pref', $theme, 60 * 24 * 365);

        return response()->json(['success' => true, 'theme' => $theme]);
    }

    public function savePageLock(Request $request)
    {
        $companyId = session('company_id');
        if (!$companyId) {
            return response()->json(['success' => false, 'message' => 'No active company found.'], 422);
        }

        // Handle bulk page lock request from settings page (locked_keys array)
        if ($request->has('locked_keys') || $request->has('password')) {
            $selectedKeys = $request->input('locked_keys', []);
            if (!is_array($selectedKeys)) {
                $selectedKeys = [];
            }
            $selectedKeys = array_values(array_filter(array_map('trim', $selectedKeys)));
            $password = trim((string) $request->input('password', ''));

            $hash = null;
            if ($password !== '') {
                if (strlen($password) < 4) {
                    return response()->json(['success' => false, 'message' => 'Password must be at least 4 characters long.'], 422);
                }
                $hash = Hash::make($password);
            } else {
                // If password not sent, check if we already have an existing password hash
                if (!empty($selectedKeys)) {
                    $existingHash = PageLock::where('company_id', $companyId)->value('password_hash');
                    if (!$existingHash) {
                        return response()->json(['success' => false, 'message' => 'Please enter a password to lock the selected pages.'], 422);
                    }
                    $hash = $existingHash;
                }
            }

            PageLock::where('company_id', $companyId)->delete();
            session()->forget('page_unlocked');

            if (!empty($selectedKeys) && $hash) {
                foreach ($selectedKeys as $key) {
                    PageLock::create([
                        'company_id'    => $companyId,
                        'page_key'      => $key,
                        'password_hash' => $hash,
                    ]);
                }
            }

            return response()->json(['success' => true, 'message' => 'Security settings saved successfully!']);
        }

        // Single key page lock fallback
        $page = $request->input('page_key');
        $pin = $request->input('pin');

        if ($pin) {
            PageLock::updateOrCreate(
                ['company_id' => $companyId, 'page_key' => $page],
                ['password_hash' => Hash::make($pin)]
            );
        } else {
            PageLock::where('company_id', $companyId)->where('page_key', $page)->delete();
        }

        return response()->json(['success' => true]);
    }

    public function deleteCompany(Request $request, ?int $id = null)
    {
        $user = $request->user();
        $targetId = $id ?: (int) $request->input('id');

        $totalFirms = Company::where('user_id', $user->id)->count();
        if ($totalFirms <= 1) {
            return response()->json([
                'success' => false,
                'error'   => 'You cannot delete your only firm. Please create another firm first.',
            ], 422);
        }

        $firm = Company::where('id', $targetId)->where('user_id', $user->id)->first();
        if (!$firm) {
            return response()->json(['success' => false, 'error' => 'Firm not found.'], 404);
        }

        $wasActive = ((int) session('company_id') === (int) $firm->id);
        $firm->delete();

        if ($wasActive) {
            $nextFirm = Company::where('user_id', $user->id)->first();
            if ($nextFirm) {
                session(['company_id' => (int) $nextFirm->id, 'company_name' => $nextFirm->company_name]);
            } else {
                session()->forget(['company_id', 'company_name']);
            }
        }

        return response()->json(['success' => true]);
    }

    private function resizeLogo(string $source, string $dest, int $maxDim): bool
    {
        if (!file_exists($source)) {
            return false;
        }

        $info = @getimagesize($source);
        if (!$info) {
            return true;
        }

        [$width, $height, $type] = $info;
        if ($width <= $maxDim && $height <= $maxDim) {
            return true;
        }

        $ratio = min($maxDim / $width, $maxDim / $height);
        $newWidth = (int) ($width * $ratio);
        $newHeight = (int) ($height * $ratio);

        $src = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG  => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : null,
            default        => null,
        };

        if (!$src) {
            return true;
        }

        $dst = imagecreatetruecolor($newWidth, $newHeight);
        if ($type === IMAGETYPE_PNG) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
            imagefill($dst, 0, 0, $transparent);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        match ($type) {
            IMAGETYPE_JPEG => imagejpeg($dst, $dest, 85),
            IMAGETYPE_PNG  => imagepng($dst, $dest, 8),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($dst, $dest, 85) : null,
            default        => null,
        };

        imagedestroy($src);
        imagedestroy($dst);

        return true;
    }

    public function lookupGstin(Request $request)
    {
        $gstin = strtoupper(trim((string) ($request->input('gstin') ?: $request->query('gstin'))));
        if (!preg_match('/^[0-9]{2}[A-Z0-9]{10}[0-9A-Z]{3}$/', $gstin)) {
            return response()->json(['success' => false, 'message' => 'Please enter a valid 15-character GSTIN.']);
        }

        try {
            $sandboxApiKey = env('SANDBOX_API_KEY', 'key_live_542c7188334e4217a69a36a92aa9007b');
            $sandboxApiSecret = env('SANDBOX_API_SECRET', 'secret_live_5cd11c28c4e94cb3addf5f4ab1a62950');

            $ch1 = curl_init('https://api.sandbox.co.in/authenticate');
            curl_setopt_array($ch1, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_HTTPHEADER     => [
                    'accept: application/json',
                    'x-api-key: ' . $sandboxApiKey,
                    'x-api-secret: ' . $sandboxApiSecret,
                    'x-api-version: 1.0.0',
                ],
            ]);
            $authRaw = curl_exec($ch1);
            curl_close($ch1);
            $authResp = json_decode((string)$authRaw, true);
            $accessToken = $authResp['data']['access_token'] ?? '';

            if ($accessToken) {
                $ch2 = curl_init('https://api.sandbox.co.in/gsp/public/search/taxpayer/' . urlencode($gstin));
                curl_setopt_array($ch2, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT        => 8,
                    CURLOPT_HTTPHEADER     => [
                        'Authorization: ' . $accessToken,
                        'accept: application/json',
                        'x-api-version: 1.0.0',
                    ],
                ]);
                $respRaw = curl_exec($ch2);
                curl_close($ch2);
                $resp = json_decode((string)$respRaw, true);

                if (!empty($resp['data'])) {
                    $data = $resp['data'];
                    $pradr = $data['pradr']['addr'] ?? [];
                    $addressParts = array_filter([
                        $pradr['bno'] ?? '',
                        $pradr['bnm'] ?? '',
                        $pradr['st'] ?? '',
                        $pradr['loc'] ?? '',
                        $pradr['dst'] ?? '',
                        $pradr['stcd'] ?? '',
                    ]);
                    $address = implode(', ', $addressParts);
                    $pincode = $pradr['pncd'] ?? '';

                    return response()->json([
                        'success'       => true,
                        'business_name' => $data['tradeNam'] ?: $data['lgnm'] ?: '',
                        'trade_name'    => $data['tradeNam'] ?? '',
                        'legal_name'    => $data['lgnm'] ?? '',
                        'address'       => $address,
                        'pincode'       => $pincode,
                        'status'        => $data['sts'] ?? 'Active',
                        'is_active'     => ($data['sts'] ?? '') === 'Active',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('GSTIN lookup failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => false,
            'message' => 'Could not lookup GSTIN online. Please enter details manually.'
        ]);
    }
}
