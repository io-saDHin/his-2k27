<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OpdTokenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'token_no' => $this->token_no,
            'date' => $this->date,
            'status' => $this->status,
            'emergency' => (bool) $this->emergency,
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient->id,
                'patient_no' => $this->patient->patient_no,
                'full_name' => $this->patient->full_name,
                'phone' => $this->patient->phone,
            ]),
            'doctor' => $this->whenLoaded('doctor', fn () => [
                'id' => $this->doctor->id,
                'name' => $this->doctor->name,
            ]),
            'visit' => $this->whenLoaded('visit', fn () => $this->visit ? [
                'id' => $this->visit->id,
                'queue_status' => $this->visit->queue_status,
                'visit_date' => $this->visit->visit_date,
            ] : null),
            'created_at' => $this->created_at,
        ];
    }
}
