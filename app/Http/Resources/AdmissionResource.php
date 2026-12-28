<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'admission_date' => $this->admission_date,
            'discharge_date' => $this->discharge_date,
            'reason' => $this->reason,
            'status' => $this->status,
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
            'ward' => $this->whenLoaded('ward', fn () => [
                'id' => $this->ward->id,
                'name' => $this->ward->name,
                'type' => $this->ward->type,
            ]),
            'bed' => $this->whenLoaded('bed', fn () => [
                'id' => $this->bed->id,
                'bed_no' => $this->bed->bed_no,
                'status' => $this->bed->status,
            ]),
            'created_at' => $this->created_at,
        ];
    }
}
