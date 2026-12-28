<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'generic_name' => $this->generic_name,
            'category' => $this->category,
            'unit' => $this->unit,
            'price' => $this->price,
            'cost_price' => $this->cost_price,
            'reorder_level' => $this->reorder_level,
            'status' => $this->status,
            'stock_qty' => $this->when(isset($this->stock_qty), $this->stock_qty, fn () => $this->stockQty()),
        ];
    }
}
