<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorPortalOtp extends Model
{
    protected $table = 'doctor_portal_otps';

    protected $fillable = ['doctor_user_id', 'doctor_id', 'phone', 'code_hash', 'purpose', 'expires_at', 'consumed_at', 'attempts'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'consumed_at' => 'datetime'];
    }
}
