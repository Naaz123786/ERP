<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * forgot_password.php, verify_answer.php, update_password.php,
 * verify_current_password.php, update_password_by_login.php, change_password.php
 *
 * SECURITY: the legacy update_password.php reset ANY account's password given only a
 * mobile number (it never re-checked the security answer). Here the answer is verified
 * server-side, the "verified" state is kept in the session, and every step is rate-limited.
 */
class PasswordController extends Controller
{
    // ---- Forgot password (security-question flow) ------------------------------------

    public function forgot()
    {
        return view('auth.forgot-password');
    }

    /** Step 1: mobile -> returns the security question. */
    public function question(Request $request)
    {
        $request->validate(['mobile' => ['required', 'string']]);
        $key = 'pw-question|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return response()->json(['status' => 'error', 'message' => 'Too many attempts. Try again later.'], 429);
        }
        RateLimiter::hit($key, 600);

        $user = User::where('mobile_number', preg_replace('/\D/', '', $request->mobile))->first();
        if (!$user || !$user->security_question) {
            return response()->json(['status' => 'error', 'message' => 'No account found for this mobile number.']);
        }
        return response()->json(['status' => 'success', 'question' => $user->security_question]);
    }

    /** Step 2: verify the answer. */
    public function verifyAnswer(Request $request)
    {
        $request->validate(['mobile' => ['required', 'string'], 'answer' => ['required', 'string']]);
        $mobile = preg_replace('/\D/', '', $request->mobile);

        $key = 'pw-answer|' . $mobile . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['status' => 'error', 'message' => 'Too many attempts. Try again later.'], 429);
        }

        $user = User::where('mobile_number', $mobile)->first();
        $answer = mb_strtolower(trim($request->answer));

        // Accept both the new hashed format and answers stored in plain text by the legacy app.
        $ok = $user && (
            (str_starts_with((string) $user->security_answer, '$2y$') && Hash::check($answer, $user->security_answer))
            || strcasecmp(trim((string) $user->security_answer), $answer) === 0
        );

        if (!$ok) {
            RateLimiter::hit($key, 900);
            return response()->json(['status' => 'error', 'message' => 'Incorrect Answer.']);
        }

        RateLimiter::clear($key);
        session(['pw_reset_user_id' => $user->id, 'pw_reset_at' => now()->timestamp]);
        return response()->json(['status' => 'success']);
    }

    /** Step 3: set the new password (only if step 2 passed in this session, within 15 minutes). */
    public function reset(Request $request)
    {
        $request->validate(['new_password' => ['required', 'string', 'min:6']]);

        $userId = session('pw_reset_user_id');
        if (!$userId || now()->timestamp - (int) session('pw_reset_at', 0) > 900) {
            return response()->json(['success' => false, 'error' => 'Verification expired. Please start again.'], 403);
        }

        User::whereKey($userId)->update(['password' => Hash::make($request->new_password)]);
        session()->forget(['pw_reset_user_id', 'pw_reset_at']);

        return response()->json(['success' => true, 'message' => 'Password updated successfully!']);
    }

    // ---- Change password from the login screen (login id + current password) ---------

    public function verifyCurrent(Request $request)
    {
        $data = $request->validate(['login_id' => ['required', 'string'], 'current_password' => ['required', 'string']]);
        $key = 'pw-verify|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 8)) {
            return response()->json(['status' => 'error', 'message' => 'Too many attempts. Try again later.'], 429);
        }

        $user = User::findForLogin(trim($data['login_id']));
        if (!$user || !Hash::check(trim($data['current_password']), $user->password)) {
            RateLimiter::hit($key, 600);
            return response()->json(['status' => 'error', 'message' => 'Incorrect email/mobile or current password.']);
        }

        RateLimiter::clear($key);
        // Legacy returned the raw user_id and trusted it in the next call (anyone could change any
        // account). Here the proof is kept server-side in the session instead.
        session(['pw_change_user_id' => $user->id, 'pw_change_at' => now()->timestamp]);
        return response()->json(['status' => 'success']);
    }

    public function updateByLogin(Request $request)
    {
        $data = $request->validate([
            'new_password'     => ['required', 'string', 'min:6'],
            'confirm_password' => ['required', 'same:new_password'],
        ], ['confirm_password.same' => 'New password and confirmation do not match.']);

        $userId = session('pw_change_user_id');
        if (!$userId || now()->timestamp - (int) session('pw_change_at', 0) > 900) {
            return response()->json(['success' => false, 'error' => 'Session expired, please start again.'], 403);
        }

        $user = User::findOrFail($userId);
        if (Hash::check($data['new_password'], $user->password)) {
            return response()->json(['success' => false, 'error' => 'New password must be different from your current password.']);
        }

        $user->update(['password' => Hash::make($data['new_password'])]);
        session()->forget(['pw_change_user_id', 'pw_change_at']);

        return response()->json(['success' => true, 'message' => 'Password changed successfully. Please sign in with your new password.']);
    }

    // ---- Change password while logged in ---------------------------------------------

    public function change(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password'     => ['required', 'string', 'min:6', 'different:current_password'],
            'confirm_password' => ['required', 'same:new_password'],
        ], [
            'new_password.different' => 'New password must be different from your current password.',
            'confirm_password.same'  => 'New password and confirmation do not match.',
        ]);

        $user = $request->user();
        if (!Hash::check($data['current_password'], $user->password)) {
            return response()->json(['success' => false, 'error' => 'Current password is incorrect.']);
        }

        $user->update(['password' => Hash::make($data['new_password'])]);
        $request->session()->regenerate();

        return response()->json(['success' => true, 'message' => 'Password changed successfully.']);
    }
}
