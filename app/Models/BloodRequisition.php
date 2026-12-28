<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BloodRequisition extends Model
{
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function issuedUnit()
    {
        return $this->belongsTo(BloodUnit::class, 'issued_unit_id');
    }
}
