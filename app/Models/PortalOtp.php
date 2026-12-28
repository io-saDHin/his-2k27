<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalOtp extends Model
{
    protected $fillable = ['portal_user_id', 'patient_id', 'phone', 'code_hash', 'purpose', 'expires_at', 'consumed_at', 'attempts'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'consumed_at' => 'datetime'];
    }
}
