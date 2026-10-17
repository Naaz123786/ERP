<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\BusinessSetup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** login.php + authenticate.php + logout.php */
class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request, BusinessSetup $setup)
    {
        $data = $request->validate([
            'login_id' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // The legacy login had no brute-force protection at all.
        $throttleKey = Str::lower($data['login_id']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 8)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withInput($request->only('login_id'))
                ->withErrors(['login_id' => "Too many attempts. Try again in {$seconds} seconds."]);
        }

        $user = User::findForLogin(trim($data['login_id']));

        if (!$user || !Hash::check(trim($data['password']), $user->password)) {
            RateLimiter::hit($throttleKey, 300);
            return back()->withInput($request->only('login_id'))
                ->withErrors(['login_id' => 'Invalid mobile/username or password.']);
        }

        RateLimiter::clear($throttleKey);

        // Fresh session so stale company_id / portal_type can never carry over from an earlier login.
        $intended = $request->session()->pull('url.intended');
        $request->session()->flush();
        Auth::login($user);
        $request->session()->regenerate();

        session([
            'logged_in' => true,
            'user_id'   => $user->id,
            'username'  => $user->username,
            'email'     => $user->email,
        ]);

        $businessType = $setup->prepareSessionForLogin($user);

        if ($intended) {
            return redirect()->to($intended);
        }

        return redirect()->away($setup->dashboardUrl($request, $businessType));
    }

    public function logout(Request $request)
    {
        $companyId = session('company_id');

        // Unlink the WhatsApp session on the gateway (best effort, 2s max so logout stays instant).
        if ($companyId && ($base = config('erp.whatsapp.api_url'))) {
            try {
                Http::timeout(2)->post(rtrim($base, '/') . '/session/logout/' . urlencode((string) $companyId));
            } catch (\Throwable $e) {
                // gateway asleep/unreachable — continue logging out
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()
            ->view('auth.logout')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
