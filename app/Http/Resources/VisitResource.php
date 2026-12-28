<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VisitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'visit_date' => $this->visit_date,
            'queue_status' => $this->queue_status,
            'chief_complaint' => $this->chief_complaint,
            'symptoms' => $this->symptoms,
            'diagnosis' => $this->diagnosis,
            'provisional_diagnosis' => $this->provisional_diagnosis,
            'final_diagnosis' => $this->final_diagnosis,
            'icd10_code' => $this->icd10_code,
            'vitals' => $this->vitals,
            'advice' => $this->advice,
            'follow_up_date' => $this->follow_up_date,
            'consultation_minutes' => $this->consultation_minutes,
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient->id,
                'patient_no' => $this->patient->patient_no,
                'full_name' => $this->patient->full_name,
                'gender' => $this->patient->gender,
                'dob' => $this->patient->dob,
            ]),
            'doctor' => $this->whenLoaded('doctor', fn () => [
                'id' => $this->doctor->id,
                'name' => $this->doctor->name,
            ]),
            'prescriptions' => PrescriptionItemResource::collection($this->whenLoaded('prescriptionItems')),
            'lab_orders' => LabOrderResource::collection($this->whenLoaded('labOrders')),
            'created_at' => $this->created_at,
        ];
    }
}
