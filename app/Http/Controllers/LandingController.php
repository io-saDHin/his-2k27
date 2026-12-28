<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\OpdToken;
use App\Models\Patient;
use App\Models\Setting;
use App\Models\WebsitePage;
use App\Models\WebsitePost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LandingController extends Controller
{
    /**
     * Floor directory for the interactive 3D hospital tower.
     *
     * @return array<int, array{level: string, title: string, services: array<int, string>}>
     */
    public static function floors(): array
    {
        return [
            ['level' => 'Ground', 'title' => 'Emergency & Front Desk', 'services' => ['24/7 Emergency & Triage', 'Patient Reception & Registration', 'Pharmacy (24/7)', 'Billing & Insurance Counter', 'Ambulance Bay']],
            ['level' => '1', 'title' => 'Outpatient Department', 'services' => ['General Consultation Rooms', 'Nurse Station & Vitals', 'Day Care Procedures', 'Patient Waiting Lounge', 'Health Education Corner']],
            ['level' => '2', 'title' => 'Specialist OPD', 'services' => ['General Medicine', 'Pediatrics', 'Surgery OPD', 'Maternity & Gynecology', 'Dental Clinic']],
            ['level' => '3', 'title' => 'Surgical Suite', 'services' => ['Operating Theaters (OT)', 'Anesthesia & Recovery', 'Pre-Op Assessment', 'Sterilization Unit', 'Surgical ICU Step-down']],
            ['level' => '4', 'title' => 'Maternity & Child Care', 'services' => ['Labor & Delivery Suite', 'NICU (Neonatal ICU)', 'Pediatric Ward', 'Lactation & Counseling', 'Vaccination Center']],
            ['level' => '5', 'title' => 'Heart & Diagnostics', 'services' => ['Cardiology Clinic', 'ECG / Echo Lab', 'Stress Testing', 'Diabetes & Endocrine', 'Health Checkup Packages']],
            ['level' => '6', 'title' => 'Laboratory', 'services' => ['Pathology & Microbiology', 'Hematology', 'Biochemistry', 'Blood Bank', 'Sample Collection']],
            ['level' => '7', 'title' => 'Radiology & Imaging', 'services' => ['Digital X-Ray', 'Ultrasound', 'CT Scan', 'MRI', 'PACS Reporting Suite']],
            ['level' => '8', 'title' => 'Critical Care', 'services' => ['ICU / CCU', 'High Dependency Unit (HDU)', 'Dialysis Unit', 'Respiratory Care', 'Isolation Ward']],
            ['level' => '9', 'title' => 'Inpatient Wards', 'services' => ['General IPD Wards', 'Semi-Private Rooms', 'Nursing Station', 'Diet Kitchen', 'Physiotherapy']],
            ['level' => '10', 'title' => 'Administration & Support', 'services' => ['Hospital Administration', 'Medical Records', 'HR & Training Center', 'Conference Hall', 'IT & Systems Office']],
        ];
    }

    private function setLocale(Request $request): void
    {
        $lang = $request->query('lang', $request->session()->get('landing_locale', 'en'));
        if (in_array($lang, ['en', 'bn'], true)) {
            $request->session()->put('landing_locale', $lang);
            app()->setLocale($lang);
        }
    }

    public function home(Request $request)
    {
        $this->setLocale($request);
        $hospital = Setting::get('hospital.name', 'Rahat Anwar Hospital');

        return view('landing.home', [
            'hospital' => $hospital,
            'address' => Setting::get('hospital.address', ''),
            'phone' => Setting::get('hospital.phone', ''),
            'email' => Setting::get('hospital.email', ''),
            'doctors' => Doctor::where('status', 'active')->with('department:id,name')->orderBy('name')->get(['id', 'name', 'specialization', 'consultation_fee', 'department_id', 'photo']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'pages' => WebsitePage::where('status', 'published')->orderBy('title')->limit(6)->get(),
            'posts' => WebsitePost::where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->latest('published_at')->limit(3)->get(),
            'floors' => collect(self::floors())->map(fn ($f) => [
                'level' => $f['level'],
                'title' => __($f['title']),
                'services' => array_map(fn ($s) => __($s), $f['services']),
            ])->all(),
        ]);
    }

    public function book(Request $request)
    {
        $this->setLocale($request);
        $data = $request->validate([
            'full_name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'gender' => 'required|in:male,female,other',
            'dob' => 'nullable|date|before:today',
            'doctor_id' => 'required|exists:doctors,id',
            'department_id' => 'nullable|exists:departments,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'time' => 'nullable|string|max:10',
            'type' => 'required|in:consultation,follow_up,teleconsult',
            'notes' => 'nullable|string|max:1000',
        ]);

        $doctor = Doctor::findOrFail($data['doctor_id']);

        $patient = Patient::where('phone', $data['phone'])->first();
        if (! $patient) {
            $next = Patient::where('patient_no', 'like', 'PAT-%')->count() + 1;
            $patient = Patient::create([
                'patient_no' => sprintf('PAT-%04d', $next),
                'full_name' => $data['full_name'],
                'gender' => $data['gender'],
                'dob' => $data['dob'] ?? '1900-01-01',
                'phone' => $data['phone'],
                'status' => 'active',
            ]);
        }

        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'department_id' => $data['department_id'] ?? $doctor->department_id,
            'appointment_date' => $data['appointment_date'],
            'time' => $data['time'] ?? null,
            'type' => $data['type'],
            'status' => 'scheduled',
            'notes' => trim(($data['notes'] ?? '').' [Booked via Website]'),
        ]);

        if ($appointment->appointment_date->isToday()) {
            DB::transaction(function () use ($appointment, $doctor) {
                $last = OpdToken::where('date', today())->max('id');
                OpdToken::create([
                    'patient_id' => $appointment->patient_id,
                    'doctor_id' => $doctor->id,
                    'department_id' => $doctor->department_id,
                    'date' => today(),
                    'token_no' => 'TOK-'.str_pad($last + 1, 4, '0', STR_PAD_LEFT),
                    'status' => 'waiting',
                ]);
            });
        }

        return redirect()->route('landing.home')->with('booking_success', [
            'name' => $patient->full_name,
            'uhid' => $patient->patient_no,
            'doctor' => $doctor->name,
            'date' => $appointment->appointment_date->format('d M Y'),
            'time' => $appointment->time,
        ]);
    }
}
