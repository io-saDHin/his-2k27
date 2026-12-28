<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CafeteriaItem extends Model
{
    public function orderItems()
    {
        return $this->hasMany(CafeteriaOrderItem::class);
    }

    public function isLowStock(): bool
    {
        return $this->stock_qty !== null && $this->stock_qty <= $this->low_stock_threshold;
    }
}
