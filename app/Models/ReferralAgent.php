<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralAgent extends Model
{
    protected $guarded = [];

    public function referrals()
    {
        return $this->hasMany(Referral::class, 'agent_id');
    }
}
