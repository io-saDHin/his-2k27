<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Referral extends Model
{
    protected $guarded = [];

    public function agent()
    {
        return $this->belongsTo(ReferralAgent::class, 'agent_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
