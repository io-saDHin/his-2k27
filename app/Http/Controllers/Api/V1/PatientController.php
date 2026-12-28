<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->canModule('patients', 'view'), 403);

        $q = Patient::query()->latest('id');

        if ($term = $request->q) {
            $q->where(fn ($w) => $w->where('full_name', 'like', "%{$term}%")
                ->orWhere('patient_no', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%"));
        }
        if ($gender = $request->gender) {
            $q->where('gender', $gender);
        }

        return PatientResource::collection($q->paginate(min((int) $request->per_page ?: 20, 100))->withQueryString());
    }

    public function show(Request $request, Patient $patient)
    {
        abort_unless($request->user()->canModule('patients', 'view'), 403);

        $patient->load([
            'visits' => fn ($v) => $v->with('doctor:id,name')->latest('visit_date')->limit(10),
            'invoices' => fn ($i) => $i->latest('id')->limit(10),
        ]);

        return response()->json([
            'patient' => new PatientResource($patient),
            'recent_visits' => $patient->visits->map(fn ($v) => [
                'id' => $v->id,
                'visit_date' => $v->visit_date,
                'queue_status' => $v->queue_status,
                'chief_complaint' => $v->chief_complaint,
                'doctor' => $v->doctor?->name,
            ]),
            'recent_invoices' => $patient->invoices->map(fn ($i) => [
                'id' => $i->id,
                'invoice_no' => $i->invoice_no,
                'date' => $i->date,
                'total' => $i->total ?? null,
                'status' => $i->status,
            ]),
        ]);
    }
}
