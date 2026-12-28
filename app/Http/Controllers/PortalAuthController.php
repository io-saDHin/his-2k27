<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PortalOtp;
use App\Models\PortalUser;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class PortalAuthController extends Controller
{
    public function showLogin()
    {
        return view('portal.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'patient_no' => 'required|string',
            'password' => 'nullable|string',
            'otp' => 'nullable|string',
        ]);

        $patient = Patient::where('patient_no', $data['patient_no'])->first();
        if (! $patient) {
            return back()->withErrors(['patient_no' => 'UHID not found.'])->withInput();
        }

        $portalUser = PortalUser::where('patient_id', $patient->id)->first();

        // Password path
        if (! empty($data['password']) && $portalUser?->password
            && Hash::check($data['password'], $portalUser->password)) {
            $portalUser->update(['last_login_at' => now()]);
            Auth::guard('portal')->login($portalUser);

            return redirect()->route('portal.dashboard');
        }

        // OTP path: password empty/failed → send OTP if phone on file
        if (! empty($data['password'])) {
            return back()->withErrors(['password' => 'Incorrect password. Use OTP login instead.'])->withInput();
        }

        return $this->sendOtpForPatient($patient, 'login')
            ? redirect()->route('portal.otp.verify', ['patient_no' => $patient->patient_no])
            : back()->withErrors(['patient_no' => 'No phone number on file for OTP login.'])->withInput();
    }

    public function showOtpVerify(string $patientNo)
    {
        return view('portal.otp', ['patientNo' => $patientNo]);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate([
            'patient_no' => 'required|string',
            'otp' => 'required|string',
        ]);

        $patient = Patient::where('patient_no', $data['patient_no'])->firstOrFail();
        $otp = PortalOtp::where('patient_id', $patient->id)
            ->where('purpose', 'login')
            ->whereNull('consumed_at')
            ->latest()->first();

        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= 5
            || ! Hash::check($data['otp'], $otp->code_hash)) {
            if ($otp && ! $otp->consumed_at) {
                $otp->increment('attempts');
            }

            return back()->withErrors(['otp' => 'Invalid or expired code.'])->withInput();
        }

        $otp->update(['consumed_at' => now()]);

        $portalUser = PortalUser::firstOrCreate(
            ['patient_id' => $patient->id],
            ['name' => $patient->full_name, 'phone' => $patient->phone, 'password' => null]
        );
        if (! $portalUser->phone && $patient->phone) {
            $portalUser->update(['phone' => $patient->phone]);
        }
        $portalUser->update(['last_login_at' => now()]);

        Auth::guard('portal')->login($portalUser);

        return redirect()->route('portal.dashboard');
    }

    public function resendOtp(Request $request)
    {
        $data = $request->validate(['patient_no' => 'required|string']);
        $patient = Patient::where('patient_no', $data['patient_no'])->first();

        if ($patient && $this->sendOtpForPatient($patient, 'login')) {
            return back()->with('success', 'A new code was sent to the registered phone.');
        }

        return back()->withErrors(['patient_no' => 'Could not send OTP.']);
    }

    public function showRegister()
    {
        return view('portal.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'patient_no' => 'required|string|exists:patients,patient_no',
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:150|unique:portal_users,email',
            'phone' => 'required|string|max:30',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $patient = Patient::where('patient_no', $data['patient_no'])->firstOrFail();

        if (PortalUser::where('patient_id', $patient->id)->exists()) {
            return back()->withErrors(['patient_no' => 'An account already exists for this UHID — please log in.'])->withInput();
        }

        $user = PortalUser::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'patient_id' => $patient->id,
        ]);

        $this->sendOtp($user, $data['phone'], 'register');

        return redirect()->route('portal.otp.verify', ['patient_no' => $patient->patient_no])
            ->with('success', 'Account created. Enter the OTP sent to your phone to activate it.');
    }

    public function logout()
    {
        Auth::guard('portal')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('portal.login');
    }

    private function sendOtpForPatient(Patient $patient, string $purpose): bool
    {
        if (! $patient->phone) {
            return false;
        }
        $user = PortalUser::where('patient_id', $patient->id)->first();
        $phone = $user?->phone ?: $patient->phone;

        return $this->sendOtp($user, $phone, $purpose, $patient->id);
    }

    private function sendOtp(?PortalUser $user, string $phone, string $purpose, ?int $patientId = null): bool
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        PortalOtp::create([
            'portal_user_id' => $user?->id,
            'patient_id' => $patientId ?? $user?->patient_id,
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'purpose' => $purpose,
            'expires_at' => now()->addMinutes(10),
        ]);

        SmsService::send($phone, "Your HIS portal verification code is {$code}. Valid for 10 minutes.", 'portal_otp');

        // Demo environment: surface the code on screen so the flow is testable.
        session()->flash('dev_otp', $code);

        return true;
    }
}
