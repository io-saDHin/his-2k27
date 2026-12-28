<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\VisitResource;
use App\Models\Visit;
use Illuminate\Http\Request;

class VisitController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->canModule('visits', 'view'), 403);

        $q = Visit::with(['patient:id,patient_no,full_name,gender,dob', 'doctor:id,name'])
            ->latest('visit_date')->latest('id');

        if ($request->patient_id) {
            $q->where('patient_id', $request->patient_id);
        }
        if ($request->doctor_id) {
            $q->where('doctor_id', $request->doctor_id);
        }
        if ($request->date) {
            $q->whereDate('visit_date', $request->date);
        }
        if ($request->queue_status) {
            $q->where('queue_status', $request->queue_status);
        }

        return VisitResource::collection(
            $q->paginate(min((int) $request->per_page ?: 20, 100))->withQueryString()
        );
    }

    public function show(Request $request, Visit $visit)
    {
        abort_unless($request->user()->canModule('visits', 'view'), 403);

        $visit->load([
            'patient:id,patient_no,full_name,gender,dob,blood_group,phone',
            'doctor:id,name',
            'prescriptionItems.medicine:id,name,unit',
            'labOrders.items.labTest:id,name',
            'labOrders.results',
        ]);

        return new VisitResource($visit);
    }

    // Update vitals + queue status — used by ward rounds / OPD board apps
    public function updateVitals(Request $request, Visit $visit)
    {
        abort_unless($request->user()->canModule('visits', 'edit'), 403);

        $data = $request->validate([
            'queue_status' => ['nullable', 'in:waiting,called,in_consultation,done'],
            'vitals.bp_s' => ['nullable', 'numeric', 'min:40', 'max:300'],
            'vitals.bp_d' => ['nullable', 'numeric', 'min:30', 'max:200'],
            'vitals.pulse' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'vitals.temp' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'vitals.weight' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'vitals.height' => ['nullable', 'numeric', 'min:30', 'max:250'],
            'vitals.spo2' => ['nullable', 'numeric', 'min:50', 'max:100'],
            'vitals.sugar' => ['nullable', 'numeric', 'min:10', 'max:800'],
        ]);

        $vitals = collect($visit->vitals ?? [])->merge(
            collect($data['vitals'] ?? [])->filter(fn ($v) => $v !== null && $v !== '')->all()
        )->all();

        // auto BMI when height+weight present
        if (! empty($vitals['weight']) && ! empty($vitals['height'])) {
            $h = $vitals['height'] / 100;
            $vitals['bmi'] = round($vitals['weight'] / ($h * $h), 1);
        }

        $visit->update(array_filter([
            'queue_status' => $data['queue_status'] ?? null,
            'vitals' => $vitals,
        ]));

        return new VisitResource($visit->fresh(['patient:id,patient_no,full_name', 'doctor:id,name']));
    }
}
