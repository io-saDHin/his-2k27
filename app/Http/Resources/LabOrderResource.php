<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_no' => $this->order_no,
            'order_date' => $this->order_date,
            'status' => $this->status,
            'notes' => $this->notes,
            'collected_at' => $this->collected_at,
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient->id,
                'patient_no' => $this->patient->patient_no,
                'full_name' => $this->patient->full_name,
            ]),
            'doctor' => $this->whenLoaded('doctor', fn () => [
                'id' => $this->doctor->id,
                'name' => $this->doctor->name,
            ]),
            'tests' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'id' => $i->id,
                'test' => $i->labTest?->name,
                'price' => $i->price,
            ])),
            'results' => $this->whenLoaded('results', fn () => $this->results->map(fn ($r) => [
                'id' => $r->id,
                'lab_test_id' => $r->lab_test_id,
                'result_value' => $r->result_value,
                'unit' => $r->unit,
                'normal_range' => $r->normal_range,
                'status' => $r->status,
                'tested_at' => $r->tested_at,
            ])),
            'created_at' => $this->created_at,
        ];
    }
}
