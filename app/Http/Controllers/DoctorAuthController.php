<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\DoctorPortalOtp;
use App\Models\DoctorUser;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class DoctorAuthController extends Controller
{
    public function showLogin()
    {
        return view('doctor.login');
    }

    /** Login with license_no + password, or license_no alone → OTP to doctor phone. */
    public function login(Request $request)
    {
        $data = $request->validate([
            'license_no' => 'required|string',
            'password' => 'nullable|string',
        ]);

        $doctor = Doctor::where('license_no', $data['license_no'])->where('status', 'active')->first();
        if (! $doctor) {
            return back()->withErrors(['license_no' => 'Doctor not found or inactive.'])->withInput();
        }

        $account = DoctorUser::where('doctor_id', $doctor->id)->first();

        if (! empty($data['password']) && $account?->password
            && Hash::check($data['password'], $account->password)) {
            $account->update(['last_login_at' => now()]);
            Auth::guard('doctor')->login($account);

            return redirect()->route('doctor.dashboard');
        }

        if (! empty($data['password'])) {
            return back()->withErrors(['password' => 'Incorrect password — leave blank for OTP login.'])->withInput();
        }

        return $this->sendOtp($doctor)
            ? redirect()->route('doctor.otp.verify', ['license_no' => $doctor->license_no])
            : back()->withErrors(['license_no' => 'No phone on file for OTP login.'])->withInput();
    }

    public function showOtpVerify(string $licenseNo)
    {
        return view('doctor.otp', ['licenseNo' => $licenseNo]);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate(['license_no' => 'required|string', 'otp' => 'required|string']);

        $doctor = Doctor::where('license_no', $data['license_no'])->firstOrFail();
        $otp = DoctorPortalOtp::where('doctor_id', $doctor->id)
            ->whereNull('consumed_at')->latest()->first();

        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= 5
            || ! Hash::check($data['otp'], $otp->code_hash)) {
            if ($otp && ! $otp->consumed_at) {
                $otp->increment('attempts');
            }

            return back()->withErrors(['otp' => 'Invalid or expired code.'])->withInput();
        }

        $otp->update(['consumed_at' => now()]);

        $account = DoctorUser::firstOrCreate(
            ['doctor_id' => $doctor->id],
            ['name' => $doctor->name, 'phone' => $doctor->phone, 'email' => $doctor->email]
        );
        if (! $account->phone && $doctor->phone) {
            $account->update(['phone' => $doctor->phone]);
        }
        $account->update(['last_login_at' => now()]);

        Auth::guard('doctor')->login($account);

        return redirect()->route('doctor.dashboard');
    }

    public function resendOtp(Request $request)
    {
        $data = $request->validate(['license_no' => 'required|string']);
        $doctor = Doctor::where('license_no', $data['license_no'])->first();

        if ($doctor && $this->sendOtp($doctor)) {
            return back()->with('success', 'A new code was sent.');
        }

        return back()->withErrors(['license_no' => 'Could not send OTP.']);
    }

    public function logout()
    {
        Auth::guard('doctor')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('doctor.login');
    }

    private function sendOtp(Doctor $doctor): bool
    {
        $phone = DoctorUser::where('doctor_id', $doctor->id)->value('phone') ?: $doctor->phone;
        if (! $phone) {
            return false;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DoctorPortalOtp::create([
            'doctor_id' => $doctor->id,
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'purpose' => 'login',
            'expires_at' => now()->addMinutes(10),
        ]);
        SmsService::send($phone, "Your doctor portal code is {$code}. Valid 10 min.", 'doctor_otp');
        session()->flash('dev_otp', $code);

        return true;
    }
}
