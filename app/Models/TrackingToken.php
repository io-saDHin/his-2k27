<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrackingToken extends Model
{
    protected $fillable = ['token', 'patient_id', 'lab_order_id', 'expires_at', 'used_at', 'ip'];

    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime'];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function labOrder()
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function isValid(): bool
    {
        return $this->expires_at->isFuture();
    }
}
