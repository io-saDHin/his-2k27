<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LoginAttempt;
use App\Models\Setting;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user?->locked_until?->isFuture()) {
            LoginAttempt::create(['email' => $credentials['email'], 'ip' => $request->ip(),
                'success' => false, 'user_agent' => $request->userAgent()]);

            return response()->json(['message' => 'Account locked until '.$user->locked_until->format('H:i').'.'], 423);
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

            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'This account is inactive. Contact administrator.'], 403);
        }

        $device = $credentials['device_name'] ?? $request->userAgent() ?? 'api-client';

        // 2FA — issue a short-lived pending token; client must call /auth/otp/verify
        if ($user->two_factor_enabled) {
            $code = (string) random_int(100000, 999999);
            $user->update([
                'two_factor_code' => Hash::make($code),
                'two_factor_expires' => now()->addMinutes(10),
            ]);
            SmsService::send($user->email, "Your HMS login OTP is {$code}. Valid for 10 minutes.", 'login_otp');

            $pending = $user->createToken($device.'-2fa', ['2fa:pending'], now()->addMinutes(10));

            return response()->json([
                'requires_2fa' => true,
                'pending_token' => $pending->plainTextToken,
                'expires_in' => 600,
            ]);
        }

        LoginAttempt::create(['email' => $credentials['email'], 'ip' => $request->ip(),
            'success' => true, 'user_agent' => $request->userAgent()]);

        $token = $user->createToken($device, ['*']);

        return $this->tokenResponse($user, $token->plainTextToken);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);

        $user = $request->user();
        abort_unless($user->tokenCan('2fa:pending'), 403, 'Pending 2FA token required.');

        if (! $user->two_factor_expires?->isFuture()
            || ! Hash::check($request->code, (string) $user->two_factor_code)) {
            return response()->json(['message' => 'Invalid or expired OTP.'], 422);
        }

        $user->update(['two_factor_code' => null, 'two_factor_expires' => null]);
        $request->user()->currentAccessToken()->delete();

        $token = $user->createToken($request->userAgent() ?? 'api-client', ['*']);

        return $this->tokenResponse($user, $token->plainTextToken);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request)
    {
        $user = $request->user()->load('role');

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->name,
            'permissions' => $user->role?->permissions,
        ]);
    }

    private function tokenResponse(User $user, string $plainTextToken)
    {
        return response()->json([
            'token' => $plainTextToken,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->name,
            ],
        ]);
    }
}
