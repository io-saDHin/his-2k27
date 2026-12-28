<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BloodDonor extends Model
{
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function units()
    {
        return $this->hasMany(BloodUnit::class, 'donor_id');
    }
}
