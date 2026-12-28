<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function entries()
    {
        return $this->hasMany(VoucherEntry::class);
    }
}
