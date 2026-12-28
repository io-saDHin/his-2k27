<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CafeteriaOrderItem extends Model
{
    public function order()
    {
        return $this->belongsTo(CafeteriaOrder::class, 'cafeteria_order_id');
    }

    public function item()
    {
        return $this->belongsTo(CafeteriaItem::class, 'cafeteria_item_id');
    }
}
