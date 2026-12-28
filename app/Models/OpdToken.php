<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpdToken extends Model
{
    protected $casts = [
        'date' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function visit()
    {
        return $this->hasOne(Visit::class)->latestOfMany();
    }
}
