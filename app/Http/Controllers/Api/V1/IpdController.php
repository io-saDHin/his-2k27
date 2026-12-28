<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdmissionResource;
use App\Models\Admission;
use App\Models\Bed;
use App\Models\Ward;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IpdController extends Controller
{
    // Bed board: all wards with beds + currently admitted patient per bed
    public function beds(Request $request)
    {
        abort_unless($request->user()->canModule('beds', 'view') || $request->user()->canModule('admissions', 'view'), 403);

        $wards = Ward::with(['beds' => fn ($b) => $b->with([
            'admission' => fn ($a) => $a->where('status', 'admitted')
                ->with('patient:id,patient_no,full_name,gender,dob'),
        ])])->orderBy('type')->orderBy('name')->get();

        $admitted = Admission::where('status', 'admitted')
            ->with(['patient:id,patient_no,full_name', 'bed:id,bed_no,ward_id', 'ward:id,name,type', 'doctor:id,name'])
            ->latest('admission_date')->get();

        return response()->json([
            'wards' => $wards->map(fn ($w) => [
                'id' => $w->id,
                'name' => $w->name,
                'type' => $w->type,
                'capacity' => $w->capacity,
                'charge_per_day' => $w->charge_per_day,
                'beds' => $w->beds->map(fn ($b) => [
                    'id' => $b->id,
                    'bed_no' => $b->bed_no,
                    'status' => $b->status,
                    'patient' => $b->admission?->patient ? [
                        'id' => $b->admission->patient->id,
                        'patient_no' => $b->admission->patient->patient_no,
                        'full_name' => $b->admission->patient->full_name,
                    ] : null,
                ]),
            ]),
            'admissions' => AdmissionResource::collection($admitted),
            'stats' => [
                'total_beds' => Bed::count(),
                'available' => Bed::where('status', 'available')->count(),
                'occupied' => Bed::where('status', 'occupied')->count(),
                'admitted' => $admitted->count(),
            ],
        ]);
    }

    public function admissions(Request $request)
    {
        abort_unless($request->user()->canModule('admissions', 'view'), 403);

        $q = Admission::with(['patient:id,patient_no,full_name,gender,dob', 'doctor:id,name', 'ward:id,name,type', 'bed:id,bed_no,ward_id'])
            ->latest('admission_date')->latest('id');

        if ($request->status) {
            $q->where('status', $request->status);
        }
        if ($request->patient_id) {
            $q->where('patient_id', $request->patient_id);
        }

        return AdmissionResource::collection(
            $q->paginate(min((int) $request->per_page ?: 20, 100))->withQueryString()
        );
    }

    public function admit(Request $request)
    {
        abort_unless($request->user()->canModule('admissions', 'add'), 403);

        $data = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'doctor_id' => ['nullable', 'exists:doctors,id'],
            'ward_id' => ['nullable', 'exists:wards,id'],
            'bed_id' => ['nullable', 'exists:beds,id'],
            'admission_date' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $admission = DB::transaction(function () use ($data) {
            $bed = isset($data['bed_id']) ? Bed::lockForUpdate()->findOrFail($data['bed_id']) : null;
            if ($bed && $bed->status !== 'available') {
                abort(422, 'Selected bed is not available.');
            }

            $admission = Admission::create([
                'patient_id' => $data['patient_id'],
                'doctor_id' => $data['doctor_id'] ?? null,
                'ward_id' => $data['ward_id'] ?? $bed?->ward_id,
                'bed_id' => $bed?->id,
                'admission_date' => $data['admission_date'] ?? today()->toDateString(),
                'reason' => $data['reason'] ?? null,
                'status' => 'admitted',
            ]);

            $bed?->update(['status' => 'occupied']);

            return $admission;
        });

        return (new AdmissionResource($admission->load(['patient:id,patient_no,full_name', 'ward:id,name', 'bed:id,bed_no'])))
            ->response()->setStatusCode(201);
    }

    public function discharge(Request $request, Admission $admission)
    {
        abort_unless($request->user()->canModule('admissions', 'edit'), 403);
        abort_if($admission->status !== 'admitted', 422, 'Admission is not active.');

        DB::transaction(function () use ($admission) {
            $admission->update([
                'status' => 'discharged',
                'discharge_date' => today()->toDateString(),
            ]);
            $admission->bed?->update(['status' => 'available']);
        });

        return new AdmissionResource($admission->fresh(['patient:id,patient_no,full_name', 'ward:id,name', 'bed:id,bed_no']));
    }
}
