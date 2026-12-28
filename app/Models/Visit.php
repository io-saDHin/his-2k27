<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    protected $casts = [
        'visit_date' => 'date',
        'follow_up_date' => 'date',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'vitals' => 'array',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function opdToken()
    {
        return $this->belongsTo(OpdToken::class);
    }

    public function prescriptionItems()
    {
        return $this->hasMany(PrescriptionItem::class)->orderBy('sort');
    }

    public function labOrders()
    {
        return $this->hasMany(LabOrder::class);
    }
}
