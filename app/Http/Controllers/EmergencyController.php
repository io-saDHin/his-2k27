<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\OpdToken;
use App\Models\OtSurgery;
use App\Models\Patient;
use Illuminate\Http\Request;

class EmergencyController extends Controller
{
    public function index()
    {
        $today = today()->toDateString();
        $tokens = OpdToken::with(['patient:id,full_name,patient_no,phone', 'doctor:id,name'])
            ->where('date', $today)->where('emergency', true)
            ->latest('id')->get();
        $surgeries = OtSurgery::with(['patient:id,full_name,patient_no', 'otRoom:id,name'])
            ->where('type', 'emergency')->whereIn('status', ['scheduled', 'in_progress'])
            ->latest('scheduled_at')->limit(20)->get();
        $unbilled = Invoice::where('service_type', 'general')->where('status', '!=', 'paid')->count();

        return view('emergency.index', compact('tokens', 'surgeries', 'unbilled'));
    }

    // Quick emergency registration: create patient-lite token + redirect to billing
    public function quickStore(Request $request)
    {
        $data = $request->validate([
            'patient_name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'doctor_id' => 'nullable|integer',
            'reason' => 'nullable|string|max:255',
        ]);

        // reuse existing patient by phone if possible, else create minimal record
        $patient = ! empty($data['phone'])
            ? Patient::where('phone', $data['phone'])->first()
            : null;
        if (! $patient) {
            $next = Patient::where('patient_no', 'like', 'PAT-%')->count() + 1;
            $patient = Patient::create([
                'patient_no' => sprintf('PAT-%04d', $next),
                'full_name' => $data['patient_name'],
                'gender' => 'other', 'dob' => '1900-01-01',
                'phone' => $data['phone'] ?? null,
                'address' => 'Emergency registration',
            ]);
        }

        $next = OpdToken::where('token_no', 'like', 'ER-%')->count() + 1;
        $doctorId = $data['doctor_id'] ?? Doctor::where('status', 'active')->value('id');
        $token = OpdToken::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctorId,
            'date' => today()->toDateString(),
            'token_no' => 'ER-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT),
            'status' => 'waiting',
            'emergency' => true,
        ]);

        return redirect()->route('billing.create', ['patient_id' => $patient->id, 'service_type' => 'opd'])
            ->with('success', "Emergency token {$token->token_no} created for {$patient->full_name} — complete the invoice.");
    }
}
