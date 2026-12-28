<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PharmacySaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sale_no' => $this->sale_no,
            'date' => $this->date,
            'status' => $this->status,
            'payment_method' => $this->payment_method,
            'total' => $this->total,
            'discount' => $this->discount,
            'customer_name' => $this->customer_name,
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient->id,
                'patient_no' => $this->patient->patient_no,
                'full_name' => $this->patient->full_name,
            ]),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'id' => $i->id,
                'medicine_id' => $i->medicine_id,
                'qty' => $i->qty,
                'unit_price' => $i->unit_price,
                'amount' => $i->amount,
            ])),
            'created_at' => $this->created_at,
        ];
    }
}
