<?php

namespace App\Http\Controllers;

use App\Models\LoginAttempt;
use App\Models\Setting;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        // lockout check
        if ($user?->locked_until?->isFuture()) {
            LoginAttempt::create(['email' => $credentials['email'], 'ip' => $request->ip(),
                'success' => false, 'user_agent' => $request->userAgent()]);

            return back()->withErrors(['email' => 'Account locked until '.$user->locked_until->format('H:i').'.'])->onlyInput('email');
        }

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            if ($user) {
                $max = (int) Setting::get('security.max_failed_attempts', 5);
                $lockMin = (int) Setting::get('security.lockout_minutes', 15);
                $user->increment('failed_attempts');
                if ($user->failed_attempts >= $max) {
                    $user->update(['locked_until' => now()->addMinutes($lockMin), 'failed_attempts' => 0]);
                }
            }
            LoginAttempt::create(['email' => $credentials['email'], 'ip' => $request->ip(),
                'success' => false, 'user_agent' => $request->userAgent()]);

            return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
        }

        if (! $user->is_active) {
            LoginAttempt::create(['email' => $credentials['email'], 'ip' => $request->ip(),
                'success' => false, 'user_agent' => $request->userAgent()]);

            return back()->withErrors(['email' => 'This account is inactive. Contact administrator.'])->onlyInput('email');
        }

        // 2FA — OTP via SMS gateway log
        if ($user->two_factor_enabled) {
            $code = (string) random_int(100000, 999999);
            $user->update([
                'two_factor_code' => Hash::make($code),
                'two_factor_expires' => now()->addMinutes(10),
            ]);
            SmsService::send($user->email, "Your HMS login OTP is {$code}. Valid for 10 minutes.", 'login_otp');
            $request->session()->put('2fa_user_id', $user->id);

            return redirect()->route('login.otp');
        }

        return $this->completeLogin($request, $user);
    }

    public function showOtp()
    {
        if (! session('2fa_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.otp');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $user = User::find(session('2fa_user_id'));
        abort_unless($user, 403);

        $ok = $user->two_factor_expires?->isFuture()
            && $user->two_factor_code
            && Hash::check($request->code, $user->two_factor_code);

        LoginAttempt::create(['email' => $user->email, 'ip' => $request->ip(),
            'success' => $ok, 'user_agent' => $request->userAgent()]);

        if (! $ok) {
            return back()->withErrors(['code' => 'Invalid or expired OTP.'])->onlyInput();
        }

        $user->update(['two_factor_code' => null, 'two_factor_expires' => null, 'failed_attempts' => 0]);
        $request->session()->forget('2fa_user_id');

        return $this->completeLogin($request, $user);
    }

    protected function completeLogin(Request $request, User $user)
    {
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', now()->timestamp);
        $user->update(['failed_attempts' => 0, 'password_changed_at' => $user->password_changed_at ?? now()]);

        LoginAttempt::create(['email' => $user->email, 'ip' => $request->ip(),
            'success' => true, 'user_agent' => $request->userAgent()]);

        return redirect()->intended('/');
    }

    // Forced / voluntary password change
    public function showChangePassword()
    {
        return view('auth.reset-password');
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', 'min:'.(int) Setting::get('security.min_password_length', 8)],
        ]);
        $this->assertPolicy($data['password']);

        $user = $request->user();
        $user->update([
            'password' => $data['password'],
            'must_reset_password' => false,
            'password_changed_at' => now(),
        ]);

        return redirect('/')->with('success', 'Password updated.');
    }

    protected function assertPolicy(string $password): void
    {
        $problems = [];
        if (Setting::get('security.require_upper', '1') && ! preg_match('/[A-Z]/', $password)) {
            $problems[] = 'an uppercase letter';
        }
        if (Setting::get('security.require_lower', '1') && ! preg_match('/[a-z]/', $password)) {
            $problems[] = 'a lowercase letter';
        }
        if (Setting::get('security.require_number', '1') && ! preg_match('/\d/', $password)) {
            $problems[] = 'a number';
        }
        if (Setting::get('security.require_symbol', '0') && ! preg_match('/[^A-Za-z0-9]/', $password)) {
            $problems[] = 'a symbol';
        }
        abort_if($problems, 422, 'Password must contain '.implode(', ', $problems).'.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
