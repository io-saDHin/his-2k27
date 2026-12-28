<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CafeteriaOrder extends Model
{
    public function items()
    {
        return $this->hasMany(CafeteriaOrderItem::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
