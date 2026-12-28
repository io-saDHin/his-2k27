<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BloodUnit extends Model
{
    public function donor()
    {
        return $this->belongsTo(BloodDonor::class, 'donor_id');
    }
}
