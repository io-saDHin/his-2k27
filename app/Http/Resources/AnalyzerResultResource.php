<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnalyzerResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lab_id' => $this->lab_id,
            'patient_name' => $this->patient_name,
            'parameter' => $this->parameter,
            'result_value' => $this->result_value,
            'unit' => $this->unit,
            'reference_range' => $this->reference_range,
            'flag' => $this->flag,
            'received_at' => $this->received_at,
            'machine' => $this->whenLoaded('machine', fn () => [
                'id' => $this->machine->id,
                'name' => $this->machine->name,
            ]),
            'lab_order' => $this->whenLoaded('labOrder', fn () => [
                'id' => $this->labOrder->id,
                'order_no' => $this->labOrder->order_no,
            ]),
        ];
    }
}
