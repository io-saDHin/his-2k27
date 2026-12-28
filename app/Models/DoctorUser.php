<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class DoctorUser extends Authenticatable
{
    protected $fillable = ['doctor_id', 'name', 'email', 'phone', 'password', 'device_token', 'last_login_at'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'last_login_at' => 'datetime'];
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function notifications()
    {
        return $this->hasMany(DoctorNotification::class, 'doctor_id', 'doctor_id');
    }
}
