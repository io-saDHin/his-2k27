<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtSurgery extends Model
{
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function surgeon()
    {
        return $this->belongsTo(Doctor::class, 'surgeon_id');
    }

    public function anaesthetist()
    {
        return $this->belongsTo(Doctor::class, 'anaesthetist_id');
    }

    public function otRoom()
    {
        return $this->belongsTo(OtRoom::class);
    }

    public function checklistItems()
    {
        return $this->hasMany(OtChecklistItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function anesthesiaRecords()
    {
        return $this->hasMany(OtAnesthesiaRecord::class)->latest('recorded_at');
    }

    public function vitals()
    {
        return $this->hasMany(OtVital::class)->latest('recorded_at');
    }

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'actual_start' => 'datetime',
            'actual_end' => 'datetime',
        ];
    }
}
