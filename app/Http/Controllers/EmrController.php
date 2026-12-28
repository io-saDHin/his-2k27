<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\LabTest;
use App\Models\Medicine;
use App\Models\OpdToken;
use App\Models\Patient;
use App\Models\PrescriptionTemplate;
use App\Models\Setting;
use App\Models\Visit;
use App\Services\SmsService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class EmrController extends Controller
{
    // Common ICD-10 codes for quick search (curated subset)
    public const ICD10 = [
        ['A00', 'Cholera'], ['A09', 'Infectious gastroenteritis'], ['B34', 'Viral infection unspecified'],
        ['E11', 'Type 2 diabetes mellitus'], ['E78', 'Pure hypercholesterolemia'], ['E66', 'Obesity'],
        ['E03', 'Hypothyroidism'], ['E10', 'Type 1 diabetes mellitus'], ['D50', 'Iron deficiency anemia'],
        ['D64', 'Other anemias'], ['H10', 'Conjunctivitis'], ['H25', 'Senile cataract'], ['H40', 'Glaucoma'],
        ['I10', 'Essential hypertension'], ['I25', 'Chronic ischemic heart disease'], ['I48', 'Atrial fibrillation'],
        ['I50', 'Heart failure'], ['J00', 'Acute nasopharyngitis'], ['J02', 'Acute pharyngitis'],
        ['J06', 'Acute upper respiratory infection'], ['J18', 'Pneumonia'], ['J45', 'Asthma'],
        ['J44', 'COPD'], ['K02', 'Dental caries'], ['K25', 'Gastric ulcer'], ['K29', 'Gastritis'],
        ['K35', 'Acute appendicitis'], ['K52', 'Gastroenteritis'], ['K59', 'Constipation'],
        ['K80', 'Cholelithiasis'], ['L20', 'Atopic dermatitis'], ['L30', 'Dermatitis unspecified'],
        ['M06', 'Rheumatoid arthritis'], ['M17', 'Osteoarthritis knee'], ['M54', 'Back pain'],
        ['M79', 'Soft tissue disorders'], ['N18', 'CKD'], ['N20', 'Kidney stones'],
        ['N39', 'UTI'], ['N40', 'Prostatic hyperplasia'], ['N76', 'Vaginitis'],
        ['O80', 'Normal delivery'], ['O82', 'Cesarean delivery'], ['O20', 'Threatened abortion'],
        ['R05', 'Cough'], ['R07', 'Chest pain'], ['R10', 'Abdominal pain'], ['R11', 'Nausea/vomiting'],
        ['R50', 'Fever'], ['R51', 'Headache'], ['R52', 'Pain unspecified'], ['R55', 'Syncope'],
        ['R60', 'Edema'], ['R73', 'Hyperglycemia'], ['S06', 'Concussion'],
        ['T14', 'Injury unspecified'], ['Z00', 'General examination'], ['Z51', 'Follow-up care'],
    ];

    public static function complaintTags(): array
    {
        return ['Fever', 'Headache', 'Cough', 'Cold', 'Chest pain', 'Abdominal pain', 'Back pain',
            'Vomiting', 'Diarrhea', 'Dizziness', 'Weakness', 'Joint pain', 'Skin rash',
            'Palpitations', 'Breathlessness', 'Sore throat', 'Ear pain', 'Eye pain',
            'Urinary symptoms', 'Menstrual pain', 'Anxiety', 'Insomnia', 'Fatigue'];
    }

    // ------------------------------------------------------------- dashboard

    public function dashboard()
    {
        $today = Carbon::today();
        $tokens = OpdToken::with(['patient', 'doctor', 'department'])
            ->whereDate('date', $today)->orderBy('token_no')->get();

        $visits = Visit::whereDate('visit_date', $today)->with(['patient', 'doctor'])->get();
        $visitByToken = $visits->keyBy('opd_token_id');

        $queue = $tokens->map(fn ($t) => [
            'token' => $t,
            'visit' => $visitByToken->get($t->id),
            'status' => $t->status,
        ]);

        $avg = Visit::whereNotNull('consultation_minutes')
            ->where('visit_date', '>=', $today->copy()->subDays(30))
            ->avg('consultation_minutes');

        $stats = [
            'today' => Visit::whereDate('visit_date', $today)->count(),
            'week' => Visit::whereBetween('visit_date', [$today->copy()->startOfWeek(), $today])->count(),
            'month' => Visit::whereMonth('visit_date', $today->month)
                ->whereYear('visit_date', $today->year)->count(),
            'avg_minutes' => $avg ? round($avg) : null,
            'waiting' => $queue->where('status', 'waiting')->count() + $queue->where('status', 'called')->count(),
            'in_consultation' => $queue->where('status', 'with_doctor')->count(),
            'done' => $queue->where('status', 'done')->count(),
        ];

        $templates = PrescriptionTemplate::withCount('items')->latest()->limit(8)->get();

        return view('emr.dashboard', compact('queue', 'stats', 'templates', 'today'));
    }

    public function startConsultation(OpdToken $token)
    {
        $visit = Visit::firstOrCreate(
            ['opd_token_id' => $token->id],
            [
                'patient_id' => $token->patient_id,
                'doctor_id' => $token->doctor_id,
                'visit_date' => $token->date,
                'fee' => $token->doctor?->consultation_fee ?? 0,
                'queue_status' => 'in_consultation',
                'started_at' => now(),
            ]
        );
        if ($visit->queue_status === 'waiting') {
            $visit->update(['queue_status' => 'in_consultation', 'started_at' => now()]);
        }
        $token->update(['status' => 'with_doctor']);

        return redirect()->route('emr.form', $visit);
    }

    public function newVisit(Patient $patient)
    {
        $doctor = Doctor::where('status', 'active')->first();
        $visit = Visit::create([
            'patient_id' => $patient->id,
            'doctor_id' => request('doctor_id', $doctor?->id),
            'visit_date' => Carbon::today(),
            'fee' => $doctor?->consultation_fee ?? 0,
            'queue_status' => 'in_consultation',
            'started_at' => now(),
        ]);

        return redirect()->route('emr.form', $visit);
    }

    // --------------------------------------------------------------- form

    public function form(Visit $visit)
    {
        $visit->load(['patient', 'doctor', 'opdToken', 'prescriptionItems.medicine', 'labOrders.items.labTest']);
        $medicines = Medicine::where('status', 'active')->orderBy('name')->get(['id', 'name', 'generic_name', 'unit', 'price']);
        $labTests = LabTest::orderBy('name')->get(['id', 'name', 'code', 'price']);
        $templates = PrescriptionTemplate::with('items')->orderBy('name')->get();
        $doctors = Doctor::where('status', 'active')->orderBy('name')->get();
        $patientsToday = Patient::whereIn('id',
            OpdToken::whereDate('date', Carbon::today())->pluck('patient_id'))->orderBy('full_name')->get();

        return view('emr.form', compact('visit', 'medicines', 'labTests', 'templates', 'doctors', 'patientsToday'));
    }

    public function update(Request $request, Visit $visit)
    {
        $data = $request->validate([
            'doctor_id' => 'nullable|exists:doctors,id',
            'chief_complaint' => 'nullable|string',
            'complaint_tags' => 'nullable|string',
            'vitals.bp_s' => 'nullable|numeric|min:40|max:300',
            'vitals.bp_d' => 'nullable|numeric|min:30|max:200',
            'vitals.pulse' => 'nullable|numeric|min:20|max:250',
            'vitals.temp' => 'nullable|numeric|min:30|max:45',
            'vitals.weight' => 'nullable|numeric|min:1|max:500',
            'vitals.height' => 'nullable|numeric|min:30|max:250',
            'vitals.spo2' => 'nullable|numeric|min:50|max:100',
            'vitals.sugar' => 'nullable|numeric|min:10|max:800',
            'pmh' => 'nullable|string', 'surgical_history' => 'nullable|string',
            'drug_allergy' => 'nullable|string', 'family_history' => 'nullable|string',
            'social_history' => 'nullable|string', 'pe_findings' => 'nullable|string',
            'provisional_diagnosis' => 'nullable|string', 'final_diagnosis' => 'nullable|string',
            'icd10_code' => 'nullable|string|max:10', 'icd10_desc' => 'nullable|string|max:255',
            'advice' => 'nullable|string', 'follow_up_date' => 'nullable|date',
            'fee' => 'nullable|numeric|min:0',
            'referral_to' => 'nullable|string', 'referral_type' => 'nullable|in:specialist,ipd,other',
            'rx' => 'nullable|array', 'rx.*.medicine_id' => 'nullable|exists:medicines,id',
            'rx.*.name' => 'nullable|string', 'rx.*.dose' => 'nullable|string',
            'rx.*.frequency' => 'nullable|string', 'rx.*.duration' => 'nullable|string',
            'rx.*.route' => 'nullable|string', 'rx.*.instruction' => 'nullable|string',
            'rx.*.qty' => 'nullable|integer|min:0',
            'investigations' => 'nullable|array', 'investigations.*' => 'exists:lab_tests,id',
        ]);

        // vitals + auto BMI
        $v = collect($data['vitals'] ?? [])->filter(fn ($v) => $v !== null && $v !== '')->all();
        if (! empty($v['weight']) && ! empty($v['height']) && $v['height'] > 0) {
            $v['bmi'] = round($v['weight'] / pow($v['height'] / 100, 2), 1);
        }

        $visit->update([
            'doctor_id' => $data['doctor_id'] ?? $visit->doctor_id,
            'chief_complaint' => $data['chief_complaint'] ?? null,
            'complaint_tags' => $data['complaint_tags'] ?? null,
            'vitals' => $v ?: null,
            'pmh' => $data['pmh'] ?? null, 'surgical_history' => $data['surgical_history'] ?? null,
            'drug_allergy' => $data['drug_allergy'] ?? null, 'family_history' => $data['family_history'] ?? null,
            'social_history' => $data['social_history'] ?? null, 'pe_findings' => $data['pe_findings'] ?? null,
            'provisional_diagnosis' => $data['provisional_diagnosis'] ?? null,
            'final_diagnosis' => $data['final_diagnosis'] ?? $data['provisional_diagnosis'] ?? null,
            'icd10_code' => $data['icd10_code'] ?? null, 'icd10_desc' => $data['icd10_desc'] ?? null,
            'advice' => $data['advice'] ?? null,
            'follow_up_date' => $data['follow_up_date'] ?? null,
            'fee' => $data['fee'] ?? $visit->fee,
            'referral_to' => $data['referral_to'] ?? null,
            'referral_type' => $data['referral_type'] ?? null,
        ]);

        // prescription items — replace set
        $visit->prescriptionItems()->delete();
        foreach (($data['rx'] ?? []) as $i => $row) {
            if (empty($row['name']) && empty($row['medicine_id'])) {
                continue;
            }
            $med = ! empty($row['medicine_id']) ? Medicine::find($row['medicine_id']) : null;
            $visit->prescriptionItems()->create([
                'medicine_id' => $med?->id,
                'name' => $row['name'] ?: $med?->name,
                'dose' => $row['dose'] ?? null, 'frequency' => $row['frequency'] ?? null,
                'duration' => $row['duration'] ?? null, 'route' => $row['route'] ?? null,
                'instruction' => $row['instruction'] ?? null, 'qty' => $row['qty'] ?? null,
                'sort' => $i,
            ]);
        }

        // investigations -> lab order + invoice linked to this visit (P12 step 1)
        $tests = collect($data['investigations'] ?? [])->filter()->unique()->values();
        if ($tests->isNotEmpty() && ! $visit->labOrders()->exists()) {
            $order = LabOrder::create([
                'order_no' => 'LAB-'.strtoupper(bin2hex(random_bytes(3))),
                'patient_id' => $visit->patient_id,
                'doctor_id' => $visit->doctor_id,
                'visit_id' => $visit->id,
                'order_date' => Carbon::today(),
                'status' => 'ordered',
                'notes' => 'Ordered from EMR visit #'.$visit->id,
            ]);
            $subtotal = 0;
            foreach ($tests as $tid) {
                $t = LabTest::find($tid);
                LabOrderItem::create([
                    'lab_order_id' => $order->id, 'lab_test_id' => $tid,
                    'price' => $t?->price ?? 0,
                ]);
                $subtotal += (float) ($t?->price ?? 0);
            }

            // generate invoice for the investigation panel
            $next = Invoice::where('invoice_no', 'like', 'INV-%')->count() + 1;
            $invoice = Invoice::create([
                'invoice_no' => sprintf('INV-%04d', $next),
                'patient_id' => $visit->patient_id,
                'date' => Carbon::today(),
                'subtotal' => $subtotal, 'tax' => 0, 'total' => $subtotal,
                'status' => 'unpaid',
                'notes' => 'Lab investigations — '.$order->order_no,
            ]);
            foreach ($tests as $tid) {
                $t = LabTest::find($tid);
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'description' => 'Lab: '.($t?->name ?? 'Test'),
                    'quantity' => 1, 'unit_price' => $t?->price ?? 0,
                    'amount' => $t?->price ?? 0,
                ]);
            }
        }

        return redirect()->route('emr.form', $visit)->with('saved', 'EMR saved.');
    }

    public function complete(Visit $visit)
    {
        $ended = now();
        $minutes = $visit->started_at ? (int) $visit->started_at->diffInMinutes($ended) : null;
        $visit->update(['queue_status' => 'done', 'ended_at' => $ended, 'consultation_minutes' => $minutes]);
        $visit->opdToken?->update(['status' => 'done']);

        return redirect()->route('emr.dashboard')->with('saved', 'Visit completed.');
    }

    public function medicinesSearch(Request $request)
    {
        $q = $request->get('q', '');
        $rows = Medicine::where('status', 'active')
            ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('generic_name', 'like', "%{$q}%"))
            ->orderBy('name')->limit(20)->get(['id', 'name', 'generic_name', 'unit', 'price']);

        return response()->json($rows);
    }

    // ------------------------------------------------------------- templates

    public function templates()
    {
        $templates = PrescriptionTemplate::with('items')->orderBy('name')->get();

        return view('emr.templates', compact('templates'));
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string',
            'items.*.medicine_id' => 'nullable|exists:medicines,id',
            'items.*.dose' => 'nullable|string', 'items.*.frequency' => 'nullable|string',
            'items.*.duration' => 'nullable|string', 'items.*.route' => 'nullable|string',
            'items.*.instruction' => 'nullable|string', 'items.*.qty' => 'nullable|integer',
        ]);

        $tpl = PrescriptionTemplate::create([
            'name' => $data['name'], 'notes' => $data['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);
        foreach ($data['items'] as $i => $row) {
            $tpl->items()->create($row + ['sort' => $i]);
        }

        return back()->with('saved', 'Template saved.');
    }

    public function destroyTemplate(PrescriptionTemplate $template)
    {
        $template->delete();

        return back()->with('saved', 'Template deleted.');
    }

    public function templateJson(PrescriptionTemplate $template)
    {
        return response()->json($template->load('items'));
    }

    // ---------------------------------------------------------------- print

    public function print(Visit $visit)
    {
        $visit->load(['patient', 'doctor.department', 'prescriptionItems.medicine', 'labOrders.items.labTest', 'labOrders.results']);

        return view('emr.print', ['visit' => $visit, 'hospital' => $this->hospitalInfo()]);
    }

    public function sendSms(Visit $visit)
    {
        $patient = $visit->patient;
        if (! $patient?->phone) {
            return back()->with('error', 'Patient has no phone number.');
        }
        SmsService::send(
            $patient->phone,
            "Dear {$patient->full_name}, your prescription from ".
                ($visit->doctor?->name ?? 'the doctor')." dated {$visit->visit_date->format('d M Y')} is ready. ".
                'Follow-up: '.($visit->follow_up_date?->format('d M Y') ?? 'as advised').'. — Hospital',
            'prescription'
        );

        return back()->with('saved', 'SMS notification logged for '.$patient->phone.'.');
    }

    // ---------------------------------------------------------------- history

    public function history(Patient $patient)
    {
        $visits = Visit::where('patient_id', $patient->id)
            ->with(['doctor', 'prescriptionItems', 'labOrders.items.labTest', 'labOrders.results'])
            ->orderByDesc('visit_date')->orderByDesc('id')->get();

        // vitals trend series
        $series = ['weight' => [], 'bp_s' => [], 'sugar' => []];
        foreach ($visits->sortBy('visit_date') as $v) {
            $vt = $v->vitals ?? [];
            foreach (['weight', 'bp_s', 'sugar'] as $k) {
                if (isset($vt[$k])) {
                    $series[$k][] = ['d' => $v->visit_date->format('d M'), 'v' => (float) $vt[$k]];
                }
            }
        }

        return view('emr.history', compact('patient', 'visits', 'series'));
    }

    private function hospitalInfo(): array
    {
        return [
            'name' => Setting::get('hospital.name', 'Hospital'),
            'dept' => 'Department of Medicine',
            'address' => Setting::get('hospital.address', ''),
            'phone' => Setting::get('hospital.phone', ''),
        ];
    }
}
